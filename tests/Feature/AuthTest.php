<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_from_root_and_protected_routes(): void
    {
        $this->get('/')->assertRedirect(route('login'));
        $this->get(route('invoices.index'))->assertRedirect(route('login'));
        $this->get(route('invoices.data'))->assertRedirect(route('login'));
        $this->get(route('settings.edit'))->assertRedirect(route('login'));
        $this->get(route('profile.edit'))->assertRedirect(route('login'));
    }

    public function test_public_registration_route_is_disabled(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register')->assertNotFound();
    }

    public function test_user_can_login_and_logout(): void
    {
        $user = User::factory()->create([
            'email' => 'freelancer@example.test',
            'password' => 'StrongPass#123',
        ]);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Masuk ke akun Anda');

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'StrongPass#123',
            'remember' => '1',
        ])->assertRedirect(route('invoices.index'));

        $this->assertAuthenticatedAs($user);

        $this->get('/')->assertRedirect(route('invoices.index'));

        $this->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_invalid_credentials_fail_and_rate_limit_triggers(): void
    {
        User::factory()->create([
            'email' => 'freelancer@example.test',
            'password' => 'StrongPass#123',
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.store'), [
                'email' => 'freelancer@example.test',
                'password' => 'wrong-password',
            ])->assertSessionHasErrors('email');
        }

        $this->post(route('login.store'), [
            'email' => 'freelancer@example.test',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');

        $this->assertStringContainsString(
            'Terlalu banyak percobaan masuk',
            session('errors')->first('email')
        );
    }
}
