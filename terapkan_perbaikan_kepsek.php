<?php

/**
 * Script Pemasangan Otomatis Perbaikan Modul Kepala Sekolah (PKL.ID)
 * Jalankan di root proyek Laravel:
 *   php terapkan_perbaikan_kepsek.php
 */
$baseDir = __DIR__;
$packageDir = __DIR__;

// Jika script dijalankan dari dalam folder ekstrak, cari root Laravel (yang memiliki artisan)
if (! file_exists($baseDir.'/artisan') && file_exists(dirname($baseDir).'/artisan')) {
    $baseDir = dirname($baseDir);
}

if (! file_exists($baseDir.'/artisan')) {
    fwrite(STDERR, "Error: Jalankan script ini dari folder root proyek Laravel Anda (C:\\laragon\\www\\Aplikasi-Monitoring-PKL-SMK).\n");
    exit(1);
}

$backupDir = $baseDir.'/storage/backup_kepsek_'.date('Ymd_His');
@mkdir($backupDir, 0777, true);

$targetFiles = [
    'app/Services/KepatuhanLogbookService.php',
    'app/Services/PerluPerhatianService.php',
    'app/Services/PenilaianFinalCalculator.php',
    'app/Exports/RekapNilaiExport.php',
    'app/Http/Controllers/Kepsek/DashboardController.php',
    'app/Http/Controllers/Kepsek/PenempatanApprovalController.php',
    'app/Http/Controllers/Kepsek/RekapNilaiController.php',
    'app/Http/Controllers/Kepsek/SiswaDetailController.php',
    'app/Http/Controllers/Kepsek/UmpanBalikController.php',
    'app/Http/Controllers/Kepsek/MonitoringMitraController.php',
    'resources/views/layouts/kepsek.blade.php',
    'resources/views/kepsek/dashboard.blade.php',
    'resources/views/kepsek/penempatan.blade.php',
    'resources/views/kepsek/penilaian.blade.php',
    'resources/views/kepsek/feedback.blade.php',
    'resources/views/kepsek/siswa.blade.php',
    'routes/kepsek_routes.php',
];

echo "=== Memasang Perbaikan Kepala Sekolah (Desain Asli PKL.ID + PRD Lengkap) ===\n";

foreach ($targetFiles as $relPath) {
    $src = $packageDir.'/'.$relPath;
    $dst = $baseDir.'/'.$relPath;

    if (! file_exists($src)) {
        echo "[LEWAT] Sumber tidak ditemukan: {$relPath}\n";

        continue;
    }

    if (file_exists($dst)) {
        $bak = $backupDir.'/'.$relPath;
        @mkdir(dirname($bak), 0777, true);
        copy($dst, $bak);
    }

    @mkdir(dirname($dst), 0777, true);
    copy($src, $dst);
    echo "[OK] {$relPath}\n";
}

// Hapus file sisa versi sebelumnya yang memakai layout polos terpisah
$orphanFiles = [
    'resources/views/kepsek/layouts/app.blade.php',
    'resources/views/kepsek/nilai/index.blade.php',
    'resources/views/kepsek/penempatan/index.blade.php',
    'resources/views/kepsek/siswa/show.blade.php',
    'resources/views/kepsek/umpan-balik/index.blade.php',
];

foreach ($orphanFiles as $orphan) {
    $full = $baseDir.'/'.$orphan;
    if (file_exists($full)) {
        $bak = $backupDir.'/'.$orphan;
        @mkdir(dirname($bak), 0777, true);
        copy($full, $bak);
        @unlink($full);
        @rmdir(dirname($full));
        echo "[BERSIH] Menghapus file sisa layout lama: {$orphan}\n";
    }
}

// Pastikan routes/web.php memuat routes/kepsek_routes.php dan menonaktifkan grup kepsek lama yang bentrok
$webRoutesPath = $baseDir.'/routes/web.php';
if (file_exists($webRoutesPath)) {
    copy($webRoutesPath, $backupDir.'/routes/web.php');
    $webContent = file_get_contents($webRoutesPath);

    // Hapus blok grup route kepsek versi v2 sebelumnya jika pernah ditambahkan
    $webContent = preg_replace(
        '/\\/\\/ === KEPALA SEKOLAH ROUTES \\(PRD\\) ===.*?\\/\\/ === END KEPALA SEKOLAH ROUTES ===\\s*/s',
        '',
        $webContent
    );

    // Ganti blok Route::middleware(...)->prefix('kepsek')...group(function () { ... }); di routes/web.php dengan require __DIR__.'/kepsek_routes.php';
    $pattern = "/Route::middleware\\([^;]*?prefix\\(['\"]kepsek['\"]\\).*?->group\\(function\\s*\\(\\)\\s*\\{(?:[^{}]|\\{(?:[^{}]|\\{[^{}]*\\})*\\})*\\}\\);/s";
    if (preg_match($pattern, $webContent)) {
        $webContent = preg_replace($pattern, "require __DIR__.'/kepsek_routes.php';", $webContent, 1);
        file_put_contents($webRoutesPath, $webContent);
        echo "[OK] routes/web.php berhasil diperbarui untuk memuat routes/kepsek_routes.php\n";
    } elseif (! str_contains($webContent, 'kepsek_routes.php')) {
        $webContent .= "\nrequire __DIR__.'/kepsek_routes.php';\n";
        file_put_contents($webRoutesPath, $webContent);
        echo "[OK] Menambahkan require routes/kepsek_routes.php ke routes/web.php\n";
    }
}

echo "\nMembersihkan cache view & route Laravel...\n";
@exec('php "'.$baseDir.'/artisan" view:clear');
@exec('php "'.$baseDir.'/artisan" route:clear');

echo "\nSelesai! Backup file lama tersimpan di: {$backupDir}\n";
