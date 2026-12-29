<?php

use App\Http\Controllers\Kepsek\DashboardController;
use App\Http\Controllers\Kepsek\MonitoringMitraController;
use App\Http\Controllers\Kepsek\PenempatanApprovalController;
use App\Http\Controllers\Kepsek\RekapNilaiController;
use App\Http\Controllers\Kepsek\SiswaDetailController;
use App\Http\Controllers\Kepsek\UmpanBalikController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:kepala_sekolah'])
    ->prefix('kepsek')
    ->name('kepsek.')
    ->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        // Persetujuan Penempatan (PRD T6)
        Route::get('/penempatan', [PenempatanApprovalController::class, 'index'])->name('penempatan');
        Route::post('/penempatan/setujui', [PenempatanApprovalController::class, 'setujui'])->name('penempatan.setujui');
        Route::post('/penempatan/{penempatan}/kembalikan', [PenempatanApprovalController::class, 'returnWithReason'])->name('penempatan.kembalikan');

        // Monitoring Kehadiran & Mitra DUDI
        Route::get('/monitoring', [MonitoringMitraController::class, 'monitoring'])->name('monitoring');
        Route::get('/mitra', [MonitoringMitraController::class, 'mitra'])->name('mitra');

        // Umpan Balik DUDI & Rekap U6
        Route::get('/feedback', [UmpanBalikController::class, 'index'])->name('feedback');
        Route::post('/feedback/{feedback}', [UmpanBalikController::class, 'markAsRead'])->name('feedback.update');

        // Rekapitulasi Nilai Akhir Berbobot & Ekspor Excel (PRD N5, N6)
        Route::get('/penilaian', [RekapNilaiController::class, 'index'])->name('penilaian');
        Route::get('/penilaian/export', [RekapNilaiController::class, 'export'])->name('penilaian.export');

        // Detail Siswa (termasuk Kunjungan Internal K5 & Nilai N5)
        Route::get('/siswa/{siswa}', [SiswaDetailController::class, 'show'])->name('siswa');

        // Pengaturan Akun Kepala Sekolah
        Route::get('/pengaturan', [MonitoringMitraController::class, 'pengaturan'])->name('pengaturan');
        Route::post('/pengaturan/password', [MonitoringMitraController::class, 'updatePassword'])->name('pengaturan.password');
    });
