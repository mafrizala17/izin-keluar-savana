<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_route_does_not_exist(): void
    {
        $this->assertFalse(Route::has('register'));

        $this->get('/register')->assertNotFound();
        $this->post('/register', [])->assertNotFound();
    }

    public function test_active_user_can_login_with_email(): void
    {
        $user = User::factory()->create([
            'email' => 'budi@savana.test',
            'password' => 'secret123',
        ]);

        $response = $this->post(route('login'), [
            'login' => 'budi@savana.test',
            'password' => 'secret123',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_active_user_can_login_with_employee_code(): void
    {
        $user = User::factory()->create([
            'password' => 'secret123',
        ]);

        $response = $this->post(route('login'), [
            'login' => strtolower($user->kode_karyawan),
            'password' => 'secret123',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_inactive_user_cannot_login(): void
    {
        $user = User::factory()->inactive()->create([
            'email' => 'nonaktif@savana.test',
            'password' => 'secret123',
        ]);

        $response = $this->from(route('login'))->post(route('login'), [
            'login' => $user->email,
            'password' => 'secret123',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_deactivated_authenticated_user_is_logged_out_by_middleware(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);
        $user->update(['is_active' => false]);

        $response = $this->get(route('dashboard'));

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_login_is_rate_limited_after_five_failed_attempts(): void
    {
        $user = User::factory()->create([
            'email' => 'limit@savana.test',
            'password' => 'secret123',
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login'), [
                'login' => $user->email,
                'password' => 'wrong-password',
            ])->assertSessionHasErrors('login');
        }

        $response = $this->post(route('login'), [
            'login' => $user->email,
            'password' => 'secret123',
        ]);

        $response->assertSessionHasErrors('login');
        $this->assertStringContainsString(
            'Terlalu banyak percobaan masuk',
            session('errors')->first('login')
        );
        $this->assertGuest();
    }

    public function test_authenticated_user_can_change_own_password(): void
    {
        $user = User::factory()->create([
            'password' => 'old-password',
        ]);

        $response = $this->actingAs($user)
            ->from(route('password.edit'))
            ->put(route('password.update'), [
                'current_password' => 'old-password',
                'password' => 'new-password-123',
                'password_confirmation' => 'new-password-123',
            ]);

        $response->assertRedirect(route('password.edit'));
        $response->assertSessionHas('status');

        $user->refresh();
        $this->assertTrue(Hash::check('new-password-123', $user->password));
    }

    public function test_user_cannot_change_password_with_wrong_current_password(): void
    {
        $user = User::factory()->create([
            'password' => 'old-password',
        ]);

        $response = $this->actingAs($user)
            ->from(route('password.edit'))
            ->put(route('password.update'), [
                'current_password' => 'wrong-password',
                'password' => 'new-password-123',
                'password_confirmation' => 'new-password-123',
            ]);

        $response->assertRedirect(route('password.edit'));
        $response->assertSessionHasErrors('current_password');
    }
}
