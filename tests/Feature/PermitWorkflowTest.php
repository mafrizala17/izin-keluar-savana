<?php

namespace Tests\Feature;

use App\Enums\PermitStatus;
use App\Enums\PermitType;
use App\Models\Division;
use App\Models\ExitPermit;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\AssessmentSettingSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PermitWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private const SAMPLE_SIGNATURE = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    private Division $divisionA;

    private Division $divisionB;

    private User $karyawanA;

    private User $kadivA;

    private User $kadivB;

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

        $this->karyawanA = User::factory()->create(['division_id' => $this->divisionA->id]);
        $this->karyawanA->assignRole('karyawan');

        $this->kadivA = User::factory()->create(['division_id' => $this->divisionA->id]);
        $this->kadivA->assignRole('kepala_divisi');

        $this->kadivB = User::factory()->create(['division_id' => $this->divisionB->id]);
        $this->kadivB->assignRole('kepala_divisi');

        $this->hrd = User::factory()->create();
        $this->hrd->assignRole('hrd');

        $this->admin = User::factory()->create();
        $this->admin->assignRole('admin');
    }

    public function test_non_karyawan_roles_cannot_submit_permits(): void
    {
        foreach ([$this->kadivA, $this->hrd, $this->admin] as $user) {
            $this->actingAs($user)->get(route('permits.create'))->assertForbidden();

            $this->actingAs($user)->post(route('permits.store'), [
                'jenis' => PermitType::Pribadi->value,
                'tanggal' => now()->toDateString(),
                'rencana_keluar' => '10:00',
                'rencana_kembali' => '11:00',
                'tujuan' => 'Bank',
                'alasan' => 'Keperluan pribadi',
            ])->assertForbidden();
        }
    }

    public function test_duty_permit_flow_with_signature_return_confirmation_and_realization_notes(): void
    {
        Carbon::setTestNow('2026-12-14 09:00:00');

        $this->actingAs($this->karyawanA)
            ->post(route('permits.store'), [
                'jenis' => PermitType::Tugas->value,
                'tanggal' => '2026-12-14',
                'rencana_keluar' => '10:00',
                'rencana_kembali' => '12:00',
                'tujuan' => 'Kantor Klien',
                'alasan' => 'Kirim dokumen kontrak',
            ])
            ->assertRedirect();

        $permit = ExitPermit::query()->firstOrFail();
        $this->assertSame(PermitStatus::MenungguKadiv, $permit->status);
        $this->assertSame($this->divisionA->id, $permit->division_id);

        // Approval requires digital signature
        $this->actingAs($this->kadivA)
            ->post(route('approvals.approve', $permit), ['catatan' => 'Silakan jalan'])
            ->assertSessionHasErrors('signature_data');

        $this->actingAs($this->kadivA)
            ->post(route('approvals.approve', $permit), [
                'catatan' => 'Silakan jalan',
                'signature_data' => self::SAMPLE_SIGNATURE,
            ])
            ->assertRedirect(route('approvals.index'));

        $permit->refresh();
        $this->assertSame(PermitStatus::Disetujui, $permit->status);
        $this->assertSame(self::SAMPLE_SIGNATURE, $permit->approvals->first()->signature_data);

        // Out time deviates > 15 min from 10:00 -> requires keterangan
        Carbon::setTestNow('2026-12-14 10:30:00');
        $this->actingAs($this->admin)
            ->patch(route('attendance.out', $permit), [])
            ->assertSessionHas('error');

        $this->actingAs($this->admin)
            ->patch(route('attendance.out', $permit), [
                'aktual_keluar' => '2026-12-14 08:00:00',
                'keterangan' => 'Menunggu kurir internal terlebih dahulu',
            ])
            ->assertRedirect(route('attendance.index'));

        $permit->refresh();
        $this->assertSame(PermitStatus::SedangKeluar, $permit->status);
        $this->assertSame('2026-12-14 10:30:00', $permit->aktual_keluar->format('Y-m-d H:i:s'));
        $this->assertSame('Menunggu kurir internal terlebih dahulu', $permit->keterangan_realisasi_keluar);

        // Employee requests return confirmation
        Carbon::setTestNow('2026-12-14 12:25:00');
        $this->actingAs($this->karyawanA)
            ->patch(route('permits.request-return', $permit), [
                'keterangan' => 'Sudah kembali ke kantor',
            ])
            ->assertRedirect(route('permits.index'));

        $permit->refresh();
        $this->assertSame(PermitStatus::MenungguKonfirmasiKembali, $permit->status);
        $this->assertNotNull($permit->konfirmasi_kembali_at);

        // Admin verifies return; deviates > 15 min from 12:00 -> requires keterangan
        $this->actingAs($this->admin)
            ->patch(route('attendance.in', $permit), [])
            ->assertSessionHas('error');

        $this->actingAs($this->admin)
            ->patch(route('attendance.in', $permit), [
                'keterangan' => 'Macet di jalan utama',
            ])
            ->assertRedirect(route('attendance.index'));

        $permit->refresh();
        $this->assertSame(PermitStatus::Selesai, $permit->status);
        $this->assertSame('2026-12-14 12:25:00', $permit->aktual_kembali->format('Y-m-d H:i:s'));
        $this->assertSame('Macet di jalan utama', $permit->keterangan_realisasi_kembali);
        $this->assertFalse($permit->tidak_kembali);

        // Single permit PDF download works and includes signature
        $this->actingAs($this->karyawanA)
            ->get(route('permits.pdf', $permit))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        Carbon::setTestNow();
    }

    public function test_personal_permit_is_approved_directly_by_kadiv_without_hrd(): void
    {
        $this->actingAs($this->karyawanA)
            ->post(route('permits.store'), [
                'jenis' => PermitType::Pribadi->value,
                'tanggal' => now()->toDateString(),
                'rencana_keluar' => '13:00',
                'rencana_kembali' => '14:30',
                'tujuan' => 'Klinik',
                'alasan' => 'Periksa kesehatan',
            ])
            ->assertRedirect();

        $permit = ExitPermit::query()->firstOrFail();

        $this->actingAs($this->hrd)
            ->post(route('approvals.approve', $permit), [
                'signature_data' => self::SAMPLE_SIGNATURE,
            ])
            ->assertForbidden();

        $this->actingAs($this->kadivA)
            ->post(route('approvals.approve', $permit), [
                'signature_data' => self::SAMPLE_SIGNATURE,
            ])
            ->assertRedirect(route('approvals.index'));

        $permit->refresh();
        $this->assertSame(PermitStatus::Disetujui, $permit->status);
        $this->assertCount(1, $permit->approvals);
    }

    public function test_rejection_requires_reason_and_updates_status(): void
    {
        $this->actingAs($this->karyawanA)
            ->post(route('permits.store'), [
                'jenis' => PermitType::Pribadi->value,
                'tanggal' => now()->toDateString(),
                'rencana_keluar' => '13:00',
                'rencana_kembali' => '14:30',
                'tujuan' => 'Bank',
                'alasan' => 'Urus rekening',
            ]);

        $permit = ExitPermit::query()->firstOrFail();

        $this->actingAs($this->kadivA)
            ->post(route('approvals.reject', $permit), ['catatan' => ''])
            ->assertSessionHasErrors('catatan');

        $this->actingAs($this->kadivA)
            ->post(route('approvals.reject', $permit), ['catatan' => 'Jadwal rapat divisi'])
            ->assertRedirect(route('approvals.index'));

        $this->assertSame(PermitStatus::Ditolak, $permit->fresh()->status);
    }

    public function test_cross_division_access_is_forbidden_for_kadiv(): void
    {
        $this->actingAs($this->karyawanA)
            ->post(route('permits.store'), [
                'jenis' => PermitType::Tugas->value,
                'tanggal' => now()->toDateString(),
                'rencana_keluar' => '09:00',
                'rencana_kembali' => '11:00',
                'tujuan' => 'Notaris',
                'alasan' => 'Tanda tangan akta',
            ]);

        $permit = ExitPermit::query()->firstOrFail();

        $this->actingAs($this->kadivB)->get(route('permits.show', $permit))->assertForbidden();
        $this->actingAs($this->kadivB)->post(route('approvals.approve', $permit), [
            'signature_data' => self::SAMPLE_SIGNATURE,
        ])->assertForbidden();
        $this->actingAs($this->kadivB)->post(route('approvals.reject', $permit), ['catatan' => 'Tolak'])->assertForbidden();

        $this->actingAs($this->kadivB)
            ->getJson(route('permits.index'), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_overlapping_active_permits_and_cancellation_rules_are_enforced(): void
    {
        $today = now()->toDateString();

        $this->actingAs($this->karyawanA)
            ->post(route('permits.store'), [
                'jenis' => PermitType::Pribadi->value,
                'tanggal' => $today,
                'rencana_keluar' => '10:00',
                'rencana_kembali' => '12:00',
                'tujuan' => 'Tujuan 1',
                'alasan' => 'Alasan 1',
            ])
            ->assertRedirect();

        $this->actingAs($this->karyawanA)
            ->post(route('permits.store'), [
                'jenis' => PermitType::Pribadi->value,
                'tanggal' => $today,
                'rencana_keluar' => '11:00',
                'rencana_kembali' => '13:00',
                'tujuan' => 'Tujuan 2',
                'alasan' => 'Alasan 2',
            ])
            ->assertSessionHasErrors('rencana_keluar');

        $permit = ExitPermit::query()->firstOrFail();

        $this->actingAs($this->karyawanA)
            ->patch(route('permits.cancel', $permit))
            ->assertRedirect(route('permits.show', $permit));

        $this->assertSame(PermitStatus::Dibatalkan, $permit->fresh()->status);
    }

    public function test_admin_can_mark_not_returned_and_expire_command_expires_overdue_permits(): void
    {
        Carbon::setTestNow('2026-12-14 10:30:00');

        $this->actingAs($this->karyawanA)
            ->post(route('permits.store'), [
                'jenis' => PermitType::Pribadi->value,
                'tanggal' => '2026-12-14',
                'rencana_keluar' => '10:30',
                'rencana_kembali' => '11:30',
                'tujuan' => 'Rumah',
                'alasan' => 'Urusan keluarga',
            ]);

        $permit = ExitPermit::query()->firstOrFail();
        $this->actingAs($this->kadivA)->post(route('approvals.approve', $permit), ['signature_data' => self::SAMPLE_SIGNATURE]);
        $this->actingAs($this->admin)->patch(route('attendance.out', $permit));

        $this->actingAs($this->admin)
            ->patch(route('attendance.not-returned', $permit), [
                'keterangan' => 'Langsung pulang dari lokasi',
            ])
            ->assertRedirect(route('attendance.index'));

        $permit->refresh();
        $this->assertSame(PermitStatus::Selesai, $permit->status);
        $this->assertTrue($permit->tidak_kembali);
        $this->assertSame('2026-12-14 17:00:00', $permit->aktual_kembali->format('Y-m-d H:i:s'));
        $this->assertSame('Langsung pulang dari lokasi', $permit->keterangan_realisasi_kembali);

        $overdue = new ExitPermit([
            'user_id' => $this->karyawanA->id,
            'division_id' => $this->divisionA->id,
            'jenis' => PermitType::Tugas,
            'tanggal' => '2026-12-13',
            'tujuan' => 'Lama',
            'alasan' => 'Tidak dipakai',
            'rencana_keluar' => '09:00',
            'rencana_kembali' => '10:00',
            'tidak_kembali' => false,
        ]);
        $overdue->forceFill(['status' => PermitStatus::Disetujui])->save();

        $this->artisan('permits:expire')->assertSuccessful();
        $this->assertSame(PermitStatus::Kedaluwarsa, $overdue->fresh()->status);

        Carbon::setTestNow();
    }

    public function test_employee_can_submit_return_modal_with_actual_times_and_required_note_on_deviation(): void
    {
        Carbon::setTestNow('2026-12-14 09:00:00');

        $this->actingAs($this->karyawanA)
            ->post(route('permits.store'), [
                'jenis' => PermitType::Tugas->value,
                'tanggal' => '2026-12-14',
                'rencana_keluar' => '10:00',
                'rencana_kembali' => '12:00',
                'tujuan' => 'Kane Living',
                'alasan' => 'Kunjungan klien',
            ]);

        $permit = ExitPermit::query()->firstOrFail();

        $this->actingAs($this->kadivA)
            ->post(route('approvals.approve', $permit), ['signature_data' => self::SAMPLE_SIGNATURE]);

        // DataTables JSON marks permit as eligible for Kembali button
        $this->actingAs($this->karyawanA)
            ->getJson(route('permits.index'), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->assertJsonFragment(['can_request_return' => true]);

        // Submitting deviated actual times without keterangan fails
        $this->actingAs($this->karyawanA)
            ->from(route('permits.index'))
            ->patch(route('permits.request-return', $permit), [
                'aktual_keluar' => '10:30',
                'aktual_kembali' => '12:40',
                'keterangan' => '',
            ])
            ->assertSessionHasErrors('keterangan');

        // Submitting with keterangan succeeds
        $this->actingAs($this->karyawanA)
            ->patch(route('permits.request-return', $permit), [
                'aktual_keluar' => '10:30',
                'aktual_kembali' => '12:40',
                'keterangan' => 'Keluar telat menunggu dokumen dan jalan macet',
            ])
            ->assertRedirect(route('permits.index'));

        $permit->refresh();
        $this->assertSame(PermitStatus::MenungguKonfirmasiKembali, $permit->status);
        $this->assertSame('10:30', $permit->aktual_keluar->format('H:i'));
        $this->assertSame('12:40', $permit->aktual_kembali->format('H:i'));
        $this->assertSame('Keluar telat menunggu dokumen dan jalan macet', $permit->keterangan_realisasi_kembali);

        Carbon::setTestNow();
    }
}
