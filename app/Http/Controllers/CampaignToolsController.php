<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Audience\NewsletterAudience;
use App\Services\CampaignWorkbench;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Sendportal\Base\Models\Campaign;
use Sendportal\Base\Models\CampaignStatus;

final class CampaignToolsController extends Controller
{
    private function campaign(Request $request, int $id): Campaign
    {
        return Campaign::where('workspace_id', $request->user()->currentWorkspaceId())->findOrFail($id);
    }

    private function audit(Request $request, string $action, int $campaign): void
    {
        DB::table('marketing_audit')->insert(['workspace_id' => $request->user()->currentWorkspaceId(),
            'user_id' => $request->user()->id, 'action' => $action, 'campaign_id' => $campaign, 'created_at' => now()]);
    }

    public function list(Request $request)
    {
        $page = $request->route()->defaults['page'];
        $filter = match ($page) {
            'calendar' => ['view' => 'calendar'],
            'folders' => [],
            default => ['tab' => $page],
        };
        return redirect()->route('sendportal.campaigns.index', $filter + $request->only('q', 'folder', 'month', 'day', 'page'));
    }

    public function calendar(Request $request)
    {
        $workspace = $request->user()->currentWorkspaceId();
        $folder = max(0, $request->integer('folder'));
        $query = CampaignWorkbench::listing($workspace, 'all', $folder);
        $search = trim((string) $request->string('q')->limit(255, ''));
        if ($search !== '') {
            $term = '%'.addcslashes($search, '\\%_').'%';
            $query->where(fn ($q) => $q->where('name', 'ilike', $term)->orWhere('subject', 'ilike', $term));
        }
        $day = null;
        $range = $request->validate(['month'=>'nullable|date_format:Y-m','day'=>'nullable|date_format:Y-m-d']);
        $month = \Carbon\CarbonImmutable::parse(($range['month'] ?? now('UTC')->format('Y-m')).'-01','UTC');
        $query->where('scheduled_at','>=',$month)->where('scheduled_at','<',$month->addMonth());
        $days = (clone $query)->selectRaw("to_char(scheduled_at, 'YYYY-MM-DD') as day, count(*) as total")
            ->groupByRaw('1')->pluck('total','day')->all();
        if (!empty($range['day'])) {
            $day = $range['day'];
            abort_unless(str_starts_with($day,$month->format('Y-m-')),422);
            $query->whereDate('scheduled_at',$day);
        }
        $campaigns = $query->with('status')->orderBy('scheduled_at')->orderByDesc('id')->paginate(100)->withQueryString();
        $folders = DB::table('campaign_folders')->where('workspace_id', $workspace)->orderBy('name')->pluck('name','id');
        return view('workbench.campaign-tools-list', compact('campaigns', 'folders', 'folder', 'search', 'month', 'days', 'day'));
    }

    public function createFolder(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:120']);
        DB::table('campaign_folders')->insert(['workspace_id' => $request->user()->currentWorkspaceId(),
            'name' => trim($data['name']), 'created_at' => now(), 'updated_at' => now()]);
        return back()->with('success', 'Folder created.');
    }

    public function assignFolder(Request $request, int $id)
    {
        $campaign = $this->campaign($request, $id);
        $data = $request->validate(['folder_id' => 'nullable|integer']);
        $folder = $data['folder_id'] ?? null;
        if ($folder) abort_unless(DB::table('campaign_folders')->where('workspace_id', $campaign->workspace_id)->where('id', $folder)->exists(), 422);
        $campaign->folder_id = $folder;
        $campaign->save();
        $this->audit($request, 'sendportal.campaigns.tools.folders.assign', $id);
        return back()->with('success', 'Campaign folder updated.');
    }

    public function archive(Request $request, int $id)
    {
        $campaign = DB::transaction(function () use ($request,$id) {
            $campaign = Campaign::where('workspace_id',$request->user()->currentWorkspaceId())->lockForUpdate()->findOrFail($id);
            abort_if(in_array((int) $campaign->status_id, [CampaignStatus::STATUS_QUEUED, CampaignStatus::STATUS_SENDING], true),
                422, 'Wait for sending to finish or cancel the scheduled campaign before archiving.');
            $campaign->archived_at = $campaign->archived_at ? null : now();
            $campaign->save();
            $this->audit($request, 'sendportal.campaigns.tools.archive', $id);
            return $campaign;
        });
        return back()->with('success', $campaign->archived_at ? 'Campaign archived.' : 'Campaign restored from archive.');
    }

    private const SNAPSHOT_FIELDS = ['name', 'subject', 'content', 'from_name', 'from_email',
        'email_service_id', 'send_to_all', 'picked_leads', 'is_open_tracking', 'is_click_tracking'];

    public function versions(Request $request, int $id)
    {
        $campaign = $this->campaign($request, $id);
        $versions = DB::table('campaign_snapshots')->where('workspace_id', $campaign->workspace_id)
            ->where('campaign_id', $id)->orderByDesc('id')->paginate(100);
        $designVersions = DB::table('campaign_design_versions')->where('workspace_id', $campaign->workspace_id)
            ->where('campaign_id', $id)->orderByDesc('version')->get(['id', 'version', 'created_at']);
        return view('workbench.campaign-versions', compact('campaign', 'versions', 'designVersions'));
    }

    public function snapshot(Request $request, int $id)
    {
        $campaign = $this->campaign($request, $id);
        abort_unless((int) $campaign->status_id === CampaignStatus::STATUS_DRAFT, 422);
        $payload = collect(self::SNAPSHOT_FIELDS)->mapWithKeys(fn ($field) => [$field => $campaign->{$field}])->all();
        $payload['tag_ids'] = $campaign->tags()->pluck('sendportal_tags.id')->all();
        DB::table('campaign_snapshots')->insert(['workspace_id' => $campaign->workspace_id, 'campaign_id' => $id,
            'user_id' => $request->user()->id, 'payload' => json_encode($payload), 'created_at' => now()]);
        $this->audit($request, 'sendportal.campaigns.tools.snapshot', $id);
        return back()->with('success', 'Draft version saved.');
    }

    public function restore(Request $request, int $id, int $version)
    {
        DB::transaction(function () use ($request, $id, $version) {
            $campaign = Campaign::where('workspace_id', $request->user()->currentWorkspaceId())->lockForUpdate()->findOrFail($id);
            abort_unless((int) $campaign->status_id === CampaignStatus::STATUS_DRAFT, 422, 'Only drafts can be restored.');
            $snapshot = DB::table('campaign_snapshots')->where('workspace_id', $campaign->workspace_id)
                ->where('campaign_id', $id)->where('id', $version)->first();
            abort_unless($snapshot, 404);
            $payload = json_decode($snapshot->payload, true, 512, JSON_THROW_ON_ERROR);
            foreach (self::SNAPSHOT_FIELDS as $field) {
                $value = $payload[$field] ?? null;
                $campaign->{$field} = $field === 'picked_leads' && is_array($value) ? json_encode($value) : $value;
            }
            $campaign->save();
            if (array_key_exists('tag_ids', $payload)) $campaign->tags()->sync($payload['tag_ids']);
            $this->audit($request, 'sendportal.campaigns.tools.restore', $id);
        });
        return redirect()->route('sendportal.campaigns.edit', $id)->with('success', 'Saved version restored to draft. Review it before scheduling.');
    }

    public function restoreDesign(Request $request, int $id, int $version)
    {
        DB::transaction(function () use ($request, $id, $version) {
            $campaign = Campaign::where('workspace_id', $request->user()->currentWorkspaceId())->lockForUpdate()->findOrFail($id);
            abort_unless((int) $campaign->status_id === CampaignStatus::STATUS_DRAFT, 422, 'Only drafts can be restored.');
            $old = DB::table('campaign_design_versions')->where('workspace_id', $campaign->workspace_id)
                ->where('campaign_id', $id)->where('id', $version)->first();
            abort_unless($old, 404);
            $next = (int) DB::table('campaign_design_versions')->where('workspace_id', $campaign->workspace_id)
                ->where('campaign_id', $id)->max('version') + 1;
            DB::table('campaign_design_versions')->insert(['workspace_id' => $campaign->workspace_id,
                'campaign_id' => $id, 'version' => $next, 'design_json' => $old->design_json,
                'rendered_html' => $old->rendered_html, 'content_sha256' => $old->content_sha256,
                'created_by' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()]);
            $campaign->content = $old->rendered_html;
            $campaign->template_id = null;
            $campaign->save();
            $this->audit($request, 'sendportal.campaigns.tools.restore-design', $id);
        });
        return redirect()->route('editor.campaigns.edit', $id)->with('success', 'Design restored as a new draft version.');
    }

    public function resendForm(Request $request, int $id)
    {
        $campaign = $this->campaign($request, $id);
        abort_if((int) $campaign->status_id === CampaignStatus::STATUS_DRAFT, 422);
        $messages = DB::table('sendportal_messages')->where('workspace_id', $campaign->workspace_id)
            ->where('source_type', Campaign::class)->where('source_id', $id)->whereNotNull('sent_at')
            ->select('subscriber_id', 'recipient_email')->orderBy('recipient_email')->paginate(100);
        return view('workbench.campaign-resend', compact('campaign', 'messages'));
    }

    public function resend(Request $request, int $id)
    {
        $campaign = $this->campaign($request, $id);
        abort_if((int) $campaign->status_id === CampaignStatus::STATUS_DRAFT, 422);
        $data = $request->validate(['lead_ids' => 'required|array|min:1|max:1000', 'lead_ids.*' => 'required|integer|min:1']);
        $selected = array_values(array_unique(array_map('intval', $data['lead_ids'])));
        $sent = DB::table('sendportal_messages')->where('workspace_id', $campaign->workspace_id)
            ->where('source_type', Campaign::class)->where('source_id', $id)->whereNotNull('sent_at')
            ->whereIn('subscriber_id', $selected)->distinct()->pluck('subscriber_id')->map(fn ($id) => (int) $id)->all();
        $eligible = NewsletterAudience::eligible((int) $campaign->workspace_id)
            ->whereIn('sendportal_subscribers.id', $sent)->pluck('sendportal_subscribers.id')->map(fn ($id) => (int) $id)->all();
        abort_if(count($eligible) !== count($selected), 422, 'Every selected lead must have a sent email and remain eligible.');
        $draft = $campaign->replicate();
        $draft->name = Str::limit($campaign->name.' — resend', 190, '');
        $draft->status_id = CampaignStatus::STATUS_DRAFT;
        $draft->scheduled_at = null;
        $draft->archived_at = null;
        $draft->send_to_all = false;
        $draft->picked_leads = json_encode($eligible);
        $draft->save();
        $this->audit($request, 'sendportal.campaigns.tools.resend.store', $id);
        return redirect()->route('sendportal.campaigns.edit', $draft->id)->with('success', 'Targeted resend draft created. Review the audience and content before scheduling.');
    }

    public function export(Request $request, int $id)
    {
        $campaign = $this->campaign($request, $id);
        $columns = ['id', 'subscriber_id', 'recipient_email', 'subject', 'from_email', 'sent_at', 'delivered_at',
            'opened_at', 'clicked_at', 'bounced_at', 'complained_at', 'unsubscribed_at',
            'reply_count', 'conversion_count', 'failure_reason', 'retryable'];
        $query = DB::table('sendportal_messages as m')->leftJoin('marketing_incidents as i', function ($join) {
                $join->on('i.message_id', '=', 'm.id')->on('i.workspace_id', '=', 'm.workspace_id');
            })->where('m.workspace_id', $campaign->workspace_id)
            ->where('m.source_type', Campaign::class)->where('m.source_id', $id)
            ->select(array_map(fn ($field) => 'm.'.$field, array_slice($columns, 0, 12)))
            ->selectRaw("(select count(*) from outreach_events e where e.workspace_id=m.workspace_id and e.message_id=m.id and e.event_type='reply') as reply_count,
                (select count(*) from outreach_events e where e.workspace_id=m.workspace_id and e.message_id=m.id and e.event_type='conversion') as conversion_count,
                i.reason as failure_reason, i.retryable")
            ->orderBy('m.id');
        $this->audit($request, 'sendportal.campaigns.tools.export', $id);
        return response()->streamDownload(function () use ($query, $columns, $campaign) {
            $stream = fopen('php://output', 'w');
            // Campaign names, subjects and addresses may be opened in a spreadsheet.
            $write = static function (array $cells) use ($stream): void {
                $safe = array_map(static fn ($value) => is_string($value) && preg_match('/^\s*[=+\-@]/u', $value)
                    ? "'".$value : $value, $cells);
                fputcsv($stream, $safe, ',', '"', '');
            };
            fputcsv($stream, ['campaign_id', 'campaign_name', 'campaign_subject', 'campaign_status', ...$columns]);
            $found = false;
            foreach ($query->cursor() as $row) {
                $found = true;
                $write([$campaign->id, $campaign->name, $campaign->subject, $campaign->status_id,
                    ...array_map(fn ($field) => $row->{$field}, $columns)]);
            }
            if (! $found) $write([$campaign->id, $campaign->name, $campaign->subject, $campaign->status_id]);
            fclose($stream);
        }, 'campaign-'.$id.'-emails.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function notes(Request $request, int $id)
    {
        $campaign = $this->campaign($request, $id);
        $notes = DB::table('campaign_team_notes as n')->leftJoin('users as u', 'u.id', '=', 'n.user_id')
            ->where('n.workspace_id', $campaign->workspace_id)->where('n.campaign_id', $id)
            ->orderByDesc('n.id')->select('n.*', 'u.name as author')->paginate(100);
        return view('workbench.campaign-notes', compact('campaign', 'notes'));
    }

    public function addNote(Request $request, int $id)
    {
        $campaign = $this->campaign($request, $id);
        $data = $request->validate(['body' => 'required|string|max:5000']);
        DB::table('campaign_team_notes')->insert(['workspace_id' => $campaign->workspace_id, 'campaign_id' => $id,
            'user_id' => $request->user()->id, 'body' => $data['body'], 'created_at' => now(), 'updated_at' => now()]);
        $this->audit($request, 'sendportal.campaigns.tools.notes.store', $id);
        return back()->with('success', 'Note added.');
    }

    public function saveTemplate(Request $request, int $id)
    {
        $campaign = $this->campaign($request, $id);
        $content = $campaign->content ?: ($campaign->template_id
            ? DB::table('sendportal_templates')->where('workspace_id', $campaign->workspace_id)
                ->where('id', $campaign->template_id)->value('content') : null);
        abort_if(trim((string) $content) === '', 422, 'Campaign has no content to save.');
        DB::table('sendportal_templates')->insert(['workspace_id' => $campaign->workspace_id,
            'name' => Str::limit($campaign->name.' template', 190, ''), 'content' => $content,
            'created_at' => now(), 'updated_at' => now()]);
        $this->audit($request, 'sendportal.campaigns.tools.template', $id);
        return redirect()->route('sendportal.templates.index')->with('success', 'Template saved.');
    }

    public function testing(Request $request, int $id)
    {
        $campaign = $this->campaign($request, $id);
        $content = $this->content($campaign);
        $search = trim($request->validate(['search'=>'nullable|string|max:191'])['search'] ?? '');
        $leads = NewsletterAudience::eligible((int) $campaign->workspace_id)
            ->when($search !== '', function ($query) use ($search) {
                $term = '%'.addcslashes($search, '%_').'%';
                $query->where(fn ($q) => $q->where('email','ilike',$term)->orWhere('first_name','ilike',$term)->orWhere('last_name','ilike',$term));
            })->orderBy('sendportal_subscribers.id')
            ->simplePaginate(100,['sendportal_subscribers.id', 'sendportal_subscribers.email', 'sendportal_subscribers.first_name', 'sendportal_subscribers.last_name'])->withQueryString();
        $checks = CampaignReadinessController::contentChecks((string) $campaign->subject, $content);
        return view('workbench.campaign-testing', compact('campaign', 'leads', 'checks', 'search'));
    }

    public function preview(Request $request, int $id)
    {
        $campaign = $this->campaign($request, $id);
        $lead = NewsletterAudience::eligible((int) $campaign->workspace_id)->whereKey($request->integer('lead'))
            ->firstOrFail();
        $replace = ['{{first_name}}' => e((string) $lead->first_name), '{{last_name}}' => e((string) $lead->last_name),
            '{{email}}' => e((string) $lead->email), '{{ first_name }}' => e((string) $lead->first_name),
            '{{ last_name }}' => e((string) $lead->last_name), '{{ email }}' => e((string) $lead->email)];
        $html = strtr($this->content($campaign), $replace);
        $subject = html_entity_decode(strtr((string)$campaign->subject, $replace), ENT_QUOTES, 'UTF-8');
        return response()->view('workbench.campaign-personalized-preview', compact('campaign', 'lead', 'html', 'subject'))
            ->header('Cache-Control', 'private, no-store');
    }

    private function content(Campaign $campaign): string
    {
        return (string) ($campaign->content ?: ($campaign->template_id
            ? DB::table('sendportal_templates')->where('workspace_id', $campaign->workspace_id)
                ->where('id', $campaign->template_id)->value('content') : null));
    }

    public function report(Request $request, int $id)
    {
        $campaign = $this->campaign($request, $id);
        $page = $request->route()->defaults['page'];
        if ($page === 'activity') {
            $rows = DB::table('marketing_audit')->where('workspace_id', $campaign->workspace_id)
                ->where('campaign_id', $id)->orderByDesc('id')->paginate(100);
        } else {
            $messages = DB::table('sendportal_messages as m')->where('m.workspace_id', $campaign->workspace_id)
                ->where('m.source_type', Campaign::class)->where('m.source_id', $id);
            if ($page === 'replies' || $page === 'conversions') {
                $rows = $messages->join('outreach_events as e', function ($join) {
                    $join->on('e.message_id', '=', 'm.id')->on('e.workspace_id', '=', 'm.workspace_id');
                })->where('e.event_type', $page === 'replies' ? 'reply' : 'conversion')
                    ->select('m.id as message_id', 'm.recipient_email', 'e.event_type', 'e.occurred_at as event_at')
                    ->orderByDesc('e.occurred_at')->paginate(100);
            } elseif ($page === 'failed') {
                $rows = $messages->leftJoin('marketing_incidents as i', function ($join) {
                    $join->on('i.message_id', '=', 'm.id')->on('i.workspace_id', '=', 'm.workspace_id');
                })->where(function ($q) { $q->whereNotNull('m.bounced_at')->orWhereNotNull('m.complained_at')->orWhereNotNull('i.message_id'); })
                    ->select('m.id as message_id', 'm.recipient_email', 'm.bounced_at', 'm.complained_at', 'i.reason', 'i.retryable')
                    ->orderByDesc('m.id')->paginate(100);
            } else {
                $rows = $messages->whereNotNull('m.sent_at')
                    ->select('m.id as message_id', 'm.recipient_email', 'm.sent_at', 'm.delivered_at', 'm.opened_at', 'm.clicked_at')
                    ->orderByDesc('m.sent_at')->paginate(100);
            }
        }
        return view('workbench.campaign-report-extra', compact('campaign', 'page', 'rows'));
    }
}
