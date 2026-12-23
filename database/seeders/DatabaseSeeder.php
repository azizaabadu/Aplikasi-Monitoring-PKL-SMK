<?php

namespace Database\Seeders;

use App\Models\Absensi;
use App\Models\Dudi;
use App\Models\DudiSekolah;
use App\Models\Guru;
use App\Models\Jurnal;
use App\Models\Jurusan;
use App\Models\OrangTua;
use App\Models\Penempatan;
use App\Models\PeriodePkl;
use App\Models\Sekolah;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $sekolah = Sekolah::firstOrCreate(
            ['npsn' => '10403982'],
            ['nama_sekolah' => 'SMK Negeri 1 Batam', 'aktif' => true],
        );

        foreach (['PPLG', 'TJKT', 'DKV', 'Animasi'] as $namaJurusan) {
            Jurusan::firstOrCreate(
                ['nama_jurusan' => $namaJurusan],
                ['sekolah_id' => $sekolah->id],
            )->forceFill(['sekolah_id' => $sekolah->id])->save();
        }

        $periode = PeriodePkl::firstOrCreate(
            ['tahun_ajaran' => '2024/2025 Genap'],
            [
                'tanggal_mulai' => now()->startOfMonth()->toDateString(),
                'tanggal_selesai' => now()->addMonths(6)->toDateString(),
                'status' => 'berjalan',
                'maks_pilihan_mitra' => 3,
                'sekolah_id' => $sekolah->id,
            ],
        );
        $periode->forceFill(['sekolah_id' => $sekolah->id])->save();

        $userAdmin = User::firstOrCreate(
            ['username' => 'admin1'],
            [
                'name' => 'Drs. H. Mulyadi, M.T.',
                'email' => 'admin@smkn1batam.sch.id',
                'peran' => 'admin',
                'password' => Hash::make('password123'),
                'aktif' => true,
                'sekolah_id' => $sekolah->id,
            ],
        );
        $userAdmin->forceFill(['sekolah_id' => $sekolah->id])->save();

        $userKepalaSekolah = User::firstOrCreate(
            ['username' => 'kepsek1'],
            [
                'name' => 'Drs. H. Sudirman, M.Pd',
                'email' => 'kepala.sekolah@smkn1batam.sch.id',
                'peran' => 'kepala_sekolah',
                'password' => Hash::make('password123'),
                'aktif' => true,
                'sekolah_id' => $sekolah->id,
            ],
        );
        $userKepalaSekolah->forceFill(['sekolah_id' => $sekolah->id])->save();

        $userGuru = User::firstOrCreate(
            ['username' => 'guru1'],
            [
                'name' => 'Dra. Sri Wahyuni, M.Pd',
                'email' => 'sri.wahyuni@smkn1batam.sch.id',
                'peran' => 'guru',
                'password' => Hash::make('password123'),
                'aktif' => true,
                'sekolah_id' => $sekolah->id,
            ],
        );
        $userGuru->forceFill(['sekolah_id' => $sekolah->id])->save();

        $guru = Guru::firstOrCreate(
            ['user_id' => $userGuru->id],
            [
                'nip' => '197804152005012003',
                'nama' => 'Dra. Sri Wahyuni, M.Pd',
                'kontak' => '081234567891',
                'sekolah_id' => $sekolah->id,
            ],
        );
        $guru->forceFill(['sekolah_id' => $sekolah->id])->save();

        $userDudi = User::firstOrCreate(
            ['username' => 'dudi1'],
            [
                'name' => 'Ahmad Fauzi, S.Kom',
                'email' => 'ahmad.fauzi@solusiteknologi.co.id',
                'peran' => 'pembimbing_dudi',
                'password' => Hash::make('password123'),
                'aktif' => true,
                'sekolah_id' => null,
            ],
        );
        $userDudi->forceFill(['sekolah_id' => null])->save();
        $userDudi->forceFill(['peran' => 'pembimbing_dudi', 'aktif' => true])->save();

        $dudi = Dudi::firstOrCreate(
            ['nama_dudi' => 'PT Solusi Teknologi Nusantara'],
            [
                'user_id' => $userDudi->id,
                'alamat' => 'Nongsa Digital Park, Gedung Cyber Tower Lt. 3, Batam',
                'pimpinan' => 'Ahmad Fauzi, S.Kom',
                'kontak' => '0778-462310',
                'kuota' => 10,
                'aktif' => true,
            ],
        );
        $dudi->forceFill([
            'dibuat_oleh_sekolah_id' => $sekolah->id,
            'nama_normalisasi' => 'solusi teknologi nusantara',
        ])->save();
        if ($dudi->user_id === null) {
            $dudi->update(['user_id' => $userDudi->id]);
        }
        $dudi->users()->syncWithoutDetaching([$userDudi->id]);

        $userSiswa = User::updateOrCreate(
            ['username' => 'siswa2'],
            [
                'name' => 'Rizky Pratama',
                'email' => 'rizky.pratama@siswa.smkn1batam.sch.id',
                'peran' => 'siswa',
                'password' => Hash::make('password123'),
                'aktif' => true,
                'sekolah_id' => $sekolah->id,
            ],
        );
        $userSiswa->forceFill(['sekolah_id' => $sekolah->id])->save();

        $siswa = Siswa::updateOrCreate(
            ['user_id' => $userSiswa->id],
            [
                'nis' => '2026002',
                'nama' => 'Rizky Pratama',
                'kelas' => 'XII PPLG 1',
                'jurusan' => 'PPLG',
                'guru_id' => $guru->id,
                'sekolah_id' => $sekolah->id,
                'alamat' => 'Batam Center, Batam',
                'kontak' => '081298765432',
            ],
        );
        $userOrtu2 = User::updateOrCreate(
            ['username' => 'ortu2'],
            [
                'name' => 'Wali Rizky Pratama',
                'email' => 'wali.rizky@smkn1batam.sch.id',
                'peran' => 'orang_tua',
                'password' => Hash::make('password123'),
                'aktif' => true,
                'sekolah_id' => $sekolah->id,
            ],
        );
        $userOrtu2->forceFill(['sekolah_id' => $sekolah->id])->save();

        OrangTua::updateOrCreate(
            ['user_id' => $userOrtu2->id],
            [
                'siswa_id' => $siswa->id,
                'nama_wali' => 'Wali Rizky Pratama',
                'kontak' => '081234567891',
                'alamat' => 'Batam',
                'sekolah_id' => $sekolah->id,
            ],
        );
        $userOrtu = User::firstOrCreate(
            ['username' => 'ortu_uji01'],
            [
                'name' => 'Hendra Pratama',
                'email' => 'hendra.pratama@gmail.com',
                'peran' => 'orang_tua',
                'password' => Hash::make('password123'),
                'aktif' => true,
                'sekolah_id' => $sekolah->id,
            ],
        );
        $userOrtu->forceFill(['sekolah_id' => $sekolah->id])->save();

        OrangTua::firstOrCreate(
            ['user_id' => $userOrtu->id, 'siswa_id' => $siswa->id],
            [
                'nama_wali' => 'Hendra Pratama',
                'kontak' => '081377889900',
                'alamat' => 'Batam',
                'sekolah_id' => $sekolah->id,
            ],
        );

        $penempatan = Penempatan::firstOrCreate(
            ['siswa_id' => $siswa->id, 'periode_pkl_id' => $periode->id],
            ['dudi_id' => $dudi->id, 'sekolah_id' => $sekolah->id],
        );
        $penempatan->forceFill(['sekolah_id' => $sekolah->id])->save();

        DudiSekolah::firstOrCreate(
            ['sekolah_id' => $sekolah->id, 'dudi_id' => $dudi->id],
            [
                'status' => 'aktif',
                'tanggal' => now()->toDateString(),
                'dibuat_oleh' => $sekolah->id,
            ],
        );

        Absensi::firstOrCreate(
            ['siswa_id' => $siswa->id, 'tanggal' => now()->toDateString()],
            [
                'jam_masuk' => '07:42:00',
                'status' => 'Hadir',
                'kondisi' => 'baik',
                'catatan' => 'Hadir tepat waktu di kantor PT Solusi Teknologi Nusantara.',
                'lokasi' => 'PT Solusi Teknologi Nusantara',
                'sekolah_id' => $sekolah->id,
            ],
        );

        Jurnal::firstOrCreate(
            ['siswa_id' => $siswa->id, 'tanggal' => now()->subDay()->toDateString()],
            [
                'jam_mulai' => '08:00:00',
                'jam_selesai' => '17:00:00',
                'kegiatan' => 'Implementasi endpoint autentikasi pada sistem inventaris internal mitra.',
                'hasil' => 'Endpoint autentikasi berhasil dibuat.',
                'kendala' => null,
                'status' => 'Disetujui',
                'catatan_pembimbing' => 'Pekerjaan telah diperiksa.',
                'is_draft' => false,
                'terlambat' => false,
                'sekolah_id' => $sekolah->id,
            ],
        );
    }
}
