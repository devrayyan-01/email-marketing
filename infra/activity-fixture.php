<?php

use App\Models\User;
use App\Models\Workspace;
use App\Services\Workspaces\CreateWorkspace;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Sendportal\Base\Models\Subscriber;
use Sendportal\Base\Models\Message;

require __DIR__.'/../vendor/autoload.php';
(require __DIR__.'/../bootstrap/app.php')->make(Kernel::class)->bootstrap();

$input = json_decode(stream_get_contents(STDIN), true, flags: JSON_THROW_ON_ERROR);
if (!preg_match('/^[a-f0-9]{12}$/D', $input['run']) || !in_array($input['side'], ['left', 'right'], true)) {
    throw new RuntimeException('Invalid fixture identifier');
}
$name = 'Activity test '.$input['side'].' '.$input['run'];
if ($input['action'] === 'user') {
    DB::transaction(function () use ($name, $input) {
        $email = $input['side'].'-'.$input['run'].'@example.test';
        $user = User::create(['name' => $name, 'email' => $email, 'email_verified_at' => now(), 'password' => Hash::make($input['password'])]);
        $workspace = app(CreateWorkspace::class)->handle($user, $name, Workspace::ROLE_OWNER);
        echo json_encode(['email' => $email, 'id' => $user->id, 'workspace' => $workspace->id], JSON_THROW_ON_ERROR);
    });
} elseif ($input['action'] === 'contact') {
    $id = Workspace::where('name', $name)->sole()->id;
    $email = bin2hex(random_bytes(6)).'@example.test';
    Subscriber::forceCreate(['workspace_id' => $id, 'email' => $email]);
    echo json_encode(['email' => $email], JSON_THROW_ON_ERROR);
} elseif ($input['action'] === 'campaign') {
    $workspace = Workspace::where('name', $name)->sole()->id;
    $service = DB::table('sendportal_email_services')->insertGetId([
        'workspace_id' => $workspace, 'name' => 'Activity fixture SMTP', 'type_id' => 6,
        'settings' => encrypt('{}'), 'created_at' => now(), 'updated_at' => now(),
    ]);
    $campaign = DB::table('sendportal_campaigns')->insertGetId([
        'workspace_id' => $workspace, 'name' => 'Activity fixture campaign '.$input['side'],
        'status_id' => 1, 'email_service_id' => $service, 'subject' => 'Local <script>alert(1)</script> preview',
        'content' => '<h1>Local preview</h1><p>Fixture content</p><img src="https://example.invalid/never-load.png"><script>alert(1)</script>',
        'from_name' => 'Fixture', 'from_email' => 'sender@example.invalid',
        'created_at' => now(), 'updated_at' => now(),
    ]);
    echo json_encode(['campaign' => $campaign], JSON_THROW_ON_ERROR);
} elseif ($input['action'] === 'reply-history') {
    $workspace = Workspace::where('name', $name)->sole()->id;
    $contact = Subscriber::where('workspace_id', $workspace)->firstOrFail();
    $message = Message::create(['workspace_id' => $workspace, 'subscriber_id' => $contact->id,
        'source_type' => 'acceptance', 'source_id' => 1, 'recipient_email' => $contact->email,
        'subject' => 'Earlier conversation', 'from_name' => 'Fixture', 'from_email' => 'sender@example.test']);
    $events = [];
    for ($i = 1; $i <= 25; $i++) {
        $events[] = ['provider' => 'fixture', 'external_event_id' => $name.'-'.$i,
            'workspace_id' => $workspace, 'message_id' => $message->id, 'event_type' => 'reply',
            'occurred_at' => now('UTC')->subHours($i)];
    }
    DB::table('outreach_events')->insert($events);
    $body = json_encode(['provider' => 'fixture', 'event_id' => $name.'-new',
        'workspace_id' => $workspace, 'message_id' => $message->id, 'event_type' => 'reply',
        'occurred_at' => now('UTC')->toIso8601String(), 'reply_subject' => 'A new answer',
        'reply_from' => 'respondent@example.test', 'reply_text' => "First line\n<b>Plain text</b>"], JSON_THROW_ON_ERROR);
    $time = (string) time();
    echo json_encode(['body' => $body, 'timestamp' => $time,
        'signature' => hash_hmac('sha256', $time.'.'.$body, config('outreach.webhook_secret'))], JSON_THROW_ON_ERROR);
}
