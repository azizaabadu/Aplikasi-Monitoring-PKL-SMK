<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\Dudi;
use App\Models\DudiSekolah;
use App\Models\Jurnal;
use App\Models\Penempatan;
use App\Models\Penilaian;
use App\Models\PeriodePkl;
use App\Models\Sekolah;
use App\Models\Siswa;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DudiPeriodFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_dudi_can_filter_checkins_across_placements_without_a_period_filter(): void
    {
        $dudi = Dudi::factory()->create();
        $user = $this->createDudiUser($dudi);
        $period = PeriodePkl::factory()->create([
            'status' => 'berjalan',
            'tanggal_mulai' => today()->subDays(10)->toDateString(),
            'tanggal_selesai' => today()->addDays(10)->toDateString(),
        ]);
        $otherPeriod = PeriodePkl::factory()->create([
            'tanggal_mulai' => today()->subDays(30)->toDateString(),
            'tanggal_selesai' => today()->subDays(20)->toDateString(),
        ]);
        $selectedPlacement = Penempatan::factory()->create([
            'dudi_id' => $dudi->id,
            'periode_pkl_id' => $period->id,
            'status' => 'disetujui',
            'hari_kerja' => [1, 2, 3, 4, 5, 6, 7],
            'jam_masuk' => '08:00:00',
        ]);
        $otherPlacement = Penempatan::factory()->create([
            'dudi_id' => $dudi->id,
            'periode_pkl_id' => $otherPeriod->id,
            'status' => 'disetujui',
        ]);
        $selectedStudent = $selectedPlacement->siswa;
        $otherStudent = $otherPlacement->siswa;
        Absensi::query()->create([
            'siswa_id' => $selectedStudent->id,
            'tanggal' => today()->toDateString(),
            'jam_masuk' => '08:00:00',
            'status' => 'Hadir',
            'lokasi' => 'Lokasi periode aktif',
        ]);
        Absensi::query()->create([
            'siswa_id' => $otherStudent->id,
            'tanggal' => today()->subDays(25)->toDateString(),
            'jam_masuk' => '08:10:00',
            'status' => 'Hadir',
            'lokasi' => 'Lokasi periode lama',
        ]);

        $this->actingAs($user)
            ->get(route('dudi.kehadiran'))
            ->assertOk()
            ->assertSee('Lokasi periode aktif')
            ->assertSee('Lokasi periode lama')
            ->assertSee('Tepat waktu')
            ->assertDontSee('Periode PKL')
            ->assertDontSee('name="periode_pkl_id"', false);

        $this->actingAs($user)
            ->get(route('dudi.kehadiran', [
                'tanggal' => today()->toDateString(),
                'siswa_id' => $selectedStudent->id,
            ]))
            ->assertOk()
            ->assertSee('Lokasi periode aktif')
            ->assertDontSee('Lokasi periode lama');
    }

    public function test_dudi_can_filter_placements_by_origin_school_without_exposing_other_partners(): void
    {
        $dudi = Dudi::factory()->create();
        $user = $this->createDudiUser($dudi);
        $schoolA = Sekolah::query()->where('npsn', '10403982')->firstOrFail();
        $schoolB = Sekolah::query()->create(['nama_sekolah' => 'SMK Negeri Dua', 'npsn' => '10403983', 'aktif' => true]);
        $schoolC = Sekolah::query()->create(['nama_sekolah' => 'SMK Negeri Tiga', 'npsn' => '10403984', 'aktif' => true]);
        DudiSekolah::query()->create([
            'sekolah_id' => $schoolB->id,
            'dudi_id' => $dudi->id,
            'status' => 'aktif',
            'tanggal' => today()->toDateString(),
            'dibuat_oleh' => $schoolB->id,
        ]);
        app(TenantContext::class)->setSekolahId(null);
        $studentA = $this->createStudent($schoolA, 'Siswa Sekolah Utama', 'SMK Negeri Satu');
        $studentB = $this->createStudent($schoolB, 'Siswa Sekolah Kedua', 'SMK Negeri Dua');
        $studentC = $this->createStudent($schoolC, 'Siswa Mitra Lain', 'SMK Negeri Tiga');
        $matchingPlacement = Penempatan::factory()->create([
            'sekolah_id' => $schoolA->id,
            'siswa_id' => $studentA->id,
            'dudi_id' => $dudi->id,
            'status' => 'menunggu_dudi',
        ]);
        $otherPlacement = Penempatan::factory()->create([
            'sekolah_id' => $schoolB->id,
            'siswa_id' => $studentB->id,
            'dudi_id' => $dudi->id,
            'status' => 'menunggu_dudi',
        ]);
        $foreignPlacement = Penempatan::factory()->create([
            'sekolah_id' => $schoolC->id,
            'siswa_id' => $studentC->id,
            'status' => 'menunggu_dudi',
        ]);

        $this->actingAs($user)
            ->get(route('dudi.dashboard'))
            ->assertOk()
            ->assertSee('SMK Negeri 1 Batam')
            ->assertDontSee('Periode PKL');

        $this->actingAs($user)
            ->get(route('dudi.penempatan', ['sekolah_id' => $schoolA->id]))
            ->assertOk()
            ->assertSee('Siswa Sekolah Utama')
            ->assertDontSee('Siswa Sekolah Kedua')
            ->assertDontSee('Siswa Mitra Lain')
            ->assertDontSee('Periode PKL')
            ->assertDontSee('name="periode_pkl_id"', false);

        $this->actingAs($user)
            ->get(route('dudi.penempatan'))
            ->assertOk()
            ->assertSee('Siswa Sekolah Utama')
            ->assertSee('Siswa Sekolah Kedua')
            ->assertDontSee('Siswa Mitra Lain');
    }

    public function test_dudi_logbooks_can_be_sorted_by_submission_time(): void
    {
        $dudi = Dudi::factory()->create();
        $user = $this->createDudiUser($dudi);
        $period = PeriodePkl::factory()->create([
            'status' => 'berjalan',
            'tanggal_mulai' => today()->subDays(10)->toDateString(),
            'tanggal_selesai' => today()->addDays(10)->toDateString(),
        ]);
        $placement = Penempatan::factory()->create([
            'dudi_id' => $dudi->id,
            'periode_pkl_id' => $period->id,
            'status' => 'disetujui',
        ]);
        $student = $placement->siswa;
        Jurnal::query()->create([
            'siswa_id' => $student->id,
            'tanggal' => today()->subDay()->toDateString(),
            'kegiatan' => 'Kegiatan dikirim lebih lama',
            'status' => 'Pending',
            'is_draft' => false,
            'created_at' => now()->subDays(2),
            'updated_at' => now()->subDays(2),
        ]);
        Jurnal::query()->create([
            'siswa_id' => $student->id,
            'tanggal' => today()->toDateString(),
            'kegiatan' => 'Kegiatan dikirim terbaru',
            'status' => 'Pending',
            'is_draft' => false,
            'created_at' => now()->subDay(),
            'updated_at' => now()->subDay(),
        ]);

        $this->actingAs($user)
            ->get(route('dudi.logbook', ['urutan' => 'terlama']))
            ->assertOk()
            ->assertSeeInOrder(['Kegiatan dikirim lebih lama', 'Kegiatan dikirim terbaru'])
            ->assertDontSee('Periode PKL')
            ->assertDontSee('name="periode_pkl_id"', false);

        $this->actingAs($user)
            ->get(route('dudi.logbook', ['urutan' => 'terbaru']))
            ->assertOk()
            ->assertSeeInOrder(['Kegiatan dikirim terbaru', 'Kegiatan dikirim lebih lama']);
    }

    public function test_dudi_assessment_uses_active_period_without_exposing_period_controls(): void
    {
        $dudi = Dudi::factory()->create();
        $user = $this->createDudiUser($dudi);
        $activePeriod = PeriodePkl::factory()->create([
            'status' => 'berjalan',
            'tanggal_mulai' => today()->subDays(10)->toDateString(),
            'tanggal_selesai' => today()->addDays(10)->toDateString(),
        ]);
        $olderPeriod = PeriodePkl::factory()->create([
            'status' => 'selesai',
            'tanggal_mulai' => today()->subDays(40)->toDateString(),
            'tanggal_selesai' => today()->subDays(20)->toDateString(),
        ]);
        $activeStudent = Siswa::factory()->create(['nama' => 'Siswa Periode Aktif']);
        $olderStudent = Siswa::factory()->create(['nama' => 'Siswa Periode Lama']);
        Penempatan::factory()->create([
            'siswa_id' => $activeStudent->id,
            'dudi_id' => $dudi->id,
            'periode_pkl_id' => $activePeriod->id,
            'status' => 'disetujui',
        ]);
        Penempatan::factory()->create([
            'siswa_id' => $olderStudent->id,
            'dudi_id' => $dudi->id,
            'periode_pkl_id' => $olderPeriod->id,
            'status' => 'disetujui',
        ]);

        $this->actingAs($user)
            ->get(route('dudi.penilaian', ['periode_pkl_id' => $olderPeriod->id]))
            ->assertOk()
            ->assertSee('Siswa Periode Aktif')
            ->assertDontSee('Siswa Periode Lama')
            ->assertDontSee('Periode PKL')
            ->assertDontSee('name="periode_pkl_id"', false);

        $this->actingAs($user)
            ->put(route('dudi.penilaian.update', $activeStudent), [
                'nilai_teknis' => 80,
                'nilai_non_teknis' => 90,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('penilaians', [
            'siswa_id' => $activeStudent->id,
            'penilai' => 'Industri',
            'periode_pkl_id' => $activePeriod->id,
            'nilai_teknis' => 80,
        ]);
    }

    public function test_dudi_assessment_falls_back_to_the_latest_period_when_none_is_active(): void
    {
        $dudi = Dudi::factory()->create();
        $user = $this->createDudiUser($dudi);
        $olderPeriod = PeriodePkl::factory()->create([
            'status' => 'selesai',
            'tanggal_mulai' => today()->subDays(40)->toDateString(),
            'tanggal_selesai' => today()->subDays(30)->toDateString(),
        ]);
        $latestPeriod = PeriodePkl::factory()->create([
            'status' => 'selesai',
            'tanggal_mulai' => today()->subDays(20)->toDateString(),
            'tanggal_selesai' => today()->subDays(10)->toDateString(),
        ]);
        $olderStudent = Siswa::factory()->create(['nama' => 'Siswa Periode Sebelumnya']);
        $latestStudent = Siswa::factory()->create(['nama' => 'Siswa Periode Terakhir']);
        Penempatan::factory()->create([
            'siswa_id' => $olderStudent->id,
            'dudi_id' => $dudi->id,
            'periode_pkl_id' => $olderPeriod->id,
            'status' => 'disetujui',
        ]);
        Penempatan::factory()->create([
            'siswa_id' => $latestStudent->id,
            'dudi_id' => $dudi->id,
            'periode_pkl_id' => $latestPeriod->id,
            'status' => 'disetujui',
        ]);

        $this->actingAs($user)
            ->get(route('dudi.penilaian'))
            ->assertOk()
            ->assertSee('Siswa Periode Terakhir')
            ->assertDontSee('Siswa Periode Sebelumnya');

        $this->actingAs($user)
            ->put(route('dudi.penilaian.update', $latestStudent), [
                'nilai_teknis' => 85,
                'nilai_non_teknis' => 90,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('penilaians', [
            'siswa_id' => $latestStudent->id,
            'penilai' => 'Industri',
            'periode_pkl_id' => $latestPeriod->id,
            'nilai_teknis' => 85,
        ]);
    }

    public function test_dudi_school_filter_lists_only_active_partners_and_keeps_dashboard_links_filtered(): void
    {
        $dudi = Dudi::factory()->create();
        $user = $this->createDudiUser($dudi);
        $activePartner = Sekolah::query()->create([
            'nama_sekolah' => 'SMK Mitra Aktif Filter',
            'npsn' => '10403985',
            'aktif' => true,
        ]);
        $revokedPartner = Sekolah::query()->create([
            'nama_sekolah' => 'SMK Mitra Dicabut Filter',
            'npsn' => '10403986',
            'aktif' => true,
        ]);
        $inactiveSchool = Sekolah::query()->create([
            'nama_sekolah' => 'SMK Sekolah Nonaktif Filter',
            'npsn' => '10403987',
            'aktif' => false,
        ]);
        $nonPartner = Sekolah::query()->create([
            'nama_sekolah' => 'SMK Bukan Mitra Filter',
            'npsn' => '10403988',
            'aktif' => true,
        ]);
        foreach ([
            [$activePartner, 'aktif'],
            [$revokedPartner, 'dicabut'],
            [$inactiveSchool, 'aktif'],
        ] as [$school, $status]) {
            DudiSekolah::query()->create([
                'sekolah_id' => $school->id,
                'dudi_id' => $dudi->id,
                'status' => $status,
                'tanggal' => today()->toDateString(),
                'dibuat_oleh' => $school->id,
            ]);
        }

        $unfiltered = $this->actingAs($user)->get(route('dudi.dashboard'));
        $unfiltered->assertOk()
            ->assertSee('href="'.route('dudi.penilaian').'" aria-label="Siswa Bimbingan: 0"', false)
            ->assertDontSee('Periode PKL');

        $filtered = $this->get(route('dudi.dashboard', ['sekolah_id' => $activePartner->id]));
        $filtered->assertOk()
            ->assertSee('Sekolah Mitra')
            ->assertSee('Semua sekolah mitra')
            ->assertSee($activePartner->nama_sekolah)
            ->assertDontSee($revokedPartner->nama_sekolah)
            ->assertDontSee($inactiveSchool->nama_sekolah)
            ->assertDontSee($nonPartner->nama_sekolah)
            ->assertSee('href="'.route('dudi.penilaian', ['sekolah_id' => $activePartner->id]).'" aria-label="Siswa Bimbingan: 0"', false)
            ->assertSee('href="'.route('dudi.logbook', ['sekolah_id' => $activePartner->id]).'"', false)
            ->assertDontSee('Periode PKL')
            ->assertDontSee('name="periode_pkl_id"', false);

        foreach ([
            'dudi.penempatan',
            'dudi.logbook',
            'dudi.kehadiran',
            'dudi.feedback',
            'dudi.penilaian',
        ] as $routeName) {
            $this->get(route($routeName, ['sekolah_id' => $activePartner->id]))
                ->assertOk()
                ->assertSee('Sekolah Mitra')
                ->assertSee('Semua sekolah mitra')
                ->assertSee($activePartner->nama_sekolah)
                ->assertDontSee($revokedPartner->nama_sekolah)
                ->assertDontSee($inactiveSchool->nama_sekolah)
                ->assertDontSee($nonPartner->nama_sekolah)
                ->assertDontSee('Periode PKL')
                ->assertDontSee('name="periode_pkl_id"', false);
        }

        $this->from(route('dudi.dashboard'))
            ->get(route('dudi.dashboard', ['sekolah_id' => $nonPartner->id]))
            ->assertRedirect(route('dudi.dashboard'))
            ->assertSessionHasErrors('sekolah_id');
    }

    public function test_dudi_logbook_filter_links_and_pagination_preserve_school_selection(): void
    {
        $dudi = Dudi::factory()->create();
        $user = $this->createDudiUser($dudi);
        $schoolId = (int) app(TenantContext::class)->sekolahId();
        $period = PeriodePkl::factory()->create([
            'status' => 'berjalan',
            'tanggal_mulai' => today()->subDays(10)->toDateString(),
            'tanggal_selesai' => today()->addDays(10)->toDateString(),
        ]);
        $placement = Penempatan::factory()->create([
            'dudi_id' => $dudi->id,
            'periode_pkl_id' => $period->id,
            'status' => 'disetujui',
        ]);
        for ($index = 0; $index < 11; $index++) {
            Jurnal::query()->create([
                'siswa_id' => $placement->siswa_id,
                'tanggal' => today()->subDays($index)->toDateString(),
                'kegiatan' => 'Logbook halaman '.($index + 1),
                'status' => 'Pending',
                'is_draft' => false,
                'created_at' => now()->subMinutes($index),
                'updated_at' => now()->subMinutes($index),
            ]);
        }

        $response = $this->actingAs($user)
            ->get(route('dudi.logbook', ['sekolah_id' => $schoolId, 'urutan' => 'terbaru']));
        $response->assertOk()
            ->assertSee('Logbook halaman 1')
            ->assertDontSee('Logbook halaman 11')
            ->assertSee('href="'.e(route('dudi.logbook', ['status' => 'Disetujui', 'urutan' => 'terbaru', 'sekolah_id' => $schoolId])).'"', false);
        $this->assertMatchesRegularExpression(
            '/href="[^"]*sekolah_id='.$schoolId.'[^"]*page=2[^"]*"/',
            $response->getContent()
        );

        $this->get(route('dudi.logbook', ['sekolah_id' => $schoolId, 'urutan' => 'terbaru', 'page' => 2]))
            ->assertOk()
            ->assertSee('Logbook halaman 11')
            ->assertDontSee('Logbook halaman 10');
    }

    public function test_dudi_assessment_summary_counts_all_filtered_pages_and_scopes_by_school(): void
    {
        $dudi = Dudi::factory()->create();
        $user = $this->createDudiUser($dudi);
        $defaultSchool = Sekolah::query()->where('npsn', '10403982')->firstOrFail();
        $period = PeriodePkl::factory()->create([
            'status' => 'berjalan',
            'tanggal_mulai' => today()->subDays(10)->toDateString(),
            'tanggal_selesai' => today()->addDays(10)->toDateString(),
        ]);
        $students = collect();
        for ($index = 1; $index <= 16; $index++) {
            $student = Siswa::factory()->create(['nama' => sprintf('Siswa Halaman %02d', $index)]);
            Penempatan::factory()->create([
                'siswa_id' => $student->id,
                'dudi_id' => $dudi->id,
                'periode_pkl_id' => $period->id,
                'status' => 'disetujui',
            ]);
            $students->push($student);
        }
        foreach ([$students->first(), $students->last()] as $assessedStudent) {
            Penilaian::query()->create([
                'siswa_id' => $assessedStudent->id,
                'periode_pkl_id' => $period->id,
                'dudi_id' => $dudi->id,
                'penilai' => 'Industri',
                'nilai_teknis' => 80,
                'nilai_non_teknis' => 85,
            ]);
        }

        $pageTwo = $this->actingAs($user)
            ->get(route('dudi.penilaian', ['sekolah_id' => $defaultSchool->id, 'page' => 2]));
        $pageTwo->assertOk()
            ->assertSee('Siswa Halaman 16')
            ->assertDontSee('Siswa Halaman 01')
            ->assertSee('2<span class="ml-1 text-sm font-semibold text-slate-400">dari 16 siswa</span>', false);
        $this->assertMatchesRegularExpression(
            '/href="[^"]*sekolah_id='.$defaultSchool->id.'[^"]*page=1[^"]*"/',
            $pageTwo->getContent()
        );

        app(TenantContext::class)->setSekolahId(null);
        $partnerSchool = Sekolah::query()->create([
            'nama_sekolah' => 'SMK Mitra Penilaian B',
            'npsn' => '10403989',
            'aktif' => true,
        ]);
        DudiSekolah::query()->create([
            'sekolah_id' => $partnerSchool->id,
            'dudi_id' => $dudi->id,
            'status' => 'aktif',
            'tanggal' => today()->toDateString(),
            'dibuat_oleh' => $partnerSchool->id,
        ]);
        $partnerPeriod = PeriodePkl::factory()->create([
            'sekolah_id' => $partnerSchool->id,
            'status' => 'berjalan',
            'tanggal_mulai' => today()->subDays(10)->toDateString(),
            'tanggal_selesai' => today()->addDays(10)->toDateString(),
        ]);
        $partnerStudent = $this->createStudent($partnerSchool, 'Siswa Penilaian Mitra B', 'SMK Mitra Penilaian B');
        Penempatan::factory()->create([
            'sekolah_id' => $partnerSchool->id,
            'siswa_id' => $partnerStudent->id,
            'dudi_id' => $dudi->id,
            'periode_pkl_id' => $partnerPeriod->id,
            'status' => 'disetujui',
        ]);
        Penilaian::query()->create([
            'sekolah_id' => $partnerSchool->id,
            'siswa_id' => $partnerStudent->id,
            'periode_pkl_id' => $partnerPeriod->id,
            'dudi_id' => $dudi->id,
            'penilai' => 'Industri',
            'nilai_teknis' => 75,
            'nilai_non_teknis' => 80,
        ]);

        $this->get(route('dudi.penilaian', ['sekolah_id' => $partnerSchool->id]))
            ->assertOk()
            ->assertSee('Siswa Penilaian Mitra B')
            ->assertDontSee('Siswa Halaman 01')
            ->assertSee('1<span class="ml-1 text-sm font-semibold text-slate-400">dari 1 siswa</span>', false);
    }

    private function createDudiUser(Dudi $dudi): User
    {
        $schoolId = (int) app(TenantContext::class)->sekolahId();
        $dudi->forceFill(['dibuat_oleh_sekolah_id' => $schoolId])->save();
        DudiSekolah::query()->firstOrCreate(
            ['sekolah_id' => $schoolId, 'dudi_id' => $dudi->id],
            ['status' => 'aktif', 'tanggal' => today()->toDateString(), 'dibuat_oleh' => $schoolId],
        );
        $user = User::factory()->create(['peran' => 'pembimbing_dudi']);
        $dudi->users()->attach($user);

        return $user;
    }

    private function createStudent(Sekolah $school, string $name, string $origin): Siswa
    {
        $user = User::factory()->create(['peran' => 'siswa', 'sekolah_id' => $school->id, 'name' => $name]);

        return Siswa::factory()->create([
            'sekolah_id' => $school->id,
            'user_id' => $user->id,
            'nama' => $name,
            'asal_sekolah' => $origin,
        ]);
    }
}
