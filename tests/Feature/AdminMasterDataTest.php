<?php

namespace Tests\Feature;

use App\Models\AssessmentSetting;
use App\Models\Division;
use App\Models\User;
use Database\Seeders\AssessmentSettingSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminMasterDataTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RoleSeeder::class,
            AssessmentSettingSeeder::class,
        ]);

        $this->admin = User::factory()->create([
            'email' => 'admin@savana.test',
        ]);
        $this->admin->assignRole('admin');
    }

    public function test_non_admin_cannot_access_master_data_routes(): void
    {
        foreach (['karyawan', 'kepala_divisi', 'hrd'] as $role) {
            $user = User::factory()->create();
            $user->assignRole($role);

            $this->actingAs($user)->get(route('admin.users.index'))->assertForbidden();
            $this->actingAs($user)->get(route('admin.divisions.index'))->assertForbidden();
            $this->actingAs($user)->get(route('admin.assessment-settings.edit'))->assertForbidden();
        }
    }

    public function test_admin_can_create_update_and_toggle_division(): void
    {
        $kadiv = User::factory()->create(['name' => 'Pak Budi']);
        $kadiv->assignRole('kepala_divisi');

        $this->actingAs($this->admin)
            ->post(route('admin.divisions.store'), [
                'nama' => 'Operasional',
                'head_id' => $kadiv->id,
            ])
            ->assertRedirect(route('admin.divisions.index'));

        $division = Division::query()->where('nama', 'Operasional')->firstOrFail();
        $this->assertSame($kadiv->id, $division->head_id);
        $this->assertTrue($division->is_active);

        $this->actingAs($this->admin)
            ->getJson(route('admin.divisions.index'), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->assertJsonFragment(['nama' => 'Operasional', 'head_name' => 'Pak Budi']);

        $this->actingAs($this->admin)
            ->put(route('admin.divisions.update', $division), [
                'nama' => 'Operasional Lapangan',
                'head_id' => null,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.divisions.index'));

        $division->refresh();
        $this->assertSame('Operasional Lapangan', $division->nama);
        $this->assertNull($division->head_id);

        $this->actingAs($this->admin)
            ->patch(route('admin.divisions.toggle-active', $division))
            ->assertRedirect(route('admin.divisions.index'));

        $this->assertFalse($division->fresh()->is_active);
    }

    public function test_admin_can_manage_users_and_kode_karyawan_cannot_be_modified(): void
    {
        $division = Division::query()->create(['nama' => 'Keuangan', 'is_active' => true]);

        $this->actingAs($this->admin)
            ->post(route('admin.users.store'), [
                'name' => 'Rina Kartika',
                'email' => 'rina@savana.test',
                'password' => 'password123',
                'role' => 'karyawan',
                'division_id' => $division->id,
            ])
            ->assertRedirect(route('admin.users.index'));

        $user = User::query()->where('email', 'rina@savana.test')->firstOrFail();
        $originalCode = $user->kode_karyawan;
        $this->assertSame(sprintf('SVN-%04d', $user->id), $originalCode);
        $this->assertNotEmpty($user->uuid);
        $this->assertStringContainsString($user->uuid, route('admin.users.edit', $user));
        $this->assertTrue($user->hasRole('karyawan'));

        // Sequential integer ID must not resolve the user edit route
        $this->actingAs($this->admin)
            ->get("/admin/users/{$user->id}/edit")
            ->assertNotFound();

        $this->actingAs($this->admin)
            ->getJson(route('admin.users.index'), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->assertJsonFragment(['kode_karyawan' => $originalCode, 'division_name' => 'Keuangan']);

        $this->actingAs($this->admin)
            ->put(route('admin.users.update', $user), [
                'name' => 'Rina Updated',
                'email' => 'rina@savana.test',
                'role' => 'kepala_divisi',
                'division_id' => $division->id,
                'kode_karyawan' => 'SVN-9999',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.users.index'));

        $user->refresh();
        $this->assertSame('Rina Updated', $user->name);
        $this->assertSame($originalCode, $user->kode_karyawan);
        $this->assertTrue($user->hasRole('kepala_divisi'));

        $this->actingAs($this->admin)
            ->patch(route('admin.users.reset-password', $user), [
                'password' => 'new-secret-123',
                'password_confirmation' => 'new-secret-123',
            ])
            ->assertRedirect(route('admin.users.edit', $user));

        $this->assertTrue(Hash::check('new-secret-123', $user->fresh()->password));

        $this->actingAs($this->admin)
            ->patch(route('admin.users.toggle-active', $user))
            ->assertRedirect(route('admin.users.index'));

        $this->assertFalse($user->fresh()->is_active);
    }

    public function test_admin_cannot_deactivate_own_account(): void
    {
        $this->actingAs($this->admin)
            ->patch(route('admin.users.toggle-active', $this->admin))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('error');

        $this->assertTrue($this->admin->fresh()->is_active);
    }

    public function test_admin_can_update_assessment_settings(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.assessment-settings.edit'))
            ->assertOk()
            ->assertSee('Pengaturan Batas Penilaian');

        $this->actingAs($this->admin)
            ->put(route('admin.assessment-settings.update'), [
                'batas_frekuensi' => 4,
                'batas_durasi_menit' => 420,
                'toleransi_menit' => 10,
                'batas_terlambat' => 2,
            ])
            ->assertRedirect(route('admin.assessment-settings.edit'))
            ->assertSessionHas('status');

        $setting = AssessmentSetting::query()->firstOrFail();
        $this->assertSame(4, $setting->batas_frekuensi);
        $this->assertSame(420, $setting->batas_durasi_menit);
        $this->assertSame(10, $setting->toleransi_menit);
        $this->assertSame(2, $setting->batas_terlambat);
    }
}
