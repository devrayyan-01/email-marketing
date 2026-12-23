<?php

declare(strict_types=1);

namespace App\Http\Controllers\Workspaces;

use App\Http\Controllers\Controller;
use App\Services\Workspaces\WorkspaceAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class PermissionController extends Controller
{
    public function guide(Request $request)
    {
        abort_unless(WorkspaceAccess::canManage($request->user()), 404);
        return view('users.guide');
    }

    public function update(Request $request, int $id)
    {
        $data = $request->validate(['workspace_id'=>'required|integer', 'role'=>'required|in:admin,member,reviewer']);
        WorkspaceAccess::changeRole($request->user(), (int) $data['workspace_id'], $id, $data['role']);
        return back()->with('success', 'Workspace role updated.');
    }

    public function managers(Request $request)
    {
        $workspace = $request->user()->currentWorkspaceId();
        $team = DB::table('workspace_users as w')->join('users as u','u.id','w.user_id')
            ->where('w.workspace_id', $workspace)->where('w.role','member')
            ->where('u.id','!=',$request->user()->id)
            ->orderBy('u.name')->orderBy('u.id')
            ->paginate(50,['u.id','u.name','u.email','w.workspace_admin','w.automation_manager']);
        return view('users.managers', compact('team','workspace'));
    }
}
