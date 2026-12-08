<?php

namespace App\Console\Commands;

use App\Services\WorkspaceActivity;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Broadcasting\BroadcastException;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\DB;
use PDO;

class PublishWorkspaceActivity extends Command
{
    protected $signature = 'activity:listen';
    protected $description = 'Push committed workspace totals through private Reverb channels';

    public function handle(WorkspaceActivity $activity): int
    {
        $pdo = DB::connection()->getPdo();
        $pdo->exec('LISTEN workspace_activity_changed');

        while (true) {
            $pending = DB::table('workspace_activity')->whereColumn('published', '<', 'revision')
                ->orderBy('workspace_id')->pluck('workspace_id');
            foreach ($pending as $workspace) {
                try {
                    $this->publishRevocations((int) $workspace);
                } catch (BroadcastException $exception) {
                    report($exception);
                    sleep(2);
                    continue;
                }
                if (! DB::table('workspaces')->where('id', $workspace)->exists()) {
                    DB::table('workspace_activity')->where('workspace_id', $workspace)
                        ->update(['published' => DB::raw('revision')]);
                    continue;
                }
                $snapshot = $activity->snapshot($workspace);
                $users = DB::table('workspace_users')->where('workspace_id', $workspace)->pluck('user_id');
                foreach ($users->chunk(80) as $group) {
                    $channels = $group->map(fn ($id) => new PrivateChannel("workspaces.{$workspace}.users.{$id}"))->values()->all();
                    try {
                        Broadcast::connection('reverb')->broadcast($channels, 'workspace.activity', $snapshot);
                    } catch (BroadcastException $exception) {
                        // Keep the durable revision pending while the socket server restarts.
                        report($exception);
                        sleep(2);
                        continue 2;
                    }
                }
                DB::table('workspace_activity')->where('workspace_id', $workspace)
                    ->where('published', '<', $snapshot['revision'])->update(['published' => $snapshot['revision']]);
            }
            // LISTEN wakes on commit. Periodic recovery also drains work after connection loss.
            $pdo->pgsqlGetNotify(PDO::FETCH_ASSOC, 15000);
        }
    }

    private function publishRevocations(int $workspace): void
    {
        DB::transaction(static function () use ($workspace): void {
            // A re-add deletes the pending row. Locking it prevents a concurrent
            // re-add from committing between the membership check and broadcast.
            $ids = DB::table('workspace_member_revocations')->where('workspace_id', $workspace)
                ->lockForUpdate()->pluck('user_id');
            if ($ids->isEmpty()) {
                return;
            }
            $members = DB::table('workspace_users')->where('workspace_id', $workspace)
                ->whereIn('user_id', $ids)->pluck('user_id');
            $revoked = $ids->diff($members);
            foreach ($revoked->chunk(80) as $group) {
                $channels = $group->map(fn ($id) => new PrivateChannel("workspaces.{$workspace}.users.{$id}"))->values()->all();
                Broadcast::connection('reverb')->broadcast($channels, 'workspace.revoked', ['workspace' => $workspace]);
            }
            DB::table('workspace_member_revocations')->where('workspace_id', $workspace)
                ->whereIn('user_id', $ids)->delete();
        });
    }
}
