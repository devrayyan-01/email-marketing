<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Automation\Engine;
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
            ->select('a.*','t.name as list_name')->selectSub(DB::table('automation_runs')
                ->whereColumn('automation_id','a.id')->where('status','!=','excluded')->selectRaw('count(*)'),'enrolled')
            ->orderByDesc('a.id')->paginate(50);
        $team = $request->user()->ownsCurrentWorkspace() ? DB::table('workspace_users as w')
            ->join('users as u','u.id','w.user_id')->where('workspace_id',$workspace)->where('role','member')
            ->get(['u.id','u.email','w.automation_manager']) : collect();
        return view('automations.index',compact('flows','team','workspace'));
    }

    public function managers(Request $request)
    {
        $workspace = $this->workspace($request);
        abort_unless($request->user()->ownsCurrentWorkspace(),403);
        $request->validate(['manager'=>'required|integer','grant'=>'required|boolean']);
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
            if (!$id) $automation->id = null;
        }
        $lists = DB::table('sendportal_tags')->where('workspace_id',$workspace)->orderBy('name')->get(['id','name']);
        $campaigns = Campaign::where('workspace_id',$workspace)->orderByDesc('id')->get(['id','name','subject','status_id']);
        $tags = collect(AudienceTags::options($workspace))->diff(['Newsletter','Cold outreach','Qualified','Unqualified'])
            ->map(fn ($name) => (object) compact('name'))->values()->map(fn ($t) => (object)['id'=>$t->name,'name'=>$t->name]);
        $templates = DB::table('automations')->where('workspace_id',$workspace)->where('is_template',true)
            ->orderBy('name')->get(['id','name','definition'])->each(function ($t) { $t->definition=json_decode($t->definition,true); });
        return view('automations.editor',compact('automation','lists','campaigns','tags','templates'));
    }

    public function save(Request $request, ?int $id = null)
    {
        $workspace = $this->workspace($request);
        $request->validate(['intent'=>'required|in:save,template','name'=>'required|string|max:120',
            'definition'=>'required|string|max:64000','list_id'=>'required_unless:intent,template|nullable|integer']);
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
        $row = ['name'=>$request->input('name'),'list_id'=>$list,'include_existing'=>$request->boolean('include_existing'),
            'definition'=>json_encode($nodes,JSON_THROW_ON_ERROR),'updated_at'=>now('UTC')];
        if ($id && !$template) {
            $query = DB::table('automations')->where('workspace_id',$workspace)->where('id',$id)->where('is_template',false);
            $flow = (clone $query)->first();
            abort_unless($flow,404);
            if ($flow->published_at) {
                abort_unless($request->filled('draft_revision') && $request->integer('draft_revision') === (int)$flow->draft_revision,409);
                abort_unless($request->integer('list_id') === (int)$flow->list_id
                    && $request->boolean('include_existing') === (bool)$flow->include_existing,409);
                abort_unless((clone $query)->where('draft_revision',$flow->draft_revision)->update([
                    'draft_name'=>$row['name'],'draft_definition'=>$row['definition'],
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
            Engine::validatePublish($revised);
            if ($request->input('choice') === 'hold') {
                DB::table('automation_runs')->where('automation_id',$id)
                    ->whereIn('status',['approval','running','queued','waiting','paused'])
                    ->update(['version_paused'=>true,'revision'=>DB::raw('revision+1'),'updated_at'=>now('UTC')]);
            }
            $query->update(['name'=>$flow->draft_name,'definition'=>$flow->draft_definition,
                'draft_name'=>null,'draft_definition'=>null,'draft_base_version'=>null,
                'draft_revision'=>DB::raw('draft_revision+1'),'version'=>DB::raw('version+1'),
                'active'=>true,'updated_at'=>now('UTC')]);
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
                if (!$flow->published_at && !$flow->include_existing) Engine::enroll($flow,true);
                Engine::resume($flow);
            }
            $query->update(['active'=>$active,'published_at'=>$flow->published_at ?: now('UTC'),
                'version'=>$flow->published_at ? $flow->version : 1,'updated_at'=>now('UTC')]);
        });
        return back()->with('success','Automation status updated.');
    }

    public function runs(Request $request, int $id)
    {
        $workspace = $this->workspace($request);
        $flow = DB::table('automations')->where('workspace_id',$workspace)->where('id',$id)->first();
        abort_unless($flow,404);
        $runs = DB::table('automation_runs')->where('automation_id',$id)->where('status','!=','excluded')
            ->orderByRaw("case when status='approval' then 0 else 1 end")->orderByDesc('id')->paginate(50);
        $heldCount = DB::table('automation_runs')->where('automation_id',$id)->where('version_paused',true)->count();
        return view('automations.runs',compact('flow','runs','workspace','heldCount'));
    }

    public function decision(Request $request, int $id, int $run)
    {
        $workspace = $this->workspace($request);
        $request->validate(['action'=>'required|in:approve,stop','revision'=>'required|integer']);
        abort_unless(DB::table('automations')->where('workspace_id',$workspace)->where('id',$id)->exists(),404);
        $q = DB::table('automation_runs')->where('automation_id',$id)->where('id',$run)->where('revision',$request->integer('revision'));
        $approve = $request->input('action') === 'approve';
        if ($approve) $q->where('version_paused',false);
        $q->whereIn('status',$approve ? ['approval'] : ['approval','running','queued','waiting','paused']);
        abort_unless($q->update(['status'=>$approve ? 'running':'stopped','approved_by'=>$request->user()->id,
            'detail'=>$approve?'Approved':'Stopped manually','revision'=>DB::raw('revision+1'),'due_at'=>now('UTC'),'updated_at'=>now('UTC')]),409);
        return back()->with('success','Run updated.');
    }
}
