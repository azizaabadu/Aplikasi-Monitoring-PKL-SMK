<?php

namespace App\Http\Controllers\Dudi;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class GeofenceController extends Controller
{
    public function update(Request $request)
    {
        $validated = $request->validate([
            'latitude'  => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ], [
            'latitude.required'  => 'Latitude kantor wajib diisi.',
            'latitude.numeric'   => 'Latitude harus berupa angka desimal.',
            'latitude.between'   => 'Latitude harus berada di antara -90 hingga 90.',
            'longitude.required' => 'Longitude kantor wajib diisi.',
            'longitude.numeric'  => 'Longitude harus berupa angka desimal.',
            'longitude.between'  => 'Longitude harus berada di antara -180 hingga 180.',
        ]);

        $user = Auth::user();
        $lat = round((float) $validated['latitude'], 7);
        $lng = round((float) $validated['longitude'], 7);

        // 1. Jika model User memiliki relasi $user->dudi
        if (method_exists($user, 'dudi') && $user->dudi) {
            $user->dudi->forceFill([
                'latitude'  => $lat,
                'longitude' => $lng,
            ])->save();

            return $this->sendResponse($request, $lat, $lng);
        }

        // 2. Fallback langsung ke tabel 'dudis' berdasarkan kolom penghubung yang tersedia
        if (Schema::hasTable('dudis')) {
            $query = DB::table('dudis');
            if (Schema::hasColumn('dudis', 'user_id')) {
                $query->where('user_id', $user->id);
            } elseif (Schema::hasColumn('dudis', 'pembimbing_id')) {
                $query->where('pembimbing_id', $user->id);
            } elseif (Schema::hasColumn('dudis', 'sekolah_id') && !empty($user->sekolah_id)) {
                $query->where('sekolah_id', $user->sekolah_id);
            }

            $dudiRow = $query->first();
            if ($dudiRow) {
                DB::table('dudis')->where('id', $dudiRow->id)->update([
                    'latitude'   => $lat,
                    'longitude'  => $lng,
                    'updated_at' => now(),
                ]);

                return $this->sendResponse($request, $lat, $lng);
            }
        }

        $msg = 'Data profil DUDI untuk akun ini tidak ditemukan di tabel dudis.';
        return $request->expectsJson()
            ? response()->json(['message' => $msg], 404)
            : back()->withErrors(['latitude' => $msg]);
    }

    protected function sendResponse(Request $request, float $lat, float $lng)
    {
        if ($request->expectsJson()) {
            return response()->json([
                'message'   => 'Titik kantor untuk geofence presensi berhasil disimpan.',
                'latitude'  => $lat,
                'longitude' => $lng,
            ]);
        }

        return back()->with('success_geofence', 'Titik kantor untuk geofence presensi berhasil disimpan.');
    }
}
