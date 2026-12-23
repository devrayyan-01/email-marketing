<?php

declare(strict_types=1);

namespace App\Http\Controllers\Workspaces;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Workspaces\RemoveUserFromWorkspace;
use App\Services\Workspaces\WorkspaceAccess;
use Illuminate\Support\Facades\DB;
use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class WorkspaceUsersController extends Controller
{
    /** @var RemoveUserFromWorkspace */
    private $removeUserFromWorkspace;

    public function __construct(RemoveUserFromWorkspace $removeUserFromWorkspace)
    {
        $this->removeUserFromWorkspace = $removeUserFromWorkspace;
    }

    public function index(Request $request): ViewContract
    {
        $actor = $request->user();
        abort_unless(WorkspaceAccess::canManage($actor), 404);
        $workspace = $actor->currentWorkspace();
        $invites = $actor->ownsCurrentWorkspace() && $request->query('view') === 'invitations';
        $users = $invites ? null : DB::table('workspace_users as w')->join('users as u','u.id','w.user_id')
            ->where('w.workspace_id',$workspace->id)->orderByRaw('case when u.id = ? then 0 else 1 end',[$workspace->owner_id])
            ->orderBy('u.name')->orderBy('u.id')
            ->paginate(50,['u.id','u.name','u.email','w.role','w.workspace_admin','w.automation_manager']);
        return view('users.index', [
            'users' => $users, 'workspace' => $workspace,
            'invitations' => $invites ? $workspace->invitations : collect(),
        ]);
    }

    /**
     * Remove a user from the current workspace.
     */
    public function destroy(Request $request, int $userId): RedirectResponse
    {
        /* @var $requestUser \App\Models\User */
        $requestUser = $request->user();

        if ($userId === $requestUser->id) {
            return redirect()
                ->back()
                ->with('error', __('You cannot remove yourself from your own workspace.'));
        }

        $workspace = $requestUser->currentWorkspace();

        $user = $workspace->users()->whereKey($userId)->firstOrFail();

        $this->removeUserFromWorkspace->handle($user, $workspace);

        return redirect()
            ->route('users.index')
            ->with(
                'success',
                __(':user was removed from :workspace.', ['user' => $user->name, 'workspace' => $workspace->name])
            );
    }
}
