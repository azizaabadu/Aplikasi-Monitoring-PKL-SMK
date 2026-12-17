<?php

namespace App\Http\Controllers\Dudi;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class GeofenceController extends Controller
{
    /**
     * Simpan atau perbarui koordinat titik kantor DUDI untuk geofence presensi.
     */
    public function update(Request $request)
    {
        $validated = $request->validate([
            'latitude'  => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ], [
            'latitude.required'  => 'Latitude kantor wajib diisi.',
            'latitude.numeric'   => 'Format Latitude harus berupa angka desimal.',
            'latitude.between'   => 'Nilai Latitude harus di antara -90 sampai 90.',
            'longitude.required' => 'Longitude kantor wajib diisi.',
            'longitude.numeric'  => 'Format Longitude harus berupa angka desimal.',
            'longitude.between'  => 'Nilai Longitude harus di antara -180 sampai 180.',
        ]);

        $user = Auth::user();

        // Sesuaikan relasi profil DUDI pada model User Anda (misal: $user->dudi atau $user->mitraDudi)
        $dudi = $user->dudi ?? $user;

        $dudi->update([
            'latitude'  => round((float) $validated['latitude'], 7),
            'longitude' => round((float) $validated['longitude'], 7),
        ]);

        return back()->with('success_geofence', 'Titik kantor untuk geofence presensi berhasil disimpan.');
    }
}
