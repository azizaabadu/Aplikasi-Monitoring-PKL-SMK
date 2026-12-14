<?php

use App\Http\Controllers\Admin\AccountController;
use App\Http\Controllers\Admin\AccountImportController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\DudiAccountController;
use App\Http\Controllers\Admin\DudiController;
use App\Http\Controllers\Admin\DudiFeedbackController;
use App\Http\Controllers\Admin\DudiKuotaController;
use App\Http\Controllers\Admin\ExportController as AdminExportController;
use App\Http\Controllers\Admin\MitraDudiController;
use App\Http\Controllers\Admin\PemberitahuanController;
use App\Http\Controllers\Admin\PenempatanController;
use App\Http\Controllers\Admin\PenilaianRekapController;
use App\Http\Controllers\Admin\PeriodePklController;
use App\Http\Controllers\Admin\PeriodeWebController;
use App\Http\Controllers\Admin\RubrikPenilaianController;
use App\Http\Controllers\Admin\SiswaImportController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\DashboardToolsController;
use App\Http\Controllers\Dudi\DashboardController as DudiDashboardController;
use App\Http\Controllers\Guru\DashboardController as GuruDashboardController;
use App\Http\Controllers\Guru\LaporanController as GuruLaporanController;
use App\Http\Controllers\Guru\PresensiController as GuruPresensiController;
use App\Http\Controllers\Kepsek\DashboardController as KepsekDashboardController;
use App\Http\Controllers\OrangTua\DashboardController as OrangTuaDashboardController;
use App\Http\Controllers\ParentConversationController;
use App\Http\Controllers\SertifikatDudiController;
use App\Http\Controllers\Siswa\CheckinController as SiswaCheckinController;
use App\Http\Controllers\Siswa\DashboardController as SiswaDashboardController;
use App\Http\Controllers\Siswa\LaporanController as SiswaLaporanController;
use App\Http\Controllers\Siswa\LogbookController as SiswaLogbookController;
use App\Http\Controllers\Siswa\PilihanMitraController;
use App\Http\Middleware\EvaluateAttendanceAlerts;
use App\Http\Middleware\ResolveTenant;
use App\Http\Middleware\SetCurrentAcademicYear;
use App\Models\Dudi;
use App\Models\PeriodePkl;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check() ? redirect()->route('dashboard') : redirect()->route('login');
});

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:login')
        ->name('login.store');
});

Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
Route::post('/register', [RegisteredUserController::class, 'store'])
    ->middleware('throttle:admin-registration')
    ->name('register.store');

Route::middleware(['auth', ResolveTenant::class, SetCurrentAcademicYear::class, 'role:siswa,guru,pembimbing_dudi,orang_tua,kepala_sekolah,admin'])->group(function (): void {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
    Route::get('/cari', [DashboardToolsController::class, 'search'])->name('search');
    Route::get('/notifikasi', [DashboardToolsController::class, 'notifications'])->name('notifications');

    Route::get('/dashboard', function (Request $request) {
        return match ($request->user()->peran) {
            'siswa' => redirect()->route('siswa.dashboard'),
            'admin' => redirect()->route('admin.dashboard'),
            'guru' => redirect()->route('guru.dashboard'),
            'pembimbing_dudi' => redirect()->route('dudi.dashboard'),
            'orang_tua' => redirect()->route('orangtua.dashboard'),
            'kepala_sekolah' => redirect()->route('kepsek.dashboard'),
            default => response()->json([
                'user' => $request->user()->only(['id', 'name', 'username', 'peran']),
                'message' => 'Autentikasi berhasil.',
            ]),
        };
    })->name('dashboard');

    Route::prefix('admin')->name('admin.')->middleware('role:admin')->group(function (): void {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

        Route::get('/accounts', [AccountController::class, 'index'])->name('accounts.index');
        Route::get('/accounts/create', [AccountController::class, 'create'])->name('accounts.create');
        Route::post('/accounts', [AccountController::class, 'store'])->name('accounts.store');
        Route::get('/accounts/import', [AccountImportController::class, 'index'])->name('accounts.import');
        Route::get('/accounts/import/template/{role}/{format}', [AccountImportController::class, 'template'])->name('accounts.import.template');
        Route::post('/accounts/import/preview', [AccountImportController::class, 'preview'])->middleware('throttle:10,1')->name('accounts.import.preview');
        Route::post('/accounts/import/store', [AccountImportController::class, 'store'])->middleware('throttle:10,1')->name('accounts.import.store');
        Route::get('/accounts/import/credentials', [AccountImportController::class, 'credentials'])->name('accounts.import.credentials');
        Route::get('/accounts/{user}/edit', [AccountController::class, 'edit'])->name('accounts.edit');
        Route::patch('/accounts/{user}', [AccountController::class, 'update'])->name('accounts.update');
        Route::post('/accounts/{user}/reset-password', [AccountController::class, 'resetPassword'])->name('accounts.reset-password');
        Route::patch('/accounts/{user}/status', [AccountController::class, 'updateStatus'])->name('accounts.status');

        Route::get('/laporan/ringkasan.csv', [AdminExportController::class, 'dashboard'])->name('laporan.dashboard');
        Route::get('/laporan/penempatan.csv', [AdminExportController::class, 'placements'])->name('laporan.penempatan');
        Route::get('/kemitraan-dudi', [MitraDudiController::class, 'index'])->name('dudi-mou');
        Route::post('/kemitraan-dudi', [MitraDudiController::class, 'store'])->name('dudi-mou.store');
        Route::post('/kemitraan-dudi/{dudi}/pengajuan', [MitraDudiController::class, 'requestPartnership'])->name('dudi-mou.partnership');
        Route::post('/kemitraan-dudi/{dudi}/pembatalan', [MitraDudiController::class, 'requestCancellation'])->name('dudi-mou.cancellation');
        Route::get('/akun-pembimbing-dudi', [DudiAccountController::class, 'index'])->name('dudi-accounts');
        Route::post('/akun-pembimbing-dudi', [DudiAccountController::class, 'store'])->name('dudi-accounts.store');
        Route::post('/akun-pembimbing-dudi/{dudi}/users', [DudiAccountController::class, 'attach'])->name('dudi-accounts.attach');
        Route::delete('/akun-pembimbing-dudi/{dudi}/users/{user}', [DudiAccountController::class, 'detach'])->name('dudi-accounts.detach');
        Route::get('/umpan-balik-dudi', [DudiFeedbackController::class, 'index'])->name('feedback');
        Route::get('/monitoring-pembimbing', [AdminDashboardController::class, 'monitoringPembimbing'])->name('monitoring-pembimbing');
        Route::get('/manajemen-siswa', [PenempatanController::class, 'manage'])->name('manajemen-siswa');
        Route::post('/manajemen-siswa/guru', [PenempatanController::class, 'assignGuru'])->name('penempatan.assign-guru');
        Route::post('/manajemen-siswa/pindah-dudi', [PenempatanController::class, 'moveDudi'])->name('penempatan.pindah-dudi');
        Route::get('/impor-siswa', [SiswaImportController::class, 'index'])->name('impor-siswa');
        Route::get('/impor-siswa/template', [SiswaImportController::class, 'template'])->name('impor-siswa.template');
        Route::post('/impor-siswa', [SiswaImportController::class, 'store'])->name('impor-siswa.store');
        Route::get('/periode-pkl/kelola', [PeriodeWebController::class, 'index'])->name('periode-pkl.page');
        Route::post('/periode-pkl/kelola', [PeriodeWebController::class, 'store'])->name('periode-pkl.page.store');
        Route::patch('/periode-pkl/kelola/{periodePkl}', [PeriodeWebController::class, 'update'])->name('periode-pkl.page.update');
        Route::post('/pemberitahuan', [PemberitahuanController::class, 'store'])->name('pemberitahuan.store');
        Route::delete('/pemberitahuan/{pemberitahuan}', [PemberitahuanController::class, 'destroy'])->name('pemberitahuan.destroy');
        Route::get('/rubrik-penilaian', [RubrikPenilaianController::class, 'index'])->name('rubrik-penilaian');
        Route::put('/rubrik-penilaian', [RubrikPenilaianController::class, 'update'])->name('rubrik-penilaian.update');
        Route::get('/rekapitulasi-nilai', [PenilaianRekapController::class, 'index'])->name('rekapitulasi-nilai');
        Route::post('/rekapitulasi-nilai/bobot', [PenilaianRekapController::class, 'saveWeights'])->name('rekapitulasi-nilai.weights');
        Route::post('/rekapitulasi-nilai/{periodePkl}/rilis', [PenilaianRekapController::class, 'release'])->name('rekapitulasi-nilai.release');
        Route::patch('/rekapitulasi-nilai/penempatan/{penempatan}/buka', [PenilaianRekapController::class, 'reopen'])->name('rekapitulasi-nilai.reopen');
        Route::get('/laporan/nilai.csv', [AdminExportController::class, 'grades'])->name('laporan.nilai');
        Route::redirect('/pengaturan-akun', '/admin/accounts')->name('pengaturan-akun');

        Route::apiResource('dudis', DudiController::class)->except('destroy');

        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::patch('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::put('/users/{user}/profile', [UserController::class, 'linkProfile'])->name('users.profile.update');

        Route::get('/periode-pkl', [PeriodePklController::class, 'index'])->name('periode-pkl.index');
        Route::post('/periode-pkl', [PeriodePklController::class, 'store'])->name('periode-pkl.store');
        Route::get('/periode-pkl/{periodePkl}', [PeriodePklController::class, 'show'])->name('periode-pkl.show');
        Route::patch('/periode-pkl/{periodePkl}', [PeriodePklController::class, 'update'])->name('periode-pkl.update');

        Route::get('/dudis/{dudi}/periode/{periodePkl}/kuota', [DudiKuotaController::class, 'show'])
            ->name('dudis.kuota.show');
        Route::put('/dudis/{dudi}/periode/{periodePkl}/kuota', [DudiKuotaController::class, 'update'])
            ->name('dudis.kuota.update');
        Route::get('/periode-pkl/{periodePkl}/penempatan', [PenempatanController::class, 'index'])
            ->name('penempatan.index');
        Route::post('/periode-pkl/{periodePkl}/penempatan', [PenempatanController::class, 'store'])
            ->name('penempatan.store');
    });

    Route::get('/sertifikat', [SertifikatDudiController::class, 'index'])->name('sertifikat.index');
    Route::get('/sertifikat/{sertifikatDudi}/{side}', [SertifikatDudiController::class, 'file'])
        ->whereIn('side', ['depan', 'belakang'])->name('sertifikat.file');

    // RUTE LENGKAP DASHBOARD & MENU GURU PEMBIMBING (PRD L4, N3, N4)
    Route::prefix('guru')->name('guru.')->middleware('role:guru')->group(function (): void {
        Route::get('/dashboard', [GuruDashboardController::class, 'index'])
            ->middleware(EvaluateAttendanceAlerts::class)
            ->name('dashboard');
        Route::get('/presensi', [GuruPresensiController::class, 'index'])->name('presensi');
        Route::post('/presensi', [GuruPresensiController::class, 'store'])->name('presensi.store');
        Route::get('/logbook', [GuruDashboardController::class, 'logbook'])->name('logbook');
        Route::post('/logbook/{jurnal}/komentar', [GuruDashboardController::class, 'komentarLogbook'])->name('logbook.komentar');
        Route::get('/siswa-dudi', [GuruDashboardController::class, 'siswaDudi'])->name('siswa-dudi');
        Route::get('/umpan-balik', [GuruDashboardController::class, 'feedback'])->name('feedback');
        Route::post('/umpan-balik/{dudiFeedback}/tindak-lanjut', [GuruDashboardController::class, 'updateFeedback'])->name('feedback.update');
        Route::get('/penilaian', [GuruDashboardController::class, 'penilaian'])->name('penilaian');
        Route::post('/penilaian/{siswa}', [GuruDashboardController::class, 'storePenilaian'])->name('penilaian.store');
        Route::post('/penilaian/{siswa}/kunci', [GuruDashboardController::class, 'lockPenilaian'])->name('penilaian.lock');
        Route::get('/laporan', [GuruLaporanController::class, 'index'])->name('laporan');
        Route::get('/laporan/arsip-logbook.pdf', [GuruLaporanController::class, 'approvedLogbooks'])->name('laporan.logbook');
        Route::get('/laporan/nilai.csv', [GuruLaporanController::class, 'grades'])->name('laporan.nilai');
        Route::get('/laporan/kunjungan.pdf', [GuruLaporanController::class, 'visits'])->name('laporan.kunjungan');
        Route::get('/laporan/kehadiran.csv', [GuruLaporanController::class, 'attendance'])->name('laporan.kehadiran');
        Route::get('/pengaturan', [GuruDashboardController::class, 'pengaturan'])->name('pengaturan');
        Route::put('/pengaturan/password', [GuruDashboardController::class, 'updatePassword'])->name('pengaturan.password');
        Route::get('/pesan', [ParentConversationController::class, 'index'])->name('pesan.index');
        Route::get('/pesan/{conversation}', [ParentConversationController::class, 'show'])->name('pesan.show');
        Route::post('/pesan/{conversation}/balas', [ParentConversationController::class, 'reply'])
            ->middleware('throttle:10,1')
            ->name('pesan.reply');
    });

    // RUTE DASHBOARD PEMBIMBING DUDI (PRD L3, N2)
    Route::prefix('dudi')->name('dudi.')->middleware('role:pembimbing_dudi')->group(function (): void {
        Route::post('/kerja-sama/{dudiPartnershipRequest}/respons', [DudiDashboardController::class, 'respondToPartnership'])->name('partnership.respond');
        Route::post('/pembatalan/{dudiCancellationRequest}/respons', [DudiDashboardController::class, 'respondToCancellation'])->name('cancellation.respond');
        Route::get('/sertifikat', [SertifikatDudiController::class, 'dudiIndex'])->name('sertifikat');
        Route::post('/sertifikat', [SertifikatDudiController::class, 'store'])->name('sertifikat.store');
        Route::get('/dashboard', [DudiDashboardController::class, 'dashboard'])->name('dashboard');
        Route::get('/penempatan', [DudiDashboardController::class, 'penempatan'])->name('penempatan');
        Route::get('/penempatan/{penempatan}/proses', [DudiDashboardController::class, 'processPlacement'])->name('penempatan.process');
        Route::post('/penempatan/{penempatan}/terima', [DudiDashboardController::class, 'acceptPlacement'])->name('penempatan.accept');
        Route::post('/penempatan/{penempatan}/tolak', [DudiDashboardController::class, 'rejectPlacement'])->name('penempatan.reject');
        Route::get('/logbook', [DudiDashboardController::class, 'logbook'])->name('logbook');
        Route::get('/logbook/{jurnal}/foto', [DudiDashboardController::class, 'fotoLogbook'])->name('logbook.foto');
        Route::post('/logbook/{jurnal}/sahkan', [DudiDashboardController::class, 'approveLogbook'])->name('logbook.approve');
        Route::post('/logbook/{jurnal}/approve', [DudiDashboardController::class, 'approveLogbook'])->name('logbook.approve.legacy');
        Route::post('/logbook/{jurnal}/revisi', [DudiDashboardController::class, 'requestLogbookRevision'])->name('logbook.revision');
        Route::post('/logbook/{jurnal}/reject', [DudiDashboardController::class, 'rejectLogbook'])->name('logbook.reject');
        Route::get('/kehadiran', [DudiDashboardController::class, 'kehadiran'])->name('kehadiran');
        Route::get('/umpan-balik', [DudiDashboardController::class, 'feedback'])->name('feedback');
        Route::post('/umpan-balik', [DudiDashboardController::class, 'storeFeedback'])->name('feedback.store');
        Route::get('/umpan-balik/create', fn () => redirect()->route('dudi.feedback'))->name('umpan-balik.create');
        Route::get('/penilaian', [DudiDashboardController::class, 'penilaian'])->name('penilaian');
        Route::post('/penilaian/{siswa}', [DudiDashboardController::class, 'storePenilaian'])->name('penilaian.store');
        Route::put('/penilaian/{siswa}', [DudiDashboardController::class, 'storePenilaian'])->name('penilaian.update');
        Route::get('/pengaturan', [DudiDashboardController::class, 'pengaturan'])->name('pengaturan');
        Route::put('/pengaturan', [DudiDashboardController::class, 'updatePengaturan'])->name('pengaturan.update');
        Route::put('/pengaturan/lokasi-kantor', [DudiDashboardController::class, 'updateOfficeLocation'])->name('pengaturan.lokasi');
        Route::get('/pesan', [ParentConversationController::class, 'index'])->name('pesan.index');
        Route::get('/pesan/{conversation}', [ParentConversationController::class, 'show'])->name('pesan.show');
        Route::post('/pesan/{conversation}/balas', [ParentConversationController::class, 'reply'])
            ->middleware('throttle:10,1')
            ->name('pesan.reply');
        Route::put('/pengaturan/password', [DudiDashboardController::class, 'updatePassword'])->name('pengaturan.password');
    });

    // RUTE DASHBOARD SISWA
    Route::prefix('siswa')->name('siswa.')->middleware('role:siswa')->group(function (): void {
        Route::get('/dashboard', SiswaDashboardController::class)
            ->middleware(EvaluateAttendanceAlerts::class)
            ->name('dashboard');
        Route::get('/checkin', [SiswaCheckinController::class, 'index'])->name('checkin');
        Route::post('/checkin', [SiswaCheckinController::class, 'store'])->name('checkin.store');
        Route::post('/checkin/pulang', [SiswaCheckinController::class, 'checkout'])->name('checkin.checkout');
        Route::get('/checkin/{absensi}/foto', [SiswaCheckinController::class, 'foto'])->name('checkin.foto');
        Route::get('/logbook', [SiswaLogbookController::class, 'index'])->name('logbook');
        Route::post('/logbook', [SiswaLogbookController::class, 'store'])->name('logbook.store');
        Route::get('/logbook/{jurnal}/foto', [SiswaLogbookController::class, 'foto'])->name('logbook.foto');
        Route::put('/logbook/{jurnal}', [SiswaLogbookController::class, 'update'])->name('logbook.update');
        Route::get('/logbook/{jurnal}/foto', [SiswaLogbookController::class, 'foto'])->name('logbook.foto');
        Route::get('/penempatan', [SiswaDashboardController::class, 'penempatan'])->name('penempatan');
        Route::get('/pilihan-mitra', [PilihanMitraController::class, 'create'])->name('pilihan-mitra.page');
        Route::get('/penilaian', [SiswaDashboardController::class, 'penilaian'])->name('penilaian');
        Route::get('/laporan', [SiswaLaporanController::class, 'index'])->name('laporan');
        Route::get('/laporan/logbook.csv', [SiswaLaporanController::class, 'exportLogbooks'])->name('laporan.logbook');
        Route::get('/laporan/nilai.csv', [SiswaLaporanController::class, 'exportGrades'])->name('laporan.nilai');
        Route::get('/pengaturan', [SiswaDashboardController::class, 'pengaturan'])->name('pengaturan');
        Route::put('/pengaturan/password', [SiswaDashboardController::class, 'updatePassword'])->name('pengaturan.password');

        Route::get('/periode/{periodePkl}/pilihan-mitra', [PilihanMitraController::class, 'index'])
            ->name('pilihan-mitra.index');
        Route::put('/periode/{periodePkl}/pilihan-mitra', [PilihanMitraController::class, 'update'])
            ->name('pilihan-mitra.update');

        Route::get('/periode/{periodePkl}/dudis', function (int $periodePklId) {
            $periodePkl = PeriodePkl::query()->findOrFail($periodePklId);
            $dudis = Dudi::query()
                ->availableForPlacement()
                ->whereHas('kemitraanSekolah', fn ($query) => $query
                    ->where('sekolah_id', app(TenantContext::class)->sekolahId())
                    ->where('status', 'aktif'))
                ->whereDoesntHave('kuotas', fn ($query) => $query
                    ->where('periode_pkl_id', $periodePkl->id)
                    ->where('kuota', 0))
                ->with(['kuotas' => fn ($query) => $query->where('periode_pkl_id', $periodePkl->id)])
                ->orderBy('nama_dudi')
                ->paginate(20);

            return response()->json($dudis);
        })->name('dudis.index');
    });

    // RUTE DASHBOARD ORANG TUA
    Route::prefix('orangtua')->name('orangtua.')->middleware('role:orang_tua')->group(function (): void {
        Route::get('/dashboard', [OrangTuaDashboardController::class, 'index'])
            ->middleware(EvaluateAttendanceAlerts::class)
            ->name('dashboard');
        Route::get('/kehadiran', [OrangTuaDashboardController::class, 'kehadiran'])->name('kehadiran');
        Route::get('/logbook', [OrangTuaDashboardController::class, 'logbook'])->name('logbook');
        Route::get('/penilaian', [OrangTuaDashboardController::class, 'penilaian'])->name('penilaian');
        Route::get('/mitra', [OrangTuaDashboardController::class, 'mitra'])->name('mitra');
        Route::get('/pengaturan', [OrangTuaDashboardController::class, 'pengaturan'])->name('pengaturan');
        Route::get('/anak/{siswa}', [OrangTuaDashboardController::class, 'show'])->name('anak');
        Route::post('/pengaturan/password', [OrangTuaDashboardController::class, 'updatePassword'])->name('pengaturan.password');
        Route::get('/pesan', [ParentConversationController::class, 'index'])->name('pesan.index');
        Route::get('/pesan/anak/{siswa}/{recipientRole}', [ParentConversationController::class, 'create'])->name('pesan.create');
        Route::post('/pesan/anak/{siswa}/{recipientRole}', [ParentConversationController::class, 'store'])
            ->middleware('throttle:10,1')
            ->name('pesan.store');
        Route::get('/pesan/{conversation}', [ParentConversationController::class, 'show'])->name('pesan.show');
        Route::post('/pesan/{conversation}/balas', [ParentConversationController::class, 'reply'])
            ->middleware('throttle:10,1')
            ->name('pesan.reply');
    });

    // RUTE DASHBOARD KEPALA SEKOLAH (PRD T6, 5.8)
    Route::prefix('kepsek')->name('kepsek.')->middleware('role:kepala_sekolah')->group(function (): void {
        Route::get('/dashboard', [KepsekDashboardController::class, 'dashboard'])->name('dashboard');
        Route::get('/penempatan', [KepsekDashboardController::class, 'penempatan'])->name('penempatan');
        Route::post('/penempatan/setujui', [KepsekDashboardController::class, 'setujuiPenempatan'])->name('penempatan.setujui');
        Route::get('/siswa/{siswa}', [KepsekDashboardController::class, 'showSiswa'])->name('siswa');
        Route::get('/monitoring', [KepsekDashboardController::class, 'monitoring'])->name('monitoring');
        Route::get('/umpan-balik', [KepsekDashboardController::class, 'feedback'])->name('feedback');
        Route::post('/umpan-balik/{dudiFeedback}/tindak-lanjut', [KepsekDashboardController::class, 'markSchoolFeedbackRead'])->name('feedback.update');
        Route::get('/penilaian', [KepsekDashboardController::class, 'penilaian'])->name('penilaian');
        Route::get('/mitra', [KepsekDashboardController::class, 'mitra'])->name('mitra');
        Route::get('/pengaturan', [KepsekDashboardController::class, 'pengaturan'])->name('pengaturan');
        Route::post('/pengaturan/password', [KepsekDashboardController::class, 'updatePassword'])->name('pengaturan.password');
    });
});
