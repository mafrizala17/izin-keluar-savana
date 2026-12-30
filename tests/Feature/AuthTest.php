<?php

namespace Tests\Feature;

use App\Models\Division;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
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

    public function test_profile_page_displays_all_sections_and_user_can_update_profile_with_avatar(): void
    {
        Storage::fake('public');

        $division = Division::query()->create(['nama' => 'Operasional', 'is_active' => true]);
        $user = User::factory()->create([
            'name' => 'Rina Kartika',
            'email' => 'rina@savana.test',
            'division_id' => $division->id,
        ]);
        $originalCode = $user->kode_karyawan;

        $this->actingAs($user)
            ->get(route('password.edit'))
            ->assertOk()
            ->assertSee('Foto Profil')
            ->assertSee('Informasi Pribadi')
            ->assertSee('Informasi Pekerjaan')
            ->assertSee('Ganti Kata Sandi')
            ->assertSee('Operasional');

        $response = $this->actingAs($user)
            ->from(route('password.edit'))
            ->put(route('profile.update'), [
                'avatar' => UploadedFile::fake()->image('avatar.png'),
                'name' => 'Rina Baru',
                'email' => 'rina.baru@savana.test',
                'phone' => '08123456789',
                'address' => 'Jl. Merdeka No. 10',
                'job_title' => 'Koordinator Lapangan',
                'kode_karyawan' => 'SVN-9999',
            ]);

        $response->assertRedirect(route('password.edit'));
        $response->assertSessionHas('status');

        $user->refresh();
        $this->assertSame('Rina Baru', $user->name);
        $this->assertSame('rina.baru@savana.test', $user->email);
        $this->assertSame('08123456789', $user->phone);
        $this->assertSame('Jl. Merdeka No. 10', $user->address);
        $this->assertSame('Koordinator Lapangan', $user->job_title);
        $this->assertSame($originalCode, $user->kode_karyawan);
        $this->assertNotNull($user->avatar_path);
        Storage::disk('public')->assertExists($user->avatar_path);
    }
}
