<?php

namespace Tests\Feature;

use App\Enums\PermitStatus;
use App\Enums\PermitType;
use App\Models\Division;
use App\Models\ExitPermit;
use App\Models\User;
use App\Services\AssessmentService;
use Database\Seeders\AssessmentSettingSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssessmentAndReportTest extends TestCase
{
    use RefreshDatabase;

    private Division $divisionA;

    private Division $divisionB;

    private User $karyawanA;

    private User $karyawanB;

    private User $kadivA;

    private User $hrd;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RoleSeeder::class,
            AssessmentSettingSeeder::class,
        ]);

        $this->divisionA = Division::query()->create(['nama' => 'Operasional', 'is_active' => true]);
        $this->divisionB = Division::query()->create(['nama' => 'Keuangan', 'is_active' => true]);

        $this->karyawanA = User::factory()->create(['name' => 'Andi', 'division_id' => $this->divisionA->id]);
        $this->karyawanA->assignRole('karyawan');

        $this->karyawanB = User::factory()->create(['name' => 'Budi', 'division_id' => $this->divisionB->id]);
        $this->karyawanB->assignRole('karyawan');

        $this->kadivA = User::factory()->create(['name' => 'Kadiv A', 'division_id' => $this->divisionA->id]);
        $this->kadivA->assignRole('kepala_divisi');

        $this->hrd = User::factory()->create(['name' => 'HRD']);
        $this->hrd->assignRole('hrd');

        $this->admin = User::factory()->create(['name' => 'Admin']);
        $this->admin->assignRole('admin');
    }

    public function test_assessment_ignores_duty_rejected_and_cancelled_permits(): void
    {
        $this->createPermit($this->karyawanA, PermitType::Tugas, PermitStatus::Selesai, '2026-12-02', '09:00', '10:00', '2026-12-02 09:00:00', '2026-12-02 15:00:00');
        $this->createPermit($this->karyawanA, PermitType::Pribadi, PermitStatus::Ditolak, '2026-12-03', '09:00', '10:00');
        $this->createPermit($this->karyawanA, PermitType::Pribadi, PermitStatus::Dibatalkan, '2026-12-04', '09:00', '10:00');

        $result = app(AssessmentService::class)->evaluate($this->karyawanA, 2026, 12);

        $this->assertSame(0, $result['frekuensi']);
        $this->assertSame(0, $result['total_durasi_menit']);
        $this->assertSame(0, $result['jumlah_terlambat']);
        $this->assertSame('Baik', $result['kategori']);
    }

    public function test_assessment_calculates_categories_and_late_tolerance_correctly(): void
    {
        // 2 personal completed permits, 1 on-time within 15 min tolerance, 1 late (> 15 min), total 120 mins -> 0 exceeded -> Baik
        $this->createPermit($this->karyawanA, PermitType::Pribadi, PermitStatus::Selesai, '2026-12-02', '09:00', '10:00', '2026-12-02 09:00:00', '2026-12-02 10:10:00'); // 70m, on time (<=10:15)
        $this->createPermit($this->karyawanA, PermitType::Pribadi, PermitStatus::Selesai, '2026-12-03', '13:00', '13:30', '2026-12-03 13:00:00', '2026-12-03 13:50:00'); // 50m, late (>13:45)

        $service = app(AssessmentService::class);
        $baik = $service->evaluate($this->karyawanA, 2026, 12);

        $this->assertSame(2, $baik['frekuensi']);
        $this->assertSame(120, $baik['total_durasi_menit']);
        $this->assertSame(1, $baik['jumlah_terlambat']);
        $this->assertSame('Baik', $baik['kategori']);

        // Add 3rd late permit -> 2 late (> batas_terlambat 1) -> 1 indicator exceeded -> Perlu Perhatian
        $this->createPermit($this->karyawanA, PermitType::Pribadi, PermitStatus::Selesai, '2026-12-04', '10:00', '10:30', '2026-12-04 10:00:00', '2026-12-04 11:00:00'); // 60m, late

        $perhatian = $service->evaluate($this->karyawanA, 2026, 12);
        $this->assertSame(3, $perhatian['frekuensi']);
        $this->assertSame(2, $perhatian['jumlah_terlambat']);
        $this->assertSame('Perlu Perhatian', $perhatian['kategori']);

        // Add 4th permit -> frekuensi 4 (> 3) & late 3 (> 1) -> 2 indicators exceeded -> Perlu Evaluasi
        $this->createPermit($this->karyawanA, PermitType::Pribadi, PermitStatus::Selesai, '2026-12-05', '10:00', '11:00', '2026-12-05 10:00:00', '2026-12-05 17:00:00', true);

        $evaluasi = $service->evaluate($this->karyawanA, 2026, 12);
        $this->assertSame(4, $evaluasi['frekuensi']);
        $this->assertSame(3, $evaluasi['jumlah_terlambat']);
        $this->assertSame('Perlu Evaluasi', $evaluasi['kategori']);
    }

    public function test_dashboard_and_charts_endpoints_work_for_all_roles(): void
    {
        foreach ([$this->karyawanA, $this->kadivA, $this->hrd, $this->admin] as $user) {
            $this->actingAs($user)->get(route('dashboard'))->assertOk();
            $this->actingAs($user)->getJson(route('dashboard.charts'))->assertOk();
        }
    }

    public function test_reports_are_scoped_by_role_and_support_late_violations_tab(): void
    {
        $this->actingAs($this->admin)->get(route('reports.index'))->assertOk();
        $this->actingAs($this->admin)->get(route('reports.export.excel'))->assertOk();
        $this->actingAs($this->admin)->get(route('reports.export.pdf'))->assertOk();

        // Late personal permit for Andi
        $this->createPermit($this->karyawanA, PermitType::Pribadi, PermitStatus::Selesai, '2026-12-08', '09:00', '10:00', '2026-12-08 09:00:00', '2026-12-08 10:40:00');
        $this->actingAs($this->admin)
            ->getJson(route('reports.index', ['type' => 'terlambat', 'bulan' => '2026-12']), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonFragment(['name' => 'Andi', 'terlambat_menit' => 40]);

        // Karyawan sees only self
        $this->actingAs($this->karyawanA)
            ->getJson(route('reports.index', ['bulan' => '2026-12']), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonFragment(['name' => 'Andi']);

        // Kepala Divisi A sees only division A members (Andi & Kadiv A), not Budi
        $this->actingAs($this->kadivA)
            ->getJson(route('reports.index', ['bulan' => '2026-12']), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->assertJsonFragment(['name' => 'Andi'])
            ->assertJsonMissing(['name' => 'Budi']);

        // HRD sees all and can filter by division
        $this->actingAs($this->hrd)
            ->getJson(route('reports.index', ['bulan' => '2026-12', 'division_id' => $this->divisionB->id]), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonFragment(['name' => 'Budi']);

        // Separated duty recap endpoint (?type=tugas)
        $this->createPermit($this->karyawanB, PermitType::Tugas, PermitStatus::Selesai, '2026-12-10', '09:00', '11:00', '2026-12-10 09:00:00', '2026-12-10 10:30:00');
        $this->actingAs($this->hrd)
            ->getJson(route('reports.index', ['type' => 'tugas', 'bulan' => '2026-12', 'division_id' => $this->divisionB->id]), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonFragment(['name' => 'Budi', 'frekuensi' => 1, 'total_durasi_menit' => 90]);
    }

    public function test_hrd_can_export_excel_and_pdf(): void
    {
        $excelResponse = $this->actingAs($this->hrd)
            ->get(route('reports.export.excel', ['bulan' => '2026-12']));

        $excelResponse->assertOk();
        $excelResponse->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $pdfResponse = $this->actingAs($this->hrd)
            ->get(route('reports.export.pdf', ['bulan' => '2026-12']));

        $pdfResponse->assertOk();
        $pdfResponse->assertHeader('content-type', 'application/pdf');
    }

    private function createPermit(
        User $user,
        PermitType $type,
        PermitStatus $status,
        string $tanggal,
        string $rencanaKeluar,
        string $rencanaKembali,
        ?string $aktualKeluar = null,
        ?string $aktualKembali = null,
        bool $tidakKembali = false
    ): ExitPermit {
        $permit = new ExitPermit([
            'user_id' => $user->id,
            'division_id' => $user->division_id,
            'jenis' => $type,
            'tanggal' => $tanggal,
            'tujuan' => 'Tujuan',
            'alasan' => 'Alasan',
            'rencana_keluar' => $rencanaKeluar,
            'rencana_kembali' => $rencanaKembali,
            'tidak_kembali' => $tidakKembali,
        ]);

        $permit->forceFill([
            'status' => $status,
            'aktual_keluar' => $aktualKeluar,
            'aktual_kembali' => $aktualKembali,
        ])->save();

        return $permit;
    }
}
