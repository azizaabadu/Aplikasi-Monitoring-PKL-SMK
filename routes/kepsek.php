<?php

use App\Http\Controllers\Kepsek\DashboardController;
use App\Http\Controllers\Kepsek\PenempatanApprovalController;
use App\Http\Controllers\Kepsek\RekapNilaiController;
use App\Http\Controllers\Kepsek\SiswaDetailController;
use App\Http\Controllers\Kepsek\UmpanBalikController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'kepsek'])
    ->prefix('kepsek')
    ->name('kepsek.')
    ->group(function () {
        // Dashboard Sekolah (5.8, L5, K2, U2)
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        // Persetujuan Penempatan Akhir (T6, 6.1)
        Route::get('/penempatan', [PenempatanApprovalController::class, 'index'])->name('penempatan.index');
        Route::post('/penempatan/{penempatan}/setujui', [PenempatanApprovalController::class, 'approveSingle'])->name('penempatan.approve');
        Route::post('/penempatan/setujui-semua', [PenempatanApprovalController::class, 'approveBulk'])->name('penempatan.approve-bulk');
        Route::post('/penempatan/{penempatan}/kembalikan', [PenempatanApprovalController::class, 'returnWithReason'])->name('penempatan.return');

        // Detail Siswa & Tab Kunjungan Internal (L4, K3, K5, U5, N5)
        Route::get('/siswa/{penempatan}', [SiswaDetailController::class, 'show'])->name('siswa.show');

        // Rekap Nilai & Ekspor Excel (N4, N5, N6, 6.5)
        Route::get('/nilai', [RekapNilaiController::class, 'index'])->name('nilai.index');
        Route::get('/nilai/export', [RekapNilaiController::class, 'export'])->name('nilai.export');

        // Umpan Balik DUDI & Rekap Mitra/Jurusan (6.3, U2, U4, U6)
        Route::get('/umpan-balik', [UmpanBalikController::class, 'index'])->name('umpan-balik.index');
        Route::post('/umpan-balik/{umpanBalik}/baca', [UmpanBalikController::class, 'markAsRead'])->name('umpan-balik.read');
    });
