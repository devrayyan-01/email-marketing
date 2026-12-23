<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

final class ConversationController extends Controller
{
    private function workspace(Request $request): int
    {
        $workspace = (int) $request->user()->currentWorkspaceId();
        abort_unless($this->owner($request) || $this->role($request) === 'member', 403);
        return $workspace;
    }

    private function owner(Request $request): bool
    {
        return $request->user()->ownsCurrentWorkspace();
    }

    private function role(Request $request): ?string
    {
        return DB::table('workspace_users')->where('workspace_id', $request->user()->currentWorkspaceId())
            ->where('user_id', $request->user()->id)->value('role');
    }

    private function contact(Request $request, int $workspace, int $subscriber): object
    {
        $contact = DB::table('sendportal_subscribers')->where('workspace_id', $workspace)->where('id', $subscriber)->first();
        abort_unless($contact, 404);
        if (!AutomationController::allowed($request->user())) abort_unless(DB::table('conversation_crm')
            ->where('workspace_id', $workspace)->where('subscriber_id', $subscriber)
            ->where('assignee_id', $request->user()->id)->exists(), 404);
        return $contact;
    }

    public function index(Request $request)
    {
        $workspace = $this->workspace($request);
        $contacts = DB::table('sendportal_subscribers as s')
            ->leftJoin('conversation_crm as c', function ($join) {
                $join->on('c.subscriber_id', '=', 's.id')->on('c.workspace_id', '=', 's.workspace_id');
            })
            ->where('s.workspace_id', $workspace)
            ->when(!AutomationController::allowed($request->user()), fn ($query) => $query->where('c.assignee_id', $request->user()->id))
            ->where(function ($query) use ($workspace) {
                $query->whereNotNull('c.id')->orWhereExists(function ($sub) use ($workspace) {
                    $sub->selectRaw('1')->from('sendportal_messages as m')
                        ->whereColumn('m.subscriber_id', 's.id')->where('m.workspace_id', $workspace);
                });
            })
            ->select('s.id', 's.email', 's.first_name', 's.last_name', 'c.stage', 'c.score', 'c.manual_score', 'c.interest', 'c.assignee_id', 'c.remind_at', 'c.out_of_office')
            ->orderByDesc('s.id')->paginate(50);
        return response()->view('conversations.index', compact('contacts'))->header('Cache-Control', 'private, no-store');
    }

    public function show(Request $request, int $subscriber)
    {
        $workspace = $this->workspace($request);
        $contact = $this->contact($request, $workspace, $subscriber);
        $messages = DB::table('sendportal_messages')->where('workspace_id', $workspace)->where('subscriber_id', $subscriber)
            ->orderBy('created_at')->get(['id', 'hash', 'subject', 'recipient_email', 'sent_at', 'created_at']);
        $events = DB::table('outreach_events as e')->join('sendportal_messages as m', function ($join) {
            $join->on('m.id', '=', 'e.message_id')->on('m.workspace_id', '=', 'e.workspace_id');
        })->where('e.workspace_id', $workspace)->where('m.subscriber_id', $subscriber)
            ->where('e.event_type', 'reply')->orderBy('e.occurred_at')
            ->get(['e.id', 'e.message_id', 'e.reply_from', 'e.reply_subject', 'e.reply_text', 'e.occurred_at']);
        $queued = DB::table('conversation_outbox')->where('workspace_id',$workspace)
            ->whereIn('draft_id',DB::table('conversation_items')->where('workspace_id',$workspace)
                ->where('subscriber_id',$subscriber)->select('id'))->pluck('draft_id')->all();
        $items = DB::table('conversation_items')->where('workspace_id', $workspace)->where('subscriber_id', $subscriber)->orderBy('created_at')->get();
        return response()->view('conversations.show', compact('queued', 'contact', 'messages', 'events', 'items'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function details(Request $request, int $subscriber)
    {
        $workspace = $this->workspace($request);
        $contact = $this->contact($request, $workspace, $subscriber);
        $crm = DB::table('conversation_crm')->where('workspace_id', $workspace)->where('subscriber_id', $subscriber)->first();
        $members = DB::table('workspace_users as wu')->join('users as u', 'u.id', '=', 'wu.user_id')
            ->where('wu.workspace_id', $workspace)->get(['u.id', 'u.name']);
        return response()->view('conversations.details', compact('contact','crm','members'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function compose(Request $request, int $subscriber)
    {
        $workspace = $this->workspace($request);
        $contact = $this->contact($request, $workspace, $subscriber);
        $replyMessages = DB::table('sendportal_messages as m')->where('m.workspace_id', $workspace)
            ->where('m.subscriber_id', $subscriber)->where('m.recipient_email',$contact->email)->whereNotNull('m.sent_at')
            ->where('m.source_type', \Sendportal\Base\Models\Campaign::class)
            ->whereExists(fn ($query) => $query->selectRaw('1')->from('outreach_events as e')
                ->whereColumn('e.message_id', 'm.id')->whereColumn('e.workspace_id', 'm.workspace_id')
                ->where('e.event_type', 'reply'))
            ->orderByDesc('m.sent_at')->get(['m.id', 'm.subject', 'm.sent_at']);
        $savedReplies = DB::table('conversation_saved_replies')->where('workspace_id', $workspace)->orderBy('title')->get();
        return response()->view('conversations.compose', compact('contact','replyMessages','savedReplies'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function saved(Request $request)
    {
        $workspace = $this->workspace($request);
        $savedReplies = DB::table('conversation_saved_replies')->where('workspace_id', $workspace)
            ->orderBy('title')->orderBy('id')->paginate(50);
        return response()->view('conversations.saved', compact('savedReplies'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function update(Request $request, int $subscriber)
    {
        $workspace = $this->workspace($request);
        $this->contact($request, $workspace, $subscriber);
        $data = $request->validate([
            'stage' => ['required', Rule::in(['new', 'contacted', 'interested', 'qualified', 'customer', 'lost'])],
            'interest' => ['required', Rule::in(['unknown', 'interested', 'uninterested', 'follow_up'])],
            'assignee_id' => [$this->owner($request) ? 'nullable' : 'prohibited', 'integer', Rule::exists('workspace_users', 'user_id')->where('workspace_id', $workspace)],
            'manual_score' => ['sometimes', 'boolean'],
            'score' => ['required', 'integer', 'between:0,100'],
            'remind_at' => ['nullable', 'date'],
            'custom_fields' => ['nullable', 'string', 'max:10000'],
            'out_of_office' => ['sometimes', 'boolean'],
        ]);
        $rawFields = json_decode(($data['custom_fields'] ?? null) ?: '{}');
        abort_unless(is_object($rawFields), 422, 'Custom fields must be a JSON object.');
        $fields = $rawFields;
        DB::transaction(function () use ($workspace,$subscriber,$request,$data,$fields): void {
            DB::table('outreach_quota_lock')->where('id',1)->lockForUpdate()->first();
            $prior = DB::table('conversation_crm')->where('workspace_id',$workspace)
                ->where('subscriber_id',$subscriber)->lockForUpdate()->first(['follow_up_paused','manual_score','score']);
            $wasPaused = (bool) ($prior->follow_up_paused ?? false);
            $away = (bool) ($data['out_of_office'] ?? false);
            if ($wasPaused && !$away) abort_unless(AutomationController::allowed($request->user()),403);
            DB::table('conversation_crm')->updateOrInsert(['workspace_id' => $workspace, 'subscriber_id' => $subscriber], [
                'stage' => $data['stage'], 'interest' => $data['interest'], ...($this->owner($request) ? ['assignee_id' => $data['assignee_id'] ?? null] : []),
                'manual_score' => $request->boolean('manual_score',true),
                'score' => $request->boolean('manual_score',true) ? $data['score'] : (($prior->manual_score ?? false) ? 0 : ($prior->score ?? 0)), 'remind_at' => $data['remind_at'] ?? null,
                'custom_fields' => json_encode($fields), 'out_of_office' => $away,
                'follow_up_paused' => $away, 'updated_at' => now(),
            ]);
            if ($away) {
                DB::table('outreach_enrollments')->where('workspace_id',$workspace)->where('subscriber_id',$subscriber)
                    ->where('status','active')->update(['status'=>'paused','updated_at'=>now('UTC')]);
            } elseif ($wasPaused) {
                app(\App\Services\ConversationReplies::class)->release($workspace,$subscriber);
            }
        },3);
        return back()->with('success', 'Conversation updated.');
    }

    public function item(Request $request, int $subscriber)
    {
        $workspace = $this->workspace($request);
        $contact = $this->contact($request, $workspace, $subscriber);
        $data = $request->validate(['kind' => ['required', Rule::in(['note', 'draft'])], 'body' => ['required', 'string', 'max:100000'],
            'parent_message_id' => ['nullable', 'integer']]);
        if ($data['kind'] === 'draft') {
            abort_if($contact->unsubscribed_at ?? null, 422, 'Contact is unsubscribed.');
            abort_if(DB::table('outreach_suppressions')->where('workspace_id', $workspace)->where('email', strtolower($contact->email))->exists(), 422, 'Contact is suppressed.');
            if (!empty($data['parent_message_id'])) abort_unless(DB::table('sendportal_messages as m')
                ->where('m.workspace_id', $workspace)->where('m.subscriber_id', $subscriber)
                ->where('m.id', $data['parent_message_id'])->where('m.recipient_email',$contact->email)->whereNotNull('m.sent_at')
                ->where('m.source_type', \Sendportal\Base\Models\Campaign::class)
                ->whereExists(fn ($query) => $query->selectRaw('1')->from('outreach_events as e')
                    ->whereColumn('e.message_id', 'm.id')->whereColumn('e.workspace_id', 'm.workspace_id')
                    ->where('e.event_type', 'reply'))->exists(), 422, 'Choose a replied message in this conversation.');
        }
        DB::table('conversation_items')->insert(['workspace_id' => $workspace, 'subscriber_id' => $subscriber,
            'author_id' => $request->user()->id, 'kind' => $data['kind'], 'body' => $data['body'],
            'parent_message_id' => $data['kind'] === 'draft' ? ($data['parent_message_id'] ?? null) : null,
            'created_at' => now(), 'updated_at' => now()]);
        return redirect()->route('conversations.show', $subscriber)->with('success', $data['kind'] === 'draft' ? 'Reply saved as a local draft. No email was sent.' : 'Internal note saved.');
    }

    public function queue(Request $request, int $subscriber, int $draft)
    {
        $workspace = $this->workspace($request);
        abort_unless($request->integer('workspace_id') === $workspace,409);
        abort_unless(AutomationController::allowed($request->user()),403);
        try {
            \App\Mail\ConversationOutbox::queue($workspace,$subscriber,$draft,$request->user()->id);
        } catch (\DomainException $e) {
            return back()->withErrors(['reply'=>$e->getMessage()]);
        }
        return back()->with('success',config('delivery.external') ? 'Reply queued.' : 'Reply queued for local preview only.');
    }

    public function savedReply(Request $request)
    {
        $data = $request->validate(['title' => ['required', 'string', 'max:120'], 'body' => ['required', 'string', 'max:100000']]);
        DB::table('conversation_saved_replies')->insert($data + ['workspace_id' => $this->workspace($request), 'created_at' => now(), 'updated_at' => now()]);
        return back()->with('success', 'Saved reply created.');
    }

    private function preferenceMessage(string $hash): object
    {
        $message = DB::table('sendportal_messages as m')
            ->join('sendportal_subscribers as s', function ($join) {
                $join->on('s.id', '=', 'm.subscriber_id')->on('s.workspace_id', '=', 'm.workspace_id');
            })->whereColumn('s.email','m.recipient_email')->where('m.hash', $hash)->whereNotNull('m.sent_at')
            ->first(['m.hash', 'm.workspace_id', 'm.subscriber_id', 's.email', 's.unsubscribed_at']);
        abort_unless($message, 404);
        return $message;
    }

    public function preferences(string $hash)
    {
        $message = $this->preferenceMessage($hash);
        $settings = DB::table('recipient_preferences')->where('workspace_id', $message->workspace_id)
            ->where('subscriber_id', $message->subscriber_id)->first();
        return response()->view('conversations.preferences', compact('message', 'settings'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function savePreferences(Request $request, string $hash)
    {
        $message = $this->preferenceMessage($hash);
        $data = $request->validate(['newsletter_enabled' => ['required', 'boolean'], 'follow_up_enabled' => ['required', 'boolean']]);
        DB::transaction(function () use ($message, $data): void {
            DB::table('outreach_quota_lock')->where('id',1)->lockForUpdate()->first();
            abort_unless(DB::table('sendportal_subscribers')->where('workspace_id',$message->workspace_id)
                ->where('id',$message->subscriber_id)->where('email',$message->email)->lockForUpdate()->first(),404);
            DB::table('recipient_preferences')->upsert([[
                'workspace_id' => $message->workspace_id, 'subscriber_id' => $message->subscriber_id,
                'newsletter_enabled' => (bool) $data['newsletter_enabled'],
                'follow_up_enabled' => (bool) $data['follow_up_enabled'],
                'created_at' => now('UTC'), 'updated_at' => now('UTC'),
            ]], ['workspace_id', 'subscriber_id'], ['newsletter_enabled', 'follow_up_enabled', 'updated_at']);
        });
        return redirect()->route('conversations.preferences', $hash)->with('success', 'Preferences saved.')
            ->header('Cache-Control', 'private, no-store');
    }
}
