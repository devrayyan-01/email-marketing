<?php

declare(strict_types=1);

namespace Tests\Feature\Invitations;

use App\Models\Invitation;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class InvitationOnlySignupTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        putenv('SENDPORTAL_REGISTER=false');
        parent::setUp();
    }

    #[Test]
    public function invited_address_can_join_once_while_public_registration_stays_closed(): void
    {
        $testPassword = bin2hex(random_bytes(16));
        $this->get('/register')->assertNotFound();
        $workspace = Workspace::factory()->create();
        $invitation = Invitation::factory()->create(['workspace_id' => $workspace->id]);
        $url = route('invitation.signup.show', $invitation->token);

        $this->get($url)->assertOk()->assertSee($workspace->name);
        $this->assertDatabaseMissing('users', ['email' => $invitation->email]);

        $this->post($url, [
            'name' => 'Invited Member', 'email' => strtoupper($invitation->email),
            'password' => $testPassword, 'password_confirmation' => $testPassword,
        ])->assertRedirect(route('sendportal.dashboard'));

        $user = User::where('email', $invitation->email)->firstOrFail();
        self::assertNotNull($user->email_verified_at);
        self::assertSame($workspace->id, $user->current_workspace_id);
        self::assertTrue($user->onWorkspace($workspace));
        $this->assertDatabaseMissing('invitations', ['id' => $invitation->id]);

        auth()->logout();
        $this->post($url, [
            'name' => 'Replay', 'email' => $invitation->email,
            'password' => $testPassword, 'password_confirmation' => $testPassword,
        ])->assertNotFound();
        self::assertSame(1, User::where('email', $invitation->email)->count());
    }

    #[Test]
    public function wrong_address_and_expired_token_cannot_create_accounts(): void
    {
        $testPassword = bin2hex(random_bytes(16));
        $workspace = Workspace::factory()->create();
        $invitation = Invitation::factory()->create(['workspace_id' => $workspace->id]);
        $url = route('invitation.signup.show', $invitation->token);
        $this->post($url, [
            'name' => 'Wrong Address', 'email' => 'wrong@example.invalid',
            'password' => $testPassword, 'password_confirmation' => $testPassword,
        ])->assertSessionHasErrors('email');
        $this->assertDatabaseMissing('users', ['email' => $invitation->email]);

        $invitation->created_at = now()->subDays(8);
        $invitation->save();
        $this->get($url)->assertNotFound();
        $this->post($url, [
            'name' => 'Expired', 'email' => $invitation->email,
            'password' => $testPassword, 'password_confirmation' => $testPassword,
        ])->assertNotFound();
        $this->assertDatabaseMissing('users', ['email' => $invitation->email]);
    }
}
