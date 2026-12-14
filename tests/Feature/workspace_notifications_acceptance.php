<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Str;
use App\Console\Commands\PublishWorkspaceActivity;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$assert = static function (bool $condition, string $reason): void {
    if (! $condition) {
        throw new RuntimeException($reason);
    }
};
$revision = static fn (int $workspace): int => (int) (DB::table('workspace_activity')
    ->where('workspace_id', $workspace)->value('revision') ?? 0);

DB::beginTransaction();
$failure = null;
try {
    $user = DB::table('users')->insertGetId([
        'name' => 'Push acceptance', 'email' => 'push-'.Str::uuid().'@example.invalid',
        'password' => 'unused-in-this-test', 'email_verified_at' => now(),
        'created_at' => now(), 'updated_at' => now(),
    ]);
    $workspaceA = DB::table('workspaces')->insertGetId([
        'owner_id' => $user, 'name' => 'Push A', 'created_at' => now(), 'updated_at' => now(),
    ]);
    $workspaceB = DB::table('workspaces')->insertGetId([
        'owner_id' => $user, 'name' => 'Push B', 'created_at' => now(), 'updated_at' => now(),
    ]);
    $startA = $revision($workspaceA);
    $startB = $revision($workspaceB);
    DB::table('workflow_statuses')->insert([
        'workspace_id' => $workspaceA, 'scope' => 'contact', 'name' => 'Qualified', 'normalized' => 'qualified',
    ]);
    $assert($revision($workspaceA) === $startA + 1 && $revision($workspaceB) === $startB,
        'new status did not notify just its workspace');
    $startA = $revision($workspaceA);

    $template = DB::table('sendportal_templates')->insertGetId([
        'workspace_id' => $workspaceA, 'name' => 'Initial', 'content' => '<p>Draft</p>',
        'created_at' => now(), 'updated_at' => now(),
    ]);
    $assert($revision($workspaceA) === $startA + 1 && $revision($workspaceB) === $startB,
        'template insert notified the wrong workspace');
    DB::table('sendportal_templates')->where('id', $template)->update(['name' => 'Edited']);
    $assert($revision($workspaceA) === $startA + 2, 'template update did not increment revision');

    DB::beginTransaction();
    DB::table('sendportal_templates')->where('id', $template)->update(['name' => 'Rolled back']);
    $assert($revision($workspaceA) === $startA + 3, 'transactional mutation did not increment revision');
    DB::rollBack();
    $assert($revision($workspaceA) === $startA + 2, 'rolled-back mutation left a pending revision');

    $campaign = DB::table('sendportal_campaigns')->insertGetId([
        'workspace_id' => $workspaceA, 'name' => 'Tagged', 'status_id' => 1,
        'created_at' => now(), 'updated_at' => now(),
    ]);
    $tag = DB::table('sendportal_tags')->insertGetId([
        'workspace_id' => $workspaceA, 'name' => 'Push tag',
        'created_at' => now(), 'updated_at' => now(),
    ]);
    $beforeJoin = $revision($workspaceA);
    $join = DB::table('sendportal_campaign_tag')->insertGetId([
        'campaign_id' => $campaign, 'tag_id' => $tag,
        'created_at' => now(), 'updated_at' => now(),
    ]);
    $assert($revision($workspaceA) === $beforeJoin + 1 && $revision($workspaceB) === $startB,
        'campaign-tag change did not resolve its parent workspace');
    DB::table('sendportal_campaign_tag')->where('id', $join)->delete();
    $assert($revision($workspaceA) === $beforeJoin + 2, 'campaign-tag delete did not notify');

    foreach ([$workspaceA, $workspaceB] as $workspace) {
        DB::table('workspace_users')->insert([
            'workspace_id' => $workspace, 'user_id' => $user, 'role' => 'owner',
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }
    $beforeProfileA = $revision($workspaceA);
    $beforeProfileB = $revision($workspaceB);
    DB::table('users')->where('id', $user)->update(['name' => 'Renamed member']);
    $assert($revision($workspaceA) === $beforeProfileA + 1
        && $revision($workspaceB) === $beforeProfileB + 1,
        'member profile change did not notify each joined workspace');
    DB::table('workspace_users')->where('workspace_id', $workspaceA)->where('user_id', $user)->delete();
    $assert($revision($workspaceA) === $beforeProfileA + 2
        && $revision($workspaceB) === $beforeProfileB + 1,
        'membership removal leaked into another workspace');
    $assert(DB::table('workspace_member_revocations')->where('workspace_id', $workspaceA)
        ->where('user_id', $user)->exists(), 'membership removal did not queue a revocation');
    DB::table('workspace_users')->insert([
        'workspace_id' => $workspaceA, 'user_id' => $user, 'role' => 'member',
        'created_at' => now(), 'updated_at' => now(),
    ]);
    $assert(! DB::table('workspace_member_revocations')->where('workspace_id', $workspaceA)
        ->where('user_id', $user)->exists(), 'restored membership did not cancel its revocation');
    DB::table('workspace_users')->where('workspace_id', $workspaceA)->where('user_id', $user)->delete();

    $beforeSettings = $revision($workspaceB);
    DB::table('workspaces')->where('id', $workspaceB)->update(['name' => 'Renamed workspace']);
    $assert($revision($workspaceB) === $beforeSettings + 1, 'workspace setting change did not notify');

    $beforeUsageA = $revision($workspaceA);
    $beforeUsageB = $revision($workspaceB);
    $usageDate = now('UTC')->toDateString();
    $usage = DB::table('outreach_daily_usage')->where('usage_date', $usageDate)->first();
    if ($usage) {
        DB::table('outreach_daily_usage')->where('usage_date', $usageDate)
            ->update(['sent_count' => (int) $usage->sent_count + 1]);
    } else {
        DB::table('outreach_daily_usage')->insert(['usage_date' => $usageDate, 'sent_count' => 1]);
    }
    $assert($revision($workspaceA) === $beforeUsageA + 1
        && $revision($workspaceB) === $beforeUsageB + 1,
        'shared daily sending usage did not notify both workspaces');

    DB::table('sendportal_templates')->where('id', $template)->delete();
    $assert($revision($workspaceA) === $beforeProfileA + 6, 'template delete did not notify');

    // The listener's delivery method emits only a workspace identifier to a
    // removed member and works even after the workspace itself is deleted.
    DB::table('workspaces')->where('id', $workspaceA)->delete();
    $events = [];
    $transport = new class($events) {
        public function __construct(private array &$events) {}
        public function broadcast($channels, $event, $payload): void
        {
            $this->events[] = compact('channels', 'event', 'payload');
        }
    };
    $manager = new class($transport) {
        public function __construct(private object $transport) {}
        public function connection($name): object { return $this->transport; }
    };
    $originalBroadcast = Broadcast::getFacadeRoot();
    Broadcast::swap($manager);
    try {
        $publish = new ReflectionMethod(PublishWorkspaceActivity::class, 'publishRevocations');
        $publish->invoke(app(PublishWorkspaceActivity::class), $workspaceA);
    } finally {
        Broadcast::swap($originalBroadcast);
    }
    $assert(count($events) === 1 && $events[0]['event'] === 'workspace.revoked'
        && $events[0]['payload'] === ['workspace' => $workspaceA]
        && count($events[0]['channels']) === 1
        && str_contains($events[0]['channels'][0]->name, ".users.{$user}"),
        'revocation delivery leaked data or targeted the wrong member');
    $assert(! DB::table('workspace_member_revocations')->where('workspace_id', $workspaceA)->exists(),
        'delivered revocation remained pending');
} catch (Throwable $e) {
    $failure = $e;
} finally {
    DB::rollBack();
}
if ($failure) {
    fwrite(STDERR, 'workspace notification acceptance failed: '.$failure->getMessage()."\n");
    exit(1);
}
echo "workspace notification acceptance passed\n";
