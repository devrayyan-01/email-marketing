<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

final class ConfiguredProviderWebhook
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->routeIs('sendportal.api.webhooks.*')) {
            abort_unless(config('sendportal-host.native_webhooks'), 404);
        }
        return $next($request);
    }
}
