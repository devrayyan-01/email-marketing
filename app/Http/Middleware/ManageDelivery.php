<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Mail\DeliveryPolicy;
use Closure;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Sendportal\Base\Models\EmailServiceType;

final class ManageDelivery
{
    public function handle(Request $request, Closure $next)
    {
        if (!config('delivery.external') || !$request->routeIs('sendportal.email_services.*')) {
            return $next($request);
        }

        abort_unless($request->user()?->ownsCurrentWorkspace(), 403);
        if ($request->routeIs('sendportal.email_services.store', 'sendportal.email_services.update')) {
            $request->validate([
                'type_id' => ['sometimes', 'integer', 'in:'.EmailServiceType::SMTP],
                'settings' => ['required','array:host,port,encryption,username,password'],
                'settings.host' => ['required','string','max:253'],
                'settings.port' => ['required','integer','between:1,65535'],
                'settings.encryption' => ['required','string'],
                'settings.username' => ['required','string'],
                'settings.password' => ['required','string'],
            ]);
            try {
                DeliveryPolicy::current()->service((int) $request->user()->currentWorkspaceId(), $request->input('settings'));
            } catch (DomainException $error) {
                throw ValidationException::withMessages(['settings.host'=>$error->getMessage()]);
            }
        }

        return $next($request);
    }
}
