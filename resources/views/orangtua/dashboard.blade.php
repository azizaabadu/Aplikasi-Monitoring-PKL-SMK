@extends('layouts.orangtua')

@section('title', 'Ringkasan Magang Anak - Portal Orang Tua')

@section('content')
<div class="mx-auto w-full max-w-7xl space-y-4 text-xs">
    @include('shared.partials.attendance-alerts')

    @forelse ($anakAnak as $anak)
        @php
            $siswa = $anak['student'];
            $dudi = $anak['dudi'];
            $guru = $anak['teacher'];
            $mentor = $anak['mentor'];
            $todayCheckin = $anak['today_checkin'];
            $penempatan = $anak['penempatan_aktif'];
            $lastCheckin = $anak['last_checkin'];
            $namaHariMagang = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];
        @endphp

        <!-- Header / Pemanis (Diberi aksen background tipis & border bawah agar tidak terlalu polos) -->
        <div class="relative overflow-hidden rounded-2xl border border-slate-200/80 bg-gradient-to-r from-slate-50 via-white to-sky-50/40 p-4 sm:p-5 shadow-sm">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-start gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-sky-100 text-sky-700 shadow-sm" aria-hidden="true">
                        <i class="fa-solid fa-graduation-cap text-sm"></i>
                    </span>
                    <div>
                        <h1 class="text-base font-extrabold text-slate-900 sm:text-lg">
                            Halo, {{ $namaOrangTua }}! 👋 <span class="font-normal text-slate-600">Memantau aktivitas magang <span class="font-semibold text-slate-900">{{ $siswa->nama }}</span></span>
                        </h1>
                        <div class="mt-2 flex flex-wrap items-center gap-2 text-[11px] text-slate-600">
                            <span class="inline-flex items-center gap-1.5 rounded-md bg-white px-2 py-1 font-medium border border-slate-200 shadow-2xs text-slate-700">
                                <i class="fa-solid fa-school text-sky-600" aria-hidden="true"></i> {{ $siswa->kelas }} {{ $siswa->jurusan }}
                            </span>
                            <span class="inline-flex items-center gap-1.5 rounded-md bg-white px-2 py-1 font-medium border border-slate-200 shadow-2xs text-slate-700">
                                <i class="fa-solid fa-building text-sky-600" aria-hidden="true"></i> {{ $dudi?->nama_dudi ?? 'Belum ada mitra' }}
                            </span>
                            @if ($penempatan?->periodePkl)
                                <span class="inline-flex items-center gap-1.5 rounded-md bg-white px-2 py-1 font-medium border border-slate-200 shadow-2xs text-slate-600">
                                    <i class="fa-regular fa-clock text-sky-600" aria-hidden="true"></i> Masa magang: {{ $penempatan->periodePkl->tanggal_mulai->translatedFormat('d M Y') }} – {{ $penempatan->periodePkl->tanggal_selesai->translatedFormat('d M Y') }}
                                </span>
                                <span class="inline-flex items-center gap-1.5 rounded-md bg-white px-2 py-1 font-medium border border-slate-200 shadow-2xs text-slate-600">
                                    <i class="fa-regular fa-calendar text-sky-600" aria-hidden="true"></i> Hari kerja: {{ collect($anak['hari_kerja'])->map(fn ($hari) => $namaHariMagang[$hari] ?? null)->filter()->join(', ') ?: 'Belum ditetapkan' }}
                                </span>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="flex items-center gap-2 pt-2 sm:pt-0">
                    <a href="{{ route('orangtua.anak', $siswa) }}" class="inline-flex items-center gap-1.5 rounded-xl border border-sky-200 bg-sky-50 px-3 py-2 text-xs font-bold text-sky-800 shadow-sm transition hover:bg-sky-100">
                        <i class="fa-solid fa-id-card text-sky-600" aria-hidden="true"></i> Profil Anak
                    </a>
                    <a href="{{ route('orangtua.kehadiran') }}" class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-bold text-slate-700 shadow-sm transition hover:bg-slate-50">
                        <i class="fa-regular fa-calendar-check text-sky-600" aria-hidden="true"></i> Presensi
                    </a>
                    <a href="{{ route('orangtua.logbook') }}" class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-bold text-slate-700 shadow-sm transition hover:bg-slate-50">
                        <i class="fa-solid fa-book-open text-sky-600" aria-hidden="true"></i> Logbook
                    </a>
                </div>
            </div>
        </div>

        <section aria-labelledby="status-hari-ini" class="rounded-2xl border p-5 sm:p-6 {{ $todayCheckin ? 'border-emerald-200 bg-emerald-50' : 'border-amber-200 bg-amber-50' }}">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wide text-slate-700">{{ now()->translatedFormat('l, d F Y') }}</p>
                    <h2 id="status-hari-ini" class="mt-1 text-base font-extrabold text-slate-950">
                        @if ($todayCheckin)
                            Presensi hari ini: {{ $todayCheckin->status }}
                        @else
                            Belum ada presensi hari ini
                        @endif
                    </h2>
                    <p class="mt-1 text-xs text-slate-700">
                        @if ($todayCheckin)
                            Dicatat pukul {{ $todayCheckin->jam_masuk ? substr($todayCheckin->jam_masuk, 0, 5).' WIB' : '—' }} · Kondisi: @include('shared.partials.attendance-condition', ['attendance' => $todayCheckin])
                        @else
                            Belum ada catatan presensi hari ini pada periode terpilih.
                        @endif
                    </p>
                </div>
            </div>
        </section>

        <section aria-label="Ringkasan capaian" class="grid gap-3 min-[360px]:grid-cols-2 xl:grid-cols-4">
            <a href="{{ route('orangtua.kehadiran') }}" aria-label="Lihat detail presensi {{ $siswa->nama }}" class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-sky-300 hover:shadow-md focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-700">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-sm font-semibold text-slate-700">Kehadiran pada periode ini</p>
                        <p class="mt-2 text-2xl font-extrabold text-slate-950">{{ $anak['attendance_rate'] }}%</p>
                        <p class="mt-1 text-sm leading-relaxed text-slate-700">{{ $anak['present_count'] }} hari hadir · {{ $anak['permit_count'] }} izin atau sakit</p>
                    </div>
                    <i class="fa-solid fa-arrow-up-right-from-square mt-1 text-sm text-sky-700 opacity-70 transition group-hover:opacity-100" aria-hidden="true"></i>
                </div>
            </a>
            <a href="{{ route('orangtua.logbook') }}" aria-label="Lihat detail logbook {{ $siswa->nama }}" class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-sky-300 hover:shadow-md focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-700">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-sm font-semibold text-slate-700">Logbook disetujui</p>
                        <p class="mt-2 text-2xl font-extrabold text-slate-950">{{ $anak['approved_journal_count'] }} <span class="text-sm font-semibold text-slate-700">dari {{ $anak['journal_count'] }} catatan</span></p>
                        <p class="mt-1 text-sm leading-relaxed text-slate-700">{{ $anak['approved_journal_rate'] }}% disahkan · {{ $anak['pending_journal_count'] }} menunggu pemeriksaan</p>
                    </div>
                    <i class="fa-solid fa-arrow-up-right-from-square mt-1 text-sm text-sky-700 opacity-70 transition group-hover:opacity-100" aria-hidden="true"></i>
                </div>
            </a>
            <a href="{{ route('orangtua.kehadiran') }}" aria-label="Lihat riwayat presensi {{ $siswa->nama }}" class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-sky-300 hover:shadow-md focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-700">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-sm font-semibold text-slate-700">Check-in terakhir</p>
                        @if ($lastCheckin)
                            <p class="mt-2 text-lg font-extrabold text-slate-950">{{ $lastCheckin->tanggal->translatedFormat('d M Y') }}</p>
                            <p class="mt-1 text-sm leading-relaxed text-slate-700">{{ $lastCheckin->status }}{{ $lastCheckin->jam_masuk ? ' · '.substr($lastCheckin->jam_masuk, 0, 5) : '' }}</p>
                        @else
                            <p class="mt-2 text-sm text-slate-700">Belum ada presensi pada periode ini.</p>
                        @endif
                    </div>
                    <i class="fa-solid fa-arrow-up-right-from-square mt-1 text-sm text-sky-700 opacity-70 transition group-hover:opacity-100" aria-hidden="true"></i>
                </div>
            </a>
            <a href="{{ route('orangtua.penilaian') }}" aria-label="Lihat detail penilaian {{ $siswa->nama }}" class="group rounded-2xl border border-sky-200 bg-sky-50 p-5 transition hover:-translate-y-0.5 hover:border-sky-400 hover:shadow-md focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-700">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-sm font-semibold text-sky-950">Nilai PKL</p>
                        @if ($anak['nilai_dirilis'] && $anak['nilai_akhir'] !== null)
                            <p class="mt-2 text-2xl font-black text-sky-950">{{ number_format($anak['nilai_akhir'], 2, ',', '.') }} <span class="text-xs font-semibold text-sky-700">/ 100</span></p>
                            <p class="mt-1 text-xs text-sky-800">Nilai akhir periode PKL</p>
                        @elseif ($anak['nilai_dirilis'])
                            <p class="mt-2 text-sm text-sky-950">Nilai akhir belum lengkap.</p>
                        @else
                            <p class="mt-2 text-sm text-sky-950">Nilai ditampilkan setelah admin sekolah merilis hasil periode PKL.</p>
                        @endif
                        <span class="mt-3 inline-flex items-center gap-2 text-sm font-extrabold text-sky-950 underline decoration-sky-300 underline-offset-4">
                            Lihat rincian penilaian <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                        </span>
                    </div>
                    <i class="fa-solid fa-arrow-up-right-from-square mt-1 text-sm text-sky-700 opacity-70 transition group-hover:opacity-100" aria-hidden="true"></i>
                </div>
            </a>
        </section>

        <section aria-labelledby="butuh-bantuan" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <h2 id="butuh-bantuan" class="text-base font-extrabold text-slate-950">Informasi dan bantuan</h2>
            <p class="mt-1 text-sm leading-relaxed text-slate-700">Hubungi pembimbing bila Bapak/Ibu ingin menanyakan perkembangan magang.</p>
            <div class="mt-4 grid gap-3 sm:grid-cols-2">
                <div class="rounded-xl bg-slate-50 p-4">
                    <p class="text-sm font-semibold text-slate-700">Guru pembimbing</p>
                    <p class="mt-1 text-sm font-bold text-slate-950">{{ $guru?->name ?? 'Belum ditetapkan' }}</p>
                    <div class="mt-3 flex flex-wrap gap-2">
                        @if ($anak['teacher_contact_actions']['telephone'])
                            <a href="{{ $anak['teacher_contact_actions']['telephone'] }}" class="inline-flex min-h-11 items-center gap-2 rounded-lg border border-slate-300 bg-white px-3 text-sm font-bold text-slate-800 hover:bg-slate-100">
                                <i class="fa-solid fa-phone text-sky-700" aria-hidden="true"></i> Telepon
                            </a>
                        @endif
                        @if ($anak['teacher_contact_actions']['whatsapp'])
                            <a href="{{ $anak['teacher_contact_actions']['whatsapp'] }}" target="_blank" rel="noopener noreferrer" class="inline-flex min-h-11 items-center gap-2 rounded-lg border border-slate-300 bg-white px-3 text-sm font-bold text-slate-800 hover:bg-slate-100">
                                <i class="fa-brands fa-whatsapp text-emerald-700" aria-hidden="true"></i> WhatsApp
                            </a>
                        @endif
                        @if ($anak['teacher_can_receive_messages'])
                            <a href="{{ route('orangtua.pesan.create', ['siswa' => $siswa, 'recipientRole' => 'guru']) }}" class="inline-flex min-h-11 items-center gap-2 rounded-lg border border-slate-300 bg-white px-3 text-sm font-bold text-slate-800 hover:bg-slate-100">
                                <i class="fa-regular fa-comment-dots text-sky-700" aria-hidden="true"></i> Kirim pesan
                            </a>
                        @endif
                    </div>
                </div>
                <div class="rounded-xl bg-slate-50 p-4">
                    <p class="text-sm font-semibold text-slate-700">Pembimbing tempat magang</p>
                    <p class="mt-1 text-sm font-bold text-slate-950">{{ $mentor?->name ?? $dudi?->pimpinan ?? 'Belum ditetapkan' }}</p>
                    <p class="text-sm text-slate-700">{{ $dudi?->nama_dudi ?? 'Mitra belum ditetapkan' }}</p>
                    <div class="mt-3 flex flex-wrap gap-2">
                        @if ($anak['dudi_contact_actions']['telephone'])
                            <a href="{{ $anak['dudi_contact_actions']['telephone'] }}" class="inline-flex min-h-11 items-center gap-2 rounded-lg border border-slate-300 bg-white px-3 text-sm font-bold text-slate-800 hover:bg-slate-100">
                                <i class="fa-solid fa-phone text-sky-700" aria-hidden="true"></i> Telepon
                            </a>
                        @endif
                        @if ($anak['dudi_contact_actions']['whatsapp'])
                            <a href="{{ $anak['dudi_contact_actions']['whatsapp'] }}" target="_blank" rel="noopener noreferrer" class="inline-flex min-h-11 items-center gap-2 rounded-lg border border-slate-300 bg-white px-3 text-sm font-bold text-slate-800 hover:bg-slate-100">
                                <i class="fa-brands fa-whatsapp text-emerald-700" aria-hidden="true"></i> WhatsApp
                            </a>
                        @endif
                        @if ($anak['dudi_can_receive_messages'])
                            <a href="{{ route('orangtua.pesan.create', ['siswa' => $siswa, 'recipientRole' => 'dudi']) }}" class="inline-flex min-h-11 items-center gap-2 rounded-lg border border-slate-300 bg-white px-3 text-sm font-bold text-slate-800 hover:bg-slate-100">
                                <i class="fa-regular fa-comment-dots text-sky-700" aria-hidden="true"></i> Kirim pesan
                            </a>
                        @endif
                    </div>
                </div>
            </div>
            <a href="{{ route('orangtua.mitra') }}" class="mt-3 inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-xl border-2 border-slate-300 px-4 py-3 text-sm font-bold text-slate-900 transition hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-700">
                Lihat informasi mitra dan pembimbing <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
            </a>
        </section>

        <section aria-labelledby="umpan-balik-anak" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 id="umpan-balik-anak" class="text-base font-extrabold text-slate-950">Umpan balik DUDI</h2>
                    <p class="mt-1 text-xs text-slate-600">Hanya apresiasi dan catatan yang sudah ditindaklanjuti yang ditampilkan.</p>
                </div>
            </div>
            <div class="mt-4 space-y-3">
                @forelse ($anak['feedback'] as $feedback)
                    <article class="rounded-xl border border-slate-200 p-4">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <h3 class="text-xs font-bold text-slate-950">{{ $feedback->judul }}</h3>
                            <span class="rounded-full bg-sky-50 px-2.5 py-1 text-[10px] font-bold text-sky-800">{{ $feedback->kategori }}</span>
                        </div>
                        <p class="mt-2 text-xs leading-relaxed text-slate-700">{{ $feedback->deskripsi }}</p>
                        <p class="mt-2 text-[11px] text-slate-500">
                            {{ $feedback->dudi?->nama_dudi ?? 'DUDI' }} · {{ $feedback->created_at?->translatedFormat('d M Y') }}
                        </p>
                    </article>
                @empty
                    <p class="rounded-xl bg-slate-50 p-4 text-xs text-slate-700">Belum ada umpan balik yang dapat ditampilkan.</p>
                @endforelse
            </div>
        </section>
    @empty
        <section class="mx-auto max-w-2xl rounded-2xl border border-amber-200 bg-amber-50 p-6 text-center sm:p-8">
            <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-white text-amber-700" aria-hidden="true">
                <i class="fa-solid fa-user-group text-lg"></i>
            </span>
            <h1 class="mt-4 text-base font-extrabold text-slate-950">Data anak belum terhubung</h1>
            <p class="mt-2 text-xs leading-relaxed text-slate-700">Silakan hubungi Tata Usaha atau administrator PKL sekolah agar akun Bapak/Ibu dihubungkan dengan data siswa.</p>
        </section>
    @endforelse
</div>
@endsection
