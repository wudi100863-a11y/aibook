<?php

namespace Tests\Feature;

use App\Models\InvitationCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthInvitationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_api_request_returns_unauthorized_json(): void
    {
        $this->getJson('/api/projects')
            ->assertUnauthorized();
    }

    public function test_guest_web_api_request_redirects_to_login_route(): void
    {
        $this->get('/api/projects')
            ->assertRedirect('/login');
    }

    public function test_user_can_register_with_invitation_code(): void
    {
        InvitationCode::create([
            'code' => 'INVITE-1',
            'label' => '内测',
            'is_active' => true,
        ]);

        $response = $this->postJson('/api/register', [
            'name' => '作者',
            'email' => 'writer@example.com',
            'password' => 'password',
            'invitation_code' => 'INVITE-1',
        ]);

        $response->assertOk()->assertJsonPath('user.email', 'writer@example.com');
        $this->assertAuthenticated();
        $this->assertDatabaseHas('invitation_codes', [
            'code' => 'INVITE-1',
            'used_by' => 1,
        ]);
    }
}
