<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\NavigationService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NavigationLayoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
    }

    public function test_karyawan_sees_karyawan_navigation_items(): void
    {
        $user = User::factory()->create();
        $user->assignRole('karyawan');

        $items = NavigationService::forUser($user);
        $this->assertCount(4, $items);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('Navigasi samping');
        $response->assertSee('Navigasi bawah');
        $response->assertSee('Beranda');
        $response->assertSee('Aktivitas');
        $response->assertSee('Ajukan Izin');
        $response->assertSee('Riwayat Izin');
        $response->assertSee('Rekap Pribadi');
        $response->assertSee('Pelanggaran Terlambat');
        $response->assertSee('Profil');
        $response->assertDontSee('Master Data');
        $response->assertDontSee('Persetujuan');
        $response->assertDontSee('Catat Jam');
    }

    public function test_kepala_divisi_and_hrd_see_approval_and_report_navigation_items(): void
    {
        foreach (['kepala_divisi', 'hrd'] as $role) {
            $user = User::factory()->create();
            $user->assignRole($role);

            $items = NavigationService::forUser($user);
            $this->assertCount(5, $items);

            $response = $this->actingAs($user)->get(route('dashboard'));

            $response->assertOk();
            $response->assertSee('Beranda');
            $response->assertSee('Persetujuan');
            $response->assertSee('Laporan');
            $response->assertSee('Rekap Izin');
            $response->assertSee('Rekap Izin Pribadi');
            $response->assertSee('Pelanggaran Terlambat');
            $response->assertSee('Profil');
            $response->assertDontSee('Ajukan');
            $response->assertDontSee('Master Data');
            $response->assertDontSee('Catat Jam');
        }
    }

    public function test_admin_sees_admin_navigation_items(): void
    {
        $user = User::factory()->create();
        $user->assignRole('admin');

        $items = NavigationService::forUser($user);
        $this->assertCount(5, $items);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('Beranda');
        $response->assertSee('Operasional');
        $response->assertSee('Rekap Izin');
        $response->assertSee('Catatan Jam');
        $response->assertSee('Rekap Izin Pribadi');
        $response->assertSee('Rekap Izin Tugas');
        $response->assertSee('Pelanggaran Terlambat');
        $response->assertSee('Master Data');
        $response->assertSee('Riwayat');
        $response->assertSee('Profil');
        $response->assertSee('data-confirm=', false);
        $response->assertDontSee('Ajukan');
        $response->assertDontSee('Persetujuan');
    }
}
