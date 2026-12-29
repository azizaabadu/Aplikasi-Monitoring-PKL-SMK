<?php

use App\Http\Controllers\Dudi\GeofenceController;
use Illuminate\Support\Facades\Route;

// Tambahkan ke routes/web.php proyek Anda:
Route::middleware(['auth'])->prefix('dudi')->name('dudi.')->group(function () {
    Route::put('/pengaturan/geofence', [GeofenceController::class, 'update'])
        ->name('pengaturan.geofence');
});
