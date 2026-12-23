<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Audience\RecipientPicker;
use App\Mail\DeliveryPolicy;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Sendportal\Base\Facades\Sendportal;
use Sendportal\Base\Models\Campaign;

final class CampaignReadinessController
{
    public function __invoke(Request $request, int $id): JsonResponse
    {
        $workspace = (int) Sendportal::currentWorkspaceId();
        $campaign = Campaign::where('workspace_id', $workspace)->findOrFail($id);
        $data = $request->validate([
            'all_matches'=>'nullable|boolean', 'match_query'=>'nullable|string|max:255',
            'except_ids'=>'array', 'except_ids.*'=>'integer|min:1', 'lead_ids'=>'array', 'lead_ids.*'=>'integer|min:1',
            'tags'=>'array', 'tags.*'=>'integer|min:1', 'filter_tags'=>'array', 'filter_tags.*'=>'string|max:100',
            'tag_mode'=>'nullable|in:any,all',
        ]);
        $data['filter_lists'] = $data['tags'] ?? [];
        $selected = RecipientPicker::selected($workspace, $data, 'campaign');
        $eligible = (clone $selected)->distinct()->count('sendportal_subscribers.id');
        $previous = DB::table('sendportal_messages')->where('workspace_id',$workspace)
            ->where('source_type',Campaign::class)->where('source_id',$id)->whereNotNull('sent_at')
            ->whereIn('subscriber_id',(clone $selected)->select('sendportal_subscribers.id'))
            ->distinct()->count('subscriber_id');
        $selectedIds = array_map('intval', $data['lead_ids'] ?? []);
        $duplicates = count($selectedIds) - count(array_unique($selectedIds));
        $excluded = count(array_unique(array_map('intval', $data['except_ids'] ?? [])));
        $raw = RecipientPicker::campaignPopulation($workspace,$data);
        $counts = $raw->selectRaw("count(*) as total, count(*) filter (where unsubscribed_at is not null) as optouts,
            count(*) filter (where email !~* '^[^[:space:]@]+@[^[:space:]@]+\\.[^[:space:]@]+$') as invalid")->first();
        $sender = DB::table('outreach_campaign_senders as b')->join('outreach_senders as s','s.id','b.sender_id')
            ->where('b.workspace_id',$workspace)->where('s.workspace_id',$workspace)->where('b.campaign_id',$campaign->id)->first(['s.*']);
        $address = strtolower(trim((string) ($sender->email ?? $campaign->from_email)));
        $mailbox = DB::table('mailbox_connections')->where('workspace_id',$workspace)
            ->where('email_service_id',$campaign->email_service_id)->where('address',$address)->first();
        $now = CarbonImmutable::now('UTC');
        $mode = (string) DB::table('workspaces')->where('id',$workspace)->value('delivery_mode');
        $policy = DeliveryPolicy::current();
        $sender ??= DB::table('outreach_senders')->where('workspace_id',$workspace)
            ->whereRaw('lower(email) = ?', [$address])->first();
        $html = (string) ($campaign->merged_content ?: $campaign->content);
        $content = self::contentChecks((string) $campaign->subject, $html);
        $dailyUsed = DB::table('sendportal_messages')->where('workspace_id',$workspace)
            ->whereRaw('lower(from_email) = ?',[$address])->where('sent_at','>=',$now->startOfDay())->count();
        $limits = $mailbox ? app(\App\Mail\MailboxSafety::class)->limits($mailbox,$now) : null;
        $daily = $limits ? min($limits['daily'],max(0,(int) config('outreach.daily_limit'))) : null;
        $rate = $limits ? min($limits['minute'],max(0,(int) config('outreach.minute_limit'))) : null;
        $used = (int) DB::table('outreach_daily_usage')->where('usage_date',$now->toDateString())->value('sent_count');
        $remaining = $limits ? max(0,min($limits['daily']-$dailyUsed,(int)config('outreach.daily_limit')-$used)) : null;
        $minutes = $rate && $daily ? (int)ceil($eligible / $rate) : null;
        $days = $minutes !== null && $eligible ? 1 + (int)ceil(max(0,$eligible-$remaining)/$daily) : null;
        return response()->json([
            'audience'=>['selected'=>$counts->total,'previously_sent'=>$previous,'duplicates_excluded'=>$duplicates,
                'manually_excluded'=>$excluded,'invalid'=>$counts->invalid,'opt_outs'=>$counts->optouts,'eligible'=>$eligible],
            'mailbox'=>['state'=>!$mailbox ? 'missing' : ($mailbox->pause_reason ? 'paused' : ($mailbox->credential_expires_at && $now->greaterThanOrEqualTo(CarbonImmutable::parse($mailbox->credential_expires_at)) ? 'expired' : 'configured_unverified')),
                'daily_limit'=>$daily,'daily_used'=>$mailbox ? $dailyUsed : null,'remaining_today'=>$remaining,
                'minute_limit'=>$rate,'estimated_minutes'=>$minutes,'estimated_days'=>$days],
            'delivery'=>['mode'=>$mode,'allowed_by_server_policy'=>$mode !== 'disabled' && $policy->permitsMode($workspace,$mode)],
            'domain'=>['spf'=>$sender->spf_status ?? 'unchecked','dkim'=>$sender->dkim_status ?? 'unchecked','dmarc'=>$sender->dmarc_status ?? 'unchecked','checked_at'=>$sender->dns_checked_at ?? null],
            'content'=>$content,
            'note'=>($previous ? "Warning: {$previous} selected leads already received this campaign. " : '').
                (\App\Mail\SendControl::paused($workspace) ? 'Workspace sending is paused. ' : '').'Read-only estimate from saved settings and the current selection. Sending rechecks eligibility and limits. Mailbox connection and delivery are not tested here.',
        ])->header('Cache-Control','private, no-store');
    }

    public static function contentChecks(string $subject, string $html): array
    {
        $links = [];
        if (preg_match_all('/\\bhref\\s*=\\s*["\']([^"\']+)["\']/i', $html, $matches)) $links = $matches[1];
        $unsafe = 0;
        foreach ($links as $link) {
            $scheme = strtolower((string) parse_url(html_entity_decode($link), PHP_URL_SCHEME));
            if ($scheme && !in_array($scheme,['https','http','mailto'],true)) $unsafe++;
            elseif (in_array($scheme,['http','https'],true) && !filter_var(html_entity_decode($link),FILTER_VALIDATE_URL)) $unsafe++;
        }
        $warnings = [];
        if ($unsafe) $warnings[] = 'unsafe link';
        if (preg_match('/[!?]{3,}/',$subject)) $warnings[] = 'repeated punctuation';
        if (mb_strlen($subject)>80) $warnings[] = 'long subject';
        if (preg_match('/[A-Z]{8,}/',$subject)) $warnings[] = 'all-caps wording';
        if (preg_match('/<img\b/i',$html) && mb_strlen(trim(strip_tags($html)))<40) $warnings[] = 'little text alongside images';
        return ['subject_present'=>trim($subject)!=='','body_present'=>trim(strip_tags($html))!=='',
            'links_checked'=>count($links),'unsafe_links'=>$unsafe,
            'broken_links'=>'Not checked (no external request)',
            'spam_risk'=>$warnings ? implode(', ',$warnings) : 'No local content warnings'];
    }
}
