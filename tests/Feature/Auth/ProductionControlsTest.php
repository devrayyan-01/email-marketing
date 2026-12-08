<?php

namespace Tests\Feature\Auth;

use App\Models\ApiToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ProductionControlsTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_token_is_shown_once_and_only_its_digest_is_stored(): void
    {
        [$workspace, $user] = $this->createUserAndWorkspace();
        $this->actingAs($user)->post(route('api-tokens.store'), ['description' => 'Internal reporting'])
            ->assertRedirect(route('api-tokens.index'));
        $secret = session('issued_api_token');
        $this->assertIsString($secret);
        $stored = ApiToken::where('workspace_id', $workspace->id)->sole();
        $this->assertSame('sha256:'.hash('sha256', $secret), $stored->api_token);
        $this->assertSame($workspace->id, ApiToken::resolveWorkspaceId($secret));
        $this->assertNull(ApiToken::resolveWorkspaceId($stored->api_token));
        $this->get(route('api-tokens.index'))->assertSee($secret);
        $this->get(route('api-tokens.index'))->assertDontSee($secret)->assertDontSee($stored->api_token);
    }

    public function test_upload_request_limit_is_scoped_to_the_operator(): void
    {
        [, $operator] = $this->createUserAndWorkspace();
        $this->actingAs($operator);
        for ($i = 0; $i < 12; $i++) {
            $this->postJson(route('editor.assets.upload'), [])->assertUnprocessable();
        }
        $this->postJson(route('editor.assets.upload'), [])->assertTooManyRequests()->assertHeader('Retry-After');
        [, $other] = $this->createUserAndWorkspace();
        $this->actingAs($other)->postJson(route('editor.assets.upload'), [])->assertUnprocessable();
    }
}
