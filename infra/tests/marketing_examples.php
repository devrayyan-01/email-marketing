<?php

declare(strict_types=1);

// Representative history for the isolated browser QA installation. No send jobs are created.
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Sendportal\Base\Models\Campaign;

require __DIR__.'/../../vendor/autoload.php';
(require __DIR__.'/../../bootstrap/app.php')->make(Kernel::class)->bootstrap();

if (getenv('QA_SIMULATION') !== '1' || config('app.url') !== 'https://localhost:19443') {
    fwrite(STDERR, "This fixture runs only in the isolated QA installation.\n");
    exit(2);
}
set_exception_handler(static function (Throwable $e): void {
    fwrite(STDERR, $e->getMessage().PHP_EOL);
    exit(1);
});

$owner = User::where('email', 'owner@example.test')->sole();
$now = now('UTC');

foreach (['Business', 'Agency'] as $workspaceName) {
    $workspace = Workspace::where('owner_id', $owner->id)->where('name', $workspaceName)->sole();
    $wid = (int) $workspace->id;
    $service = DB::table('sendportal_email_services')->where('workspace_id', $wid)->where('name', 'Local preview')->sole();
    if ((int) $service->type_id !== 6) throw new RuntimeException('Expected local SMTP preview.');
    $leads = DB::table('sendportal_subscribers')->where('workspace_id', $wid)
        ->whereNull('unsubscribed_at')->where('email', 'like', '%@example.test')
        ->orderBy('id')->limit(2)->get(['id', 'email']);
    if ($leads->count() !== 2) throw new RuntimeException('Expected two synthetic leads in '.$workspaceName);

    DB::transaction(function () use ($workspaceName, $wid, $service, $leads, $now): void {
        $prefix = 'QA example';
        $from = strtolower($workspaceName).'-preview@example.test';
        $sender = DB::table('outreach_senders')->where('workspace_id', $wid)->where('email', $from)->first();
        if (!$sender) DB::table('outreach_senders')->insert([
            'workspace_id'=>$wid, 'name'=>$workspaceName.' preview', 'email'=>$from,
            'reply_to'=>$from, 'domain'=>'example.test', 'dns_status'=>'unverified',
            'spf_status'=>'unchecked', 'dkim_status'=>'unchecked', 'dmarc_status'=>'unchecked',
            'created_at'=>$now, 'updated_at'=>$now,
        ]);

        $tag = DB::table('sendportal_tags')->where('workspace_id', $wid)
            ->where('name', $prefix.' - Prospects')->first(['id']);
        if (!$tag) {
            $tagId = DB::table('sendportal_tags')->insertGetId([
                'workspace_id'=>$wid, 'name'=>$prefix.' - Prospects', 'created_at'=>$now, 'updated_at'=>$now,
            ]);
            $tag = (object) ['id'=>$tagId];
        }
        // The pivot has no unique constraint on (tag_id, subscriber_id).
        foreach ($leads as $lead) {
            $pair = ['tag_id'=>$tag->id, 'subscriber_id'=>$lead->id];
            $rows = DB::table('sendportal_tag_subscriber')->where($pair)->orderBy('id')->pluck('id');
            if ($rows->isEmpty()) {
                DB::table('sendportal_tag_subscriber')->insert($pair + ['created_at'=>$now, 'updated_at'=>$now]);
            } elseif ($rows->count() > 1) {
                DB::table('sendportal_tag_subscriber')->where($pair)->whereIn('id', $rows->skip(1))->delete();
            }
        }

        $segmentName = $prefix.' - Interested leads';
        $segment = DB::table('audience_segments')->where('workspace_id', $wid)->where('name', $segmentName)->first();
        if (!$segment) {
            $target = DB::table('sendportal_tags')->insertGetId([
                'workspace_id'=>$wid, 'name'=>'Segment: '.$segmentName, 'created_at'=>$now, 'updated_at'=>$now,
            ]);
            $segmentId = DB::table('audience_segments')->insertGetId([
                'workspace_id'=>$wid, 'name'=>$segmentName, 'source_tag_id'=>$tag->id,
                'target_tag_id'=>$target, 'email_domain'=>null, 'refreshed_at'=>$now,
                'created_at'=>$now, 'updated_at'=>$now,
            ]);
            $segment = DB::table('audience_segments')->find($segmentId);
        } elseif ((int)$segment->source_tag_id !== (int)$tag->id) {
            DB::table('audience_segments')->where('id',$segment->id)->update(['source_tag_id'=>$tag->id]);
        }
        $memberCount = app(\App\Services\Audience\SegmentMembership::class)->refresh($segment->id, $wid);
        if ($memberCount !== 2) throw new RuntimeException('Unexpected QA segment membership.');

        if ($workspaceName === 'Business' && !DB::table('sendportal_templates')->where('workspace_id',$wid)->where('name',$prefix.' - Product update')->exists()) {
            DB::table('sendportal_templates')->insert([
                'workspace_id'=>$wid, 'name'=>$prefix.' - Product update',
                'content'=>'<h1>A useful update</h1><p>Hello {{first_name}}, here is what is new this month.</p><p><a href="{{unsubscribe_url}}">Unsubscribe</a></p>',
                'created_at'=>$now, 'updated_at'=>$now,
            ]);
        }

        $statuses = DB::table('workflow_statuses')->where('workspace_id',$wid)->where('normalized','qualified');
        if (!(clone $statuses)->where('scope','contact')->exists()) {
            (clone $statuses)->where('scope','lead')->update(['scope'=>'contact']);
        }
        $leadStatus = DB::table('workflow_statuses')->where('workspace_id',$wid)->where('scope','contact')->where('normalized','qualified')->first();
        if (!$leadStatus) $leadStatus = (object) ['id'=>DB::table('workflow_statuses')->insertGetId([
            'workspace_id'=>$wid, 'scope'=>'contact', 'name'=>'Qualified', 'normalized'=>'qualified',
        ])];
        DB::table('sendportal_subscribers')->where('id',$leads[0]->id)->whereNull('workflow_status_id')
            ->update(['workflow_status_id'=>$leadStatus->id]);

        $campaignStatus = DB::table('workflow_statuses')->where('workspace_id',$wid)->where('scope','campaign')->where('normalized','review')->first();
        if (!$campaignStatus) $campaignStatus = (object) ['id'=>DB::table('workflow_statuses')->insertGetId([
            'workspace_id'=>$wid, 'scope'=>'campaign', 'name'=>'Review', 'normalized'=>'review',
        ])];

        $sequenceName = $prefix.' - New lead follow-up';
        $sequence = DB::table('outreach_sequences')->where('workspace_id',$wid)->where('name',$sequenceName)->first();
        if (!$sequence) $sequence = (object) ['id'=>DB::table('outreach_sequences')->insertGetId([
            'workspace_id'=>$wid, 'name'=>$sequenceName, 'active'=>false,
            'audience_source_type'=>'tag_id', 'audience_source_id'=>$tag->id,
            'created_at'=>$now, 'updated_at'=>$now,
        ])];
        if (DB::table('outreach_sequences')->where('id',$sequence->id)->value('audience_source_id') != $tag->id) {
            DB::table('outreach_sequences')->where('id',$sequence->id)->update(['audience_source_id'=>$tag->id]);
        }
        if (DB::table('outreach_sequences')->where('id',$sequence->id)->value('active')) {
            throw new RuntimeException('QA example sequence must remain paused.');
        }

        $messages = [
            [1, 0, 'Welcome and next steps', '<p>Hello {{first_name}}, thanks for your interest. Here is a quick introduction.</p>'],
            [2, 48, 'A practical idea for your team', '<p>Here is a short example your team can try this week.</p>'],
            [3, 72, 'Would you like to talk?', '<p>Reply to this email if you would like a personal walkthrough.</p>'],
        ];
        $stepIds = [];
        foreach ($messages as [$position, $delay, $subject, $body]) {
            $name = $prefix.' - Follow-up '.$position.' ('.$workspaceName.')';
            $campaign = DB::table('sendportal_campaigns')->where('workspace_id',$wid)->where('name',$name)->first();
            if (!$campaign) $campaign = (object) ['id'=>DB::table('sendportal_campaigns')->insertGetId([
                'workspace_id'=>$wid, 'name'=>$name, 'subject'=>$subject,
                'content'=>$body.'<p><a href="{{unsubscribe_url}}">Unsubscribe</a></p>',
                'from_name'=>$workspaceName.' preview', 'from_email'=>$from,
                'email_service_id'=>$service->id, 'status_id'=>1, 'save_as_draft'=>true,
                'send_to_all'=>false, 'is_open_tracking'=>false, 'is_click_tracking'=>false,
                'workflow_status_id'=>$position===1 ? $campaignStatus->id : null,
                'created_at'=>$now, 'updated_at'=>$now,
            ])];
            $step = DB::table('outreach_sequence_steps')->where('sequence_id',$sequence->id)->where('position',$position)->first();
            if (!$step) $step = (object) ['id'=>DB::table('outreach_sequence_steps')->insertGetId([
                'sequence_id'=>$sequence->id, 'campaign_id'=>$campaign->id,
                'position'=>$position, 'delay_hours'=>$delay,
                'routing'=>'standard', 'created_at'=>$now, 'updated_at'=>$now,
            ])];
            $stepIds[$position] = [$step->id, $campaign->id, $subject];
        }

        foreach ($leads as $index=>$lead) {
            $enrollment = DB::table('outreach_enrollments')->where('sequence_id',$sequence->id)
                ->where('subscriber_id',$lead->id)->first();
            if (!$enrollment) $enrollment = (object) ['id'=>DB::table('outreach_enrollments')->insertGetId([
                'workspace_id'=>$wid, 'sequence_id'=>$sequence->id, 'subscriber_id'=>$lead->id,
                'status'=>$index===0 ? 'replied' : 'completed',
                'started_at'=>$now->copy()->subDays(7),
                'created_at'=>$now->copy()->subDays(7), 'updated_at'=>$now->copy()->subDays(5),
            ])];
            [$stepId, $campaignId, $subject] = $stepIds[1];
            $map = DB::table('outreach_sequence_messages')->where('enrollment_id',$enrollment->id)
                ->where('step_id',$stepId)->first();
            if (!$map) {
                $sent = $now->copy()->subDays(6+$index);
                $messageId = DB::table('sendportal_messages')->insertGetId([
                    'hash'=>(string)Str::uuid(), 'workspace_id'=>$wid, 'subscriber_id'=>$lead->id,
                    'source_type'=>Campaign::class, 'source_id'=>$campaignId,
                    'recipient_email'=>$lead->email, 'subject'=>$subject,
                    'from_name'=>$workspaceName.' preview', 'from_email'=>$from,
                    'sent_at'=>$sent, 'delivered_at'=>$sent->copy()->addMinutes(2),
                    'opened_at'=>$sent->copy()->addHours(2),
                    'clicked_at'=>$index===1 ? $sent->copy()->addHours(3) : null,
                    'created_at'=>$sent, 'updated_at'=>$sent,
                ]);
                DB::table('outreach_sequence_messages')->insert([
                    'enrollment_id'=>$enrollment->id, 'step_id'=>$stepId,
                    'message_id'=>$messageId, 'variant'=>'A',
                ]);
            } else $messageId = $map->message_id;

            if ($index===0) {
                DB::table('outreach_events')->insertOrIgnore([
                    'provider'=>'qa-examples', 'external_event_id'=>'reply-'.$wid.'-'.$messageId,
                    'workspace_id'=>$wid, 'message_id'=>$messageId, 'event_type'=>'reply',
                    'occurred_at'=>$now->copy()->subDays(5), 'created_at'=>$now->copy()->subDays(5),
                    'reply_from'=>$lead->email, 'reply_subject'=>'Re: '.$subject,
                    'reply_text'=>'Thanks, I would like to know more about the next step.',
                ]);
                DB::table('outreach_replies')->updateOrInsert(
                    ['workspace_id'=>$wid, 'email'=>$lead->email],
                    ['last_replied_at'=>$now->copy()->subDays(5)]
                );
            }
        }

        // A recent completed campaign exercises every report tab without dispatching mail.
        $reportName = $prefix.' - Product update report ('.$workspaceName.')';
        $report = DB::table('sendportal_campaigns')->where('workspace_id',$wid)->where('name',$reportName)->first();
        $reportDate = $now->copy()->subDays(6);
        if (!$report) $report = (object) ['id'=>DB::table('sendportal_campaigns')->insertGetId([
            'workspace_id'=>$wid, 'name'=>$reportName, 'subject'=>'Your product update',
            'content'=>'<p>New for your team</p><p><a href="https://example.test/guide">Read the guide</a></p><p><a href="https://example.test/webinar">See the webinar</a></p><p><a href="{{unsubscribe_url}}">Unsubscribe</a></p>',
            'from_name'=>$workspaceName.' preview', 'from_email'=>$from,
            'email_service_id'=>$service->id, 'status_id'=>4,
            'sent_count'=>6, 'open_count'=>3, 'click_count'=>2,
            'save_as_draft'=>false, 'send_to_all'=>false,
            'is_open_tracking'=>false, 'is_click_tracking'=>false,
            'created_at'=>$reportDate->copy()->subDays(2), 'updated_at'=>$reportDate,
        ])];
        $outcomes = ['clicked','clicked','opened','delivered','bounced','unsubscribed'];
        foreach ($outcomes as $i=>$outcome) {
            $email = sprintf('qa-report-%s-%02d@example.test', strtolower($workspaceName), $i+1);
            $lead = DB::table('sendportal_subscribers')->where('workspace_id',$wid)->where('email',$email)->first();
            if (!$lead) $lead = (object) ['id'=>DB::table('sendportal_subscribers')->insertGetId([
                'workspace_id'=>$wid, 'hash'=>(string)Str::uuid(), 'email'=>$email,
                'first_name'=>'Report', 'last_name'=>sprintf('Lead %02d',$i+1),
                'meta'=>json_encode(['country_code'=>$i%2 ? 'GB' : 'US','source'=>'qa-report'], JSON_THROW_ON_ERROR),
                'unsubscribed_at'=>$outcome==='unsubscribed' ? $reportDate->copy()->addDays(1) : null,
                'created_at'=>$reportDate->copy()->subDays(2), 'updated_at'=>$reportDate,
            ])];
            if (!DB::table('sendportal_messages')->where('workspace_id',$wid)
                ->where('source_type',Campaign::class)->where('source_id',$report->id)
                ->where('recipient_email',$email)->exists()) {
                $sent = $reportDate->copy()->addMinutes($i*15);
                DB::table('sendportal_messages')->insert([
                    'hash'=>(string)Str::uuid(), 'workspace_id'=>$wid, 'subscriber_id'=>$lead->id,
                    'source_type'=>Campaign::class, 'source_id'=>$report->id,
                    'recipient_email'=>$email, 'subject'=>'Your product update',
                    'from_name'=>$workspaceName.' preview', 'from_email'=>$from,
                    'sent_at'=>$sent,
                    'delivered_at'=>$outcome==='bounced' ? null : $sent->copy()->addMinutes(2),
                    'opened_at'=>in_array($outcome,['clicked','opened'],true) ? $sent->copy()->addHours(1) : null,
                    'clicked_at'=>$outcome==='clicked' ? $sent->copy()->addHours(2) : null,
                    'bounced_at'=>$outcome==='bounced' ? $sent->copy()->addMinutes(3) : null,
                    'unsubscribed_at'=>$outcome==='unsubscribed' ? $sent->copy()->addDays(1) : null,
                    'created_at'=>$sent, 'updated_at'=>$sent,
                ]);
            }
        }
        foreach ([['guide',1],['webinar',1]] as [$slug,$count]) {
            $url = 'https://example.test/'.$slug;
            if (!DB::table('sendportal_message_urls')->where('source_type',Campaign::class)
                ->where('source_id',$report->id)->where('url',$url)->exists()) {
                DB::table('sendportal_message_urls')->insert([
                    'source_type'=>Campaign::class, 'source_id'=>$report->id,
                    'hash'=>(string)Str::uuid(), 'url'=>$url, 'click_count'=>$count,
                    'created_at'=>$reportDate, 'updated_at'=>$reportDate,
                ]);
            }
        }
        echo $workspaceName.' report '.$report->id." with 6 historical messages\n";
        echo $workspaceName.' sequence '.$sequence->id.' with '.count($stepIds).' steps and '.count($leads)." historical recipients\n";
    });
}
echo "QA examples ready. No campaign or sequence was activated.\n";
