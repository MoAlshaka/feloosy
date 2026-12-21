<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The two switches a public deployment depends on: closed sign-up, and a
 * scheduled-work endpoint that only answers to its own token.
 */
class DeploymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_tick_endpoint_is_closed_when_no_token_is_configured(): void
    {
        config(['feloosy.cron_token' => null]);

        $this->get('/internal/tick?token=anything')->assertNotFound();
        $this->post('/internal/tick')->assertNotFound();
    }

    public function test_the_tick_endpoint_refuses_a_wrong_token(): void
    {
        config(['feloosy.cron_token' => 'right-token']);

        $this->get('/internal/tick?token=wrong')->assertNotFound();
        $this->withHeader('Authorization', 'Bearer wrong')->post('/internal/tick')->assertNotFound();
    }

    public function test_the_tick_endpoint_runs_the_command_with_the_right_token(): void
    {
        config(['feloosy.cron_token' => 'right-token']);

        $this->withHeader('Authorization', 'Bearer right-token')
            ->post('/internal/tick')
            ->assertOk()
            ->assertJsonPath('ok', true);
    }

    public function test_sign_up_can_be_closed(): void
    {
        config(['feloosy.registration_open' => false]);

        $this->get('/register')->assertNotFound();
        $this->post('/register', [
            'name' => 'Stranger', 'email' => 'stranger@example.test',
            'password' => 'secret-pass', 'password_confirmation' => 'secret-pass',
        ])->assertNotFound();

        $this->postJson('/api/v1/register', [
            'name' => 'Stranger', 'email' => 'stranger@example.test', 'password' => 'secret-pass',
        ])->assertForbidden();

        $this->assertSame(0, User::count());
    }

    public function test_sign_up_is_open_by_default(): void
    {
        config(['feloosy.registration_open' => true]);

        $this->get('/register')->assertOk();
    }
}
