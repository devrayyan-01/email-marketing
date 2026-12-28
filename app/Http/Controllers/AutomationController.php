<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Automation\Engine;
use App\Automation\Engagement;
use Illuminate\Validation\Rule;
use App\Automation\Tree;
use App\Services\Audience\AudienceTags;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Sendportal\Base\Models\Campaign;

final class AutomationController extends Controller
{
    public static function allowed($user): bool
    {
        return $user->ownsCurrentWorkspace() || DB::table('workspace_users')
            ->where('workspace_id',$user->currentWorkspaceId())->where('user_id',$user->id)
            ->where('role','member')->where('automation_manager',true)->exists();
    }

    private function workspace(Request $request): int
    {
        abort_unless(self::allowed($request->user()),403);
        $id = $request->user()->currentWorkspaceId();
        if (!$request->isMethodSafe()) abort_unless($request->integer('workspace_id') === $id,409);
        return $id;
    }

    public function index(Request $request)
    {
        $workspace = $this->workspace($request);
        $flows = DB::table('automations as a')->where('a.workspace_id',$workspace)->where('is_template',false)
            ->leftJoin('sendportal_tags as t',fn ($q) => $q->on('a.list_id','t.id')->on('a.workspace_id','t.workspace_id'))
            ->select('a.id','a.name','a.published_at','a.active','a.version','a.start_event','a.start_tag','t.name as list_name')
            ->selectRaw('a.draft_definition is not null as has_revision')->selectSub(DB::table('automation_runs')
                ->whereColumn('automation_id','a.id')->where('status','!=','excluded')->selectRaw('count(*)'),'enrolled')
            ->orderByDesc('a.id')->paginate(50);
        return view('automations.index',compact('flows','workspace'));
    }

    public function managers(Request $request)
    {
        $workspace = $this->workspace($request);
        abort_unless($request->user()->ownsCurrentWorkspace(),403);
        $request->validate(['manager'=>'required|integer','grant'=>'required|boolean']);
        abort_if($request->integer('manager') === $request->user()->id, 403);
        $count = DB::table('workspace_users')->where('workspace_id',$workspace)->where('role','member')
            ->where('user_id',$request->integer('manager'))->update(['automation_manager'=>$request->boolean('grant')]);
        abort_unless($count,404);
        return back()->with('success','Manager access updated.');
    }

    public function templates(Request $request)
    {
        $workspace = $this->workspace($request);
        $templates = DB::table('automations')->where('workspace_id',$workspace)->where('is_template',true)->orderByDesc('id')->paginate(50);
        return view('automations.templates',compact('templates'));
    }

    public function editor(Request $request, ?int $id = null)
    {
        $workspace = $this->workspace($request);
        $automation = null;
        if ($id || $request->integer('template')) {
            $automation = DB::table('automations')->where('workspace_id',$workspace)->where('is_template',!$id)
                ->where('id',$id ?: $request->integer('template'))->first();
            abort_unless($automation,404);
            $automation->definition = json_decode($id && $automation->published_at && $automation->draft_definition
                ? $automation->draft_definition : $automation->definition,true);
            if ($id && $automation->published_at) $automation->name = $automation->draft_name ?? $automation->name;
            if ($id && $automation->draft_settings) foreach (json_decode($automation->draft_settings,true) as $key=>$value) $automation->{$key} = $value;
            if (!$id) $automation->id = null;
        }
        $lists = DB::table('sendportal_tags')->where('workspace_id',$workspace)->orderBy('name')->get(['id','name']);
        $campaigns = Campaign::where('workspace_id',$workspace)->orderByDesc('id')->get(['id','name','subject','status_id']);
        $tags = collect(AudienceTags::options($workspace))->diff(['Newsletter','Cold outreach','Qualified','Unqualified'])
            ->map(fn ($name) => (object) compact('name'))->values()->map(fn ($t) => (object)['id'=>$t->name,'name'=>$t->name]);
        $templates = DB::table('automations')->where('workspace_id',$workspace)->where('is_template',true)
            ->orderBy('name')->get(['id','name','definition','start_event','start_tag','include_existing'])->each(function ($t) { $t->definition=json_decode($t->definition,true); });
        $members = DB::table('workspace_users as wu')->join('users as u','u.id','wu.user_id')
            ->where('wu.workspace_id',$workspace)->orderBy('u.name')->get(['u.id','u.name']);
        return view('automations.editor',compact('automation','lists','campaigns','tags','templates','members'));
    }

    public function save(Request $request, ?int $id = null)
    {
        $workspace = $this->workspace($request);
        $request->mergeIfMissing(['goal'=>null,'working_hours_only'=>false,'weekends_allowed'=>true,
            'workday_start'=>'09:00','workday_end'=>'17:00']);
        $request->validate(['intent'=>'required|in:save,template','name'=>'required|string|max:120',
            'start_event'=>['sometimes',Rule::in(array_keys(Engagement::STARTS))],
            'start_tag'=>'required_if:start_event,tag_added,tag_removed|nullable|string|max:100',
            'definition'=>'required|string|max:64000','list_id'=>'required_unless:intent,template|nullable|integer',
            'goal'=>'nullable|in:replied,signup,purchase,customer','working_hours_only'=>'nullable|boolean',
            'weekends_allowed'=>'nullable|boolean','workday_start'=>'required|date_format:H:i',
            'workday_end'=>'required|date_format:H:i|after:workday_start']);
        $template = $request->input('intent') === 'template';
        $list = $template ? null : $request->integer('list_id');
        if (!$template && !DB::table('sendportal_tags')->where('workspace_id',$workspace)->where('id',$list)->exists()) {
            throw ValidationException::withMessages(['list_id'=>'Select a list from this workspace.']);
        }
        try {
            $nodes = Tree::parse($request->input('definition'), Campaign::where('workspace_id',$workspace)->pluck('id')->all());
        } catch (\InvalidArgumentException $e) {
            throw ValidationException::withMessages(['definition'=>$e->getMessage()]);
        }
        $start = $request->input('start_event','listed');
        $tag = in_array($start,['tag_added','tag_removed'],true) ? trim($request->input('start_tag')) : null;
        $row = ['start_event'=>$start,'start_tag'=>$tag,'name'=>$request->input('name'),'list_id'=>$list,'include_existing'=>$request->boolean('include_existing'),
            'goal'=>$request->input('goal') ?: null,'working_hours_only'=>$request->boolean('working_hours_only'),
            'weekends_allowed'=>$request->boolean('weekends_allowed'),'workday_start'=>$request->input('workday_start'),
            'workday_end'=>$request->input('workday_end'),
            'definition'=>json_encode($nodes,JSON_THROW_ON_ERROR),'updated_at'=>now('UTC')];
        if ($id && !$template) {
            $query = DB::table('automations')->where('workspace_id',$workspace)->where('id',$id)->where('is_template',false);
            $flow = (clone $query)->first();
            abort_unless($flow,404);
            if ($flow->published_at) {
                abort_unless($request->filled('draft_revision') && $request->integer('draft_revision') === (int)$flow->draft_revision,409);
                abort_unless($request->integer('list_id') === (int)$flow->list_id
                    && $request->boolean('include_existing') === (bool)$flow->include_existing
                    && $start === $flow->start_event && $tag === $flow->start_tag,409);
                abort_unless((clone $query)->where('draft_revision',$flow->draft_revision)->update([
                    'draft_name'=>$row['name'],'draft_definition'=>$row['definition'],
                    'draft_settings'=>json_encode(array_intersect_key($row,array_flip(['goal','working_hours_only','weekends_allowed','workday_start','workday_end'])),JSON_THROW_ON_ERROR),
                    'draft_base_version'=>$flow->version,'draft_revision'=>DB::raw('draft_revision+1'),
                    'updated_at'=>now('UTC'),
                ]),409);
            } else {
                abort_unless((clone $query)->whereNull('published_at')->update($row),409);
            }
        } else {
            DB::table('automations')->insert($row+['workspace_id'=>$workspace,'is_template'=>$template,'created_at'=>now('UTC')]);
        }
        return redirect()->route($template ? 'automations.templates' : ($id && isset($flow) && $flow->published_at ? 'automations.edit' : 'automations.index'),
            $template ? [] : ($id && isset($flow) && $flow->published_at ? [$id] : []))
            ->with('success',$template ? 'Template saved.' : ($id && isset($flow) && $flow->published_at ? 'Draft saved. Publish it when ready.' : 'Automation saved.'));
    }

    public function publish(Request $request, int $id)
    {
        $workspace = $this->workspace($request);
        $request->validate(['choice'=>'required|in:continue,hold','draft_revision'=>'required|integer|min:1']);
        DB::transaction(function () use ($workspace,$id,$request): void {
            $query = DB::table('automations')->where('workspace_id',$workspace)->where('id',$id)->where('is_template',false);
            $flow = (clone $query)->lockForUpdate()->first();
            abort_unless($flow && $flow->published_at,404);
            abort_unless($flow->draft_definition && (int)$flow->draft_revision === $request->integer('draft_revision')
                && (int)$flow->draft_base_version === (int)$flow->version,409);
            $revised = clone $flow;
            $revised->name = $flow->draft_name;
            $revised->definition = $flow->draft_definition;
            foreach (json_decode($flow->draft_settings ?: '{}',true) as $key=>$value) $revised->{$key} = $value;
            Engine::validatePublish($revised);
            if ($request->input('choice') === 'hold') {
                DB::table('automation_runs')->where('automation_id',$id)
                    ->whereIn('status',['approval','running','queued','waiting','paused'])
                    ->update(['version_paused'=>true,'revision'=>DB::raw('revision+1'),'updated_at'=>now('UTC')]);
            }
            $settings = json_decode($flow->draft_settings ?: '{}',true);
            $query->update(['name'=>$flow->draft_name,'definition'=>$flow->draft_definition,
                'draft_name'=>null,'draft_definition'=>null,'draft_settings'=>null,'draft_base_version'=>null,
                'draft_revision'=>DB::raw('draft_revision+1'),'version'=>DB::raw('version+1'),
                'active'=>true,'updated_at'=>now('UTC')]+$settings);
        },3);
        return redirect()->route('automations.runs',$id)->with('success',
            $request->input('choice') === 'hold' ? 'New version published. Existing runs are held.' : 'New version published. Existing runs remain on their original paths.');
    }

    public function release(Request $request, int $id)
    {
        $workspace = $this->workspace($request);
        DB::transaction(function () use ($workspace,$id): void {
            $flow = DB::table('automations')->where('workspace_id',$workspace)->where('id',$id)
                ->where('is_template',false)->lockForUpdate()->first();
            abort_unless($flow && $flow->published_at,404);
            DB::table('automation_runs')->where('automation_id',$id)->where('version_paused',true)
                ->update(['version_paused'=>false,'revision'=>DB::raw('revision+1'),'updated_at'=>now('UTC')]);
            if ($flow->active) Engine::resume($flow);
        },3);
        return back()->with('success','Held runs released onto their saved original paths.');
    }

    public function toggle(Request $request, int $id)
    {
        $workspace = $this->workspace($request);
        $request->validate(['active'=>'required|boolean']);
        DB::transaction(function () use ($workspace,$id,$request) {
            $query = DB::table('automations')->where('workspace_id',$workspace)->where('is_template',false)->where('id',$id);
            $flow = (clone $query)->lockForUpdate()->first();
            abort_unless($flow,404);
            $active = $request->boolean('active');
            if ($active === $flow->active) return;
            if ($active) {
                Engine::validatePublish($flow);
                if (!$flow->published_at && $flow->start_event==='listed' && !$flow->include_existing) Engine::enroll($flow,true);
                Engine::resume($flow);
            }
            $query->update(['active'=>$active,'published_at'=>$flow->published_at ?: now('UTC'),
                'version'=>$flow->published_at ? $flow->version : 1,'updated_at'=>now('UTC')]);
        });
        return back()->with('success','Automation status updated.');
    }

    public function results(Request $request, int $id)
    {
        $workspace = $this->workspace($request);
        $flow = DB::table('automations')->where('workspace_id',$workspace)->where('id',$id)->first();
        abort_unless($flow,404);
        // Exclude exit markers so a stop is never counted as progression.
        $path = DB::table('automation_run_events')->where('automation_id',$id)->whereNotNull('step_key')
            ->select('id','run_id','step_key','step_type','outcome')
            ->selectRaw('lead(id) over (partition by run_id order by id) as next_event');
        $steps = DB::query()->fromSub($path,'path')->groupBy('step_key','step_type')
            ->select('step_key','step_type')->orderByRaw('min(id)')
            ->selectRaw('count(distinct run_id) as reached, count(distinct run_id) filter (where outcome = ?) as completed,
                count(distinct run_id) filter (where next_event is not null) as progressed',['completed'])->get();
        return view('automations.results',compact('flow','steps'));
    }

    public function runs(Request $request, int $id)
    {
        $workspace = $this->workspace($request);
        $flow = DB::table('automations')->where('workspace_id',$workspace)->where('id',$id)->first();
        abort_unless($flow,404);
        $runs = DB::table('automation_runs')->where('automation_id',$id)->where('status','!=','excluded')
            ->orderByRaw("case when status='approval' then 0 else 1 end")->orderByDesc('id')->paginate(100);
        $heldCount = DB::table('automation_runs')->where('automation_id',$id)->where('version_paused',true)->count();
        $enrolled = DB::table('automation_runs')->where('automation_id',$id)->where('status','!=','excluded')->count();
        $converted = DB::table('automation_runs')->where('automation_id',$id)->where('detail','Goal reached')->count();
        return view('automations.runs',compact('flow','runs','workspace','heldCount','enrolled','converted'));
    }

    public function decision(Request $request, int $id, int $run)
    {
        $workspace = $this->workspace($request);
        $request->validate(['action'=>'required|in:approve,stop,pause,resume','revision'=>'required|integer']);
        abort_unless(DB::table('automations')->where('workspace_id',$workspace)->where('id',$id)->exists(),404);
        $q = DB::table('automation_runs')->where('automation_id',$id)->where('id',$run)->where('revision',$request->integer('revision'));
        $action = $request->input('action');
        $approve = $action === 'approve';
        if ($approve) $q->where('version_paused',false);
        if ($action === 'resume') $q->where('lead_paused',true);
        if ($action === 'pause') $q->where('lead_paused',false);
        $q->whereIn('status',$approve ? ['approval'] : ['approval','running','queued','waiting','paused']);
        $fields = ['revision'=>DB::raw('revision+1'),'updated_at'=>now('UTC')];
        if ($action === 'approve') $fields += ['status'=>'running','approved_by'=>$request->user()->id,'detail'=>'Approved','due_at'=>now('UTC')];
        if ($action === 'stop') $fields += ['status'=>'stopped','lead_paused'=>false,'detail'=>'Removed manually','due_at'=>null,'completed_at'=>now('UTC')];
        if ($action === 'pause') $fields += ['lead_paused'=>true,'detail'=>'Paused manually'];
        // Wait steps are consumed when scheduled. Keep their deadline or the next
        // tick would skip the remaining delay. Overdue runs are already eligible.
        if ($action === 'resume') $fields += ['lead_paused'=>false,'detail'=>'Resumed manually'];
        DB::transaction(function () use ($q, $fields, $id, $run, $action, $request, $workspace) {
            abort_unless($q->update($fields),409);
            DB::table('automation_run_events')->insert(['automation_id'=>$id,'run_id'=>$run,
                'subscriber_id'=>DB::table('automation_runs')->where('id',$run)->value('subscriber_id'),
                'step_type'=>'control','outcome'=>$action,'detail'=>'By team member '.$request->user()->id,
                'created_at'=>now('UTC')]);
            if ($action === 'resume') {
                $flow = DB::table('automations')->where('workspace_id',$workspace)->where('id',$id)->where('active',true)->first();
                if ($flow) Engine::resume($flow, $run);
            }
        });
        return back()->with('success','Run updated.');
    }

    public function history(Request $request, int $id, int $run)
    {
        $workspace = $this->workspace($request);
        $flow = DB::table('automations')->where('workspace_id',$workspace)->where('id',$id)->first();
        abort_unless($flow,404);
        $leadRun = DB::table('automation_runs')->where('automation_id',$id)->where('id',$run)->first();
        abort_unless($leadRun,404);
        $events = DB::table('automation_run_events')->where('automation_id',$id)->where('run_id',$run)->orderByDesc('id')->paginate(100);
        return view('automations.history',compact('flow','leadRun','events'));
    }

    public function simulate(Request $request, int $id)
    {
        $workspace = $this->workspace($request);
        $flow = DB::table('automations')->where('workspace_id',$workspace)->where('id',$id)->where('is_template',false)->first();
        abort_unless($flow,404);
        $lead = null;
        $preview = [];
        if ($request->filled('subscriber_id')) {
            $request->validate(['subscriber_id'=>'required|integer|min:1']);
            $lead = DB::table('sendportal_subscribers')->where('workspace_id',$workspace)->where('id',$request->integer('subscriber_id'))->first();
            abort_unless($lead,404);
            $preview = Engine::simulate($flow,$lead);
        }
        return view('automations.simulate',compact('flow','lead','preview'));
    }
}
