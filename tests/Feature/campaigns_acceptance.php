<?php

declare(strict_types=1);

use App\Services\CampaignWorkbench;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Sendportal\Base\Models\Campaign;
use Sendportal\Base\Models\Message;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$assert = static function (bool $condition, string $reason): void {
    if (! $condition) {
        throw new RuntimeException($reason);
    }
};

CarbonImmutable::setTestNow(CarbonImmutable::now()->startOfDay()->addHours(12));
$today = CarbonImmutable::now();
DB::beginTransaction();
$failure = null;
$fakePaths = [];
try {
    $workspace = random_int(900000000, 999000000);
    $other = $workspace + 1;

    $service = static function (int $id): int {
        return DB::table('sendportal_email_services')->insertGetId([
            'workspace_id' => $id, 'name' => 'Campaign acceptance SMTP', 'type_id' => 6,
            'settings' => encrypt('{}'), 'created_at' => now(), 'updated_at' => now(),
        ]);
    };
    $makeCampaign = static function (int $id, int $serviceId, string $name, string $subject,
        int $status, CarbonImmutable $created): int {
        return DB::table('sendportal_campaigns')->insertGetId([
            'workspace_id' => $id, 'name' => $name, 'subject' => $subject,
            'status_id' => $status, 'email_service_id' => $serviceId,
            'content' => '<p>Local acceptance</p>', 'from_name' => 'Acceptance',
            'from_email' => 'sender@example.invalid', 'created_at' => $created, 'updated_at' => $created,
        ]);
    };
    $leftService = $service($workspace);
    $rightService = $service($other);
    $draft = $makeCampaign($workspace, $leftService, 'Current draft', 'Draft subject', 1, $today);
    $oldDraft = $makeCampaign($workspace, $leftService, 'Older draft', 'Older subject', 1, $today->subDays(10));
    $ancientDraft = $makeCampaign($workspace, $leftService, 'Ancient draft', 'Ancient subject', 1, $today->subDays(120));
    $sequence = $makeCampaign($workspace, $leftService, 'Sequence campaign', 'Special sequence subject', 4, $today->subDays(40));
    $welcome = $makeCampaign($workspace, $leftService, 'Welcome campaign', 'Welcome subject', 4, $today->subDay());
    $foreign = $makeCampaign($other, $rightService, 'Foreign campaign', 'Special sequence subject', 4, $today);

    $subscriber = static function (int $id): int {
        return DB::table('sendportal_subscribers')->insertGetId([
            'workspace_id' => $id, 'hash' => (string) Str::uuid(),
            'email' => "campaigns-{$id}@example.invalid", 'created_at' => now(), 'updated_at' => now(),
        ]);
    };
    $leftSubscriber = $subscriber($workspace);
    $rightSubscriber = $subscriber($other);
    $makeMessage = static function (int $id, int $subscriberId, int $campaignId, CarbonImmutable $sent,
        ?CarbonImmutable $delivered = null, ?CarbonImmutable $opened = null,
        ?CarbonImmutable $clicked = null): void {
        $message = Message::create([
            'workspace_id' => $id, 'subscriber_id' => $subscriberId,
            'source_type' => Campaign::class, 'source_id' => $campaignId,
            'recipient_email' => "campaigns-{$id}@example.invalid",
            'subject' => 'Campaign acceptance', 'from_name' => 'Acceptance',
            'from_email' => 'sender@example.invalid',
        ]);
        DB::table('sendportal_messages')->where('id', $message->id)->update([
            'sent_at' => $sent, 'delivered_at' => $delivered,
            'opened_at' => $opened, 'clicked_at' => $clicked,
        ]);
    };
    $makeMessage($workspace, $leftSubscriber, $sequence, $today, $today, $today, $today);
    $makeMessage($workspace, $leftSubscriber, $welcome, $today->subDay(), $today->subDay());
    $makeMessage($other, $rightSubscriber, $foreign, $today, $today, $today, $today);

    $sequenceId = DB::table('outreach_sequences')->insertGetId([
        'workspace_id' => $workspace, 'name' => 'Acceptance sequence', 'active' => true,
        'created_at' => now(), 'updated_at' => now(),
    ]);
    DB::table('outreach_sequence_steps')->insert([
        'sequence_id' => $sequenceId, 'campaign_id' => $sequence,
        'position' => 1, 'delay_hours' => 0, 'created_at' => now(), 'updated_at' => now(),
    ]);
    $formId = DB::table('audience_forms')->insertGetId([
        'workspace_id' => $workspace, 'public_id' => (string) Str::uuid(), 'name' => 'Welcome form',
        'headline' => 'Join', 'consent_text' => 'Local acceptance', 'tag_id' => 1,
        'email_service_id' => $leftService, 'from_name' => 'Acceptance',
        'from_email' => 'sender@example.invalid', 'created_at' => now(), 'updated_at' => now(),
    ]);
    DB::table('audience_welcome_steps')->insert([
        'workspace_id' => $workspace, 'form_id' => $formId, 'step_number' => 1,
        'delay_minutes' => 0, 'subject' => 'Welcome', 'content' => '<p>Welcome</p>',
        'campaign_id' => $welcome, 'created_at' => now(), 'updated_at' => now(),
    ]);

    $workbench = app(CampaignWorkbench::class);
    $drafts = $workbench->data($workspace, '', 7, [1, 2, 3], '/campaigns');
    $assert($drafts['campaigns']->total() === 1 && $drafts['campaigns'][0]->id === $draft,
        'draft tab included old or foreign campaigns');
    $assert($drafts['campaignRows'][$draft]['type'] === 'Email', 'plain draft Type is wrong');
    $assert($drafts['campaignWorkbench']['summary']['campaigns'] === 1, 'draft summary is wrong');
    $assert($workbench->data($workspace, '', 30, [1, 2, 3], '/campaigns')['campaigns']->total() === 2,
        '30-day draft filter omitted the older draft');
    $allDrafts = $workbench->data($workspace, '', 'all', [1, 2, 3], '/campaigns');
    $assert($allDrafts['campaigns']->total() === 3 && count($allDrafts['campaignWorkbench']['daily']) === 90
        && $allDrafts['campaignWorkbench']['chartDays'] === 90,
        'all-dates table did not include old drafts or keep a bounded chart');
    $assert(str_contains($allDrafts['campaigns']->url(1), 'days=all'), 'all-dates pagination lost its filter');
    $ancientSearch = $workbench->data($workspace, 'Ancient subject', 'all', [1], '/campaigns');
    $assert($ancientSearch['campaigns']->total() === 1 && $ancientSearch['campaigns'][0]->id === $ancientDraft,
        'all-dates search or status scope omitted an old campaign');

    $sent = $workbench->data($workspace, '', 7, [4, 5], '/campaigns/sent');
    $assert($sent['campaigns']->total() === 2, 'sent tab omitted campaign with recent message activity');
    $assert($sent['campaignRows'][$sequence]['type'] === 'Sequence' &&
        $sent['campaignRows'][$welcome]['type'] === 'Welcome', 'campaign Type classification is wrong');
    $assert($sent['campaignRows'][$sequence]['sent'] === 1 &&
        $sent['campaignRows'][$welcome]['delivered'] === 1, 'lifetime campaign row counts are wrong');
    $summary = $sent['campaignWorkbench']['summary'];
    $assert($summary['campaigns'] === 2 && $summary['sent'] === 2 &&
        $summary['delivered'] === 2 && $summary['opened'] === 1 && $summary['clicked'] === 1,
        'sent summary mixed campaign or workspace data');
    $assert($summary['delivery_rate'] === 100.0 && $summary['open_rate'] === 50.0 &&
        $summary['click_rate'] === 50.0, 'sent cohort rates are wrong');
    $engagement = $sent['campaignWorkbench']['engagement'];
    $assert($engagement['clicked'] === 1 && $engagement['delivered_only'] === 1 &&
        $engagement['opened_only'] === 0 && $engagement['sent_only'] === 0,
        'engagement chart categories overlap or omit messages');
    $daily = $sent['campaignWorkbench']['daily'];
    $assert(count($daily) === 7 && $daily[6]['sent'] === 1 && $daily[5]['sent'] === 1 &&
        $daily[6]['created'] === 0 && $daily[5]['created'] === 1,
        'daily campaign and send series dates are wrong');

    $search = $workbench->data($workspace, 'Special sequence', 7, [4, 5], '/campaigns/sent');
    $assert($search['campaigns']->total() === 1 && $search['campaigns'][0]->id === $sequence,
        'subject search did not preserve workspace and status scope');
    $foreignOnly = $workbench->data($other, '', 7, [4, 5], '/campaigns/sent');
    $assert($foreignOnly['campaigns']->total() === 1 && $foreignOnly['campaigns'][0]->id === $foreign &&
        $foreignOnly['campaignWorkbench']['summary']['sent'] === 1,
        'foreign workspace campaign data leaked');

    // Exercise the HTTP endpoint, including its workspace lookup and real raster conversion.
    Storage::fake('local');
    $userId = DB::table('users')->insertGetId([
        'name' => 'Thumbnail acceptance', 'email' => 'thumbnail-'.Str::uuid().'@example.invalid',
        'email_verified_at' => now(), 'password' => 'unused-in-this-test',
        'created_at' => now(), 'updated_at' => now(),
    ]);
    $visibleWorkspace = DB::table('workspaces')->insertGetId([
        'owner_id' => $userId, 'name' => 'Thumbnail acceptance',
        'created_at' => now(), 'updated_at' => now(),
    ]);
    DB::table('workspace_users')->insert([
        'workspace_id' => $visibleWorkspace, 'user_id' => $userId, 'role' => 'owner',
        'created_at' => now(), 'updated_at' => now(),
    ]);
    DB::table('users')->where('id', $userId)->update(['current_workspace_id' => $visibleWorkspace]);
    $visibleService = $service($visibleWorkspace);
    $thumbnailCampaign = $makeCampaign($visibleWorkspace, $visibleService, 'Thumbnail campaign',
        '<script>alert(1)</script> Preview', 1, $today);
    $png = imagecreatetruecolor(120, 40);
    imagefill($png, 0, 0, imagecolorallocate($png, 36, 158, 143));
    ob_start();
    imagepng($png);
    $pngBytes = (string) ob_get_clean();
    imagedestroy($png);
    $ownAsset = (string) Str::uuid();
    $foreignAsset = (string) Str::uuid();
    $assetRows = [];
    foreach ([[$ownAsset, $visibleWorkspace], [$foreignAsset, $other]] as [$uuid, $owner]) {
        $path = 'editor-assets/'.$owner.'/'.$uuid.'.png';
        Storage::disk('local')->put($path, $pngBytes);
        $fakePaths[] = $path;
        $assetRows[] = [
            'id' => $uuid, 'workspace_id' => $owner, 'path' => $path,
            'mime' => 'image/png', 'bytes' => strlen($pngBytes), 'uploaded_by' => $userId,
            'created_at' => now(), 'updated_at' => now(),
        ];
    }
    DB::table('campaign_editor_assets')->insert($assetRows);
    DB::table('sendportal_campaigns')->where('id', $thumbnailCampaign)->update([
        'content' => '<p>Real email content</p><img src="/editor/assets/'.$ownAsset.'">',
    ]);
    Auth::setUser(User::findOrFail($userId));
    $kernel = app(HttpKernel::class);
    $getThumbnail = static function (int $id) use ($kernel): \Symfony\Component\HttpFoundation\Response {
        $request = Request::create('/campaigns/workbench/thumbnail/'.$id, 'GET');
        $response = $kernel->handle($request);
        $kernel->terminate($request, $response);
        return $response;
    };
    $ownThumbnail = $getThumbnail($thumbnailCampaign);
    $assert($ownThumbnail->getStatusCode() === 200
        && str_contains((string) $ownThumbnail->getContent(), 'data:image/jpeg;base64,')
        && str_contains((string) $ownThumbnail->getContent(), '&lt;script&gt;')
        && ! str_contains((string) $ownThumbnail->getContent(), '<script>')
        && str_contains((string) $ownThumbnail->headers->get('Cache-Control'), 'private'),
        'same-workspace raster thumbnail or escaped content failed');

    DB::table('sendportal_campaigns')->where('id', $thumbnailCampaign)->update([
        'content' => '<p>Foreign image must not appear</p><img src="/editor/assets/'.$foreignAsset.'">',
    ]);
    $foreignAssetThumbnail = $getThumbnail($thumbnailCampaign);
    $assert($foreignAssetThumbnail->getStatusCode() === 200
        && ! str_contains((string) $foreignAssetThumbnail->getContent(), 'data:image/'),
        'cross-workspace editor asset appeared in thumbnail');
    $assert($getThumbnail($foreign)->getStatusCode() === 404,
        'cross-workspace campaign thumbnail was accessible');
} catch (Throwable $e) {
    $failure = $e;
} finally {
    if ($fakePaths) {
        Storage::disk('local')->delete($fakePaths);
    }
    Auth::logout();
    DB::rollBack();
    CarbonImmutable::setTestNow();
}
if ($failure) {
    fwrite(STDERR, 'campaigns acceptance failed: '.$failure->getMessage()."\n");
    exit(1);
}
echo "campaigns acceptance passed\n";
