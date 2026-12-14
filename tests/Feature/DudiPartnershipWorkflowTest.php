<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\Dudi;
use App\Models\DudiCancellationRequest;
use App\Models\DudiFeedback;
use App\Models\DudiKuota;
use App\Models\DudiPartnershipRequest;
use App\Models\DudiSekolah;
use App\Models\Guru;
use App\Models\Jurnal;
use App\Models\Penempatan;
use App\Models\Penilaian;
use App\Models\PeriodePkl;
use App\Models\Sekolah;
use App\Models\Siswa;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DudiPartnershipWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_directory_search_returns_public_profile_and_local_partnership_only(): void
    {
        $admin = User::factory()->create(['peran' => 'admin']);
        $dudiUser = User::factory()->create(['peran' => 'pembimbing_dudi', 'username' => 'rahasia_dudi']);
        $dudi = Dudi::factory()->create(['nama_dudi' => 'PT Contoh Batam', 'alamat' => 'Batam Center']);
        $dudi->forceFill(['dibuat_oleh_sekolah_id' => $admin->sekolah_id, 'user_id' => $dudiUser->id])->save();
        $dudi->users()->attach($dudiUser->id);
        DudiSekolah::query()->create([
            'sekolah_id' => $admin->sekolah_id,
            'dudi_id' => $dudi->id,
            'status' => 'aktif',
            'tanggal' => now()->toDateString(),
            'dibuat_oleh' => $admin->sekolah_id,
        ]);

        $this->actingAs($admin)
            ->getJson(route('admin.dudis.index', ['search' => 'Batam']))
            ->assertOk()
            ->assertJsonPath('data.0.nama_dudi', 'PT Contoh Batam')
            ->assertJsonPath('data.0.kemitraan_sekolah.status', 'aktif')
            ->assertDontSee('rahasia_dudi')
            ->assertDontSee('username');

        $this->actingAs($admin)
            ->get(route('admin.dudi-mou'))
            ->assertOk()
            ->assertSee('PT Contoh Batam')
            ->assertDontSee('rahasia_dudi');
    }

    public function test_similar_dudi_is_suggested_and_not_created_as_duplicate(): void
    {
        $admin = User::factory()->create(['peran' => 'admin']);
        $existing = Dudi::factory()->create([
            'nama_dudi' => 'PT Teknologi Batam',
            'alamat' => 'Komplek Industri Batam Center',
        ]);
        $existing->forceFill([
            'dibuat_oleh_sekolah_id' => $admin->sekolah_id,
            'nomor_identitas_usaha' => 'NIBTERPAKAI',
        ])->save();
        $before = Dudi::query()->count();

        $this->actingAs($admin)
            ->from(route('admin.dudi-mou'))
            ->post(route('admin.dudi-mou.store'), [
                'nama_dudi' => 'CV Teknologi Batam',
                'alamat' => 'Komplek Industri Batam Center',
                'pimpinan' => 'Pembimbing Baru',
                'username' => 'pembimbing_baru',
            ])
            ->assertRedirect(route('admin.dudi-mou'))
            ->assertSessionHas('dudi_similarity_candidate_ids', [$existing->id]);

        $this->assertSame($before, Dudi::query()->count());
        $this->assertDatabaseMissing('users', ['username' => 'pembimbing_baru']);

        $this->actingAs($admin)
            ->from(route('admin.dudi-mou'))
            ->post(route('admin.dudi-mou.store'), [
                'nama_dudi' => 'Usaha Lain',
                'nomor_identitas_usaha' => 'nib-terpakai',
                'alamat' => 'Alamat yang berbeda jauh dari kandidat.',
                'pimpinan' => 'PIC Lain',
                'username' => 'pic_lain',
            ])
            ->assertSessionHasErrors('nomor_identitas_usaha');
        $this->assertSame($before, Dudi::query()->count());
    }

    public function test_school_admin_creates_an_owned_dudi_with_active_partnership_and_one_time_credentials(): void
    {
        $admin = User::factory()->create(['peran' => 'admin']);

        $this->actingAs($admin)
            ->post(route('admin.dudi-mou.store'), [
                'nama_dudi' => 'CV Usaha Karya Mandiri',
                'nomor_identitas_usaha' => 'NIB 2026-001',
                'bidang_usaha' => 'Teknologi',
                'alamat' => 'Kawasan Industri Batam Center',
                'pimpinan' => 'Rina Putri',
                'kontak' => '0778123456',
                'username' => 'dudi_karya_mandiri',
            ])
            ->assertRedirect(route('admin.dudi-mou'));

        $user = User::query()->where('username', 'dudi_karya_mandiri')->firstOrFail();
        $dudi = Dudi::query()->where('nama_dudi', 'CV Usaha Karya Mandiri')->firstOrFail();
        $this->assertStringStartsWith('$2y$', $user->password);
        $this->assertSame((int) $admin->sekolah_id, (int) $dudi->dibuat_oleh_sekolah_id);
        $this->assertDatabaseHas('dudi_sekolah', [
            'sekolah_id' => $admin->sekolah_id,
            'dudi_id' => $dudi->id,
            'status' => 'aktif',
        ]);
        $this->assertDatabaseHas('dudis', [
            'id' => $dudi->id,
            'nomor_identitas_usaha' => 'NIB2026001',
            'nama_normalisasi' => 'usaha karya mandiri',
        ]);

        $this->get(route('admin.dudi-mou'))
            ->assertOk()
            ->assertSee('Kredensial akun DUDI')
            ->assertSee('dudi_karya_mandiri');
        $this->get(route('admin.dudi-mou'))
            ->assertOk()
            ->assertDontSee('Kredensial akun DUDI');
    }

    public function test_other_school_cannot_edit_profile_or_manage_owner_dudi_account(): void
    {
        $ownerAdmin = User::factory()->create(['peran' => 'admin']);
        $otherSchool = $this->createSchool('Sekolah B', '10403983');
        $otherAdmin = User::factory()->create(['peran' => 'admin', 'sekolah_id' => $otherSchool->id]);
        $dudiUser = User::factory()->create(['peran' => 'pembimbing_dudi']);
        $dudi = Dudi::factory()->create();
        $dudi->forceFill(['dibuat_oleh_sekolah_id' => $ownerAdmin->sekolah_id, 'user_id' => $dudiUser->id])->save();
        $dudi->users()->attach($dudiUser->id);

        $this->actingAs($otherAdmin)
            ->patchJson(route('admin.dudis.update', $dudi), [
                'nama_dudi' => 'Nama baru',
                'alamat' => 'Alamat baru',
            ])
            ->assertForbidden();
        $this->actingAs($otherAdmin)
            ->post(route('admin.accounts.reset-password', $dudiUser))
            ->assertForbidden();
        $this->actingAs($otherAdmin)
            ->patch(route('admin.accounts.status', $dudiUser), ['aktif' => false])
            ->assertForbidden();
        $this->actingAs($otherAdmin)
            ->delete(route('admin.dudi-accounts.detach', [$dudi, $dudiUser]))
            ->assertForbidden();
    }

    public function test_pending_partnership_hides_students_until_dudi_accepts_request(): void
    {
        $ownerAdmin = User::factory()->create(['peran' => 'admin']);
        $schoolB = $this->createSchool('Sekolah B', '10403983');
        $adminB = User::factory()->create(['peran' => 'admin', 'sekolah_id' => $schoolB->id]);
        $dudiUser = User::factory()->create(['peran' => 'pembimbing_dudi']);
        $dudi = Dudi::factory()->create();
        $dudi->forceFill(['dibuat_oleh_sekolah_id' => $ownerAdmin->sekolah_id, 'user_id' => $dudiUser->id])->save();
        $dudi->users()->attach($dudiUser->id);
        $this->setSchool($schoolB->id);

        $this->actingAs($adminB)
            ->post(route('admin.dudi-mou.partnership', $dudi))
            ->assertRedirect(route('admin.dudi-mou'));

        $request = DudiPartnershipRequest::query()->where('dudi_id', $dudi->id)->firstOrFail();
        $student = $this->createStudent($schoolB->id, 'Siswa Rahasia Sekolah B');
        $period = PeriodePkl::factory()->create(['sekolah_id' => $schoolB->id]);
        $this->setSchool(null);
        Penempatan::query()->create([
            'sekolah_id' => $schoolB->id,
            'siswa_id' => $student->id,
            'periode_pkl_id' => $period->id,
            'dudi_id' => $dudi->id,
            'status' => 'disetujui',
        ]);

        $this->actingAs($dudiUser)
            ->get(route('dudi.dashboard'))
            ->assertOk()
            ->assertDontSee('Siswa Rahasia Sekolah B');

        $this->actingAs($dudiUser)
            ->post(route('dudi.partnership.respond', $request), ['response' => 'dikonfirmasi'])
            ->assertRedirect(route('dudi.dashboard'));

        $this->assertDatabaseHas('dudi_sekolah', [
            'sekolah_id' => $schoolB->id,
            'dudi_id' => $dudi->id,
            'status' => 'aktif',
        ]);
        $this->assertDatabaseHas('dudis', ['id' => $dudi->id, 'aktif' => true]);
    }

    public function test_cancellation_only_changes_requesting_school_partnership(): void
    {
        $ownerAdmin = User::factory()->create(['peran' => 'admin']);
        $schoolB = $this->createSchool('Sekolah B', '10403983');
        $schoolC = $this->createSchool('Sekolah C', '10403984');
        $dudiUser = User::factory()->create(['peran' => 'pembimbing_dudi']);
        $dudi = Dudi::factory()->create();
        $dudi->forceFill(['dibuat_oleh_sekolah_id' => $ownerAdmin->sekolah_id, 'user_id' => $dudiUser->id])->save();
        $dudi->users()->attach($dudiUser->id);
        foreach ([$schoolB, $schoolC] as $school) {
            DudiSekolah::query()->create([
                'sekolah_id' => $school->id,
                'dudi_id' => $dudi->id,
                'status' => 'aktif',
                'tanggal' => now()->toDateString(),
                'dibuat_oleh' => $school->id,
            ]);
        }
        $this->setSchool(null);
        $request = DudiCancellationRequest::query()->create([
            'sekolah_id' => $schoolB->id,
            'dudi_id' => $dudi->id,
            'status' => 'menunggu',
            'reason' => 'Tidak ada penempatan aktif',
            'requested_at' => now(),
        ]);

        $this->actingAs($dudiUser)
            ->post(route('dudi.cancellation.respond', $request), ['response' => 'dikonfirmasi'])
            ->assertRedirect(route('dudi.dashboard'));

        $this->assertDatabaseHas('dudi_sekolah', ['sekolah_id' => $schoolB->id, 'dudi_id' => $dudi->id, 'status' => 'dibatalkan']);
        $this->assertDatabaseHas('dudi_sekolah', ['sekolah_id' => $schoolC->id, 'dudi_id' => $dudi->id, 'status' => 'aktif']);
        $this->assertDatabaseHas('dudis', ['id' => $dudi->id, 'aktif' => true]);
        $this->assertDatabaseHas('users', ['id' => $dudiUser->id, 'aktif' => true]);
    }

    public function test_quota_unique_key_and_updates_are_isolated_by_school(): void
    {
        $schoolA = $this->defaultSchool();
        $schoolB = $this->createSchool('Sekolah B', '10403983');
        $adminB = User::factory()->create(['peran' => 'admin', 'sekolah_id' => $schoolB->id]);
        $dudi = Dudi::factory()->create();
        $dudi->forceFill(['dibuat_oleh_sekolah_id' => $schoolA->id])->save();
        foreach ([$schoolA, $schoolB] as $school) {
            DudiSekolah::query()->create([
                'sekolah_id' => $school->id,
                'dudi_id' => $dudi->id,
                'status' => 'aktif',
                'tanggal' => now()->toDateString(),
                'dibuat_oleh' => $school->id,
            ]);
        }
        $this->setSchool($schoolA->id);
        $periodA = PeriodePkl::factory()->create(['sekolah_id' => $schoolA->id]);
        DudiKuota::query()->create(['sekolah_id' => $schoolA->id, 'dudi_id' => $dudi->id, 'periode_pkl_id' => $periodA->id, 'kuota' => 3]);
        $this->setSchool($schoolB->id);
        $periodB = PeriodePkl::factory()->create(['sekolah_id' => $schoolB->id]);
        DudiKuota::query()->create(['sekolah_id' => $schoolB->id, 'dudi_id' => $dudi->id, 'periode_pkl_id' => $periodB->id, 'kuota' => 8]);

        $this->actingAs($adminB)
            ->putJson(route('admin.dudis.kuota.update', [$dudi, $periodB]), ['kuota' => 9])
            ->assertOk()
            ->assertJsonPath('kuota', 9);

        $this->assertDatabaseHas('dudi_kuotas', ['sekolah_id' => $schoolA->id, 'dudi_id' => $dudi->id, 'periode_pkl_id' => $periodA->id, 'kuota' => 3]);
        $this->assertDatabaseHas('dudi_kuotas', ['sekolah_id' => $schoolB->id, 'dudi_id' => $dudi->id, 'periode_pkl_id' => $periodB->id, 'kuota' => 9]);

        DB::table('dudi_kuotas')->insert([
            ['sekolah_id' => $schoolB->id, 'dudi_id' => $dudi->id, 'periode_pkl_id' => $periodA->id, 'kuota' => 2, 'created_at' => now(), 'updated_at' => now()],
        ]);
        $this->assertDatabaseCount('dudi_kuotas', 3);
    }

    public function test_placement_is_rejected_when_school_partnership_is_not_active(): void
    {
        $admin = User::factory()->create(['peran' => 'admin']);
        $student = $this->createStudent((int) $admin->sekolah_id, 'Siswa Tanpa Mitra Aktif');
        $period = PeriodePkl::factory()->create(['sekolah_id' => $admin->sekolah_id]);
        $dudi = Dudi::factory()->create();
        $dudi->forceFill(['dibuat_oleh_sekolah_id' => $admin->sekolah_id])->save();
        DudiSekolah::query()->create([
            'sekolah_id' => $admin->sekolah_id,
            'dudi_id' => $dudi->id,
            'status' => 'menunggu',
            'tanggal' => now()->toDateString(),
            'dibuat_oleh' => $admin->sekolah_id,
        ]);

        $this->actingAs($admin)
            ->postJson(route('admin.penempatan.store', $period), [
                'siswa_id' => $student->id,
                'dudi_id' => $dudi->id,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('dudi_id');

        $this->assertDatabaseMissing('penempatans', ['siswa_id' => $student->id, 'periode_pkl_id' => $period->id]);
    }

    public function test_placement_allows_unconfigured_quota_and_rejects_full_or_zero_quota(): void
    {
        $admin = User::factory()->create(['peran' => 'admin']);
        $schoolId = (int) $admin->sekolah_id;
        $period = PeriodePkl::factory()->create(['sekolah_id' => $schoolId]);
        $dudi = Dudi::factory()->create();
        $dudi->forceFill(['dibuat_oleh_sekolah_id' => $schoolId, 'jurusan' => 'RPL'])->save();
        DudiSekolah::query()->create([
            'sekolah_id' => $schoolId,
            'dudi_id' => $dudi->id,
            'status' => 'aktif',
            'tanggal' => now()->toDateString(),
            'dibuat_oleh' => $schoolId,
        ]);
        $firstStudent = $this->createStudent($schoolId, 'Siswa Tanpa Batas');
        $firstStudent->update(['jurusan' => $dudi->jurusan]);
        $this->actingAs($admin)
            ->postJson(route('admin.penempatan.store', $period), ['siswa_id' => $firstStudent->id, 'dudi_id' => $dudi->id, 'guru_id' => $this->createTeacher($schoolId)->id])
            ->assertCreated();

        DudiKuota::query()->create([
            'sekolah_id' => $schoolId,
            'dudi_id' => $dudi->id,
            'periode_pkl_id' => $period->id,
            'kuota' => 1,
        ]);
        $secondStudent = $this->createStudent($schoolId, 'Siswa Melebihi Kuota');
        $secondStudent->update(['jurusan' => $dudi->jurusan]);
        $this->actingAs($admin)
            ->postJson(route('admin.penempatan.store', $period), ['siswa_id' => $secondStudent->id, 'dudi_id' => $dudi->id, 'guru_id' => $this->createTeacher($schoolId)->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('dudi_id');

        $quota = DudiKuota::query()->where('dudi_id', $dudi->id)->where('periode_pkl_id', $period->id)->firstOrFail();
        $quota->update(['kuota' => 0]);
        $thirdStudent = $this->createStudent($schoolId, 'Siswa Kuota Nol');
        $otherDudi = Dudi::factory()->create();
        $otherDudi->forceFill(['dibuat_oleh_sekolah_id' => $schoolId, 'jurusan' => 'RPL'])->save();
        $thirdStudent->update(['jurusan' => $otherDudi->jurusan]);
        DudiSekolah::query()->create([
            'sekolah_id' => $schoolId,
            'dudi_id' => $otherDudi->id,
            'status' => 'aktif',
            'tanggal' => now()->toDateString(),
            'dibuat_oleh' => $schoolId,
        ]);
        DudiKuota::query()->create([
            'sekolah_id' => $schoolId,
            'dudi_id' => $otherDudi->id,
            'periode_pkl_id' => $period->id,
            'kuota' => 0,
        ]);

        $this->actingAs($admin)
            ->postJson(route('admin.penempatan.store', $period), ['siswa_id' => $thirdStudent->id, 'dudi_id' => $otherDudi->id, 'guru_id' => $this->createTeacher($schoolId)->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('dudi_id');
    }

    public function test_dudi_portal_groups_and_filters_records_by_active_partner_school(): void
    {
        $schoolA = $this->defaultSchool();
        $schoolB = $this->createSchool('SMK Sekolah B', '10403983');
        $schoolPending = $this->createSchool('SMK Menunggu', '10403984');
        $schoolCancelled = $this->createSchool('SMK Dibatalkan', '10403985');
        $schoolInactive = $this->createSchool('SMK Nonaktif', '10403986', false);
        $dudi = Dudi::factory()->create();
        $dudiUser = User::factory()->create(['peran' => 'pembimbing_dudi']);
        $dudi->forceFill(['dibuat_oleh_sekolah_id' => $schoolA->id, 'user_id' => $dudiUser->id])->save();
        $dudi->users()->attach($dudiUser->id);

        foreach ([
            [$schoolA, 'aktif'],
            [$schoolB, 'aktif'],
            [$schoolPending, 'menunggu'],
            [$schoolCancelled, 'dibatalkan'],
            [$schoolInactive, 'aktif'],
        ] as [$school, $status]) {
            DudiSekolah::query()->create([
                'sekolah_id' => $school->id,
                'dudi_id' => $dudi->id,
                'status' => $status,
                'tanggal' => today()->toDateString(),
                'dibuat_oleh' => $school->id,
            ]);
        }

        $records = [];
        $this->setSchool(null);
        foreach ([[$schoolA, 'Aktif A'], [$schoolB, 'Aktif B'], [$schoolPending, 'Menunggu'], [$schoolCancelled, 'Dibatalkan'], [$schoolInactive, 'Nonaktif']] as [$school, $label]) {
            $student = $this->createStudent((int) $school->id, 'Siswa '.$label);
            $period = PeriodePkl::factory()->create([
                'sekolah_id' => $school->id,
                'status' => 'berjalan',
                'tanggal_mulai' => today()->subDays(5)->toDateString(),
                'tanggal_selesai' => today()->addDays(5)->toDateString(),
            ]);
            $placement = Penempatan::factory()->create([
                'sekolah_id' => $school->id,
                'siswa_id' => $student->id,
                'periode_pkl_id' => $period->id,
                'dudi_id' => $dudi->id,
                'status' => 'disetujui',
            ]);
            $journal = Jurnal::query()->create([
                'sekolah_id' => $school->id,
                'siswa_id' => $student->id,
                'tanggal' => today()->toDateString(),
                'kegiatan' => 'Logbook '.$label,
                'status' => 'Pending',
                'is_draft' => false,
            ]);
            Absensi::query()->create([
                'sekolah_id' => $school->id,
                'siswa_id' => $student->id,
                'tanggal' => today()->toDateString(),
                'jam_masuk' => '08:00:00',
                'status' => 'Hadir',
                'lokasi' => 'Presensi '.$label,
            ]);
            Penilaian::query()->create([
                'sekolah_id' => $school->id,
                'siswa_id' => $student->id,
                'periode_pkl_id' => $period->id,
                'penilai' => 'Industri',
                'nilai_teknis' => 85,
                'nilai_non_teknis' => 90,
            ]);
            DudiFeedback::query()->create([
                'sekolah_id' => $school->id,
                'dudi_id' => $dudi->id,
                'penempatan_id' => $placement->id,
                'siswa_id' => $student->id,
                'ditulis_oleh' => $dudiUser->id,
                'kategori' => 'Apresiasi',
                'judul' => 'Umpan balik '.$label,
                'deskripsi' => 'Catatan untuk memeriksa isolasi sekolah mitra aktif.',
                'status' => 'baru',
            ]);
            $records[$label] = compact('student', 'period', 'placement', 'journal');
        }

        $this->actingAs($dudiUser)
            ->get(route('dudi.dashboard'))
            ->assertOk()
            ->assertSee('SMK Negeri 1 Batam')
            ->assertSee('SMK Sekolah B')
            ->assertSee('Siswa Aktif A')
            ->assertSee('Siswa Aktif B')
            ->assertDontSee('Siswa Menunggu')
            ->assertDontSee('Siswa Dibatalkan')
            ->assertDontSee('Siswa Nonaktif');

        $routes = [
            'penempatan' => fn (int $schoolId) => route('dudi.penempatan', ['sekolah_id' => $schoolId]),
            'logbook' => fn (int $schoolId) => route('dudi.logbook', ['sekolah_id' => $schoolId]),
            'kehadiran' => fn (int $schoolId) => route('dudi.kehadiran', ['sekolah_id' => $schoolId]),
            'penilaian' => fn (int $schoolId) => route('dudi.penilaian', ['sekolah_id' => $schoolId]),
            'feedback' => fn (int $schoolId) => route('dudi.feedback', ['sekolah_id' => $schoolId]),
        ];
        $markers = [
            'penempatan' => ['Siswa Aktif A', 'Siswa Aktif B'],
            'logbook' => ['Logbook Aktif A', 'Logbook Aktif B'],
            'kehadiran' => ['Presensi Aktif A', 'Presensi Aktif B'],
            'penilaian' => ['Siswa Aktif A', 'Siswa Aktif B'],
            'feedback' => ['Umpan balik Aktif A', 'Umpan balik Aktif B'],
        ];
        $hiddenMarkers = [
            'penempatan' => ['Siswa Menunggu', 'Siswa Dibatalkan', 'Siswa Nonaktif'],
            'logbook' => ['Logbook Menunggu', 'Logbook Dibatalkan', 'Logbook Nonaktif'],
            'kehadiran' => ['Presensi Menunggu', 'Presensi Dibatalkan', 'Presensi Nonaktif'],
            'penilaian' => ['Siswa Menunggu', 'Siswa Dibatalkan', 'Siswa Nonaktif'],
            'feedback' => ['Umpan balik Menunggu', 'Umpan balik Dibatalkan', 'Umpan balik Nonaktif'],
        ];

        foreach ($routes as $feature => $route) {
            $allSchoolsResponse = $this->get(route('dudi.'.($feature === 'penempatan' ? 'penempatan' : $feature)));
            $allSchoolsResponse->assertOk()->assertSee($markers[$feature][0])->assertSee($markers[$feature][1]);
            foreach ($hiddenMarkers[$feature] as $hiddenMarker) {
                $allSchoolsResponse->assertDontSee($hiddenMarker);
            }
            $this->get($route((int) $schoolA->id))
                ->assertOk()
                ->assertSee($schoolA->nama_sekolah)
                ->assertSee($markers[$feature][0])
                ->assertDontSee($markers[$feature][1])
                ->assertDontSee('SMK Menunggu')
                ->assertDontSee('SMK Dibatalkan')
                ->assertDontSee('SMK Nonaktif');
            $this->get($route((int) $schoolB->id))
                ->assertOk()
                ->assertSee($schoolB->nama_sekolah)
                ->assertSee($markers[$feature][1])
                ->assertDontSee($markers[$feature][0]);
        }

        $this->get(route('dudi.penempatan'))
            ->assertSee('Siswa Aktif A')
            ->assertSee('Siswa Aktif B')
            ->assertDontSee('Siswa Dibatalkan');
    }

    public function test_dudi_cannot_access_or_change_records_from_non_active_partnerships(): void
    {
        $schoolA = $this->defaultSchool();
        $schoolB = $this->createSchool('SMK Dibatalkan', '10403983');
        $dudi = Dudi::factory()->create();
        $dudiUser = User::factory()->create(['peran' => 'pembimbing_dudi']);
        $dudi->forceFill(['dibuat_oleh_sekolah_id' => $schoolA->id, 'user_id' => $dudiUser->id])->save();
        $dudi->users()->attach($dudiUser->id);
        DudiSekolah::query()->create([
            'sekolah_id' => $schoolA->id,
            'dudi_id' => $dudi->id,
            'status' => 'aktif',
            'tanggal' => today()->toDateString(),
            'dibuat_oleh' => $schoolA->id,
        ]);
        DudiSekolah::query()->create([
            'sekolah_id' => $schoolB->id,
            'dudi_id' => $dudi->id,
            'status' => 'dibatalkan',
            'tanggal' => today()->toDateString(),
            'dibuat_oleh' => $schoolB->id,
        ]);
        $this->setSchool(null);
        $student = $this->createStudent((int) $schoolB->id, 'Siswa Mitra Terputus');
        $period = PeriodePkl::factory()->create(['sekolah_id' => $schoolB->id]);
        $placement = Penempatan::factory()->create([
            'sekolah_id' => $schoolB->id,
            'siswa_id' => $student->id,
            'periode_pkl_id' => $period->id,
            'dudi_id' => $dudi->id,
            'status' => 'menunggu_dudi',
        ]);
        $journal = Jurnal::query()->create([
            'sekolah_id' => $schoolB->id,
            'siswa_id' => $student->id,
            'tanggal' => today()->toDateString(),
            'kegiatan' => 'Logbook mitra terputus.',
            'status' => 'Pending',
            'is_draft' => false,
        ]);

        $this->actingAs($dudiUser)
            ->post(route('dudi.penempatan.accept', $placement))
            ->assertNotFound();
        $this->actingAs($dudiUser)
            ->post(route('dudi.logbook.approve', $journal))
            ->assertNotFound();
        $this->actingAs($dudiUser)
            ->put(route('dudi.penilaian.update', $student), [
                'nilai_teknis' => 80,
                'nilai_non_teknis' => 80,
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('penempatans', ['id' => $placement->id, 'status' => 'menunggu_dudi']);
        $this->assertDatabaseHas('jurnals', ['id' => $journal->id, 'status' => 'Pending']);
        $this->assertDatabaseMissing('penilaians', ['siswa_id' => $student->id, 'penilai' => 'Industri']);
    }

    private function createSchool(string $name, string $npsn, bool $active = true): Sekolah
    {
        return Sekolah::query()->create(['nama_sekolah' => $name, 'npsn' => $npsn, 'aktif' => $active]);
    }

    private function defaultSchool(): Sekolah
    {
        return Sekolah::query()->where('npsn', '10403982')->firstOrFail();
    }

    private function createStudent(int $schoolId, string $name): Siswa
    {
        $user = User::factory()->create(['peran' => 'siswa', 'sekolah_id' => $schoolId, 'name' => $name]);

        return Siswa::factory()->create(['user_id' => $user->id, 'sekolah_id' => $schoolId, 'nama' => $name]);
    }

    private function createTeacher(int $schoolId): Guru
    {
        $user = User::factory()->create(['peran' => 'guru', 'sekolah_id' => $schoolId]);

        return Guru::query()->create([
            'user_id' => $user->id,
            'sekolah_id' => $schoolId,
            'nama' => $user->name,
            'nip' => 'NIP-'.$user->id,
        ]);
    }

    private function setSchool(?int $schoolId): void
    {
        app(TenantContext::class)->setSekolahId($schoolId);
    }
}
