<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class SessionTimeoutTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_session_lifetime_is_five_minutes(): void
    {
        $this->assertSame(5, config('session.lifetime'));
    }

    public function test_session_heartbeat_redirects_unauthenticated_users_to_login(): void
    {
        $this->post(route('session.heartbeat'))
            ->assertRedirect(route('login'));
    }

    public function test_authenticated_users_can_keep_their_session_alive(): void
    {
        $user = User::query()->create([
            'name' => 'Admin Session Timeout',
            'email' => 'admin.session-timeout@simpul.test',
            'password' => 'secret123',
            'role' => 'admin',
        ]);

        $this->actingAs($user)
            ->post(route('session.heartbeat'))
            ->assertStatus(204);
    }

    public function test_expired_session_prompt_waits_for_the_user_to_choose_login(): void
    {
        $user = User::query()->create([
            'name' => 'Admin Session Timeout',
            'email' => 'admin.session-prompt@simpul.test',
            'password' => 'secret123',
            'role' => 'admin',
        ]);

        $this->actingAs($user)
            ->get(route('admin.dashboard'))
            ->assertSee('Sesi Anda telah berakhir.')
            ->assertSee('Kembali Login')
            ->assertSee('id="sessionTimeoutLogoutForm"', false);
    }
}
