<?php

declare(strict_types=1);

use App\Models\ApiToken;
use App\Models\Workspace;
use App\Models\User;
use App\Http\Middleware\ReviewerReadOnly;
use App\Http\Controllers\Editor\CampaignEditorController;
use App\Services\Editor\CampaignApprovalGate;
use App\Services\Editor\RenderCampaignHtml;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Sendportal\Base\Models\Campaign;
use Sendportal\Base\Models\CampaignStatus;
use Sendportal\Base\Models\Message;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$assert = static function (bool $ok, string $reason): void {
    if (! $ok) {
        throw new RuntimeException($reason);
    }
};

set_exception_handler(static function (Throwable $e): void {
    fwrite(STDERR, $e->getMessage()." at ".$e->getFile().":".$e->getLine().PHP_EOL);
    exit(1);
});
DB::beginTransaction();
try {
    $workspace = Workspace::query()->firstOrFail();
    $workspaceId = $workspace->id;
    $ownerId = $workspace->owner_id;
    $campaign = Campaign::create([
        'workspace_id' => $workspaceId,
        'name' => 'Editor acceptance '.bin2hex(random_bytes(3)),
        'status_id' => CampaignStatus::STATUS_DRAFT,
        'subject' => 'Acceptance',
        'content' => '<p>Draft</p>',
        'from_name' => 'Acceptance',
        'from_email' => 'acceptance@example.invalid',
    ]);

    $renderer = app(RenderCampaignHtml::class);
    $rendered = $renderer->render('<p>Hello <strong>team</strong></p><script>alert(1)</script>', $workspaceId);
    $assert(str_contains($rendered, '<p>Hello <strong>team</strong></p>'), 'renderer removed ordinary text');
    $assert(! str_contains($rendered, '<script>'), 'renderer allowed scripts');
    $assert(str_contains($rendered, '{{unsubscribe_url}}'), 'locked footer missing');
    $unsafeRejected = false;
    try {
        $renderer->render('<a href="javascript:alert(1)">unsafe</a>', $workspaceId);
    } catch (ValidationException) {
        $unsafeRejected = true;
    }
    $assert($unsafeRejected, 'unsafe URL accepted');

    $assetId = (string) Illuminate\Support\Str::uuid();
    DB::table('campaign_editor_assets')->insert([
        'id' => $assetId, 'workspace_id' => $workspaceId + 9999,
        'path' => 'not-a-real-file', 'mime' => 'image/png', 'bytes' => 1,
        'uploaded_by' => $ownerId, 'created_at' => now(), 'updated_at' => now(),
    ]);
    $crossAssetRejected = false;
    try {
        $renderer->render('<img src="/editor/assets/'.$assetId.'">', $workspaceId);
    } catch (ValidationException) {
        $crossAssetRejected = true;
    }
    $assert($crossAssetRejected, 'cross-workspace image accepted');

    $owner = User::findOrFail($ownerId);
    $owner->switchToWorkspace($workspace);
    $saveRequest = static function (int $version, string $html) use ($owner): Illuminate\Http\Request {
        $request = Illuminate\Http\Request::create('/editor/campaigns/save', 'POST', [
            'version' => $version,
            'design_json' => '{"pages":[]}',
            'html' => $html,
        ]);
        $request->setUserResolver(static fn () => $owner);
        return $request;
    };
    $draft = Campaign::create([
        'workspace_id' => $workspaceId, 'name' => 'Version acceptance',
        'status_id' => CampaignStatus::STATUS_DRAFT, 'subject' => 'Version acceptance',
        'content' => '<p>Draft</p>', 'from_name' => 'Acceptance',
        'from_email' => 'sender@example.invalid',
    ]);
    app(CampaignEditorController::class)->save($saveRequest(0, '<p>Version one</p>'), $renderer, $draft->id);
    $savedHtml = $draft->fresh()->content;
    $staleRejected = false;
    try {
        app(CampaignEditorController::class)->save($saveRequest(0, '<p>Should roll back</p>'), $renderer, $draft->id);
    } catch (ValidationException) {
        $staleRejected = true;
    }
    $assert($staleRejected, 'stale editor version accepted');
    $assert(DB::table('campaign_design_versions')->where('campaign_id', $draft->id)->count() === 1,
        'stale save created another version');
    $assert($draft->fresh()->content === $savedHtml, 'stale save changed campaign content');

    DB::table('workspaces')->where('id', $workspaceId)->update(['campaign_review_required' => true]);
    $gate = app(CampaignApprovalGate::class);
    $assert(! $gate->isApproved($campaign), 'unreviewed campaign passed gate');
    $queueRejected = false;
    try {
        $campaign->status_id = CampaignStatus::STATUS_QUEUED;
        $campaign->save();
    } catch (ValidationException) {
        $queueRejected = true;
        $campaign->refresh();
    }
    $assert($queueRejected, 'native status transition bypassed review');

    $campaign->content = $rendered;
    $campaign->template_id = null;
    $campaign->save();
    $versionId = DB::table('campaign_design_versions')->insertGetId([
        'workspace_id' => $workspaceId, 'campaign_id' => $campaign->id,
        'version' => 1, 'design_json' => '{}', 'rendered_html' => $rendered,
        'content_sha256' => hash('sha256', $rendered), 'created_by' => $ownerId,
        'created_at' => now(), 'updated_at' => now(),
    ]);
    $reviewId = DB::table('campaign_review_requests')->insertGetId([
        'workspace_id' => $workspaceId, 'campaign_id' => $campaign->id,
        'design_version_id' => $versionId, 'status' => 'approved',
        'requested_by' => $ownerId, 'reviewed_by' => $ownerId + 9999,
        'reviewed_at' => now(), 'created_at' => now(), 'updated_at' => now(),
    ]);
    $assert($gate->isApproved($campaign), 'approved current HTML rejected');
    $campaign->status_id = CampaignStatus::STATUS_QUEUED;
    $campaign->save();
    $message = new Message([
        'workspace_id' => $workspaceId, 'source_type' => Campaign::class,
        'source_id' => $campaign->id,
    ]);
    $assert($gate->canDispatch($message), 'approved message rejected at dispatch');
    $campaign->content = '<p>Changed after approval</p>';
    $campaign->save();
    $assert(! $gate->canDispatch($message), 'edited HTML passed dispatch gate');
    $campaign->content = $rendered;
    $campaign->save();
    DB::table('campaign_review_requests')->where('id', $reviewId)->update(['status' => 'rejected']);
    $assert(! $gate->canDispatch($message), 'rejected latest review passed dispatch gate');

    $reviewerId = DB::table('users')->insertGetId([
        'name' => 'Editor acceptance reviewer',
        'email' => 'editor-reviewer-'.bin2hex(random_bytes(5)).'@example.invalid',
        'password' => Illuminate\Support\Facades\Hash::make(bin2hex(random_bytes(20))),
        'email_verified_at' => now(), 'created_at' => now(), 'updated_at' => now(),
    ]);
    DB::table('workspace_users')->insert([
        'workspace_id' => $workspaceId, 'user_id' => $reviewerId, 'role' => 'reviewer',
        'created_at' => now(), 'updated_at' => now(),
    ]);
    $token = ApiToken::create([
        'workspace_id' => $workspaceId, 'created_by' => $reviewerId,
        'api_token' => bin2hex(random_bytes(20)), 'description' => 'acceptance',
    ]);
    $assert(ApiToken::resolveWorkspaceId($token->api_token) === null, 'reviewer token still authorized');
    $legacy = ApiToken::create([
        'workspace_id' => $workspaceId, 'created_by' => null,
        'api_token' => bin2hex(random_bytes(20)), 'description' => 'legacy acceptance',
    ]);
    $assert(ApiToken::resolveWorkspaceId($legacy->api_token) === null, 'unattributed legacy token remained active with reviewer');

    $reviewer = User::findOrFail($reviewerId);
    $reviewer->current_workspace_id = $workspaceId;
    $middleware = app(ReviewerReadOnly::class);
    $makeRequest = static function (string $method, string $path, string $name) use ($reviewer): Illuminate\Http\Request {
        $request = Illuminate\Http\Request::create($path, $method);
        $request->setUserResolver(static fn () => $reviewer);
        $route = new Illuminate\Routing\Route($method, $path, static fn () => null);
        $route->name($name);
        $request->setRouteResolver(static fn () => $route);
        return $request;
    };
    foreach ([
        $makeRequest('POST', '/campaigns/1/send', 'sendportal.campaigns.send'),
        $makeRequest('GET', '/campaigns/1/duplicate', 'sendportal.campaigns.duplicate'),
        $makeRequest('GET', '/email-services/1/edit', 'sendportal.email_services.edit'),
    ] as $blockedRequest) {
        $blocked = false;
        try {
            $middleware->handle($blockedRequest, static fn () => 'allowed');
        } catch (Symfony\Component\HttpKernel\Exception\HttpException $exception) {
            $blocked = $exception->getStatusCode() === 403;
        }
        $assert($blocked, 'reviewer reached restricted route '.$blockedRequest->path());
    }
    $broadcastRequest = $makeRequest('POST', '/broadcasting/auth', 'broadcasting.auth');
    $assert($middleware->handle($broadcastRequest, static fn () => 'allowed') === 'allowed', 'reviewer cannot authenticate Reverb');

    $kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
    $owner = User::findOrFail($ownerId);
    $owner->current_workspace_id = $workspaceId;
    foreach ([$owner, $reviewer] as $actor) {
        Illuminate\Support\Facades\Auth::setUser($actor);
        $response = $kernel->handle(Illuminate\Http\Request::create('/editor'));
        $assert($response->getStatusCode() === 200, 'Campaign picker did not render');
        $html = $response->getContent();
        $assert(substr_count($html, 'id="editor-drafts"') === 1, 'Expected one draft picker');
        $assert(str_contains($html, 'href="'.route('editor.campaigns.edit', $draft->id).'"'), 'Draft link missing');
        $assert(!str_contains($html, 'name="campaign_review_required"'), 'Unexpected workspace settings in draft picker');
        $assert(str_contains($html, 'data-review-open') === ($actor === $owner), 'Reviewer button visibility');
        $response = $kernel->handle(Illuminate\Http\Request::create('/editor/campaigns/'.$draft->id.'/reviewers'));
        $assert($response->getStatusCode() === ($actor === $owner ? 200 : 403), 'Campaign reviewer access boundary');
        $assert(!str_contains($html, '/permissions/reviews'), 'Retired review navigation visible');
    }

    $memberIds = [];
    foreach ([1, 2] as $i) {
        $memberIds[] = $memberId = DB::table('users')->insertGetId([
            'name' => 'Member '.$i, 'email' => bin2hex(random_bytes(6)).'@example.invalid',
            'password' => Illuminate\Support\Facades\Hash::make(bin2hex(random_bytes(20))), 'email_verified_at' => now(),
        ]);
        DB::table('workspace_users')->insert(['workspace_id'=>$workspaceId, 'user_id'=>$memberId, 'role'=>'member']);
    }
    $member = User::findOrFail($memberId);
    $member->current_workspace_id = $workspaceId;
    $requestFor = static function ($user, $data = []) {
        $request = Illuminate\Http\Request::create('/editor/reviewers', 'POST', $data);
        $request->setUserResolver(static fn () => $user);
        return $request;
    };
    $settings = app(App\Http\Controllers\Editor\EditorSettingsController::class);
    $reviews = app(App\Http\Controllers\Editor\CampaignReviewController::class);
    $assign = ['workspace_id'=>$workspaceId, 'campaign_id'=>$draft->id, 'selection_present'=>1];
    $settings->reviewers($requestFor($owner, $assign + ['reviewers'=>$memberIds]));
    $scope = DB::table('campaign_reviewers')->where('campaign_id',$draft->id);
    $assert($scope->count() === 2, 'Expected two additional reviewers');
    $picked = $settings->options($requestFor($owner), $draft->id)->getData(true);
    $assert(count($picked['selected']) === 2 && !array_diff($memberIds, $picked['selected']), 'Wrong campaign selection');
    $assert(!in_array($ownerId, array_column($picked['people'], 'id')), 'Owner offered as extra reviewer');
    try {
        $settings->reviewers($requestFor($owner, $assign + ['reviewers'=>[$ownerId]]));
        throw new RuntimeException('Invalid member accepted');
    } catch (ValidationException $expected) {}
    $assert($scope->count() === 2, 'Invalid assignment cleared existing reviewers');
    $reviews->request($requestFor($owner), $draft->id);
    try {
        $reviews->approve($requestFor($member), $campaign->id);
        throw new RuntimeException('Member could review a different campaign');
    } catch (Symfony\Component\HttpKernel\Exception\HttpException $expected) {
        $assert($expected->getStatusCode() === 403, 'Wrong review permission');
    }
    try {
        $reviews->approve($requestFor($member), $draft->id);
        throw new RuntimeException('Assignment alone must not grant approval access');
    } catch (Symfony\Component\HttpKernel\Exception\HttpException $expected) {
        $assert($expected->getStatusCode() === 403, 'Expected manager-only approval');
    }
    DB::table('workspace_users')->where('workspace_id',$workspaceId)->where('user_id',$memberId)
        ->update(['automation_manager'=>true]);
    $reviews->approve($requestFor($member), $draft->id);
    $assert($gate->isApproved($draft->fresh()), 'Designated manager approval not recognized');
    $settings->reviewers($requestFor($owner, $assign));
    $assert(!$scope->exists(), 'Removing campaign reviewers failed');
    $assert(DB::table('workspace_users')->where('workspace_id',$workspaceId)
        ->whereIn('user_id',$memberIds)->where('role','member')->count() === 2, 'Changed workspace roles');

    echo "editor acceptance passed\n";
} finally {
    DB::rollBack();
}
