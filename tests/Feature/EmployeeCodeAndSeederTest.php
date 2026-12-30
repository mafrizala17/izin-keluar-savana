<?php

namespace Tests\Feature;

use App\Models\AssessmentSetting;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class EmployeeCodeAndSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_automatically_receives_formatted_employee_code_and_ignores_mass_assignment(): void
    {
        $user = User::create([
            'name' => 'Siti Aminah',
            'email' => 'siti@savana.test',
            'password' => 'password123',
            'kode_karyawan' => 'HACK-9999',
        ]);

        $user->refresh();

        $this->assertSame(sprintf('SVN-%04d', $user->id), $user->kode_karyawan);
    }

    public function test_database_seeder_creates_roles_permissions_admin_and_assessment_settings(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertNotNull(Role::findByName('karyawan'));
        $this->assertNotNull(Role::findByName('kepala_divisi'));
        $this->assertNotNull(Role::findByName('hrd'));
        $this->assertNotNull(Role::findByName('admin'));

        $admin = User::query()->where('email', 'admin@savana.test')->first();
        $this->assertNotNull($admin);
        $this->assertTrue($admin->hasRole('admin'));
        $this->assertTrue($admin->is_active);
        $this->assertSame(sprintf('SVN-%04d', $admin->id), $admin->kode_karyawan);

        $setting = AssessmentSetting::query()->first();
        $this->assertNotNull($setting);
        $this->assertSame(3, $setting->batas_frekuensi);
        $this->assertSame(360, $setting->batas_durasi_menit);
        $this->assertSame(15, $setting->toleransi_menit);
        $this->assertSame(1, $setting->batas_terlambat);
    }
}
