<?php

require '/var/www/html/vendor/autoload.php';
$testPassword = bin2hex(random_bytes(16));
$app = require '/var/www/html/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

if (getenv('AUDIENCE_ACCEPTANCE_RECOVERY') !== '1' || getenv('APP_URL') !== 'https://localhost:18443') {
    fwrite(STDERR, "Refusing to run outside the isolated recovery installation.\n");
    exit(2);
}

use App\Models\Invitation;
use App\Models\User;
use App\Models\Workspace;
use GuzzleHttp\Client;
use GuzzleHttp\Cookie\CookieJar;
use Illuminate\Support\Str;

$workspace = Workspace::findOrFail(1);
$email = 'invited-'.Str::lower(Str::random(10)).'@example.invalid';
$invitation = Invitation::create([
    'id' => (string) Str::uuid(), 'workspace_id' => $workspace->id,
    'user_id' => null, 'role' => Workspace::ROLE_MEMBER,
    'email' => $email, 'token' => Str::random(40),
]);

$jar = new CookieJar();
$http = new Client(['base_uri' => 'http://127.0.0.1:80', 'cookies' => $jar, 'http_errors' => false, 'allow_redirects' => false]);
$path = '/invitation/'.$invitation->token.'/accept';

try {
    if ($http->get('/register')->getStatusCode() !== 404) {
        throw new RuntimeException('Anonymous registration is open.');
    }
    $html = view('workspaces.emails.invitation-to-new-user', compact('invitation'))->render();
    if (! str_contains($html, $path) || str_contains($html, 'register?invitation=')) {
        throw new RuntimeException('Invitation email does not link to private signup.');
    }
    $form = $http->get($path);
    if ($form->getStatusCode() !== 200 || ! str_contains((string) $form->getBody(), $workspace->name)) {
        throw new RuntimeException('Invitation page did not render.');
    }
    if (! preg_match('/name="_token" value="([^"]+)"/', (string) $form->getBody(), $match)) {
        throw new RuntimeException('Invitation form has no CSRF token.');
    }
    $csrf = $match[1];
    // The local app sets Secure cookies because its public gateway uses HTTPS.
    // This recovery-only script calls the backend loopback HTTP port.
    foreach ($jar as $cookie) {
        $cookie->setSecure(false);
    }
    $wrong = $http->post($path, ['form_params' => [
        '_token' => $csrf, 'name' => 'Invited Member', 'email' => 'wrong@example.invalid',
        'password' => $testPassword, 'password_confirmation' => $testPassword,
    ]]);
    if ($wrong->getStatusCode() !== 302 || User::where('email', $email)->exists()) {
        throw new RuntimeException('Wrong-address response failed: status '.$wrong->getStatusCode().', created '.(int) User::where('email', $email)->exists());
    }
    foreach ($jar as $cookie) {
        $cookie->setSecure(false);
    }
    $valid = $http->post($path, ['form_params' => [
        '_token' => $csrf, 'name' => 'Invited Member', 'email' => strtoupper($email),
        'password' => $testPassword, 'password_confirmation' => $testPassword,
    ]]);
    $user = User::where('email', $email)->first();
    if ($valid->getStatusCode() !== 302 || ! $user || ! $user->email_verified_at
        || ! $user->onWorkspace($workspace) || (int) $user->current_workspace_id !== (int) $workspace->id
        || Invitation::whereKey($invitation->id)->exists()) {
        throw new RuntimeException('Invitation acceptance failed: status '.$valid->getStatusCode().', user '.(int) (bool) $user.', verified '.(int) (bool) $user?->email_verified_at.', membership '.(int) (bool) $user?->onWorkspace($workspace).', current '.(int) ($user?->current_workspace_id ?? 0).', pending '.(int) Invitation::whereKey($invitation->id)->exists());
    }

    $replay = new Client(['base_uri' => 'http://127.0.0.1:80', 'cookies' => true, 'http_errors' => false, 'allow_redirects' => false]);
    if ($replay->get($path)->getStatusCode() !== 404) {
        throw new RuntimeException('Consumed invitation can be opened again.');
    }
    $expired = Invitation::create([
        'id' => (string) Str::uuid(), 'workspace_id' => $workspace->id,
        'user_id' => null, 'role' => Workspace::ROLE_MEMBER,
        'email' => 'expired-'.Str::lower(Str::random(10)).'@example.invalid',
        'token' => Str::random(40), 'created_at' => now()->subDays(8),
    ]);
    if ($replay->get('/invitation/'.$expired->token.'/accept')->getStatusCode() !== 404) {
        throw new RuntimeException('Expired invitation was shown.');
    }
    echo "PASS: registration closed, invite email link, wrong address held, verified member created, token consumed, expiry enforced\n";
} finally {
    $invitation->delete();
    if (isset($expired)) {
        $expired->delete();
    }
    $user = User::where('email', $email)->first();
    if ($user) {
        $user->workspaces()->detach();
        $user->delete();
    }
}
