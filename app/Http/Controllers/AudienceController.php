<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Audience\AudienceTags;
use App\Services\Audience\RecipientPicker;

use App\Services\Audience\SignupAttribution;
use App\Jobs\DispatchWelcomeStep;
use App\Services\Audience\SegmentMembership;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Sendportal\Base\Models\Campaign;
use Sendportal\Base\Models\CampaignStatus;
use Sendportal\Base\Models\EmailService;
use Sendportal\Base\Models\Subscriber;
use Sendportal\Base\Models\Tag;
use Sendportal\Base\Services\Messages\DispatchTestMessage;
use Sendportal\Base\Services\Messages\MessageOptions;

final class AudienceController extends Controller
{
    private function workspaceId(Request $request): int
    {
        return (int) $request->user()->currentWorkspace()->id;
    }

    public function index(Request $request): View
    {
        $workspaceId = $this->workspaceId($request);
        $segments = DB::table('audience_segments')->where('workspace_id', $workspaceId)->orderByDesc('id')->get();
        // Tag's default withCount issues a correlated count for every label.
        $tags = DB::table('sendportal_tags')->where('workspace_id', $workspaceId)
            ->orderBy('name')->get(['id', 'name', 'purpose', 'labels'])->keyBy('id');
        $lists = \App\Support\TableViews::active() === 'lists';
        $ids = $segments->pluck('target_tag_id');
        $visible = $lists ? $tags->except($ids->all()) : $tags->only($ids->all());
        if ($visible->isNotEmpty()) {
            // Membership changes increment workspace_activity in the same transaction.
            $revision = DB::table('workspace_activity')->where('workspace_id', $workspaceId)->value('revision');
            $counts = Cache::remember("audience:members:{$workspaceId}:{$revision}", 120, static function () use ($workspaceId, $tags) {
                return DB::table('sendportal_tag_subscriber as p')
                    ->join('sendportal_subscribers as s', 's.id', '=', 'p.subscriber_id')
                    ->where('s.workspace_id', $workspaceId)->whereIn('p.tag_id', $tags->keys())
                    ->groupBy('p.tag_id')->selectRaw('p.tag_id, count(distinct p.subscriber_id) as members')
                    ->pluck('members', 'p.tag_id')->all();
            });
            foreach ($visible as $tag) $tag->subscribers_count = $counts[$tag->id] ?? 0;
        }
        return view('audience.index', compact('segments', 'tags'));
    }

    public function createForm(Request $request, ?int $form = null): View
    {
        $workspace = $this->workspaceId($request);
        $record = $form === null ? null : DB::table('audience_forms')
            ->where('workspace_id', $workspace)->where('id', $form)->firstOrFail();
        return view('workbench.signup-builder', [
            'record' => $record,
            'tags' => DB::table('sendportal_tags')->where('workspace_id', $workspace)->orderBy('name')->get(['id','name']),
            'services' => EmailService::where('workspace_id', $workspace)->orderBy('name')->get(),
        ]);
    }

    public function storeForm(Request $request, ?int $form = null): RedirectResponse
    {
        $data = $request->validate([
            'design' => ['nullable', 'string', 'json', 'max:50000'],
            'name' => ['required', 'string', 'max:120'],
            'headline' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:1000'],
            'consent_text' => ['required', 'string', 'max:500'],
            'tag_id' => ['required', 'integer'],
            'email_service_id' => ['required', 'integer'],
            'from_name' => ['required', 'string', 'max:120'],
            'from_email' => ['required', 'email', 'max:254'],
        ]);
        $workspaceId = $this->workspaceId($request);
        abort_unless(Tag::where('workspace_id', $workspaceId)->whereKey($data['tag_id'])->exists(), 422);
        abort_unless(EmailService::where('workspace_id', $workspaceId)->whereKey($data['email_service_id'])->exists(), 422);
        if (isset($data['design'])) {
            $design = json_decode($data['design'], true);
            validator(['design' => $design], [
                'design' => ['required', 'array:accent,background,button,blocks'],
                'design.accent' => ['required', 'regex:/^#[0-9a-f]{6}$/i'],
                'design.background' => ['required', 'regex:/^#[0-9a-f]{6}$/i'],
                'design.button' => ['required', 'string', 'max:60'],
                'design.blocks' => ['required', 'array', 'min:2', 'max:30'],
                'design.blocks.*' => ['array:type,text,align,motion,speed,delay'],
                'design.blocks.*.type' => ['required', 'in:intro,fields,heading,text,divider,image'],
                'design.blocks.*.text' => ['nullable', 'string', 'max:2000'],
                'design.blocks.*.align' => ['required', 'in:left,center,right'],
                'design.blocks.*.motion' => ['nullable', 'in:fade,rise,slide,zoom'],
                'design.blocks.*.speed' => ['nullable', 'in:quick,slow'],
                'design.blocks.*.delay' => ['nullable', 'in:short,long'],
            ])->validate();
            $types = array_count_values(array_column($design['blocks'], 'type'));
            if (($types['intro'] ?? 0) !== 1 || ($types['fields'] ?? 0) !== 1) {
                throw ValidationException::withMessages(['design' => 'A headline and signup fields are required.']);
            }
            foreach ($design['blocks'] as $block) {
                if ($block['type'] === 'image' && (!str_starts_with($block['text'] ?? '', 'https://')
                    || !filter_var($block['text'], FILTER_VALIDATE_URL))) {
                    throw ValidationException::withMessages(['design' => 'Each image needs an HTTPS address.']);
                }
            }
        }
        if ($form !== null) {
            $record = DB::table('audience_forms')->where('workspace_id', $workspaceId)->where('id', $form);
            abort_unless($record->exists(), 404);
            $record->update($data + ['updated_at' => now()]);
            return redirect()->route('sendportal.templates.index', ['view'=>'forms'])->with('success', 'Signup form saved.');
        }
        DB::table('audience_forms')->insert(array_merge($data, [
            'workspace_id' => $workspaceId,
            'public_id' => (string) Str::uuid(),
            'active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]));
        return redirect()->route('sendportal.templates.index', ['view'=>'forms'])->with('success', 'Signup form created.');
    }

    public function storeStep(Request $request, int $form): RedirectResponse
    {
        $data = $request->validate([
            'step_number' => ['required', 'integer', 'between:1,20'],
            'timing_mode' => ['nullable', 'in:delay,fixed'],
            'delay_minutes' => ['required_unless:timing_mode,fixed', 'nullable', 'integer', 'between:0,525600'],
            'scheduled_at' => ['required_if:timing_mode,fixed', 'nullable', 'date_format:Y-m-d\\TH:i'],
            'subject' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string', 'max:100000'],
        ]);
        $fixedTime = null;
        if (($data['timing_mode'] ?? 'delay') === 'fixed') {
            $fixedTime = \Carbon\CarbonImmutable::createFromFormat('!Y-m-d\\TH:i', $data['scheduled_at'], 'UTC');
            if (!$fixedTime || $fixedTime->lessThanOrEqualTo(\Carbon\CarbonImmutable::now('UTC'))) {
                throw \Illuminate\Validation\ValidationException::withMessages(['scheduled_at' => 'Choose a future date and time in UTC.']);
            }
        }
        $workspaceId = $this->workspaceId($request);
        $signupForm = DB::table('audience_forms')->where('workspace_id', $workspaceId)->where('id', $form)->first();
        abort_unless($signupForm, 404);
        if (! str_contains(str_replace(' ', '', $data['content']), '{{unsubscribe_url}}')) {
            $data['content'] .= '<p><a href="{{unsubscribe_url}}">Unsubscribe</a></p>';
        }
        $existing = DB::table('audience_welcome_steps')->where('form_id', $form)->where('workspace_id', $workspaceId)->where('step_number', $data['step_number'])->first();
        $campaign = $existing ? Campaign::where('workspace_id', $workspaceId)->findOrFail($existing->campaign_id) : new Campaign();
        $campaign->fill([
            'workspace_id' => $workspaceId,
            'name' => 'Welcome: '.$signupForm->name.' #'.$data['step_number'],
            'status_id' => CampaignStatus::STATUS_DRAFT,
            'email_service_id' => $signupForm->email_service_id,
            'subject' => $data['subject'],
            'content' => $data['content'],
            'from_name' => $signupForm->from_name,
            'from_email' => $signupForm->from_email,
            'send_to_all' => false,
            'save_as_draft' => true,
            'is_open_tracking' => false,
            'is_click_tracking' => false,
        ]);
        $campaign->save();
        DB::table('audience_welcome_steps')->updateOrInsert(
            ['form_id' => $form, 'step_number' => $data['step_number']],
            ['workspace_id' => $workspaceId, 'campaign_id' => $campaign->id,
                'delay_minutes' => $data['delay_minutes'] ?? 0,
                'scheduled_at' => $fixedTime?->format('Y-m-d H:i:s'),
                'subject' => $data['subject'], 'content' => $data['content'],
                'updated_at' => now(), 'created_at' => now()]
        );
        return back()->with('success', 'Welcome step saved for future confirmations.');
    }

    public function leads(Request $request): JsonResponse
    {
        $data = $request->validate(['q' => ['nullable', 'string', 'max:255'], 'page' => ['integer', 'min:1', 'max:1000000']]);
        $request->validate(['target_kind'=>'in:leads,campaign,outreach', 'sequence_id'=>'integer|min:1']);
        $query = RecipientPicker::matches($this->workspaceId($request), $request->all(),
            $request->input('target_kind','leads'), $data['q'] ?? '', $request->integer('sequence_id'));
        $page = $query->orderByDesc('id')->paginate(25, ['id', 'email', 'first_name', 'last_name', 'unsubscribed_at'], 'page', $data['page'] ?? 1);

        return response()->json([
            'items' => $page->getCollection()->map(fn ($lead) => [
                'id' => $lead->id, 'name' => trim($lead->first_name.' '.$lead->last_name),
                'email' => $lead->email, 'inactive' => $lead->unsubscribed_at !== null,
            ]),
            'total' => $page->total(), 'more' => $page->hasMorePages(),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function updatePurpose(Request $request, int $tag): RedirectResponse
    {
        $request->validate(['labels'=>'nullable|string|max:3500']);
        if ($request->has('labels')) {
            $values = AudienceTags::listData(AudienceTags::parse($request->input('labels'), false));
            $request->merge(['purpose'=>$values['purpose']]);
        }
        $data = $request->validate(['purpose'=>['required', 'string', 'in:mixed,cold,newsletter']]);
        $list = Tag::where('workspace_id', $this->workspaceId($request))->findOrFail($tag);
        $list->purpose = $data['purpose'];
        if (isset($values)) $list->labels = $values['labels'];
        $list->save();

        return back()->with('success', 'List tags updated.');
    }

    public function storeList(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required','string','max:120'], 'members' => ['nullable','string','max:100000'],
            'labels'=>['nullable','string','max:3500'],
            'purpose' => ['sometimes', 'required', 'in:mixed,cold,newsletter'],
            'lead_ids' => ['array'], 'lead_ids.*' => ['integer', 'min:1'],
            'all_matches' => ['boolean'], 'match_query' => ['nullable', 'string', 'max:255'],
            'except_ids' => ['array'], 'except_ids.*' => ['integer', 'min:1'],
        ]);
        $workspace = $this->workspaceId($request);
        if ($request->has('list_workspace') && $request->integer('list_workspace') !== $workspace) {
            throw ValidationException::withMessages(['members' => 'The workspace changed. Reopen Create list.']);
        }
        $data += $request->only(['filter_lists','filter_tags','tag_mode']);
        $addresses = array_unique(preg_split('/[\s,;]+/', strtolower(trim($data['members'] ?? '')), -1, PREG_SPLIT_NO_EMPTY));
        DB::transaction(function () use ($data, $workspace, $addresses) {
            $leads = Subscriber::query()->where('workspace_id', $workspace);
            $ids = array_unique($data['lead_ids'] ?? []);
            $pasted = (clone $leads)->whereIn(DB::raw('lower(email)'), $addresses)->get(['id','email']);
            if (array_diff($addresses, $pasted->pluck('email')->map(fn ($email) => strtolower($email))->all())
                || ($ids && (clone $leads)->whereKey($ids)->count() !== count($ids))) {
                throw ValidationException::withMessages(['members' => 'Each address must belong to a lead in this workspace.']);
            }
            $ids = array_merge($ids, $pasted->modelKeys());
            $tag = new Tag(['name' => $data['name']]);
            $tag->workspace_id = $workspace;
            $tag->purpose = $data['purpose'] ?? 'mixed';
            if (array_key_exists('labels', $data)) {
                $tag->forceFill(AudienceTags::listData(AudienceTags::parse($data['labels'], false)));
            }
            $tag->save();
            if ($data['all_matches'] ?? false) {
                // Keep the entire match set in SQL, including rows beyond the suggestion page.
                $members = RecipientPicker::matches($workspace, $data, 'leads', $data['match_query'] ?? '')
                    ->whereNotIn('id', $data['except_ids'] ?? []);
                if ($ids) {
                    $members->union((clone $leads)->whereKey($ids)->selectRaw('cast(? as integer) as tag_id, id', [$tag->id]));
                }
                $members->selectRaw('cast(? as integer) as tag_id, id', [$tag->id]);
                $relation = $tag->subscribers();
                DB::table($relation->getTable())->insertUsing(['tag_id', 'subscriber_id'], $members->toBase());
            } else {
                $tag->subscribers()->sync(array_unique($ids));
            }
        });
        return back()->with('success', 'Audience list created.');
    }

    public function storeSegment(Request $request, SegmentMembership $membership): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'source_tag_id' => ['required', 'integer'],
            'email_domain' => ['nullable', 'string', 'max:253', 'regex:/^(?:[a-z0-9](?:[a-z0-9-]*[a-z0-9])?\.)+[a-z]{2,}$/i'],
        ]);
        $workspaceId = $this->workspaceId($request);
        abort_unless(Tag::where('workspace_id', $workspaceId)->whereKey($data['source_tag_id'])->exists(), 422);
        $targetTag = new Tag(['name' => 'Segment: '.$data['name']]);
        $targetTag->workspace_id = $workspaceId;
        $targetTag->save();
        $id = DB::table('audience_segments')->insertGetId([
            'workspace_id' => $workspaceId,
            'name' => $data['name'],
            'source_tag_id' => $data['source_tag_id'],
            'target_tag_id' => $targetTag->id,
            'email_domain' => isset($data['email_domain']) ? Str::lower($data['email_domain']) : null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $membership->refresh($id, $workspaceId);
        return back()->with('success', 'Segment created. Select its Segment tag in a native campaign.');
    }

    public function refreshSegment(Request $request, int $segment, SegmentMembership $membership): RedirectResponse
    {
        $membership->refresh($segment, $this->workspaceId($request));
        return back()->with('success', 'Segment membership refreshed.');
    }

    public function showPublic(string $publicId): View
    {
        $form = DB::table('audience_forms')->where('public_id', $publicId)->where('active', true)->first();
        abort_unless($form, 404);
        if ($source = SignupAttribution::reference(request()->query('signup_ref'),$form)) {
            DB::table('automation_visits')->insertOrIgnore(['message_id'=>$source,'visited_at'=>now('UTC')]);
        }
        if ($form->design ?? null) {
            $design = json_decode($form->design, true);
            [$r, $g, $b] = array_map(fn ($value) => (hexdec($value) / 255) ** 2.2, str_split(substr($design['accent'], 1), 2));
            $ink = .2126 * $r + .7152 * $g + .0722 * $b > .18 ? '#000' : '#fff';
            return view('audience.designed', compact('form', 'design', 'ink'));
        }
        return view('audience.public', compact('form'));
    }

    public function subscribe(Request $request, string $publicId, DispatchTestMessage $sender): View
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:254'],
            'first_name' => ['nullable', 'string', 'max:120'],
            'last_name' => ['nullable', 'string', 'max:120'],
            'consent' => ['accepted'],
        ]);
        $form = DB::table('audience_forms')->where('public_id', $publicId)->where('active', true)->first();
        abort_unless($form, 404);
        $email = Str::lower(trim($data['email']));
        $result = view('audience.result', ['message' => 'Check your inbox for a confirmation link.']);
        $token = Str::random(64);
        $hash = hash('sha256', $token);
        $created = DB::transaction(function () use ($email, $form, $data, $request, $hash): bool {
            // Serialize simultaneous requests even when this email has no consent row yet.
            DB::select('SELECT pg_advisory_xact_lock(hashtextextended(?, 0))', [$form->workspace_id.'|'.$email]);
            if (DB::table('outreach_suppressions')->where('workspace_id', $form->workspace_id)->where('email', $email)->exists()) {
                return false;
            }
            $consents = DB::table('audience_consents')->where('form_id', $form->id)->where('email', $email);
            $existing = (clone $consents)->latest('id')->first();
            if ($existing?->status === 'confirmed' && Subscriber::where('workspace_id', $form->workspace_id)
                ->whereRaw('lower(email) = ?', [$email])->where('outreach_only',false)->whereNull('unsubscribed_at')->exists()) {
                return false;
            }
            if ($existing?->status === 'pending' && Carbon::parse($existing->requested_at)->gt(now()->subMinutes(5))) {
                return false;
            }
            $consents->where('status', 'pending')->update(['token_hash'=>null, 'status'=>'expired', 'updated_at'=>now()]);
            DB::table('audience_consents')->insert([
                'form_id' => $form->id, 'email' => $email,
                'source_message_id' => SignupAttribution::source($request->input('signup_ref'), $form, $email),
                'workspace_id' => $form->workspace_id,
                'first_name' => $data['first_name'] ?? null,
                'last_name' => $data['last_name'] ?? null,
                'status' => 'pending',
                'token_hash' => $hash,
                'expires_at' => now()->addDay(),
                'requested_at' => now(),
                'confirmed_at' => null,
                'request_ip' => $request->ip(),
                'request_user_agent' => Str::limit((string) $request->userAgent(), 1000, ''),
                'consent_text' => $form->consent_text,
                'updated_at' => now(),
                'created_at' => now(),
            ]);
            return true;
        });
        if (!$created) {
            return $result;
        }
        $service = EmailService::where('workspace_id', $form->workspace_id)->findOrFail($form->email_service_id);
        $link = route('audience.public.confirm', $token);
        $options = (new MessageOptions())
            ->setTo($email)
            ->setFromEmail($form->from_email)
            ->setFromName($form->from_name)
            ->setSubject('Confirm your subscription')
            ->setBody('<p>Please confirm your subscription by opening this link:</p><p><a href="'.e($link).'">Confirm subscription</a></p>');
        try {
            \App\Mail\OutreachSenderContext::confirmation(fn () => $sender->testService($form->workspace_id, $service, $options));
        } catch (\Throwable $error) {
            DB::table('audience_consents')->where('token_hash', $hash)->where('status', 'pending')
                ->update(['status'=>'expired', 'token_hash'=>null, 'updated_at'=>now()]);
            throw $error;
        }

        return $result;
    }

    public function confirm(Request $request, string $token): View
    {
        $hash = hash('sha256', $token);
        $consent = DB::transaction(function () use ($hash, $request) {
            $record = DB::table('audience_consents')->where('token_hash', $hash)->lockForUpdate()->first();
            abort_unless($record && $record->status === 'pending' && Carbon::parse($record->expires_at)->isFuture(), 404);
            $form = DB::table('audience_forms')->where('id', $record->form_id)->where('workspace_id', $record->workspace_id)->where('active', true)->first();
            abort_unless($form, 404);
            abort_if(DB::table('outreach_suppressions')->where('workspace_id', $record->workspace_id)
                ->where('email', $record->email)->exists(), 410);
            // The lead might have opted out after requesting this link.
            \App\Services\LeadRepository::lockIdentityWrites($record->workspace_id);
            $matches = Subscriber::where('workspace_id', $record->workspace_id)
                ->whereRaw('lower(email) = lower(?)', [$record->email])->limit(2)->lockForUpdate()->get();
            abort_if($matches->count() > 1, 410);
            $subscriber = $matches->first();
            abort_if($subscriber?->unsubscribed_at && $subscriber->unsubscribed_at->gte($record->requested_at), 410);
            if (! $subscriber) {
                $subscriber = new Subscriber(['email' => $record->email, 'first_name' => $record->first_name, 'last_name' => $record->last_name]);
                $subscriber->workspace_id = $record->workspace_id;
            } else {
                $subscriber->first_name = $record->first_name ?: $subscriber->first_name;
                $subscriber->last_name = $record->last_name ?: $subscriber->last_name;
                if ($subscriber->unsubscribed_at) {
                    // A fresh opt-in to this form must not silently restore other lists.
                    $subscriber->tags()->detach();
                }
                $subscriber->unsubscribed_at = null;
                $subscriber->unsubscribe_event_id = null;
            }
            $subscriber->outreach_only = false;
            $subscriber->save();
            $subscriber->tags()->syncWithoutDetaching([$form->tag_id]);
            DB::table('audience_consents')->where('id', $record->id)->update([
                'status' => 'confirmed', 'token_hash' => null, 'confirmed_at' => now(),
                'confirm_ip' => $request->ip(), 'confirm_user_agent' => Str::limit((string) $request->userAgent(), 1000, ''),
                'subscriber_id' => $subscriber->id, 'updated_at' => now(),
            ]);
            foreach (DB::table('audience_welcome_steps')->where('form_id', $form->id)->orderBy('step_number')->get() as $step) {
                if ($step->scheduled_at && \Carbon\CarbonImmutable::parse($step->scheduled_at, 'UTC')->lessThanOrEqualTo(\Carbon\CarbonImmutable::now('UTC'))) {
                    continue;
                }
                $dueAt = $step->scheduled_at
                    ? \Carbon\CarbonImmutable::parse($step->scheduled_at, 'UTC')
                    : now('UTC')->addMinutes($step->delay_minutes);
                $deliveryId = DB::table('audience_welcome_deliveries')->insertGetId([
                    'workspace_id' => $record->workspace_id, 'consent_id' => $record->id,
                    'step_id' => $step->id, 'status' => 'pending', 'due_at' => $dueAt,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                DispatchWelcomeStep::dispatch($deliveryId)->delay($dueAt)->afterCommit();
            }
            return $record;
        });
        return view('audience.result', ['message' => 'Your subscription is confirmed.']);
    }

    public function showConfirm(string $token): View
    {
        $record = DB::table('audience_consents')->where('token_hash', hash('sha256', $token))->where('status', 'pending')->first();
        abort_unless($record && Carbon::parse($record->expires_at)->isFuture(), 404);
        $form = DB::table('audience_forms')->where('id', $record->form_id)->where('workspace_id', $record->workspace_id)->where('active', true)->first();
        abort_unless($form, 404);
        return view('audience.confirm', compact('form', 'token'));
    }
}
