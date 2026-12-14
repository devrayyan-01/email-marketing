<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class WorkflowStatusController extends Controller
{
    public function store(Request $request, string $scope)
    {
        $name = $request->validate(['name'=>['required','string','max:64']])['name'];
        $key = ['workspace_id'=>$request->user()->currentWorkspaceId(),'scope'=>$scope,'normalized'=>mb_strtolower(trim($name))];
        DB::table('workflow_statuses')->insertOrIgnore($key + ['name'=>trim($name)]);
        return back()->with('success','Status available in this workspace.');
    }

    public function assign(Request $request, string $scope, int $record)
    {
        $workspace = $request->user()->currentWorkspaceId();
        $id = $request->validate(['workflow_status_id'=>['nullable','integer','min:1']])['workflow_status_id'] ?? null;
        if ($id && !DB::table('workflow_statuses')->where('workspace_id',$workspace)->where('scope',$scope)->where('id',$id)->exists()) {
            throw ValidationException::withMessages(['workflow_status_id'=>'Choose a status in this workspace.']);
        }
        $table = $scope === 'campaign' ? 'sendportal_campaigns' : 'sendportal_subscribers';
        abort_unless(DB::table($table)->where('workspace_id',$workspace)->where('id',$record)
            ->update(['workflow_status_id'=>$id,'updated_at'=>now()]),404);
        return back()->with('success','Status updated.');
    }
}
