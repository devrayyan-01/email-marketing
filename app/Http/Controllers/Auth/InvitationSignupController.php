<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Invitation;
use App\Models\User;
use App\Services\Workspaces\AcceptInvitation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Illuminate\Validation\ValidationException;

final class InvitationSignupController extends Controller
{
    public function show(string $token): View
    {
        $invitation = Invitation::with('workspace')->where('token', $token)->whereNull('user_id')->first();
        abort_unless($invitation && $invitation->isNotExpired(), 404);
        return view('auth.invitation-signup', compact('invitation'));
    }

    public function store(Request $request, string $token, AcceptInvitation $acceptInvitation): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ]);

        $user = DB::transaction(function () use ($token, $data, $acceptInvitation): User {
            $invitation = Invitation::where('token', $token)->whereNull('user_id')->lockForUpdate()->first();
            abort_unless($invitation && $invitation->isNotExpired(), 404);
            if (! hash_equals(Str::lower(trim($invitation->email)), Str::lower(trim($data['email'])))) {
                throw ValidationException::withMessages(['email' => 'Use the email address that received this invitation.']);
            }
            if (User::whereRaw('LOWER(email) = ?', [Str::lower(trim($invitation->email))])->exists()) {
                throw ValidationException::withMessages(['email' => 'An account already uses this email. Please sign in.']);
            }
            $user = User::create([
                'name' => $data['name'],
                'email' => trim($invitation->email),
                'email_verified_at' => now(),
                'password' => Hash::make($data['password']),
            ]);
            $workspaceId = (int) $invitation->workspace_id;
            $acceptInvitation->handle($user, $invitation);
            $user->current_workspace_id = $workspaceId;
            $user->save();
            return $user;
        }, 3);

        Auth::login($user);
        $request->session()->regenerate();
        return redirect()->route('sendportal.dashboard');
    }
}
