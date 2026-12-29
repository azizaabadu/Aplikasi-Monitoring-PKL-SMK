<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\Dudi;
use App\Models\DudiFeedback;
use App\Models\Guru;
use App\Models\Jurnal;
use App\Models\OrangTua;
use App\Models\Penempatan;
use App\Models\Penilaian;
use App\Models\PeriodePkl;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ParentPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_parent_pages_only_show_linked_children_and_use_recorded_attendance_and_journals(): void
    {
        $parent = User::factory()->create(['peran' => 'orang_tua']);
        $student = Siswa::factory()->create(['nama' => 'Anak Terhubung']);
        $unrelatedStudent = Siswa::factory()->create(['nama' => 'Anak Tidak Terhubung']);
        OrangTua::query()->create([
            'user_id' => $parent->id,
            'siswa_id' => $student->id,
            'nama_wali' => 'Wali Tercatat',
        ]);
        $period = PeriodePkl::factory()->create([
            'status' => 'berjalan',
            'tanggal_mulai' => today()->subDays(30)->toDateString(),
            'tanggal_selesai' => today()->addDays(30)->toDateString(),
        ]);
        $dudi = Dudi::factory()->create(['nama_dudi' => 'Mitra Aktual']);
        Penempatan::factory()->create([
            'siswa_id' => $student->id,
            'periode_pkl_id' => $period->id,
            'dudi_id' => $dudi->id,
            'status' => 'disetujui',
            'hari_kerja' => [1, 2, 3, 4, 5, 6, 7],
            'jam_masuk' => '08:00:00',
        ]);
        Absensi::query()->create([
            'siswa_id' => $student->id,
            'tanggal' => today()->toDateString(),
            'jam_masuk' => '08:05:00',
            'status' => 'Hadir',
            'kondisi' => 'baik',
            'catatan' => 'Catatan internal tidak boleh ditampilkan',
        ]);
        Jurnal::query()->create([
            'siswa_id' => $student->id,
            'tanggal' => today()->subDay()->toDateString(),
            'kegiatan' => 'Kegiatan jurnal yang disetujui',
            'hasil' => 'Hasil jurnal yang disetujui',
            'status' => 'Disetujui',
            'is_draft' => false,
            'catatan_pembimbing' => 'Catatan pembimbing internal',
        ]);
        Jurnal::query()->create([
            'siswa_id' => $student->id,
            'tanggal' => today()->subDays(2)->toDateString(),
            'kegiatan' => 'Isi jurnal yang masih menunggu',
            'status' => 'Pending',
            'is_draft' => false,
        ]);
        Jurnal::query()->create([
            'siswa_id' => $student->id,
            'tanggal' => today()->subDays(3)->toDateString(),
            'kegiatan' => 'Isi draf internal',
            'status' => 'Pending',
            'is_draft' => true,
        ]);

        $this->actingAs($parent);

        foreach ([
            'orangtua.dashboard',
            'orangtua.kehadiran',
            'orangtua.logbook',
            'orangtua.penilaian',
            'orangtua.mitra',
            'orangtua.pengaturan',
        ] as $routeName) {
            $this->get(route($routeName))
                ->assertOk()
                ->assertSee('Anak Terhubung')
                ->assertDontSee('Anak Tidak Terhubung')
                ->assertDontSee('periodeDesktop')
                ->assertDontSee('periodeMobile');
        }

        $this->get(route('orangtua.dashboard'))
            ->assertSee('50%', false)
            ->assertSee('Masa magang: '.$period->tanggal_mulai->translatedFormat('d M Y'))
            ->assertSee($period->tanggal_selesai->translatedFormat('d M Y'))
            ->assertSee('href="'.route('orangtua.kehadiran').'" aria-label="Lihat detail presensi Anak Terhubung"', false)
            ->assertSee('href="'.route('orangtua.logbook').'" aria-label="Lihat detail logbook Anak Terhubung"', false)
            ->assertSee('href="'.route('orangtua.kehadiran').'" aria-label="Lihat riwayat presensi Anak Terhubung"', false)
            ->assertSee('href="'.route('orangtua.penilaian').'" aria-label="Lihat detail penilaian Anak Terhubung"', false)
            ->assertDontSee('Aktivitas terbaru');

        $this->get(route('orangtua.kehadiran'))
            ->assertSee('08:05')
            ->assertSee('Terlambat')
            ->assertDontSee('Catatan internal tidak boleh ditampilkan');
        $this->get(route('orangtua.logbook'))
            ->assertSee('Kegiatan jurnal yang disetujui')
            ->assertSee('Hasil jurnal yang disetujui')
            ->assertSee('Isi jurnal yang masih menunggu')
            ->assertDontSee('Isi draf internal')
            ->assertDontSee('Catatan pembimbing internal');

        $this->get(route('orangtua.anak', $student))
            ->assertOk()
            ->assertSee('Anak Terhubung')
            ->assertSee('Mitra Aktual')
            ->assertDontSee('Anak Tidak Terhubung')
            ->assertDontSee('Isi draf internal');
    }

    public function test_parent_can_browse_attendance_records_by_month_and_year(): void
    {
        ['parent' => $parent, 'student' => $student] = $this->createParentWithStudent();
        $today = today();
        $previousMonth = $today->copy()->subMonth()->startOfMonth();
        $period = PeriodePkl::factory()->create([
            'status' => 'berjalan',
            'tanggal_mulai' => $previousMonth->toDateString(),
            'tanggal_selesai' => $today->copy()->endOfMonth()->toDateString(),
        ]);
        $dudi = Dudi::factory()->create();
        Penempatan::factory()->create([
            'siswa_id' => $student->id,
            'periode_pkl_id' => $period->id,
            'dudi_id' => $dudi->id,
            'status' => 'disetujui',
            'hari_kerja' => [1, 2, 3, 4, 5],
        ]);
        Absensi::query()->create([
            'siswa_id' => $student->id,
            'tanggal' => $previousMonth->copy()->day(15)->toDateString(),
            'jam_masuk' => '08:15:00',
            'status' => 'Hadir',
        ]);
        Absensi::query()->create([
            'siswa_id' => $student->id,
            'tanggal' => $today->toDateString(),
            'jam_masuk' => '09:20:00',
            'status' => 'Alfa',
        ]);
        $previousMonthAttendanceDate = $previousMonth->copy()->day(15);
        $missingWorkday = $previousMonth->copy()->startOfMonth();

        while ($missingWorkday->dayOfWeekIso > 5 || $missingWorkday->day === 15) {
            $missingWorkday->addDay();
        }

        $nonWorkday = $previousMonth->copy()->startOfMonth();

        while ($nonWorkday->dayOfWeekIso < 6) {
            $nonWorkday->addDay();
        }

        $this->actingAs($parent)
            ->get(route('orangtua.kehadiran', ['bulan' => $previousMonth->format('Y-m')]))
            ->assertOk()
            ->assertSee('value="'.$previousMonth->format('Y-m').'"', false)
            ->assertSee('08:15')
            ->assertDontSee('09:20')
            ->assertDontSee('status-presensi-hari-ini');

        $this->get(route('orangtua.kehadiran', [
            'bulan' => $previousMonth->format('Y-m'),
            'tanggal' => $previousMonthAttendanceDate->toDateString(),
        ]))
            ->assertOk()
            ->assertSee('href="'.e(route('orangtua.kehadiran', [
                'bulan' => $previousMonth->format('Y-m'),
                'tanggal' => $previousMonthAttendanceDate->toDateString(),
            ])).'"', false)
            ->assertSee('aria-current="date"', false)
            ->assertSee('Status: Hadir')
            ->assertSee('08:15');

        $this->get(route('orangtua.kehadiran', [
            'bulan' => $previousMonth->format('Y-m'),
            'tanggal' => $missingWorkday->toDateString(),
        ]))
            ->assertOk()
            ->assertSee('Belum check-in')
            ->assertSee('Belum ada check-in tercatat pada jadwal hari kerja ini.')
            ->assertDontSee('Status: Alfa');

        $this->get(route('orangtua.kehadiran', [
            'bulan' => $previousMonth->format('Y-m'),
            'tanggal' => $nonWorkday->toDateString(),
        ]))
            ->assertOk()
            ->assertSee('Bukan hari kerja')
            ->assertSee('Tanggal ini bukan jadwal masuk PKL anak.');

        $this->get(route('orangtua.kehadiran', ['bulan' => $today->format('Y-m')]))
            ->assertOk()
            ->assertSee('09:20')
            ->assertDontSee('08:15')
            ->assertSee('status-presensi-hari-ini');
    }

    public function test_parent_cannot_browse_attendance_outside_the_selected_period(): void
    {
        ['parent' => $parent] = $this->createParentWithStudent();
        $periodStart = today()->copy()->subMonths(2)->startOfMonth();
        PeriodePkl::factory()->create([
            'status' => 'berjalan',
            'tanggal_mulai' => $periodStart->toDateString(),
            'tanggal_selesai' => today()->copy()->endOfMonth()->toDateString(),
        ]);

        $this->actingAs($parent)
            ->from(route('orangtua.kehadiran'))
            ->get(route('orangtua.kehadiran', ['bulan' => today()->copy()->subMonths(3)->format('Y-m')]))
            ->assertRedirect(route('orangtua.kehadiran'))
            ->assertSessionHasErrors('bulan');
    }

    public function test_parent_sees_today_as_pending_until_checkin_is_recorded(): void
    {
        ['parent' => $parent, 'student' => $student] = $this->createParentWithStudent();
        $period = PeriodePkl::factory()->create([
            'status' => 'berjalan',
            'tanggal_mulai' => today()->toDateString(),
            'tanggal_selesai' => today()->copy()->addMonth()->toDateString(),
        ]);
        Penempatan::factory()->create([
            'siswa_id' => $student->id,
            'periode_pkl_id' => $period->id,
            'dudi_id' => Dudi::factory()->create()->id,
            'status' => 'disetujui',
            'hari_kerja' => [1, 2, 3, 4, 5, 6, 7],
        ]);

        $this->actingAs($parent)
            ->get(route('orangtua.kehadiran', [
                'bulan' => today()->format('Y-m'),
                'tanggal' => today()->toDateString(),
            ]))
            ->assertOk()
            ->assertSee('Menunggu check-in hari ini')
            ->assertSee('Check-in hari ini belum tercatat. Status hari ini belum otomatis ditetapkan sebagai Alfa.');
    }

    public function test_parent_can_filter_attendance_by_linked_child_and_links_preserve_selection(): void
    {
        $this->freezeTime();
        $parent = User::factory()->create(['peran' => 'orang_tua']);
        $firstStudent = Siswa::factory()->create(['nama' => 'Anak Pertama Filter']);
        $secondStudent = Siswa::factory()->create(['nama' => 'Anak Kedua Filter']);
        $unlinkedStudent = Siswa::factory()->create(['nama' => 'Anak Tidak Terhubung Filter']);
        foreach ([$firstStudent, $secondStudent] as $student) {
            OrangTua::query()->create([
                'user_id' => $parent->id,
                'siswa_id' => $student->id,
                'nama_wali' => $parent->name,
            ]);
        }
        $today = today();
        $previousMonth = $today->copy()->subMonth()->startOfMonth();
        $period = PeriodePkl::factory()->create([
            'status' => 'berjalan',
            'tanggal_mulai' => $today->copy()->subMonths(2)->startOfMonth()->toDateString(),
            'tanggal_selesai' => $today->copy()->addMonth()->endOfMonth()->toDateString(),
        ]);
        $dudi = Dudi::factory()->create();
        foreach ([$firstStudent, $secondStudent] as $student) {
            Penempatan::factory()->create([
                'siswa_id' => $student->id,
                'periode_pkl_id' => $period->id,
                'dudi_id' => $dudi->id,
                'status' => 'disetujui',
                'hari_kerja' => [1, 2, 3, 4, 5, 6, 7],
            ]);
        }

        $this->actingAs($parent)
            ->get(route('orangtua.kehadiran', ['bulan' => $previousMonth->format('Y-m')]))
            ->assertOk()
            ->assertSee('Pilih anak')
            ->assertSee('Semua anak')
            ->assertSee('Kehadiran Anak Pertama Filter')
            ->assertSee('Kehadiran Anak Kedua Filter');

        $selectedDate = $previousMonth->copy()->day(10);
        $this->get(route('orangtua.kehadiran', [
            'bulan' => $previousMonth->format('Y-m'),
            'siswa_id' => $secondStudent->id,
        ]))
            ->assertOk()
            ->assertSee('Pilih anak')
            ->assertSee('aria-current="page"', false)
            ->assertSee('Kehadiran Anak Kedua Filter')
            ->assertDontSee('Kehadiran Anak Pertama Filter')
            ->assertSee('name="siswa_id" value="'.$secondStudent->id.'"', false)
            ->assertSee('href="'.e(route('orangtua.kehadiran', ['siswa_id' => $secondStudent->id, 'bulan' => $previousMonth->format('Y-m')])).'"', false)
            ->assertSee('href="'.e(route('orangtua.kehadiran', [
                'bulan' => $previousMonth->copy()->subMonth()->format('Y-m'),
                'siswa_id' => $secondStudent->id,
            ])).'"', false)
            ->assertSee('href="'.e(route('orangtua.kehadiran', [
                'bulan' => $today->format('Y-m'),
                'siswa_id' => $secondStudent->id,
            ])).'"', false)
            ->assertSee('href="'.e(route('orangtua.kehadiran', [
                'bulan' => $previousMonth->format('Y-m'),
                'tanggal' => $selectedDate->toDateString(),
                'siswa_id' => $secondStudent->id,
            ])).'"', false);

        $this->get(route('orangtua.kehadiran', ['siswa_id' => $unlinkedStudent->id]))
            ->assertNotFound();
    }

    public function test_parent_notification_badge_counts_new_updates_and_clears_after_opening_notifications(): void
    {
        $this->freezeTime();
        ['parent' => $parent, 'student' => $student] = $this->createParentWithStudent();
        $unlinkedStudent = Siswa::factory()->create(['nama' => 'Siswa Tidak Tertaut Notifikasi']);

        Absensi::query()->create([
            'siswa_id' => $student->id,
            'tanggal' => today()->toDateString(),
            'status' => 'Hadir',
        ]);
        Absensi::query()->create([
            'siswa_id' => $unlinkedStudent->id,
            'tanggal' => today()->toDateString(),
            'status' => 'Alfa',
        ]);

        $badgeResponse = $this->actingAs($parent)
            ->get(route('orangtua.dashboard'));

        $badgeResponse
            ->assertOk()
            ->assertSee('Buka notifikasi, 1 pemberitahuan belum dibaca');
        $this->assertMatchesRegularExpression(
            '/<span[^>]*bg-rose-600[^>]*aria-hidden="true">\s*1\s*<\/span>/',
            $badgeResponse->getContent()
        );

        Jurnal::query()->create([
            'siswa_id' => $student->id,
            'tanggal' => today()->toDateString(),
            'kegiatan' => 'Kegiatan logbook yang disetujui',
            'status' => 'Disetujui',
            'is_draft' => false,
        ]);
        Jurnal::query()->create([
            'siswa_id' => $unlinkedStudent->id,
            'tanggal' => today()->toDateString(),
            'kegiatan' => 'Logbook milik siswa lain yang tidak boleh tampil',
            'status' => 'Disetujui',
            'is_draft' => false,
        ]);

        $this->get(route('orangtua.dashboard'))
            ->assertSee('Buka notifikasi, 2 pemberitahuan belum dibaca');

        $this->get(route('notifications'))
            ->assertOk()
            ->assertSee('Presensi tercatat: Hadir')
            ->assertSee('Logbook disetujui')
            ->assertSee('Kegiatan logbook yang disetujui')
            ->assertDontSee('Siswa Tidak Tertaut Notifikasi')
            ->assertDontSee('Logbook milik siswa lain yang tidak boleh tampil')
            ->assertSee('Buka notifikasi, 0 pemberitahuan belum dibaca');

        $this->get(route('orangtua.dashboard'))
            ->assertSee('Buka notifikasi, 0 pemberitahuan belum dibaca');
    }

    public function test_parent_sees_only_feedback_allowed_by_category_and_follow_up_status(): void
    {
        ['parent' => $parent, 'student' => $student] = $this->createParentWithStudent();
        $dudi = Dudi::factory()->create();
        DudiFeedback::factory()->create([
            'siswa_id' => $student->id,
            'dudi_id' => $dudi->id,
            'kategori' => 'Apresiasi',
            'judul' => 'Apresiasi langsung terlihat',
            'status' => 'baru',
        ]);
        DudiFeedback::factory()->create([
            'siswa_id' => $student->id,
            'dudi_id' => $dudi->id,
            'kategori' => 'Saran perbaikan',
            'judul' => 'Saran belum boleh terlihat',
            'status' => 'baru',
        ]);
        DudiFeedback::factory()->create([
            'siswa_id' => $student->id,
            'dudi_id' => $dudi->id,
            'kategori' => 'Pelanggaran',
            'judul' => 'Tindak lanjut sudah dimulai',
            'status' => 'sedang ditindaklanjuti',
        ]);
        DudiFeedback::factory()->create([
            'siswa_id' => $student->id,
            'dudi_id' => $dudi->id,
            'kategori' => 'Saran perbaikan',
            'judul' => 'Tindak lanjut sudah selesai',
            'status' => 'selesai',
        ]);
        DudiFeedback::factory()->create([
            'siswa_id' => $student->id,
            'dudi_id' => $dudi->id,
            'kategori' => 'Masukan untuk sekolah',
            'judul' => 'Masukan internal sekolah',
            'status' => 'baru',
        ]);
        $otherStudent = Siswa::factory()->create();
        DudiFeedback::factory()->create([
            'siswa_id' => $otherStudent->id,
            'dudi_id' => $dudi->id,
            'kategori' => 'Apresiasi',
            'judul' => 'Apresiasi anak lain',
            'status' => 'baru',
        ]);

        $this->actingAs($parent)
            ->get(route('orangtua.dashboard'))
            ->assertOk()
            ->assertSee('Apresiasi langsung terlihat')
            ->assertSee('Tindak lanjut sudah dimulai')
            ->assertSee('Tindak lanjut sudah selesai')
            ->assertDontSee('Saran belum boleh terlihat')
            ->assertDontSee('Masukan internal sekolah')
            ->assertDontSee('Apresiasi anak lain');
    }

    public function test_parent_sees_assessment_scores_only_after_admin_releases_them(): void
    {
        ['parent' => $parent, 'student' => $student] = $this->createParentWithStudent();
        $unreleasedPeriod = PeriodePkl::factory()->create([
            'status' => 'selesai',
            'nilai_dirilis' => false,
            'tanggal_mulai' => today()->subMonths(2)->toDateString(),
            'tanggal_selesai' => today()->addMonth()->toDateString(),
        ]);
        $releasedPeriod = PeriodePkl::factory()->create([
            'status' => 'penilaian',
            'nilai_dirilis' => false,
            'tanggal_mulai' => today()->subMonths(6)->toDateString(),
            'tanggal_selesai' => today()->subMonths(3)->toDateString(),
            'nilai_dirilis_at' => now(),
        ]);
        $releasedDudi = Dudi::factory()->create();
        Penempatan::factory()->create([
            'siswa_id' => $student->id,
            'periode_pkl_id' => $releasedPeriod->id,
            'dudi_id' => $releasedDudi->id,
            'status' => 'disetujui',
            'disetujui_pada' => now(),
        ]);
        DB::table('bobot_nilai_periode')->insert([
            'sekolah_id' => $student->sekolah_id,
            'periode_pkl_id' => $releasedPeriod->id,
            'jurusan' => $student->jurusan,
            'bobot_dudi_teknis' => 40,
            'bobot_dudi_sikap' => 30,
            'bobot_guru_laporan' => 30,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        Penilaian::query()->create([
            'siswa_id' => $student->id,
            'periode_pkl_id' => $unreleasedPeriod->id,
            'penilai' => 'Guru',
            'nilai_teknis' => 91,
            'nilai_non_teknis' => 92,
        ]);
        Penilaian::query()->create([
            'siswa_id' => $student->id,
            'periode_pkl_id' => $releasedPeriod->id,
            'dudi_id' => $releasedDudi->id,
            'penilai' => 'Industri',
            'nilai_teknis' => 80,
            'nilai_non_teknis' => 90,
        ]);
        Penilaian::query()->create([
            'siswa_id' => $student->id,
            'periode_pkl_id' => $releasedPeriod->id,
            'penilai' => 'Guru',
            'nilai_teknis' => 73,
            'nilai_non_teknis' => 74,
        ]);

        $admin = User::factory()->create(['peran' => 'admin']);
        $this->actingAs($admin)
            ->get(route('admin.periode-pkl.page'))
            ->assertOk()
            ->assertSee('Rilis nilai untuk orang tua dan siswa');

        $this->actingAs($admin)
            ->patch(route('admin.periode-pkl.page.update', $releasedPeriod), [
                'tahun_ajaran' => $releasedPeriod->tahun_ajaran,
                'tanggal_mulai' => $releasedPeriod->tanggal_mulai->toDateString(),
                'tanggal_selesai' => $releasedPeriod->tanggal_selesai->toDateString(),
                'status' => $releasedPeriod->status,
                'nilai_dirilis' => '1',
                'maks_pilihan_mitra' => $releasedPeriod->maks_pilihan_mitra,
                'batas_hari_tidak_isi' => $releasedPeriod->batas_hari_tidak_isi,
                'batas_hari_isi_mundur' => $releasedPeriod->batas_hari_isi_mundur,
            ])
            ->assertRedirect(route('admin.periode-pkl.page'));

        $this->assertDatabaseHas('periode_pkl', [
            'id' => $releasedPeriod->id,
            'nilai_dirilis' => true,
        ]);
        $this->assertNotNull($releasedPeriod->fresh()->nilai_dirilis_at);

        $this->actingAs($parent)
            ->get(route('orangtua.penilaian', ['periode_id' => $unreleasedPeriod->id]))
            ->assertOk()
            ->assertSee('Nilai belum dirilis')
            ->assertDontSeeText('91');

        $this->get(route('orangtua.penilaian', ['periode_id' => $releasedPeriod->id]))
            ->assertOk()
            ->assertSee('73')
            ->assertSee('74')
            ->assertSee('80,90')
            ->assertDontSeeText('91');
    }

    public function test_parent_search_does_not_return_unapproved_or_unreviewed_student_data(): void
    {
        ['parent' => $parent, 'student' => $student] = $this->createParentWithStudent();
        $period = PeriodePkl::factory()->create();
        $unapprovedDudi = Dudi::factory()->create(['nama_dudi' => 'Mitra Tidak Disetujui Unik']);
        Penempatan::factory()->create([
            'siswa_id' => $student->id,
            'periode_pkl_id' => $period->id,
            'dudi_id' => $unapprovedDudi->id,
            'status' => 'menunggu_dudi',
        ]);
        Jurnal::query()->create([
            'siswa_id' => $student->id,
            'tanggal' => today()->toDateString(),
            'kegiatan' => 'Rahasia logbook belum disetujui',
            'status' => 'Pending',
            'is_draft' => false,
        ]);

        $this->actingAs($parent)
            ->get(route('search', ['q' => 'Rahasia']))
            ->assertOk()
            ->assertDontSee('Rahasia logbook belum disetujui');

        $this->get(route('search', ['q' => 'Tidak Disetujui Unik']))
            ->assertOk()
            ->assertDontSee('Mitra Tidak Disetujui Unik');
    }

    public function test_parent_cannot_open_another_parents_child_detail_or_teacher_pages(): void
    {
        ['parent' => $parent] = $this->createParentWithStudent();
        $otherStudent = Siswa::factory()->create(['nama' => 'Anak Orang Tua Lain']);

        $this->actingAs($parent)
            ->get(route('orangtua.anak', $otherStudent))
            ->assertNotFound();

        $this->get(route('guru.siswa-dudi'))
            ->assertForbidden();
    }

    public function test_parent_does_not_see_placement_contacts_until_the_placement_is_approved(): void
    {
        ['parent' => $parent, 'student' => $student] = $this->createParentWithStudent();
        $teacherUser = User::factory()->create(['peran' => 'guru', 'name' => 'Guru Belum Disetujui']);
        $guru = new Guru;
        $guru->forceFill([
            'user_id' => $teacherUser->id,
            'nama' => 'Guru Belum Disetujui',
        ])->save();
        $student->update(['guru_id' => $guru->id]);
        $dudi = Dudi::factory()->create(['nama_dudi' => 'Mitra Menunggu Persetujuan']);
        $period = PeriodePkl::factory()->create(['status' => 'berjalan']);
        Penempatan::factory()->create([
            'siswa_id' => $student->id,
            'periode_pkl_id' => $period->id,
            'dudi_id' => $dudi->id,
            'status' => 'menunggu_dudi',
        ]);

        $this->actingAs($parent)
            ->get(route('orangtua.anak', $student))
            ->assertOk()
            ->assertDontSee('Guru Belum Disetujui')
            ->assertDontSee('Mitra Menunggu Persetujuan')
            ->assertSee('tampil setelah penempatan berstatus disetujui');
    }

    public function test_non_parent_role_cannot_access_parent_pages(): void
    {
        $student = User::factory()->create(['peran' => 'siswa']);

        $this->actingAs($student)
            ->get(route('orangtua.dashboard'))
            ->assertForbidden();
    }

    public function test_public_parent_registration_cannot_link_a_student_using_only_their_nis(): void
    {
        $student = Siswa::factory()->create(['nis' => 'NIS-PRIV-001']);

        $this->post(route('register.store'), [
            'peran' => 'orang_tua',
            'username' => 'wali-terdaftar',
            'nama' => 'Wali Terdaftar',
            'email' => 'wali-terdaftar@example.test',
            'password' => 'Password-12345',
            'password_confirmation' => 'Password-12345',
            'nisn_anak' => $student->nis,
        ])
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Akun wali-terdaftar berhasil dibuat. Silakan hubungi admin sekolah untuk memverifikasi dan menghubungkan profil ananda.');

        $this->assertDatabaseHas('users', [
            'username' => 'wali-terdaftar',
            'peran' => 'orang_tua',
        ]);
        $this->assertDatabaseMissing('orang_tuas', [
            'user_id' => User::query()->where('username', 'wali-terdaftar')->value('id'),
            ->assertForbidden();

        $this->assertDatabaseMissing('users', [
            'username' => 'wali-terdaftar',
        ]);
        $this->assertDatabaseMissing('orang_tuas', [
            'siswa_id' => $student->id,
        ]);
    }

    public function test_admin_can_link_multiple_children_to_one_parent_account(): void
    {
        $admin = User::factory()->create(['peran' => 'admin']);
        $parent = User::factory()->create(['peran' => 'orang_tua']);
        $firstStudent = Siswa::factory()->create(['nama' => 'Anak Pertama']);
        $secondStudent = Siswa::factory()->create(['nama' => 'Anak Kedua']);
        $firstProfile = OrangTua::query()->create([
            'siswa_id' => $firstStudent->id,
            'nama_wali' => $parent->name,
        ]);
        $secondProfile = OrangTua::query()->create([
            'siswa_id' => $secondStudent->id,
            'nama_wali' => $parent->name,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.users.profile.update', $parent), [
                'profile_type' => 'orang_tua',
                'profile_id' => $firstProfile->id,
            ])
            ->assertOk();

        $this->put(route('admin.users.profile.update', $parent), [
            'profile_type' => 'orang_tua',
            'profile_id' => $secondProfile->id,
        ])
            ->assertOk();

        $this->assertDatabaseHas('orang_tuas', [
            'id' => $firstProfile->id,
            'user_id' => $parent->id,
        ]);
        $this->assertDatabaseHas('orang_tuas', [
            'id' => $secondProfile->id,
            'user_id' => $parent->id,
        ]);

        $this->actingAs($parent)
            ->get(route('orangtua.dashboard'))
            ->assertOk()
            ->assertSee('Anak Pertama')
            ->assertSee('Anak Kedua');
    }

    /**
     * @return array{parent: User, student: Siswa}
     */
    private function createParentWithStudent(): array
    {
        $parent = User::factory()->create(['peran' => 'orang_tua']);
        $student = Siswa::factory()->create();

        OrangTua::query()->create([
            'user_id' => $parent->id,
            'siswa_id' => $student->id,
            'nama_wali' => $parent->name,
        ]);

        return [
            'parent' => $parent,
            'student' => $student,
        ];
    }
}
