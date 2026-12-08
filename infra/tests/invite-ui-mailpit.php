<?php

require '/var/www/html/vendor/autoload.php';
$testPassword = bin2hex(random_bytes(16));
$app = require '/var/www/html/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

if (getenv('AUDIENCE_ACCEPTANCE_RECOVERY') !== '1' || getenv('APP_URL') !== 'https://localhost:18443') {
    fwrite(STDERR, "Refusing to run outside the isolated recovery installation.\n");
    exit(2);
}
if (config('mail.default') !== 'smtp' || config('mail.mailers.smtp.host') !== '127.0.0.1') {
    fwrite(STDERR, "Recovery internal Mailpit SMTP is required.\n");
    exit(2);
}

use App\Models\Invitation;
use App\Models\User;
use App\Models\Workspace;
use GuzzleHttp\Client;
use GuzzleHttp\Cookie\CookieJar;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

function csrfFrom(string $html): string
{
    if (! preg_match('/name="_token" value="([^"]+)"/', $html, $match)) {
        throw new RuntimeException('Page is missing CSRF token.');
    }
    return $match[1];
}
function loopbackCookies(CookieJar $jar): void
{
    foreach ($jar as $cookie) {
        $cookie->setSecure(false);
    }
}

$run = Str::lower(Str::random(10));
$ownerEmail = 'owner-'.$run.'@example.invalid';
$memberEmail = 'member-'.$run.'@example.invalid';
$password = Str::random(24);
$owner = User::create([
    'name' => 'Synthetic Owner', 'email' => $ownerEmail,
    'email_verified_at' => now(), 'password' => Hash::make($password),
]);
$workspace = Workspace::create(['name' => 'Synthetic Invite '.$run, 'owner_id' => $owner->id]);
$workspace->users()->attach($owner, ['role' => Workspace::ROLE_OWNER]);
$owner->current_workspace_id = $workspace->id;
$owner->save();

try {
    $ownerJar = new CookieJar();
    $ownerHttp = new Client(['base_uri' => 'http://127.0.0.1:80', 'cookies' => $ownerJar, 'http_errors' => false, 'allow_redirects' => false]);
    $login = $ownerHttp->get('/login');
    if ($login->getStatusCode() !== 200) {
        throw new RuntimeException('Owner login page unavailable.');
    }
    loopbackCookies($ownerJar);
    $signedIn = $ownerHttp->post('/login', ['form_params' => [
        '_token' => csrfFrom((string) $login->getBody()),
        'email' => $ownerEmail, 'password' => $password,
    ]]);
    if ($signedIn->getStatusCode() !== 302) {
        throw new RuntimeException('Synthetic owner login failed: '.$signedIn->getStatusCode());
    }
    loopbackCookies($ownerJar);
    $users = $ownerHttp->get('/users');
    if ($users->getStatusCode() !== 200 || ! str_contains((string) $users->getBody(), 'invitations')) {
        throw new RuntimeException('Owner Invite UI unavailable: '.$users->getStatusCode());
    }
    loopbackCookies($ownerJar);
    $invited = $ownerHttp->post('/users/invitations', ['form_params' => [
        '_token' => csrfFrom((string) $users->getBody()), 'email' => $memberEmail,
    ]]);
    if ($invited->getStatusCode() !== 302) {
        throw new RuntimeException('Owner Invite UI rejected a synthetic address: '.$invited->getStatusCode());
    }
    $invitation = Invitation::where('workspace_id', $workspace->id)->where('email', $memberEmail)->first();
    if (! $invitation) {
        throw new RuntimeException('Owner Invite UI did not create an invitation.');
    }

    $preview = new Client(['base_uri' => 'http://127.0.0.1:8025/preview-inbox/', 'http_errors' => false]);
    $search = $preview->get('api/v1/search', ['query' => ['query' => 'to:'.$memberEmail]]);
    $items = json_decode((string) $search->getBody(), true);
    $id = $items['messages'][0]['ID'] ?? null;
    if ($search->getStatusCode() !== 200 || ! $id) {
        throw new RuntimeException('Local Mailpit did not capture owner invitation.');
    }
    $captured = $preview->get('api/v1/message/'.$id);
    $payload = json_decode((string) $captured->getBody(), true);
    $expectedPath = '/invitation/'.$invitation->token.'/accept';
    if ($captured->getStatusCode() !== 200 || ! str_contains((string) ($payload['HTML'] ?? ''), $expectedPath)) {
        throw new RuntimeException('Captured invitation email omitted private signup link.');
    }

    $memberJar = new CookieJar();
    $memberHttp = new Client(['base_uri' => 'http://127.0.0.1:80', 'cookies' => $memberJar, 'http_errors' => false, 'allow_redirects' => false]);
    $join = $memberHttp->get($expectedPath);
    if ($join->getStatusCode() !== 200) {
        throw new RuntimeException('Captured invite link did not open: '.$join->getStatusCode());
    }
    loopbackCookies($memberJar);
    $accepted = $memberHttp->post($expectedPath, ['form_params' => [
        '_token' => csrfFrom((string) $join->getBody()), 'name' => 'Synthetic Member',
        'email' => $memberEmail, 'password' => $testPassword,
        'password_confirmation' => $testPassword,
    ]]);
    $member = User::where('email', $memberEmail)->first();
    if ($accepted->getStatusCode() !== 302 || ! $member || ! $member->email_verified_at
        || ! $member->onWorkspace($workspace) || Invitation::whereKey($invitation->id)->exists()) {
        throw new RuntimeException('Captured invite link did not complete signup.');
    }
    $fresh = new Client(['base_uri' => 'http://127.0.0.1:80', 'http_errors' => false, 'allow_redirects' => false]);
    if ($fresh->get($expectedPath)->getStatusCode() !== 404 || $fresh->get('/register')->getStatusCode() !== 404) {
        throw new RuntimeException('Invite replay or public registration is open.');
    }
    echo "PASS: owner Invite UI, Mailpit capture, private link signup, verified membership, one-use token, registration closed\n";
} finally {
    Invitation::where('workspace_id', $workspace->id)->delete();
    foreach ([$ownerEmail, $memberEmail] as $syntheticEmail) {
        $user = User::where('email', $syntheticEmail)->first();
        if ($user) {
            $user->workspaces()->detach();
            $user->delete();
        }
    }
    $workspace->delete();
}
