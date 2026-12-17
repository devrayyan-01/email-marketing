<?php

// Run offline in the existing application image. No HTTP, sessions or database.
declare(strict_types=1);

use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\RateLimiter;
use Illuminate\Cache\Repository;
use Illuminate\Config\Repository as Config;
use Illuminate\Container\Container;
use Illuminate\Contracts\View\Factory;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Facade;

require '/var/www/html/vendor/autoload.php';
require $argv[1];
$app = new Container();
Container::setInstance($app);
Facade::setFacadeApplication($app);
$app->instance('config', new Config(['app' => ['url'=>'https://localhost']]));
$limiter = new RateLimiter(new Repository(new ArrayStore()));
$app->instance(RateLimiter::class, $limiter);
// Stop after limiter registration without booting UI, storage or delivery providers.
final class RegistrationComplete extends Exception {}
$app->bind(Factory::class, static fn () => throw new RegistrationComplete());
try {
    (new App\Providers\AppServiceProvider($app))->boot();
} catch (RegistrationComplete) {}
if (!$limiter->limiter('workspace-web')) throw new RuntimeException('No web rate policy');
$middleware = new ThrottleRequests($limiter);
foreach ([
    ['login', 'login', 12],
    ['broadcasting/auth', 'channels', 60],
    ['write', 'write', 90],
    ['editor/uploads', 'editor.assets.upload', 12],
    ['api/outreach/events', 'outreach.events', 120],
] as [$path, $name, $allowed]) {
    $request = Request::create('/'.$path, 'POST', [], [], [], ['REMOTE_ADDR'=>'192.0.2.1']);
    $request->setUserResolver(static fn () => (object)['id'=>42]);
    $request->setRouteResolver(static fn () => (new Route('POST', $path, static fn () => null))->name($name));
    for ($i=1; $i <= $allowed+1; $i++) {
        try {
            $middleware->handle($request, static fn () => new Response(''), 'workspace-web');
            if ($i > $allowed) throw new RuntimeException('Missing limit on '.$name);
        } catch (ThrottleRequestsException $error) {
            if ($i !== $allowed+1 || $error->getStatusCode() !== 429 || (int)$error->getHeaders()['Retry-After'] < 1) {
                throw new RuntimeException('Wrong throttle threshold or missing retry time');
            }
        }
    }
    echo "PASS $name, $allowed allowed then 429 and retry time\n";
}
