<?php

declare(strict_types=1);

// Disposable preview only. Use a fresh database and never create a sending service.
use App\Automation\Engine;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

require dirname(__DIR__, 2).'/vendor/autoload.php';
(require dirname(__DIR__, 2).'/bootstrap/app.php')->make(Kernel::class)->bootstrap();

if (getenv('QA_SIMULATION') !== '1' || config('app.url') !== 'https://localhost:19448'
    || config('delivery.external') || DB::table('sendportal_email_services')->exists()
    || DB::table('sendportal_campaigns')->exists() || DB::table('sendportal_subscribers')->exists()) {
    throw new RuntimeException('Requires an empty, isolated preview on port 19448.');
}
DB::transaction(function () {
    $workspace = User::where('email', 'owner@example.test')->sole()->currentWorkspaceId();
    $now = now('UTC');
    $scope = ['workspace_id' => $workspace];
    // Placeholder IDs have no matching SMTP services on this isolated preview.
    foreach ([8 => 'qa@example.test', 9 => 'test@example.test'] as $service => $address) {
        DB::table('mailbox_connections')->insert($scope + [
            'email_service_id' => $service, 'provider' => 'custom', 'address' => $address,
            'label' => 'Preview '.$service, 'warmup_days' => $service === 8 ? 8 : 0,
            'warmup_last_day' => $service === 8 ? $now->copy()->subDay()->toDateString() : null,
        ]);
    }
    $reviewer = User::create(['name' => 'Test reviewer', 'email' => 'reviewer@example.test',
        'password' => bcrypt(Str::random(48)), 'email_verified_at' => $now, 'locale' => 'en']);
    // Workspace reviewers already have review access. Draft-specific access goes to members.
    DB::table('workspace_users')->insert($scope + ['user_id' => $reviewer->id, 'role' => 'member']);
    DB::table('campaign_folders')->insert($scope + ['name' => 'Autumn']);
    DB::table('workflow_statuses')->insert($scope + ['name' => 'Ready', 'normalized' => 'ready', 'scope' => 'campaign']);
    for ($i = 1; $i <= 103; $i++) {
        DB::table('sendportal_campaigns')->insert($scope + [
            'name' => sprintf('Test draft %03d', $i), 'subject' => 'Newsletter '.$i,
            'status_id' => 1, 'save_as_draft' => true, 'send_to_all' => false,
            'created_at' => $now, 'updated_at' => $now,
        ]);
    }
    $list = DB::table('sendportal_tags')->insertGetId($scope + ['name' => 'Control group', 'purpose' => 'mixed']);
    foreach (['waiting', 'customer'] as $name) {
        $lead = DB::table('sendportal_subscribers')->insertGetId($scope + [
            'hash' => (string) Str::uuid(), 'email' => $name.'@example.test', 'created_at' => $now, 'updated_at' => $now,
        ]);
        DB::table('sendportal_tag_subscriber')->insert(['tag_id' => $list, 'subscriber_id' => $lead]);
        if ($name === 'customer') {
            DB::table('conversation_crm')->insert($scope + ['subscriber_id' => $lead, 'stage' => 'customer']);
        }
    }
    $id = DB::table('automations')->insertGetId($scope + [
        'name' => 'Check goals', 'list_id' => $list, 'active' => true, 'goal' => 'customer',
        'definition' => json_encode([['type' => 'wait', 'minutes' => 4320], ['type' => 'stop']]),
        'created_at' => $now, 'updated_at' => $now,
    ]);
    Engine::enroll(DB::table('automations')->find($id));
    foreach (DB::table('automation_runs')->where('automation_id', $id)->pluck('id') as $run) {
        Engine::tick($run);
    }
    echo "Created 103 drafts and journey $id\n";
});
