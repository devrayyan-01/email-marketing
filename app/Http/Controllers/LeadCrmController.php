<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class LeadCrmController extends Controller
{
    private const STAGES = ['new', 'contacted', 'interested', 'qualified', 'customer', 'lost'];

    private function workspace(Request $request): int
    {
        $workspace = (int) $request->user()->currentWorkspaceId();
        $role = DB::table('workspace_users')->where('workspace_id', $workspace)->where('user_id', $request->user()->id)->value('role');
        abort_unless($request->user()->ownsCurrentWorkspace() || $role === 'member', 403);
        return $workspace;
    }

    private function owner(Request $request): bool
    {
        return $request->user()->ownsCurrentWorkspace();
    }

    private function contact(Request $request, int $workspace, int $subscriber): object
    {
        $contact = DB::table('sendportal_subscribers')->where('workspace_id', $workspace)->where('id', $subscriber)->first();
        abort_unless($contact, 404);
        if (!AutomationController::allowed($request->user())) {
            abort_unless(DB::table('conversation_crm')->where('workspace_id', $workspace)
                ->where('subscriber_id', $subscriber)->where('assignee_id', $request->user()->id)->exists(), 404);
        }
        return $contact;
    }

    private function members(int $workspace)
    {
        return DB::table('workspace_users as wu')->join('users as u', 'u.id', '=', 'wu.user_id')
            ->where('wu.workspace_id', $workspace)->orderBy('u.name')->get(['u.id', 'u.name']);
    }

    public function index(Request $request)
    {
        $workspace = $this->workspace($request);
        $saved = DB::table('lead_saved_filters')->where('workspace_id', $workspace)
            ->where('user_id', $request->user()->id)->orderBy('name')->get();
        $criteria = $request->validate(['search'=>['nullable','string','max:191'], 'stage'=>['nullable',Rule::in(self::STAGES)], 'owner'=>['nullable','integer'], 'industry'=>['nullable','string','max:120'], 'status'=>['nullable',Rule::in(['prospect','subscribed','unsubscribed'])], 'filter'=>['nullable','integer']]);
        if ($request->filled('filter')) {
            $selected = $saved->firstWhere('id', (int) $request->input('filter'));
            abort_unless($selected, 404);
            $criteria = json_decode($selected->criteria, true) ?: [];
        }
        $query = DB::table('sendportal_subscribers as s')
            ->leftJoin('lead_profiles as p', function ($join) { $join->on('p.subscriber_id', '=', 's.id')->on('p.workspace_id', '=', 's.workspace_id'); })
            ->leftJoin('conversation_crm as c', function ($join) { $join->on('c.subscriber_id', '=', 's.id')->on('c.workspace_id', '=', 's.workspace_id'); })
            ->where('s.workspace_id', $workspace)->whereNull('p.merged_into_id')
            ->when(!AutomationController::allowed($request->user()), fn ($q) => $q->where('c.assignee_id', $request->user()->id))
            ->when($criteria['search'] ?? null, fn ($q, $v) => $q->where(fn ($x) => $x->where('s.email', 'ilike', '%'.addcslashes($v, '%_').'%' )
                ->orWhere('p.company', 'ilike', '%'.addcslashes($v, '%_').'%')))
            ->when($criteria['stage'] ?? null, fn ($q, $v) => $q->whereRaw("coalesce(c.stage,'new') = ?",[$v]))
            ->when($criteria['owner'] ?? null, fn ($q, $v) => $q->where('c.assignee_id', $v))
            ->when($criteria['industry'] ?? null, fn ($q, $v) => $q->where('p.industry', 'ilike', '%'.addcslashes($v, '%_').'%'))
            ->when(($criteria['status'] ?? null) === 'unsubscribed', fn ($q) => $q->whereNotNull('s.unsubscribed_at'))
            ->when(($criteria['status'] ?? null) === 'subscribed', fn ($q) => $q->whereNull('s.unsubscribed_at')->where('s.outreach_only', false))
            ->when(($criteria['status'] ?? null) === 'prospect', fn ($q) => $q->whereNull('s.unsubscribed_at')->where('s.outreach_only', true))
            ->select('s.id', 's.email', 's.first_name', 's.last_name', 's.unsubscribed_at', 's.outreach_only', 'p.company', 'p.industry', 'p.location', 'c.stage', 'c.assignee_id', 'c.remind_at');
        $leads = $query->orderByDesc('s.id')->paginate(100)->withQueryString();
        return response()->view('lead-crm.index', ['leads'=>$leads, 'saved'=>$saved, 'criteria'=>$criteria, 'members'=>$this->members($workspace), 'stages'=>self::STAGES, 'canManage'=>AutomationController::allowed($request->user()), 'isOwner'=>$this->owner($request)])->header('Cache-Control', 'private, no-store');
    }

    public function show(Request $request, int $subscriber)
    {
        $workspace = $this->workspace($request);
        $contact = $this->contact($request, $workspace, $subscriber);
        $profile = DB::table('lead_profiles')->where('workspace_id', $workspace)->where('subscriber_id', $subscriber)->first();
        $crm = DB::table('conversation_crm')->where('workspace_id', $workspace)->where('subscriber_id', $subscriber)->first();
        $preferences = DB::table('recipient_preferences')->where('workspace_id', $workspace)->where('subscriber_id', $subscriber)->first();
        $items = DB::table('conversation_items')->where('workspace_id', $workspace)->where('subscriber_id', $subscriber)->orderByDesc('created_at')->limit(100)->get();
        $linked = DB::table('lead_profiles')->where('workspace_id',$workspace)->where('merged_into_id',$subscriber)->select('subscriber_id');
        $history = DB::table('sendportal_messages as m')->where('m.workspace_id',$workspace)
            ->where(fn ($query) => $query->where('m.subscriber_id',$subscriber)->orWhereIn('m.subscriber_id',$linked));
        $replies = (clone $history)->join('outreach_events as e','e.message_id','=','m.id')
            ->where('e.workspace_id',$workspace)->where('e.event_type','reply')
            ->selectRaw("e.id, e.reply_subject as subject, e.occurred_at as event_time, 'Reply' as kind");
        $messages = $history->selectRaw("m.id, m.subject, coalesce(m.sent_at, m.created_at) as event_time, case when m.sent_at is null then 'Unsent' else 'Sent' end as kind")
            ->unionAll($replies)->orderByDesc('event_time')->orderByDesc('id')->orderBy('kind')->paginate(100);
        $duplicates = DB::table('sendportal_subscribers as s')->leftJoin('lead_profiles as p', function ($join) { $join->on('p.subscriber_id','=','s.id')->on('p.workspace_id','=','s.workspace_id'); })
            ->where('s.workspace_id', $workspace)->where('s.id', '<>', $subscriber)->whereNull('p.merged_into_id')
            ->whereRaw('lower(s.email) = lower(?)', [$contact->email])->get(['s.id','s.email']);
        $merged = DB::table('lead_merge_audits')->where('workspace_id', $workspace)->where('target_id', $subscriber)->get(['source_id','created_at']);
        return response()->view('lead-crm.show', compact('contact','profile','crm','preferences','items','messages','duplicates','merged') + ['members'=>$this->members($workspace), 'stages'=>self::STAGES, 'isOwner'=>$this->owner($request)])->header('Cache-Control', 'private, no-store');
    }

    public function update(Request $request, int $subscriber)
    {
        $workspace = $this->workspace($request);
        $this->contact($request, $workspace, $subscriber);
        $data = $request->validate([
            'company'=>['nullable','string','max:191'], 'website'=>['nullable','url','max:500'],
            'industry'=>['nullable','string','max:120'], 'location'=>['nullable','string','max:191'],
            'custom_fields'=>['nullable','string','max:10000'], 'daily_cap'=>['nullable','integer','between:0,1000000'],
            'timezone'=>['nullable','timezone','max:64'],
            'assignee_id'=>[$this->owner($request) ? 'nullable' : 'prohibited','integer',Rule::exists('workspace_users','user_id')->where('workspace_id',$workspace)],
        ]);
        $fields = json_decode(($data['custom_fields'] ?? null) ?: '{}');
        if (!is_object($fields)) throw ValidationException::withMessages(['custom_fields'=>'Enter a JSON object.']);
        DB::transaction(function () use ($data,$workspace,$subscriber,$fields,$request): void {
            DB::table('lead_profiles')->updateOrInsert(['workspace_id'=>$workspace,'subscriber_id'=>$subscriber], [
                'company'=>$data['company'] ?? null, 'website'=>$data['website'] ?? null, 'industry'=>$data['industry'] ?? null,
                'location'=>$data['location'] ?? null,
                'daily_cap'=>$data['daily_cap'] ?? null, 'timezone'=>$data['timezone'] ?? null, 'updated_at'=>now(),
            ]);
            DB::table('conversation_crm')->updateOrInsert(['workspace_id'=>$workspace,'subscriber_id'=>$subscriber], ['custom_fields'=>json_encode($fields), ...($this->owner($request) ? ['assignee_id'=>$data['assignee_id'] ?? null] : []), 'updated_at'=>now()]);
        });
        return back()->with('success','Lead profile saved.');
    }

    public function note(Request $request, int $subscriber)
    {
        $workspace = $this->workspace($request);
        $this->contact($request,$workspace,$subscriber);
        $body = $request->validate(['body'=>['required','string','max:100000']])['body'];
        DB::table('conversation_items')->insert(['workspace_id'=>$workspace,'subscriber_id'=>$subscriber,'author_id'=>$request->user()->id,'kind'=>'note','body'=>$body,'created_at'=>now(),'updated_at'=>now()]);
        return back()->with('success','Note saved.');
    }

    public function reminder(Request $request, int $subscriber)
    {
        $workspace = $this->workspace($request);
        $this->contact($request,$workspace,$subscriber);
        $date = $request->validate(['remind_at'=>['nullable','date']])['remind_at'] ?? null;
        DB::table('conversation_crm')->updateOrInsert(['workspace_id'=>$workspace,'subscriber_id'=>$subscriber], ['remind_at'=>$date,'updated_at'=>now()]);
        return back()->with('success','Reminder saved.');
    }

    public function stage(Request $request, int $subscriber)
    {
        $workspace = $this->workspace($request);
        $this->contact($request,$workspace,$subscriber);
        $stage = $request->validate(['stage'=>['required',Rule::in(self::STAGES)]])['stage'];
        DB::table('conversation_crm')->updateOrInsert(['workspace_id'=>$workspace,'subscriber_id'=>$subscriber], ['stage'=>$stage,'updated_at'=>now()]);
        return back()->with('success','Pipeline stage saved.');
    }

    public function preferences(Request $request, int $subscriber)
    {
        $workspace = $this->workspace($request);
        $this->contact($request,$workspace,$subscriber);
        $data = $request->validate(['newsletter_enabled'=>['required','boolean'],'follow_up_enabled'=>['required','boolean']]);
        DB::transaction(function () use ($workspace,$subscriber,$data): void {
            DB::table('outreach_quota_lock')->where('id',1)->lockForUpdate()->first();
            DB::table('recipient_preferences')->updateOrInsert(['workspace_id'=>$workspace,'subscriber_id'=>$subscriber], ['newsletter_enabled'=>(bool)$data['newsletter_enabled'],'follow_up_enabled'=>(bool)$data['follow_up_enabled'],'updated_at'=>now()]);
        });
        return back()->with('success','Communication preferences saved.');
    }

    public function saveFilter(Request $request)
    {
        $workspace = $this->workspace($request);
        $data = $request->validate(['name'=>['required','string','max:80'], 'search'=>['nullable','string','max:191'], 'stage'=>['nullable',Rule::in(self::STAGES)], 'owner'=>['nullable','integer'], 'industry'=>['nullable','string','max:120'], 'status'=>['nullable',Rule::in(['prospect','subscribed','unsubscribed'])]]);
        DB::table('lead_saved_filters')->insert(['workspace_id'=>$workspace,'user_id'=>$request->user()->id,'name'=>$data['name'],'criteria'=>json_encode(array_diff_key($data,['name'=>true])),'created_at'=>now(),'updated_at'=>now()]);
        return redirect()->route('sendportal.subscribers.crm.index')->with('success','Filter saved.');
    }

    public function bulk(Request $request)
    {
        $workspace = $this->workspace($request);
        abort_unless($this->owner($request),403);
        $data = $request->validate(['ids'=>['required','array','min:1','max:100'], 'ids.*'=>['integer','distinct'], 'stage'=>['nullable',Rule::in(self::STAGES)], 'assignee_id'=>['nullable','integer',Rule::exists('workspace_users','user_id')->where('workspace_id',$workspace)], 'industry'=>['nullable','string','max:120']]);
        $data = array_filter($data, static fn ($value, $key) => $key === 'ids' || $value !== null, ARRAY_FILTER_USE_BOTH);
        abort_unless(array_key_exists('stage',$data) || array_key_exists('assignee_id',$data) || array_key_exists('industry',$data),422);
        DB::transaction(function () use ($workspace,$data): void {
            $ids = DB::table('sendportal_subscribers')->where('workspace_id',$workspace)->whereIn('id',$data['ids'])->pluck('id')->all();
            abort_unless(count($ids) === count($data['ids']),404);
            foreach ($ids as $id) {
                $crm = array_intersect_key($data,['stage'=>true,'assignee_id'=>true]);
                if ($crm) DB::table('conversation_crm')->updateOrInsert(['workspace_id'=>$workspace,'subscriber_id'=>$id], $crm + ['updated_at'=>now()]);
                if (array_key_exists('industry',$data)) DB::table('lead_profiles')->updateOrInsert(['workspace_id'=>$workspace,'subscriber_id'=>$id], ['industry'=>$data['industry'],'updated_at'=>now()]);
            }
        });
        return back()->with('success','Selected leads updated.');
    }

    public function pipeline(Request $request)
    {
        $workspace = $this->workspace($request);
        $search = trim($request->validate(['search'=>['nullable','string','max:191']])['search'] ?? '');
        $query = DB::table('sendportal_subscribers as s')
            ->leftJoin('conversation_crm as c', fn ($join) => $join->on('c.subscriber_id','s.id')->on('c.workspace_id','s.workspace_id'))
            ->leftJoin('lead_profiles as p', fn ($join) => $join->on('p.subscriber_id','s.id')->on('p.workspace_id','s.workspace_id'))
            ->where('s.workspace_id',$workspace)->whereNull('p.merged_into_id')
            ->when(!AutomationController::allowed($request->user()),fn ($q) => $q->where('c.assignee_id',$request->user()->id));
        if ($search !== '') {
            $like = '%'.addcslashes($search,'\\%_').'%';
            $query->where(fn ($q) => $q->where('s.email','ilike',$like)->orWhere('p.company','ilike',$like)
                ->orWhereRaw("concat_ws(' ',s.first_name,s.last_name) ilike ?",[$like]));
        }

        // Count every visible stage first. Paging the whole board hides less recent stages.
        $stageSql = "coalesce(c.stage,'new')";
        $totals = (clone $query)->selectRaw("$stageSql as stage, count(*) as total")
            ->groupByRaw('1')->pluck('total','stage');
        $perPage = 30;
        $columns = [];
        foreach (self::STAGES as $stage) {
            $total = (int) $totals->get($stage,0);
            $key = $stage.'_page';
            $page = max(1,min((int)ceil($total/$perPage), $request->integer($key,1)));
            $cards = $total ? (clone $query)->whereRaw("$stageSql = ?",[$stage])
                ->orderByDesc('s.id')->forPage($page,$perPage)
                ->get(['s.id','s.email','s.first_name','s.last_name','p.company']) : [];
            $columns[$stage] = (new \Illuminate\Pagination\LengthAwarePaginator($cards,$total,$perPage,$page,[
                'path'=>$request->url(), 'pageName'=>$key,
            ]))->withQueryString();
        }
        return response()->view('lead-crm.pipeline',['columns'=>$columns,'search'=>$search,'stages'=>self::STAGES])
            ->header('Cache-Control','private, no-store');
    }

    public function merge(Request $request, int $subscriber)
    {
        $workspace = $this->workspace($request);
        abort_unless($this->owner($request),403);
        $target = $this->contact($request,$workspace,$subscriber);
        $sourceId = (int) $request->validate(['source_id'=>['required','integer','different:subscriber']])['source_id'];
        DB::transaction(function () use ($workspace,$subscriber,$sourceId,$request): void {
            $contacts = DB::table('sendportal_subscribers')->where('workspace_id',$workspace)->whereIn('id',[$subscriber,$sourceId])->orderBy('id')->lockForUpdate()->get();
            abort_unless($contacts->count() === 2,404);
            $target = $contacts->firstWhere('id',$subscriber);
            $source = $contacts->firstWhere('id',$sourceId);
            if (mb_strtolower($source->email) !== mb_strtolower($target->email)) throw ValidationException::withMessages(['source_id'=>'Only exact email duplicates may be linked.']);
            $targetProfile = DB::table('lead_profiles')->where('workspace_id',$workspace)->where('subscriber_id',$subscriber)->first();
            abort_if($targetProfile?->merged_into_id,409,'The target was already linked.');
            $previous = DB::table('lead_profiles')->where('workspace_id',$workspace)->where('subscriber_id',$sourceId)->first();
            abort_if($previous?->merged_into_id,409,'This lead was already linked.');
            abort_if(DB::table('lead_profiles')->where('workspace_id',$workspace)->where('merged_into_id',$sourceId)->exists(),409,'This lead already has linked records. Keep it as the primary lead.');
            if ($previous?->daily_cap !== null && ($targetProfile?->daily_cap === null || $previous->daily_cap < $targetProfile->daily_cap)) {
                DB::table('lead_profiles')->updateOrInsert(['workspace_id'=>$workspace,'subscriber_id'=>$subscriber], ['daily_cap'=>$previous->daily_cap,'updated_at'=>now()]);
            }
            DB::table('lead_profiles')->updateOrInsert(['workspace_id'=>$workspace,'subscriber_id'=>$sourceId], ['merged_into_id'=>$subscriber,'updated_at'=>now()]);
            if ($source->unsubscribed_at && !$target->unsubscribed_at) DB::table('sendportal_subscribers')->where('workspace_id',$workspace)->where('id',$subscriber)->update(['unsubscribed_at'=>$source->unsubscribed_at,'unsubscribe_event_id'=>$source->unsubscribe_event_id,'updated_at'=>now()]);
            DB::table('recipient_preferences')->where('workspace_id',$workspace)->where('subscriber_id',$sourceId)->where(fn ($q) => $q->where('newsletter_enabled',false)->orWhere('follow_up_enabled',false))->get()->each(function ($pref) use ($workspace,$subscriber): void {
                $current = DB::table('recipient_preferences')->where('workspace_id',$workspace)->where('subscriber_id',$subscriber)->first();
                DB::table('recipient_preferences')->updateOrInsert(['workspace_id'=>$workspace,'subscriber_id'=>$subscriber], ['newsletter_enabled'=>(bool)($current->newsletter_enabled ?? true) && (bool)$pref->newsletter_enabled,'follow_up_enabled'=>(bool)($current->follow_up_enabled ?? true) && (bool)$pref->follow_up_enabled,'updated_at'=>now()]);
            });
            DB::table('lead_merge_audits')->insert(['workspace_id'=>$workspace,'source_id'=>$sourceId,'target_id'=>$subscriber,'actor_id'=>$request->user()->id,'created_at'=>now()]);
        });
        return back()->with('success','Duplicate linked. Its messages and history remain on the original record. Restrictive preferences were applied to the primary lead.');
    }
}
