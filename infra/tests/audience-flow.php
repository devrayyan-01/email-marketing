<?php

require '/var/www/html/vendor/autoload.php';
$app = require '/var/www/html/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

if (getenv('AUDIENCE_ACCEPTANCE_RECOVERY') !== '1' || getenv('APP_URL') !== 'https://localhost:18443') {
    fwrite(STDERR, "Refusing to run outside the isolated recovery installation.\n");
    exit(2);
}

use App\Http\Controllers\AudienceController;
use App\Jobs\DispatchWelcomeStep;
use App\Services\Audience\SegmentMembership;
use App\Services\Audience\AudienceCampaignDispatchService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Sendportal\Base\Models\Campaign;
use Sendportal\Base\Models\CampaignStatus;
use Sendportal\Base\Models\Subscriber;
use Sendportal\Base\Models\Tag;
use Sendportal\Base\Models\EmailService;
use Sendportal\Base\Services\Messages\DispatchTestMessage;

$workspaceId = 1;
$service = EmailService::where('workspace_id', $workspaceId)->findOrFail(1);
if ($service->type_id !== 6 || ($service->settings['host'] ?? null) !== 'mailpit') {
    throw new RuntimeException('Recovery preview SMTP service is required.');
}
$domain = 'smoke-'.Str::lower(Str::random(8)).'.invalid';
$email = 'audience@primary.'.$domain;
$formId = DB::table('audience_forms')->insertGetId([
    'workspace_id' => $workspaceId, 'public_id' => (string) Str::uuid(), 'name' => 'Smoke form',
    'headline' => 'Subscribe', 'consent_text' => 'I agree to receive email updates.',
    'tag_id' => 1, 'email_service_id' => 1, 'from_name' => 'Local preview',
    'from_email' => 'preview@example.invalid', 'active' => true,
    'created_at' => now(), 'updated_at' => now(),
]);
$form = DB::table('audience_forms')->find($formId);
$campaign = Campaign::create([
    'workspace_id' => $workspaceId, 'name' => 'Audience smoke', 'status_id' => CampaignStatus::STATUS_DRAFT,
    'email_service_id' => 1, 'subject' => 'Welcome smoke',
    'content' => '<p>Welcome {{first_name}} <a href="{{unsubscribe_url}}">Unsubscribe</a></p>',
    'from_name' => 'Local preview', 'from_email' => 'preview@example.invalid',
    'send_to_all' => false, 'save_as_draft' => true,
]);
$stepId = DB::table('audience_welcome_steps')->insertGetId([
    'workspace_id' => $workspaceId, 'form_id' => $formId, 'step_number' => 1,
    'delay_minutes' => 10, 'subject' => 'Welcome smoke', 'content' => $campaign->content,
    'campaign_id' => $campaign->id, 'created_at' => now(), 'updated_at' => now(),
]);

try {
    $controller = app(AudienceController::class);
    try {
        $withoutConsent = Request::create('/join/'.$form->public_id, 'POST', ['email' => $email]);
        $controller->subscribe($withoutConsent, $form->public_id, app(DispatchTestMessage::class));
        throw new RuntimeException('Signup accepted without consent.');
    } catch (Illuminate\Validation\ValidationException $e) {
        if (!isset($e->errors()['consent'])) throw $e;
    }
    $subscribeRequest = Request::create('/join/'.$form->public_id, 'POST', [
        'email' => $email, 'first_name' => 'Audience', 'consent' => '1',
    ]);
    $controller->subscribe($subscribeRequest, $form->public_id, app(DispatchTestMessage::class));
    $consent = DB::table('audience_consents')->where('form_id', $formId)->first();
    if (! $consent || $consent->status !== 'pending' || Subscriber::where('workspace_id', $workspaceId)->where('email', $email)->exists()) {
        throw new RuntimeException('Pending confirmation did not hold subscriber creation.');
    }
    $token = Str::random(64);
    DB::table('audience_consents')->where('id', $consent->id)->update(['token_hash' => hash('sha256', $token)]);
    $expectInvalid = static function (string $token) use ($controller): void {
        try {
            $controller->confirm(Request::create('/join/confirm/'.$token, 'POST'), $token);
            throw new RuntimeException('Invalid confirmation accepted.');
        } catch (Symfony\Component\HttpKernel\Exception\NotFoundHttpException $expected) {
            // No pending, unexpired consent matches.
        }
    };
    $expectInvalid(Str::random(64));
    DB::table('audience_consents')->where('id', $consent->id)->update(['expires_at' => now()->subMinute()]);
    $expectInvalid($token);
    DB::table('audience_consents')->where('id', $consent->id)->update(['expires_at' => $consent->expires_at]);
    $controller->showConfirm($token);
    if (Subscriber::where('workspace_id', $workspaceId)->where('email', $email)->exists()) {
        throw new RuntimeException('GET confirmation preview enrolled a contact.');
    }
    $controller->confirm(Request::create('/join/confirm/'.$token, 'POST'), $token);
    $expectInvalid($token);
    if (DB::table('audience_welcome_deliveries')->where('consent_id', $consent->id)->count() !== 1) {
        throw new RuntimeException('Expected exactly one welcome after confirmation and replay.');
    }
    $subscriber = Subscriber::where('workspace_id', $workspaceId)->where('email', $email)->first();
    if (! $subscriber || ! $subscriber->tags()->where('sendportal_tags.id', 1)->exists()) {
        throw new RuntimeException('Confirmation did not create tagged subscriber.');
    }
    $delivery = DB::table('audience_welcome_deliveries')->where('consent_id', $consent->id)->first();
    (new DispatchWelcomeStep($delivery->id))->handle();
    (new DispatchWelcomeStep($delivery->id))->handle();
    $messages = DB::table('sendportal_messages')->where('workspace_id', $workspaceId)->where('recipient_email', $email)->count();
    if ($messages !== 1) {
        throw new RuntimeException('Welcome duplicate guard failed: '.$messages);
    }
    $welcomeMessageId = DB::table('sendportal_messages')->where('workspace_id', $workspaceId)->where('recipient_email', $email)->value('id');
    $sent = false;
    for ($attempt = 0; $attempt < 50; $attempt++) {
        if (DB::table('sendportal_messages')->where('id', $welcomeMessageId)->whereNotNull('sent_at')->exists()) {
            $sent = true;
            break;
        }
        usleep(200000);
    }
    if (! $sent) {
        throw new RuntimeException('Native welcome Message did not reach local preview sender.');
    }
    $secondStepId = DB::table('audience_welcome_steps')->insertGetId([
        'workspace_id' => $workspaceId, 'form_id' => $formId, 'step_number' => 2,
        'delay_minutes' => 20, 'subject' => 'Second welcome', 'content' => $campaign->content,
        'campaign_id' => $campaign->id, 'created_at' => now(), 'updated_at' => now(),
    ]);
    $secondDeliveryId = DB::table('audience_welcome_deliveries')->insertGetId([
        'workspace_id' => $workspaceId, 'consent_id' => $consent->id, 'step_id' => $secondStepId,
        'status' => 'pending', 'due_at' => now(), 'created_at' => now(), 'updated_at' => now(),
    ]);
    DB::table('outreach_replies')->insert(['workspace_id' => $workspaceId, 'email' => $email, 'last_replied_at' => now()]);
    (new DispatchWelcomeStep($secondDeliveryId))->handle();
    if (DB::table('audience_welcome_deliveries')->where('id', $secondDeliveryId)->value('status') !== 'stopped') {
        throw new RuntimeException('Reply did not stop welcome followup.');
    }
    DB::table('outreach_replies')->where('workspace_id', $workspaceId)->where('email', $email)->delete();
    $thirdStepId = DB::table('audience_welcome_steps')->insertGetId([
        'workspace_id' => $workspaceId, 'form_id' => $formId, 'step_number' => 3,
        'delay_minutes' => 30, 'subject' => 'Third welcome', 'content' => $campaign->content,
        'campaign_id' => $campaign->id, 'created_at' => now(), 'updated_at' => now(),
    ]);
    $thirdDeliveryId = DB::table('audience_welcome_deliveries')->insertGetId([
        'workspace_id' => $workspaceId, 'consent_id' => $consent->id, 'step_id' => $thirdStepId,
        'status' => 'pending', 'due_at' => now(), 'created_at' => now(), 'updated_at' => now(),
    ]);
    $subscriber->unsubscribed_at = now();
    $subscriber->save();
    (new DispatchWelcomeStep($thirdDeliveryId))->handle();
    if (DB::table('audience_welcome_deliveries')->where('id', $thirdDeliveryId)->value('status') !== 'stopped') {
        throw new RuntimeException('Opt-out did not stop welcome followup.');
    }
    $subscriber->unsubscribed_at = null;
    $subscriber->save();
    $bulkDomain = 'bulk.'.$domain;
    for ($start = 0; $start < 501; $start += 100) {
        $rows = [];
        for ($i = $start; $i < min(501, $start + 100); $i++) {
            $rows[] = ['workspace_id' => $workspaceId, 'hash' => (string) Str::uuid(),
                'email' => 'bulk-'.$i.'@'.$bulkDomain, 'created_at' => now(), 'updated_at' => now()];
        }
        DB::table('sendportal_subscribers')->insert($rows);
    }
    $bulkIds = DB::table('sendportal_subscribers')->where('workspace_id', $workspaceId)->where('email', 'like', '%@'.$bulkDomain)->pluck('id');
    foreach ($bulkIds->chunk(100) as $ids) {
        DB::table('sendportal_tag_subscriber')->insert($ids->map(fn ($id) => [
            'tag_id' => 1, 'subscriber_id' => $id, 'created_at' => now(), 'updated_at' => now(),
        ])->all());
    }
    $bulkTarget = new Tag(['name' => 'Bulk segment smoke']);
    $bulkTarget->workspace_id = $workspaceId;
    $bulkTarget->save();
    $bulkSegmentId = DB::table('audience_segments')->insertGetId([
        'workspace_id' => $workspaceId, 'name' => 'Bulk smoke', 'source_tag_id' => 1,
        'target_tag_id' => $bulkTarget->id, 'email_domain' => $bulkDomain,
        'created_at' => now(), 'updated_at' => now(),
    ]);
    $count = app(SegmentMembership::class)->refresh($bulkSegmentId, $workspaceId);
    if ($count !== 501 || $bulkTarget->subscribers()->where('sendportal_subscribers.id', $subscriber->id)->exists()) {
        throw new RuntimeException('Segment domain or >500 member pagination failed: '.$count);
    }
    DB::table('audience_segments')->where('id', $bulkSegmentId)->update(['source_tag_id' => $bulkTarget->id]);
    try {
        app(SegmentMembership::class)->refresh($bulkSegmentId, $workspaceId);
        throw new RuntimeException('Segment accepted its own target as source.');
    } catch (Symfony\Component\HttpKernel\Exception\HttpException $expected) {
        if ($expected->getStatusCode() !== 422) {
            throw $expected;
        }
    }
    DB::table('audience_segments')->where('id', $bulkSegmentId)->update(['source_tag_id' => 1]);

    $smallTarget = new Tag(['name' => 'Campaign segment smoke']);
    $smallTarget->workspace_id = $workspaceId;
    $smallTarget->save();
    $smallSegmentId = DB::table('audience_segments')->insertGetId([
        'workspace_id' => $workspaceId, 'name' => 'Primary smoke', 'source_tag_id' => 1,
        'target_tag_id' => $smallTarget->id, 'email_domain' => 'primary.'.$domain,
        'created_at' => now(), 'updated_at' => now(),
    ]);
    $recipientCampaign = Campaign::create([
        'workspace_id' => $workspaceId, 'name' => 'Segment dispatch smoke',
        'status_id' => CampaignStatus::STATUS_QUEUED, 'email_service_id' => 1,
        'subject' => 'Segment dispatch smoke',
        'content' => '<p>Segment test <a href="{{unsubscribe_url}}">Unsubscribe</a></p>',
        'from_name' => 'Local preview', 'from_email' => 'preview@example.invalid',
        'send_to_all' => false, 'save_as_draft' => false,
    ]);
    $recipientCampaign->tags()->attach($smallTarget->id);
    app(AudienceCampaignDispatchService::class)->handle($recipientCampaign);
    if (! $smallTarget->subscribers()->where('sendportal_subscribers.id', $subscriber->id)->exists()
        || ! DB::table('sendportal_messages')->where('source_type', Campaign::class)
            ->where('source_id', $recipientCampaign->id)->where('subscriber_id', $subscriber->id)->exists()) {
        throw new RuntimeException('Native campaign dispatch did not refresh selected segment first.');
    }
    echo "PASS: consent required, invalid/expired/repeated confirmation rejected, POST confirmation, native local welcome delivery/dedupe, reply/opt-out stops, 501-member domain segment, self-source guard, native dispatch refresh\n";
} finally {
    // Test data lives only in the isolated recovery database.
}
