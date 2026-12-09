<?php

declare(strict_types=1);

use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Sendportal\Base\Models\Campaign;
use Sendportal\Base\Models\CampaignStatus;
use Sendportal\Base\Models\EmailService;
use Sendportal\Base\Models\EmailServiceType;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$input = json_decode(stream_get_contents(STDIN), true, 512, JSON_THROW_ON_ERROR);
$run = (string) ($input['run'] ?? '');
if (! preg_match('/^[0-9a-f]{12}$/', $run)) {
    throw new InvalidArgumentException('Invalid fixture identifier');
}
$email = 'editor-'.$run.'@example.invalid';

if (($input['action'] ?? '') === 'create') {
    $result = DB::transaction(static function () use ($email, $run, $input): array {
        $user = User::create([
            'name' => 'Editor acceptance',
            'email' => $email,
            'password' => Hash::make((string) $input['password']),
            'email_verified_at' => now(),
        ]);
        $workspace = Workspace::create(['name' => 'Editor acceptance '.$run, 'owner_id' => $user->id]);
        $workspace->users()->attach($user->id, ['role' => 'owner']);
        $user->current_workspace_id = $workspace->id;
        $user->save();
        EmailService::forceCreate([
            'workspace_id' => $workspace->id, 'name' => 'Local preview',
            'type_id' => EmailServiceType::SMTP, 'settings' => ['host' => 'mailpit', 'port' => 1025],
        ]);
        $campaign = Campaign::create([
            'workspace_id' => $workspace->id,
            'name' => 'Visual editor smoke',
            'status_id' => CampaignStatus::STATUS_DRAFT,
            'subject' => 'Visual editor smoke',
            'content' => '<div><h1>Original headline</h1><p>Original message.</p></div>',
            'from_name' => 'Editor acceptance',
            'from_email' => $email,
        ]);
        return ['email' => $email, 'campaign' => $campaign->id];
    });
    echo json_encode($result, JSON_THROW_ON_ERROR);
    exit;
}

if (($input['action'] ?? '') === 'destroy') {
    DB::transaction(static function () use ($email): void {
        $user = User::query()->where('email', $email)->first();
        if (! $user) {
            return;
        }
        $workspaces = Workspace::query()->where('owner_id', $user->id)->get();
        foreach ($workspaces as $workspace) {
            $campaignIds = Campaign::query()->where('workspace_id', $workspace->id)->pluck('id');
            DB::table('campaign_review_requests')->where('workspace_id', $workspace->id)->delete();
            DB::table('campaign_design_versions')->where('workspace_id', $workspace->id)->delete();
            DB::table('campaign_editor_assets')->where('workspace_id', $workspace->id)->delete();
            Campaign::query()->whereIn('id', $campaignIds)->delete();
            EmailService::where('workspace_id', $workspace->id)->delete();
            DB::table('workspace_users')->where('workspace_id', $workspace->id)->delete();
            $workspace->delete();
        }
        $user->delete();
    });
    echo "{}";
    exit;
}

throw new InvalidArgumentException('Unknown fixture action');
