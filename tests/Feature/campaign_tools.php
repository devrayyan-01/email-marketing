<?php

declare(strict_types=1);

use App\Http\Controllers\CampaignToolsController;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Sendportal\Base\Models\Campaign;
use Sendportal\Base\Models\CampaignStatus;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

if (config('app.url') !== 'https://localhost:19443' || config('delivery.external')) exit(2);
set_exception_handler(static function (Throwable $e): void {
    fwrite(STDERR, $e->getMessage().PHP_EOL);
    exit(1);
});
DB::beginTransaction();
try {
    $workspace = Workspace::query()->firstOrFail();
    $owner = User::findOrFail($workspace->owner_id);
    $owner->current_workspace_id = $workspace->id;
    $request = static function (string $method = 'GET') use ($owner): Request {
        $request = Request::create('/campaign-tools/test', $method);
        $request->setUserResolver(static fn () => $owner);
        return $request;
    };
    $draft = Campaign::create(['workspace_id' => $workspace->id, 'name' => 'Tools acceptance',
        'status_id' => CampaignStatus::STATUS_DRAFT, 'subject' => 'Before', 'content' => '<p>Before</p>',
        'from_name' => 'Acceptance', 'from_email' => 'acceptance@example.invalid']);
    $tools = app(CampaignToolsController::class);
    $tools->snapshot($request('POST'), $draft->id);
    $version = DB::table('campaign_snapshots')->where('campaign_id', $draft->id)->first();
    if (! $version || json_decode($version->payload, true)['subject'] !== 'Before') throw new RuntimeException('Snapshot missing');
    $draft->subject = 'After';
    $draft->save();
    $tools->restore($request('POST'), $draft->id, $version->id);
    if ($draft->fresh()->subject !== 'Before') throw new RuntimeException('Draft restore failed');
    $draft->status_id = CampaignStatus::STATUS_QUEUED;
    $draft->save();
    try {
        $tools->restore($request('POST'), $draft->id, $version->id);
        throw new RuntimeException('Queued campaign was restored');
    } catch (Symfony\Component\HttpKernel\Exception\HttpException $exception) {
        if ($exception->getStatusCode() !== 422) throw $exception;
    }
    $listed = static function (string $page) use ($request, $tools, $draft): bool {
        $req = $request();
        $req->setRouteResolver(fn () => (object)['defaults'=>['page'=>$page]]);
        $expected = route('sendportal.campaigns.index', ['tab'=>$page]);
        if ($tools->list($req)->getTargetUrl() !== $expected) throw new RuntimeException("Missing redirect for ".$page);
        return \App\Services\CampaignWorkbench::listing($draft->workspace_id, $page, 0)->whereKey($draft->id)->exists();
    };
    $draft->scheduled_at = now('UTC')->addDay();
    $draft->save();
    if (!$listed('scheduled') || $listed('active')) throw new RuntimeException('Future campaign misplaced');
    $calendar = $request();
    $calendar->setRouteResolver(fn () => (object)['defaults'=>['page'=>'calendar']]);
    $calendar->merge(['month'=>$draft->scheduled_at->format('Y-m')]);
    $folder = $request('POST');
    $folderName = 'Folder '.bin2hex(random_bytes(6));
    $folder->merge(['name'=>$folderName]);
    $tools->createFolder($folder);
    $folderId = DB::table('campaign_folders')->where('workspace_id',$workspace->id)->where('name',$folderName)->value('id');
    if (!$folderId) throw new RuntimeException('Folder was not created');
    $folder->merge(['folder_id'=>$folderId]);
    $tools->assignFolder($folder, $draft->id);
    if (!\App\Services\CampaignWorkbench::listing($workspace->id, 'scheduled', $folderId)->whereKey($draft->id)->exists()) {
        throw new RuntimeException('Campaign not in selected folder');
    }
    $calendar->merge(['folder'=>$folderId]);
    $days = $tools->calendar($calendar)->getData()['days'] ?? [];
    if (empty($days[$draft->scheduled_at->format('Y-m-d')])) throw new RuntimeException('Scheduled campaign missing on calendar date');
    $calendar->merge(['folder'=>2147483647]);
    if ($tools->calendar($calendar)->getData()['days']) throw new RuntimeException('Calendar ignored selected folder');
    $draft->scheduled_at = now('UTC')->subMinute();
    $draft->save();
    if ($listed('scheduled') || !$listed('active')) throw new RuntimeException('Due campaign misplaced');
    $draft->status_id = CampaignStatus::STATUS_SENDING;
    $draft->save();
    if (!$listed('active')) throw new RuntimeException('Sending campaign absent from Active');
    try {
        $tools->archive($request('POST'), $draft->id);
        throw new RuntimeException('Sending campaign was archived');
    } catch (Symfony\Component\HttpKernel\Exception\HttpException $exception) {
        if ($exception->getStatusCode() !== 422) throw $exception;
    }
    echo "PASS: scheduled, due and sending campaign visibility and archive guard.\n";
    $draft->status_id = CampaignStatus::STATUS_SENT;
    $draft->save();
    $tools->archive($request('POST'), $draft->id);
    if (!$listed('archived')) throw new RuntimeException('Missing archived campaign');
    $tools->archive($request('POST'), $draft->id);
    if ($listed('archived')) throw new RuntimeException('Archive restore failed');
    $foreign = Campaign::create(['workspace_id' => $workspace->id + 10000000, 'name' => 'Foreign tools acceptance',
        'status_id' => CampaignStatus::STATUS_DRAFT, 'subject' => 'Foreign', 'content' => '<p>Foreign</p>',
        'from_name' => 'Acceptance', 'from_email' => 'acceptance@example.invalid']);
    try {
        $tools->export($request(), $foreign->id);
        throw new RuntimeException('Foreign campaign export allowed');
    } catch (Illuminate\Database\Eloquent\ModelNotFoundException) {
    }
    echo "PASS: campaign snapshot, draft-only restore and workspace isolation.\n";
} finally {
    DB::rollBack();
}
