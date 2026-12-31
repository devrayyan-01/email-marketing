<?php

declare(strict_types=1);

use App\Console\Commands\DispatchOutreachFollowups;
use App\Http\Controllers\AudienceController;
use App\Http\Controllers\OutreachController;
use App\Services\Audience\SignupAttribution;
use Sendportal\Base\Services\Messages\DispatchTestMessage;
use App\Http\Controllers\OutreachWebhookController;
use App\Models\User;
use App\Outreach\ReplyState;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Sendportal\Base\Models\EmailService;
use Sendportal\Base\Models\EmailServiceType;
use Sendportal\Base\Models\Message;
use Sendportal\Base\Models\Subscriber;
use Sendportal\Base\Models\Tag;
use Sendportal\Base\Services\Messages\DispatchMessage;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
set_exception_handler(static function (Throwable $e): void {
    fwrite(STDERR, $e->getMessage().' at '.$e->getFile().':'.$e->getLine().PHP_EOL);
    exit(1);
});

function checkJourney(bool $ok, string $reason): void
{
    if (!$ok) throw new RuntimeException($reason);
}

$user = User::where('email', 'owner@example.test')->firstOrFail();
Auth::setUser($user);
$workspace = $user->currentWorkspaceId();
$service = EmailService::where('workspace_id', $workspace)->where('name', 'Local preview')->sole();
checkJourney($service->type_id === EmailServiceType::SMTP && $service->settings === ['host'=>'mailpit','port'=>1025],
    'Requires local preview SMTP');
$run = bin2hex(random_bytes(6));
$secret = bin2hex(random_bytes(32));
config(['outreach.webhook_secret'=>$secret, 'outreach.daily_limit'=>10000, 'outreach.minute_limit'=>10000]);
$event = static function (int $id, string $type) use ($workspace, $secret, $run): string {
    $body = json_encode([
        'provider'=>'local', 'workspace_id'=>$workspace, 'event_id'=>"$run-$type-$id",
        'message_id'=>$id, 'event_type'=>$type, 'occurred_at'=>now('UTC')->toIso8601String(),
        'reply_subject'=>'Re: preview', 'reply_text'=>'Received',
    ], JSON_THROW_ON_ERROR);
    $time = (string) time();
    $request = Request::create('/api/outreach/events', 'POST', [], [], [], [
        'CONTENT_TYPE'=>'application/json', 'HTTP_X_OUTREACH_TIMESTAMP'=>$time,
        'HTTP_X_OUTREACH_SIGNATURE'=>hash_hmac('sha256', $time.'.'.$body, $secret),
    ], $body);
    return app(OutreachWebhookController::class)($request)->getData()->status;
};
$tick = static fn () => app(DispatchOutreachFollowups::class)->handle(app(ReplyState::class));
$post = static fn (array $data) => Request::create('/outreach', 'POST', $data);
$controller = app(OutreachController::class);
DB::beginTransaction();
try {
    $controller->storeSequence($post(['name'=>$run]));
    $sequence = DB::table('outreach_sequences')->where('name', $run)->sole()->id;
    $openTab = static function (string $view) use ($controller, $sequence) {
        request()->setRouteResolver(fn () => app('router')->getRoutes()->getByName('outreach.sequences.show'));
        request()->query->set('view', $view);
        return $controller->sequence($sequence);
    };
    $tag = Tag::forceCreate(['workspace_id'=>$workspace, 'name'=>$run]);
    $publicId = (string) Illuminate\Support\Str::uuid();
    $formId = DB::table('audience_forms')->insertGetId([
        'workspace_id'=>$workspace, 'public_id'=>$publicId, 'name'=>$run, 'headline'=>'Workshop',
        'tag_id'=>$tag->id, 'email_service_id'=>$service->id, 'from_name'=>'Preview',
        'from_email'=>'preview@example.test', 'consent_text'=>'Register for my workshop',
    ]);
    $form = DB::table('audience_forms')->find($formId);
    $url = route('audience.public.show', $publicId);
    $compose = static function (string $subject, int $delay) use ($post, $service, $controller, $sequence, $run, $url) {
        $controller->storeStep($post([
            'mode'=>'compose', 'subject'=>"$run $subject", 'body'=>"Hello $subject",
            'link_url'=>$url.'?src=news&week=2#signup', 'link_label'=>'Register', 'delay_hours'=>$delay,
            'from_name'=>'Preview', 'from_email'=>'preview@example.test', 'email_service_id'=>$service->id,
        ]), $sequence);
    };
    $rules = ['split', 'opened', 'clicked', 'converted'];
    foreach ($rules as $position=>$rule) $compose($rule, $position ? 24 : 0);
    $steps = DB::table('outreach_sequence_steps')->where('sequence_id', $sequence)->orderBy('position')->get();
    $alternate = Sendportal\Base\Models\Campaign::findOrFail($steps[0]->campaign_id)->replicate();
    $alternate->subject = "$run Alternate";
    $alternate->content = '<p>Alternate</p><a href="{{unsubscribe_url}}">Unsubscribe</a>';
    $alternate->save();
    foreach ($steps as $i=>$step) {
        $controller->routing($post(['routing'=>$rules[$i], 'alternate_campaign_id'=>$alternate->id]), $sequence, $step->id);
    }
    $timing = static fn ($hours) => $controller->routing($post([
        'routing'=>'split', 'alternate_campaign_id'=>$alternate->id, 'delay_hours'=>$hours,
    ]), $sequence, $steps[0]->id);
    $timing(2);
    checkJourney($openTab('steps')->steps->first()->delay_hours === 2, 'Edited delay was lost');
    $timing(0);
    $leads = [];
    foreach (['yes','no','reply','optout','blocked'] as $name) {
        $leads[$name] = Subscriber::forceCreate([
            'workspace_id'=>$workspace, 'email'=>"$name-$run@example.test",
            'unsubscribed_at'=>$name === 'blocked' ? now() : null,
        ]);
        if ($name !== 'no') $tag->subscribers()->attach($leads[$name]->id);
    }
    $controller->autoAudience($post(['source'=>'tag_id:'.$tag->id]), $sequence);
    $messages = static fn ($step) => DB::table('outreach_sequence_messages as x')
        ->join('sendportal_messages as m', 'x.message_id', '=', 'm.id')
        ->where('x.step_id', $step->id)->get(['m.id','m.subscriber_id','m.source_id','x.variant'])->keyBy('subscriber_id');
    $tick();
    checkJourney($messages($steps[0])->isEmpty(), 'Paused sequence enrolled leads');
    $controller->activate($sequence);
    // Simulate crossing a second boundary between starting the command and
    // enrolling the list. Zero-delay introductions must queue on this pass.
    $advancing = true;
    DB::listen(static function ($query) use (&$advancing): void {
        if ($advancing && str_contains($query->sql, 'outreach_sequences')) {
            $advancing = false;
            Illuminate\Support\Carbon::setTestNow();
        }
    });
    Illuminate\Support\Carbon::setTestNow(now('UTC')->subSeconds(2));
    try {
        $tick();
        checkJourney(!$advancing, 'The enrollment clock did not advance');
    } finally {
        Illuminate\Support\Carbon::setTestNow();
    }
    checkJourney($messages($steps[0])->count() === 3, 'Initial enrollment or opt-out failed');
    $tag->subscribers()->attach($leads['no']->id);
    $tick();
    $queued = $openTab('recipients');
    checkJourney($queued->recipients->count() === 4 && $queued->recipients->every(
        fn ($lead) => $lead->next_state === 'Queued' && str_starts_with($lead->next_subject, $run)
    ), 'Queued recipients missing their actual subject');
    $first = $messages($steps[0]);
    checkJourney($first->count() === 4, 'New lead was missed or duplicate was queued');
    $controller->pause($sequence);
    try {
        $timing(4);
        throw new RuntimeException('Running step timing was changed');
    } catch (Illuminate\Validation\ValidationException $expectedError) {}
    $dispatch = app(DispatchMessage::class);
    $sample = Message::findOrFail($first->first()->id);
    checkJourney($dispatch->handle($sample) === null, 'Paused message sent');
    $controller->activate($sequence);
    $tick();
    checkJourney(DB::table('outreach_deferred_messages')->where('message_id', $sample->id)->exists(),
        'Resume left a queued message stranded');
    $expected = [];
    foreach ($steps as $index=>$step) {
        $batch = $messages($step);
        checkJourney($batch->count() === ($index ? 2 : 4), 'Unexpected audience for step '.$step->position);
        foreach ($batch as $row) {
            $message = Message::findOrFail($row->id);
            $isB = $index ? $row->subscriber_id === $leads['yes']->id :
                hexdec(substr(hash('sha256', $step->id.':'.$row->subscriber_id), 0, 4)) % 2 === 1;
            checkJourney($row->variant === ($isB ? 'B' : 'A') && $row->source_id === ($isB ? $alternate->id : $step->campaign_id), 'Wrong branch');
            checkJourney($message->workspace_id === $workspace && str_ends_with($message->recipient_email, "-$run@example.test"), 'Unexpected recipient');
            checkJourney($dispatch->handle($message) !== null, 'Local SMTP failed at step '.$step->position);
            checkJourney($dispatch->handle($message) === null, 'Duplicate delivery');
            $expected[] = $message->subject.'|'.$message->recipient_email;
        }
        if (!$index) {
            $event($batch[$leads['reply']->id]->id, 'reply');
            $leads['optout']->update(['unsubscribed_at'=>now()]);
        }
        if ($index === 2) {
            $email = $leads['no']->email;
            $message = Message::findOrFail($batch[$leads['no']->id]->id);
            $inbox = static function (string $subject) use ($email): string {
                $api = 'http://mailpit:8025/preview-inbox/api/v1/';
                $items = Http::timeout(5)->get($api.'search', ['query'=>'to:'.$email])->throw()->json('messages');
                $item = collect($items)->firstWhere('Subject', $subject);
                checkJourney((bool) $item, 'Preview email missing');
                return html_entity_decode(Http::timeout(5)->get($api.'message/'.$item['ID'])->throw()->json('HTML'));
            };
            $html = $inbox($message->subject);
            checkJourney(preg_match('~href="([^"]+signup_ref=[^"]+)"~', $html, $link) === 1,
                'Sent email missing its tracked form link');
            parse_str(parse_url($link[1], PHP_URL_QUERY), $params);
            checkJourney($params['src'] === 'news' && $params['week'] === '2' && str_ends_with($link[1], '#signup'),
                'Lost original form parameters');
            $ref = $params['signup_ref'];
            $external = '<a href="https://other.example.test/join/'.$publicId.'">Other site</a><img src="'.$url.'">';
            checkJourney(SignupAttribution::decorate($external, $message) === $external, 'Unrelated link modified');
            $other = clone $form;
            $other->workspace_id++;
            $wrongForm = clone $form;
            $wrongForm->public_id = (string) Illuminate\Support\Str::uuid();
            foreach ([[$ref, $form, $leads['yes']->email], [$ref, $wrongForm, $email], [$ref, $other, $email],
                [substr($ref, 5), $form, $email], [null, $form, $email], [[$ref], $form, $email]] as $case) {
                checkJourney(SignupAttribution::source(...$case) === null, 'Invalid signup attributed');
            }
            $audience = app(AudienceController::class);
            $audience->subscribe($post(['email'=>$email, 'consent'=>'1', 'signup_ref'=>$ref]), $publicId, app(DispatchTestMessage::class));
            $consents = DB::table('audience_consents')->where('form_id', $formId);
            checkJourney($consents->sole()->source_message_id === $message->id, 'Wrong source message');
            checkJourney($openTab('performance')->results->flatten()->sum('signups') === 0, 'Pending signup counted');
            checkJourney(preg_match('~/join/confirm/([a-zA-Z0-9]+)~', $inbox('Confirm your subscription'), $match) === 1,
                'No confirmation link');
            $audience->confirm($post([]), $match[1]);
            $duplicate = (array) $consents->sole();
            unset($duplicate['id']);
            DB::table('audience_consents')->insert($duplicate);
            $metrics = $openTab('performance')->results->get($step->id)->firstWhere('variant', 'A');
            checkJourney($metrics->signups === 1 && $metrics->converted === 0, 'Signup counted as a purchase or counted twice');
        }
        if ($index < 3) {
            $type = ['opened','clicked','conversion'][$index];
            $id = $batch[$leads['yes']->id]->id;
            checkJourney($event($id, $type) === 'recorded' && $event($id, $type) === 'duplicate', 'Event deduplication failed');
            $tick();
            checkJourney($messages($steps[$index+1])->isEmpty(), 'Follow-up sent too soon');
            $scheduled = $openTab('recipients')->recipients->keyBy('email');
            foreach (['yes','no'] as $branch) {
                $lead = $scheduled[$leads[$branch]->email];
                $expectedSubject = $branch === 'yes' ? $alternate->subject : "$run ".$rules[$index+1];
                $sent = Message::findOrFail($batch[$leads[$branch]->id]->id)->sent_at;
                checkJourney($lead->next_subject === $expectedSubject && $lead->due_at->equalTo($sent->copy()->addHours(24)),
                    'Next subject or due time does not match the delivery rule');
            }
            DB::table('sendportal_messages')->whereIn('id', $batch->pluck('id'))->update(['sent_at'=>now('UTC')->subHours(25)]);
        }
        $tick();
    }
    $statuses = DB::table('outreach_enrollments')->where('sequence_id', $sequence)->pluck('status','subscriber_id');
    checkJourney($statuses[$leads['reply']->id] === 'replied' && $statuses[$leads['optout']->id] === 'stopped'
        && $statuses->filter(fn ($status) => $status === 'complete')->count() === 2, 'Wrong final enrollment states');
    $invitations = $messages($steps[2]);
    $report = view('sendportal::campaigns.reports.recipients', ['messages' => $invitations]);
    view()->callComposer($report);
    $outcomes = $report->getData()['outcomes'];
    $signup = $outcomes->get($invitations[$leads['no']->id]->id);
    $purchase = $outcomes->get($invitations[$leads['yes']->id]->id);
    checkJourney($signup->signup_at && !$signup->converted_at && !$purchase->signup_at && $purchase->converted_at,
        'Campaign recipients mixed up signup and conversion dates');
    $view = $openTab('recipients');
    checkJourney($openTab('performance')->results->flatten()->sum('converted') === 1 && $openTab('replies')->replies->total() === 1, 'Missing attribution');
    checkJourney($view->recipients->every(fn ($person) => !$person->next_subject && !$person->due_at),
        'Stopped or finished lead still shows a next email');
    checkJourney($event($signup->id, 'conversion') === 'recorded', 'Later purchase was lost');
    $both = $openTab('performance')->results->get($steps[2]->id)->firstWhere('variant', 'A');
    checkJourney($both->signups === 1 && $both->converted === 1, 'Later purchase replaced the original signup');
    $received = [];
    $items = Http::timeout(5)->get('http://mailpit:8025/preview-inbox/api/v1/search', ['query'=>'subject:'.$run])->throw()->json('messages');
    foreach ($items as $item) $received[] = $item['Subject'].'|'.$item['To'][0]['Address'];
    sort($expected);
    sort($received);
    checkJourney($received === $expected, 'Local inbox differed from the expected subjects or recipients');
    echo "PASS: ten local sequence emails, a confirmed signup without purchase, timed steps, variants, enrollment, pause/resume, opt-outs, replies, conversions and duplicate prevention.\n";
} finally {
    DB::rollBack();
}
