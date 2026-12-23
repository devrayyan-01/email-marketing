<?php

declare(strict_types=1);

namespace App\Services\Workspaces;

use App\Models\User;
use Illuminate\Support\Facades\DB;

final class WorkspaceAccess
{
    public static function canManage(User $user): bool
    {
        $membership = $user->currentWorkspace()?->pivot;
        return $user->ownsCurrentWorkspace()
            || ($membership?->role === 'member' && $membership->workspace_admin);
    }

    public static function changeRole(User $actor, int $workspace, int $target, string $role): void
    {
        abort_unless($workspace === $actor->currentWorkspaceId(), 409);
        abort_unless(in_array($role, ['admin','member','reviewer'], true), 422);
        abort_if($actor->id === $target, 403);
        DB::transaction(function () use ($actor, $workspace, $target, $role) {
            $owner = DB::table('workspaces')->where('id', $workspace)->lockForUpdate()->value('owner_id');
            abort_if(!$owner || (int) $owner === $target, 403);
            $members = DB::table('workspace_users')->where('workspace_id', $workspace);
            $people = (clone $members)->whereIn('user_id', [$actor->id, $target])->lockForUpdate()->get()->keyBy('user_id');
            $from = $people->get($actor->id);
            $to = $people->get($target);
            abort_unless($from, 403);
            abort_unless($to && in_array($to->role, ['member','reviewer'], true), 404);
            if ((int) $owner !== $actor->id) {
                abort_unless($from->role === 'member' && $from->workspace_admin && $role !== 'admin'
                    && !$to->workspace_admin && !$to->automation_manager, 403);
            }
            $changes = [
                'role' => $role === 'reviewer' ? 'reviewer' : 'member',
                'workspace_admin' => $role === 'admin',
                'updated_at' => now(),
            ];
            if ($role === 'reviewer') {
                $changes['automation_manager'] = false;
                DB::table('campaign_reviewers')->where('workspace_id', $workspace)->where('user_id', $target)->delete();
            }
            $members->where('user_id', $target)->update($changes);
        }, 3);
    }
}
