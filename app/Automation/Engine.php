<?php

declare(strict_types=1);

namespace App\Automation;

use App\Outreach\ReplyState;
use App\Services\Editor\CampaignApprovalGate;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Sendportal\Base\Models\Campaign;
use Sendportal\Base\Models\CampaignStatus;
use Sendportal\Base\Models\Message;

final class Engine
{
    public static function validatePublish(object $flow): void
    {
        if (!DB::table('sendportal_tags')->where('workspace_id',$flow->workspace_id)->where('id',$flow->list_id)->exists()) {
            throw ValidationException::withMessages(['list'=>'The starting list is no longer available.']);
        }
        $campaigns = Campaign::where('workspace_id',$flow->workspace_id)->whereNotNull('email_service_id')
            ->where('status_id','!=',CampaignStatus::STATUS_CANCELLED)->pluck('id')->all();
        try {
            Tree::parse($flow->definition,$campaigns);
        } catch (\InvalidArgumentException $error) {
            throw ValidationException::withMessages(['automation'=>$error->getMessage()]);
        }
    }

    public static function enroll(object $flow, bool $exclude = false): void
    {
        $now = now('UTC');
        $members = DB::table('sendportal_subscribers as s')
            ->join('sendportal_tag_subscriber as link','link.subscriber_id','s.id')
            ->join('sendportal_tags as t','t.id','link.tag_id')
            ->where('t.id',$flow->list_id)->where('t.workspace_id',$flow->workspace_id)
            ->where('s.workspace_id',$flow->workspace_id)
            ->whereRaw("(t.purpose='mixed' or (t.purpose='cold' and s.outreach_only) or (t.purpose='newsletter' and not s.outreach_only))")
            ->whereNotExists(fn ($q) => $q->from('automation_runs as r')->where('r.automation_id',$flow->id)->whereColumn('r.subscriber_id','s.id'))
            ->selectRaw('?,s.id,lower(trim(s.email)),?,?,cast(? as jsonb),s.labels,?,?',
                [$flow->id,$exclude?'excluded':'running',$now,$exclude?'[]':$flow->definition,$now,$now]);
        Engagement::restrict($members,$flow);
        $members->orderBy('s.id');
        DB::table('automation_runs')->insertOrIgnoreUsing(['automation_id','subscriber_id','email','status','due_at','remaining','initial_tags','created_at','updated_at'], $members);
    }

    public static function resume(object $flow): void
    {
        $queued = DB::table('automation_runs')->where('automation_id',$flow->id)->where('status','queued')->where('version_paused',false)
            ->whereNotNull('pending_message')->selectRaw("pending_message, 'resumed', now(), now(), now()");
        DB::table('outreach_deferred_messages')->insertOrIgnoreUsing(['message_id','reason','retry_at','created_at','updated_at'],$queued);
    }

    private static function listed(object $flow, object $lead): bool
    {
        return DB::table('sendportal_tag_subscriber as l')->join('sendportal_tags as t','t.id','l.tag_id')
            ->where('t.id',$flow->list_id)->where('t.workspace_id',$flow->workspace_id)
            ->whereIn('t.purpose',['mixed',$lead->outreach_only?'cold':'newsletter'])->where('l.subscriber_id',$lead->id)->exists();
    }

    private static function paused(int $workspace, int $lead): bool
    {
        return DB::table('conversation_crm')->where('workspace_id',$workspace)
            ->where('subscriber_id',$lead)->where('follow_up_paused',true)->exists();
    }

    private static function eligible(object $flow, object $lead): bool
    {
        $email = strtolower(trim($lead->email));
        return !$lead->unsubscribed_at && filter_var($email,FILTER_VALIDATE_EMAIL)
            && self::listed($flow,$lead) && !self::paused($flow->workspace_id,$lead->id)
            && !app(ReplyState::class)->hasReplied($flow->workspace_id,$email)
            && \App\Services\RecipientPreferences::allows($flow->workspace_id,$lead->id,'follow_up');
    }

    // Null means a regular campaign or legacy sequence. Never fall back for a mapped job.
    public static function permits(Message $message): ?bool
    {
        $runId = DB::table('automation_messages')->where('message_id',$message->id)->value('run_id');
        if (!$runId) return null;
        $run = DB::table('automation_runs')->where('id',$runId)->where('pending_message',$message->id)
            ->where('subscriber_id',$message->subscriber_id)->where('status','queued')->where('version_paused',false)->lockForUpdate()->first();
        if (!$run || $run->email !== strtolower(trim($message->recipient_email))) return false;
        $flow = DB::table('automations')->where('id',$run->automation_id)->where('workspace_id',$message->workspace_id)
            ->where('active',true)->sharedLock()->first();
        $lead = DB::table('sendportal_subscribers')->where('workspace_id',$message->workspace_id)->where('id',$run->subscriber_id)->first();
        return $flow && $lead && self::eligible($flow,$lead);
    }

    private static function matches(string $condition, object $flow, object $run, object $lead, array $tags, string $tag): bool
    {
        $messages = DB::table('sendportal_messages as m')->where('m.workspace_id',$flow->workspace_id)
            ->where('m.subscriber_id',$lead->id)->where('m.sent_at','>=',$run->created_at);
        $events = fn ($type) => (clone $messages)->join('outreach_events as e','e.message_id','m.id')
            ->where('e.workspace_id',$flow->workspace_id)->where('e.event_type',$type)->exists();
        return match ($condition) {
            'replied' => app(ReplyState::class)->hasReplied($flow->workspace_id,$run->email),
            'opened','clicked' => $messages->whereNotNull('m.'.$condition.'_at')->exists(),
            'signup' => DB::table('audience_consents')->where('workspace_id',$flow->workspace_id)
                ->where('subscriber_id',$lead->id)->where('status','confirmed')->where('confirmed_at','>=',$run->created_at)->exists(),
            'purchase' => $events('conversion'),
            'visited' => $messages->join('automation_visits as v','v.message_id','m.id')->exists(),
            'complaint' => $events('complaint'),
            'unsubscribed' => (bool) $lead->unsubscribed_at,
            'listed' => self::listed($flow,$lead),
            'eligible' => self::eligible($flow,$lead),
            'tag_added' => in_array($tag,$tags,true),
            'tag_removed' => !in_array($tag,$tags,true) && in_array($tag,json_decode($run->initial_tags,true),true),
        };
    }

    public static function tick(int $id): void
    {
        DB::transaction(function () use ($id) {
            $now = CarbonImmutable::now('UTC');
            $runs = DB::table('automation_runs')->where('id',$id);
            $run = (clone $runs)->where('version_paused',false)->whereIn('status',['running','waiting','queued','paused'])->where('due_at','<=',$now)->lockForUpdate()->first();
            if (!$run) return;
            $flow = DB::table('automations')->where('id',$run->automation_id)->where('active',true)->sharedLock()->first();
            if (!$flow) return;
            $workspace = $flow->workspace_id;
            $leads = DB::table('sendportal_subscribers')->where('workspace_id',$workspace)->where('id',$run->subscriber_id);
            $lead = (clone $leads)->first();
            $queue = json_decode($run->remaining,true);
            $save = static function (string $state,string $detail,$due=null,$message=null) use ($runs,&$queue,$now) {
                $runs->update(['status'=>$state,'detail'=>$detail,'remaining'=>json_encode($queue,JSON_THROW_ON_ERROR),
                    'due_at'=>$due,'pending_message'=>$message,'updated_at'=>$now,'revision'=>DB::raw('revision + 1')]);
            };
            if (!$lead || strtolower(trim($lead->email)) !== $run->email) {
                $save('stopped','Lead removed or address changed');
                return;
            }
            if (self::paused($workspace,$lead->id)) {
                $save('paused','Follow-up paused',$now->addMinutes(5),$run->pending_message);
                return;
            }
            $base = $now;
            if ($run->pending_message) {
                $message = DB::table('sendportal_messages')->where('workspace_id',$workspace)->where('id',$run->pending_message)->first();
                if (!$message || (!$message->sent_at && !self::eligible($flow,$lead))) {
                    $save('stopped','Message no longer eligible');
                    return;
                }
                if (!$message->sent_at) {
                    $save('queued','Awaiting submission',$now->addMinute(),$message->id);
                    return;
                }
                $base = CarbonImmutable::parse($message->sent_at,'UTC');
            }
            $tags = json_decode($lead->labels ?? '[]',true);
            while ($queue) {
                $step = $queue[0];
                $type = $step['type'];
                $tag = $step['tag_id'] ?? '';
                if ($type === 'if') {
                    $queue = Tree::advance($queue,self::matches($step['condition'],$flow,$run,$lead,$tags,$tag));
                    continue;
                }
                array_shift($queue);
                if ($type === 'stop') {
                    $save('complete','End of branch');
                    return;
                }
                if ($type === 'wait' || $type === 'until') {
                    $due = $type === 'until' ? CarbonImmutable::parse($step['at'],'UTC') : $base->addMinutes($step['minutes']);
                    if ($due->greaterThan($now)) {
                        $save('waiting','Scheduled',$due);
                        return;
                    }
                    $base = $now;
                }
                if ($type === 'notify' || $type === 'approval') {
                    DB::table('automation_alerts')->insert(['workspace_id'=>$workspace,'run_id'=>$id,
                        'body'=>$step['text'] ?? 'Approval requested','created_at'=>$now]);
                    if ($type === 'approval') {
                        $save('approval','Awaiting approval');
                        return;
                    }
                }
                if ($type === 'add_tag' || $type === 'remove_tag') {
                    $tags = json_decode((clone $leads)->lockForUpdate()->value('labels') ?? '[]',true);
                    $tags = array_values(array_filter($tags,fn ($v) => mb_strtolower($v)!==mb_strtolower($tag)));
                    if ($type === 'add_tag') $tags[] = $tag;
                    if (count($tags)>30) {
                        $save('stopped','Lead tag limit reached');
                        return;
                    }
                    $leads->update(['labels'=>json_encode($tags,JSON_THROW_ON_ERROR),'updated_at'=>$now]);
                    if ($type === 'add_tag' && mb_strtolower($tag)==='customer') {
                        DB::table('conversation_crm')->insertOrIgnore(['subscriber_id'=>$lead->id,'workspace_id'=>$workspace,
                            'stage'=>'customer','created_at'=>$now,'updated_at'=>$now]);
                        DB::table('conversation_crm')->where('subscriber_id',$lead->id)->where('workspace_id',$workspace)
                            ->where('stage','!=','lost')->update(['stage'=>'customer','updated_at'=>$now]);
                    }
                }
                if ($type === 'send') {
                    if (!self::eligible($flow,$lead)) {
                        $save('stopped','Not eligible for follow-up');
                        return;
                    }
                    $campaign = Campaign::where('workspace_id',$workspace)->where('status_id','!=',CampaignStatus::STATUS_CANCELLED)
                        ->whereNotNull('email_service_id')->find($step['campaign_id']);
                    if (!$campaign || !$campaign->subject || !$campaign->content || !$campaign->from_email ||
                        !app(CampaignApprovalGate::class)->isApproved($campaign)) {
                        $save('stopped','Campaign unavailable or unapproved');
                        return;
                    }
                    $message = Message::create(['workspace_id'=>$workspace,'subscriber_id'=>$lead->id,'source_type'=>Campaign::class,
                        'source_id'=>$campaign->id,'recipient_email'=>$lead->email,'subject'=>$campaign->subject,
                        'from_name'=>$campaign->from_name ?: $campaign->from_email,'from_email'=>$campaign->from_email,'queued_at'=>$now]);
                    DB::table('automation_messages')->insert(['run_id'=>$id,'message_id'=>$message->id]);
                    DB::table('outreach_deferred_messages')->insert(['message_id'=>$message->id,'reason'=>'resumed',
                        'retry_at'=>$now,'created_at'=>$now,'updated_at'=>$now]);
                    $save('queued','Queued for delivery',$now,$message->id);
                    return;
                }
            }
            $save('complete','Completed');
        },3);
    }
}
