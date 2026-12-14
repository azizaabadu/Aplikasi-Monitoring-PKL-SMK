<?php

use App\Http\Controllers\Dudi\GeofenceController;
use Illuminate\Support\Facades\Route;

// Tambahkan route ini di dalam grup middleware auth / role DUDI di routes/web.php Anda:
Route::middleware(['auth'])->prefix('dudi')->name('dudi.')->group(function () {
    Route::put('/pengaturan/geofence', [GeofenceController::class, 'update'])
        ->name('pengaturan.geofence');
});
