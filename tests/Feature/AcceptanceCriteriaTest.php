<?php

namespace Tests\Feature;

use App\Enums\PermitStatus;
use App\Enums\PermitType;
use App\Models\Division;
use App\Models\ExitPermit;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AcceptanceCriteriaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
    }

    public function test_confirmation_attributes_are_present_for_prd_9_4_actions(): void
    {
        $division = Division::query()->create(['nama' => 'Operasional', 'is_active' => true]);

        $karyawan = User::factory()->create(['division_id' => $division->id]);
        $karyawan->assignRole('karyawan');

        $kadiv = User::factory()->create(['division_id' => $division->id]);
        $kadiv->assignRole('kepala_divisi');

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $permit = new ExitPermit([
            'user_id' => $karyawan->id,
            'division_id' => $division->id,
            'jenis' => PermitType::Pribadi,
            'tanggal' => now()->toDateString(),
            'tujuan' => 'Bank',
            'alasan' => 'Keperluan pribadi',
            'rencana_keluar' => '10:00',
            'rencana_kembali' => '11:00',
            'tidak_kembali' => false,
        ]);
        $permit->forceFill(['status' => PermitStatus::MenungguKadiv])->save();

        // Login page includes motion container
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('data-motion="enter"', false);

        // Ajukan & Logout confirmations
        $this->actingAs($karyawan)
            ->get(route('permits.create'))
            ->assertOk()
            ->assertSee('data-confirm=', false)
            ->assertSee('data-motion="enter"', false);

        // Batalkan & Setujui/Tolak confirmations
        $this->actingAs($karyawan)
            ->get(route('permits.show', $permit))
            ->assertOk()
            ->assertSee('Batalkan Izin')
            ->assertSee('data-confirm=', false);

        $this->actingAs($kadiv)
            ->get(route('permits.show', $permit))
            ->assertOk()
            ->assertSee('Setujui Izin')
            ->assertSee('Tolak Izin')
            ->assertSee('data-confirm=', false);

        // Catat jam & Nonaktifkan data pages render cleanly
        $this->actingAs($admin)->get(route('attendance.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.users.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.divisions.index'))->assertOk();
    }
}
