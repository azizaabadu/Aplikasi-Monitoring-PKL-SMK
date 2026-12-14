<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PenilaianFinalCalculator
{
    /**
     * Menghitung nilai akhir berbobot untuk satu penempatan sesuai PRD Bagian 6.5:
     * nilai_akhir = sum(nilai_i * (bobot_i / 100)), dibulatkan 2 angka desimal.
     *
     * Kepala Sekolah selalu dapat melihat hasil perhitungan ini tanpa menunggu
     * periode_pkl.nilai_dirilis = 1 (PRD N5).
     */
    public function calculateForPenempatan(object|array $penempatan): array
    {
        $p = is_array($penempatan) ? (object) $penempatan : $penempatan;
        $penempatanId = $p->id;
        $periodeId    = $p->periode_pkl_id;
        $siswaId      = $p->siswa_id;

        $siswa = DB::table('siswas')->where('id', $siswaId)->first();
        $namaJurusan = $siswa->jurusan ?? null;
        $jurusanId = ($namaJurusan && Schema::hasTable('jurusan'))
            ? DB::table('jurusan')->where('nama_jurusan', $namaJurusan)->value('id')
            : null;

        $periode = DB::table('periode_pkl')->where('id', $periodeId)->first();
        $hasilNilai = Schema::hasTable('hasil_nilai')
            ? DB::table('hasil_nilai')->where('penempatan_id', $penempatanId)->first()
            : null;

        // 1. Cek skema komponen dinamis (`komponen_nilai` + `nilai`)
        if (Schema::hasTable('komponen_nilai') && Schema::hasTable('nilai')) {
            $komponenList = DB::table('komponen_nilai')
                ->where('periode_id', $periodeId)
                ->where(function ($q) use ($jurusanId) {
                    if ($jurusanId) {
                        $q->where('jurusan_id', $jurusanId)->orWhereNull('jurusan_id');
                    } else {
                        $q->whereNull('jurusan_id');
                    }
                })
                ->orderBy('id')
                ->get();

            if ($komponenList->isNotEmpty()) {
                $nilaiMap = DB::table('nilai')
                    ->where('penempatan_id', $penempatanId)
                    ->get()
                    ->keyBy('komponen_id');

                $rincian = [];
                $totalBerbobot = 0.0;
                $terisi = 0;

                foreach ($komponenList as $komp) {
                    $bobot = (float) $komp->bobot;
                    $nRow  = $nilaiMap->get($komp->id);
                    $val   = ($nRow !== null && $nRow->nilai !== null) ? (float) $nRow->nilai : null;

                    if ($val !== null) {
                        $terisi++;
                        $totalBerbobot += ($val * ($bobot / 100));
                    }

                    $rincian[] = [
                        'komponen_id' => $komp->id,
                        'nama'        => $komp->nama_komponen,
                        'penilai'     => $komp->penilai,
                        'bobot'       => $bobot,
                        'nilai'       => $val,
                        'sumbangan'   => $val !== null ? round($val * ($bobot / 100), 2) : null,
                        'catatan'     => $nRow->catatan ?? null,
                    ];
                }

                $totalKomp = $komponenList->count();
                $nilaiAkhir = $terisi > 0 ? round($totalBerbobot, 2) : ($hasilNilai->nilai_akhir ?? null);

                return [
                    'penempatan_id'   => $penempatanId,
                    'komponen'        => $rincian,
                    'jumlah_komponen' => $totalKomp,
                    'komponen_terisi' => $terisi,
                    'lengkap'         => $totalKomp > 0 && $terisi === $totalKomp,
                    'nilai_akhir'     => $nilaiAkhir !== null ? round((float) $nilaiAkhir, 2) : null,
                    'terkunci'        => (bool) ($hasilNilai->terkunci ?? ! empty($p->nilai_terkunci_at ?? null)),
                    'dirilis'         => (bool) ($periode->nilai_dirilis ?? false),
                ];
            }
        }

        // 2. Fallback ke tabel `penilaians` + `bobot_nilai_periode`
        return $this->calculateFromLegacyBobot($p, $namaJurusan, $periode, $hasilNilai);
    }

    /**
     * Menghitung rekap nilai secara batch untuk koleksi penempatan (tanpa N+1 query).
     */
    public function calculateBatch(Collection $penempatanList, int $periodeId): Collection
    {
        if ($penempatanList->isEmpty()) {
            return collect();
        }

        $periode = DB::table('periode_pkl')->where('id', $periodeId)->first();
        $jurusanMap = Schema::hasTable('jurusan')
            ? DB::table('jurusan')->pluck('id', 'nama_jurusan')
            : collect();

        $allKomponen = (Schema::hasTable('komponen_nilai') && Schema::hasTable('nilai'))
            ? DB::table('komponen_nilai')->where('periode_id', $periodeId)->orderBy('id')->get()
            : collect();

        if ($allKomponen->isNotEmpty()) {
            $penempatanIds = $penempatanList->pluck('id')->all();

            $allNilai = DB::table('nilai')
                ->whereIn('penempatan_id', $penempatanIds)
                ->get()
                ->groupBy('penempatan_id');

            $allHasil = Schema::hasTable('hasil_nilai')
                ? DB::table('hasil_nilai')->whereIn('penempatan_id', $penempatanIds)->get()->keyBy('penempatan_id')
                : collect();

            return $penempatanList->map(function ($p) use ($allKomponen, $allNilai, $allHasil, $jurusanMap, $periode) {
                $jurusanId = isset($p->jurusan) ? ($jurusanMap[$p->jurusan] ?? null) : null;

                $komponenJurusan = $allKomponen->filter(function ($k) use ($jurusanId) {
                    return $k->jurusan_id === null || ($jurusanId !== null && (int) $k->jurusan_id === (int) $jurusanId);
                })->values();

                $nilaiSiswa = ($allNilai->get($p->id) ?? collect())->keyBy('komponen_id');
                $hasilRow   = $allHasil->get($p->id);

                $rincian = [];
                $totalBerbobot = 0.0;
                $terisi = 0;

                foreach ($komponenJurusan as $komp) {
                    $bobot = (float) $komp->bobot;
                    $nRow  = $nilaiSiswa->get($komp->id);
                    $val   = ($nRow !== null && $nRow->nilai !== null) ? (float) $nRow->nilai : null;

                    if ($val !== null) {
                        $terisi++;
                        $totalBerbobot += ($val * ($bobot / 100));
                    }

                    $rincian[$komp->id] = [
                        'komponen_id' => $komp->id,
                        'nama'        => $komp->nama_komponen,
                        'penilai'     => $komp->penilai,
                        'bobot'       => $bobot,
                        'nilai'       => $val,
                        'sumbangan'   => $val !== null ? round($val * ($bobot / 100), 2) : null,
                        'catatan'     => $nRow->catatan ?? null,
                    ];
                }

                $totalKomp  = $komponenJurusan->count();
                $nilaiAkhir = $terisi > 0 ? round($totalBerbobot, 2) : ($hasilRow->nilai_akhir ?? null);

                return [
                    'penempatan'      => $p,
                    'rincian'         => $rincian,
                    'jumlah_komponen' => $totalKomp,
                    'komponen_terisi' => $terisi,
                    'lengkap'         => $totalKomp > 0 && $terisi === $totalKomp,
                    'nilai_akhir'     => $nilaiAkhir !== null ? round((float) $nilaiAkhir, 2) : null,
                    'terkunci'        => (bool) ($hasilRow->terkunci ?? ! empty($p->nilai_terkunci_at ?? null)),
                    'dirilis'         => (bool) ($periode->nilai_dirilis ?? false),
                ];
            });
        }

        // Fallback batch: `bobot_nilai_periode` + `penilaians`
        $siswaIds = $penempatanList->pluck('siswa_id')->all();
        $bobotMap = Schema::hasTable('bobot_nilai_periode')
            ? DB::table('bobot_nilai_periode')->where('periode_pkl_id', $periodeId)->get()->keyBy('jurusan')
            : collect();

        $penilaianMap = Schema::hasTable('penilaians')
            ? DB::table('penilaians')->where('periode_pkl_id', $periodeId)->whereIn('siswa_id', $siswaIds)->get()->groupBy('siswa_id')
            : collect();

        $hasilMap = Schema::hasTable('hasil_nilai')
            ? DB::table('hasil_nilai')->whereIn('penempatan_id', $penempatanList->pluck('id')->all())->get()->keyBy('penempatan_id')
            : collect();

        return $penempatanList->map(function ($p) use ($bobotMap, $penilaianMap, $hasilMap, $periode) {
            $bobotRow = $bobotMap->get($p->jurusan) ?? $bobotMap->first();
            $hasilRow = $hasilMap->get($p->id);
            $calc     = $this->computeLegacyFromRows($p, $bobotRow, $penilaianMap->get($p->siswa_id) ?? collect(), $periode, $hasilRow);

            $rincianAssoc = [];
            foreach ($calc['komponen'] as $item) {
                $rincianAssoc[$item['komponen_id']] = $item;
            }

            return [
                'penempatan'      => $p,
                'rincian'         => $rincianAssoc,
                'jumlah_komponen' => $calc['jumlah_komponen'],
                'komponen_terisi' => $calc['komponen_terisi'],
                'lengkap'         => $calc['lengkap'],
                'nilai_akhir'     => $calc['nilai_akhir'],
                'terkunci'        => $calc['terkunci'],
                'dirilis'         => $calc['dirilis'],
            ];
        });
    }

    /**
     * Mengambil daftar header komponen untuk tabel rekap & ekspor Excel.
     */
    public function getKomponenHeaders(int $periodeId, ?int $jurusanId = null, ?string $namaJurusan = null): Collection
    {
        if (Schema::hasTable('komponen_nilai')) {
            $query = DB::table('komponen_nilai')
                ->where('periode_id', $periodeId)
                ->orderBy('id');

            if ($jurusanId) {
                $query->where(function ($q) use ($jurusanId) {
                    $q->where('jurusan_id', $jurusanId)->orWhereNull('jurusan_id');
                });
            }

            $headers = $query->get()->map(function ($k) {
                return (object) [
                    'id'      => $k->id,
                    'nama'    => $k->nama_komponen,
                    'bobot'   => (float) $k->bobot,
                    'penilai' => $k->penilai,
                ];
            });

            if ($headers->isNotEmpty()) {
                return $headers;
            }
        }

        $bobotRow = null;
        if (Schema::hasTable('bobot_nilai_periode')) {
            if ($namaJurusan) {
                $bobotRow = DB::table('bobot_nilai_periode')
                    ->where('periode_pkl_id', $periodeId)
                    ->where('jurusan', $namaJurusan)
                    ->first();
            }
            $bobotRow = $bobotRow ?? DB::table('bobot_nilai_periode')->where('periode_pkl_id', $periodeId)->first();
        }

        $bTeknis  = (float) ($bobotRow->bobot_dudi_teknis ?? 50);
        $bSikap   = (float) ($bobotRow->bobot_dudi_sikap ?? 30);
        $bLaporan = (float) ($bobotRow->bobot_guru_laporan ?? 20);

        return collect([
            (object) ['id' => 'dudi_teknis', 'nama' => 'Teknis (DUDI)', 'bobot' => $bTeknis, 'penilai' => 'Industri'],
            (object) ['id' => 'dudi_sikap', 'nama' => 'Non-Teknis / Sikap (DUDI)', 'bobot' => $bSikap, 'penilai' => 'Industri'],
            (object) ['id' => 'guru_laporan', 'nama' => 'Laporan & Bimbingan (Guru)', 'bobot' => $bLaporan, 'penilai' => 'Sekolah'],
        ]);
    }

    private function calculateFromLegacyBobot(object $p, ?string $namaJurusan, ?object $periode, ?object $hasilNilai): array
    {
        $bobotRow = null;
        if (Schema::hasTable('bobot_nilai_periode')) {
            $bobotRow = $namaJurusan
                ? DB::table('bobot_nilai_periode')->where('periode_pkl_id', $p->periode_pkl_id)->where('jurusan', $namaJurusan)->first()
                : null;
            $bobotRow = $bobotRow ?? DB::table('bobot_nilai_periode')->where('periode_pkl_id', $p->periode_pkl_id)->first();
        }

        $rows = Schema::hasTable('penilaians')
            ? DB::table('penilaians')->where('periode_pkl_id', $p->periode_pkl_id)->where('siswa_id', $p->siswa_id)->get()
            : collect();

        return $this->computeLegacyFromRows($p, $bobotRow, $rows, $periode, $hasilNilai);
    }

    private function computeLegacyFromRows(object $p, ?object $bobotRow, Collection $rows, ?object $periode, ?object $hasilNilai): array
    {
        $bTeknis  = (float) ($bobotRow->bobot_dudi_teknis ?? 50);
        $bSikap   = (float) ($bobotRow->bobot_dudi_sikap ?? 30);
        $bLaporan = (float) ($bobotRow->bobot_guru_laporan ?? 20);

        // Mendukung penilai = 'Industri' maupun 'pembimbing_dudi' / 'dudi'
        $dudiRow = $rows->first(function ($r) {
            $label = strtolower((string) ($r->penilai ?? ''));
            return str_contains($label, 'dudi') || str_contains($label, 'industri');
        });

        // Mendukung penilai = 'Sekolah' maupun 'guru'
        $guruRow = $rows->first(function ($r) {
            $label = strtolower((string) ($r->penilai ?? ''));
            return str_contains($label, 'guru') || str_contains($label, 'sekolah');
        });

        $nTeknis = $dudiRow && $dudiRow->nilai_teknis !== null ? (float) $dudiRow->nilai_teknis : null;
        $nSikap  = $dudiRow && $dudiRow->nilai_non_teknis !== null ? (float) $dudiRow->nilai_non_teknis : null;

        $nLaporan = null;
        if ($guruRow) {
            if ($guruRow->nilai_teknis !== null && $guruRow->nilai_non_teknis !== null) {
                $nLaporan = round(((float) $guruRow->nilai_teknis + (float) $guruRow->nilai_non_teknis) / 2, 2);
            } elseif ($guruRow->nilai_teknis !== null) {
                $nLaporan = (float) $guruRow->nilai_teknis;
            } elseif ($guruRow->nilai_non_teknis !== null) {
                $nLaporan = (float) $guruRow->nilai_non_teknis;
            }
        }

        $items = [
            [
                'komponen_id' => 'dudi_teknis',
                'nama'        => 'Teknis (DUDI)',
                'penilai'     => 'Industri',
                'bobot'       => $bTeknis,
                'nilai'       => $nTeknis,
                'sumbangan'   => $nTeknis !== null ? round($nTeknis * ($bTeknis / 100), 2) : null,
                'catatan'     => $dudiRow->catatan ?? null,
            ],
            [
                'komponen_id' => 'dudi_sikap',
                'nama'        => 'Non-Teknis / Sikap (DUDI)',
                'penilai'     => 'Industri',
                'bobot'       => $bSikap,
                'nilai'       => $nSikap,
                'sumbangan'   => $nSikap !== null ? round($nSikap * ($bSikap / 100), 2) : null,
                'catatan'     => $dudiRow->catatan ?? null,
            ],
            [
                'komponen_id' => 'guru_laporan',
                'nama'        => 'Laporan & Bimbingan (Guru)',
                'penilai'     => 'Sekolah',
                'bobot'       => $bLaporan,
                'nilai'       => $nLaporan,
                'sumbangan'   => $nLaporan !== null ? round($nLaporan * ($bLaporan / 100), 2) : null,
                'catatan'     => $guruRow->catatan ?? null,
            ],
        ];

        $terisi = collect($items)->filter(fn ($i) => $i['nilai'] !== null)->count();
        $totalSumbangan = collect($items)->sum(fn ($i) => $i['sumbangan'] ?? 0);
        $nilaiAkhir = $terisi > 0 ? round($totalSumbangan, 2) : ($hasilNilai->nilai_akhir ?? null);

        return [
            'penempatan_id'   => $p->id,
            'komponen'        => $items,
            'jumlah_komponen' => 3,
            'komponen_terisi' => $terisi,
            'lengkap'         => $terisi === 3,
            'nilai_akhir'     => $nilaiAkhir !== null ? round((float) $nilaiAkhir, 2) : null,
            'terkunci'        => (bool) ($hasilNilai->terkunci ?? ! empty($p->nilai_terkunci_at ?? null)),
            'dirilis'         => (bool) ($periode->nilai_dirilis ?? false),
        ];
    }
}
