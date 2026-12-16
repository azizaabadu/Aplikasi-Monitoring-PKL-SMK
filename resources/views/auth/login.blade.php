<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk - PKL.ID Platform Vokasi Nasional</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        html { scroll-padding-block: 1rem; }
        input, select { scroll-margin-block: 1rem; }

        @keyframes breath-left {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-5px); }
        }

        @keyframes breath-right {
            0%, 100% { transform: translateY(-3px); }
            50% { transform: translateY(3px); }
        }

        @keyframes typing-hand-a {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-2.5px); }
        }

        @keyframes typing-hand-b {
            0%, 100% { transform: translateY(-2.5px); }
            50% { transform: translateY(0px); }
        }

        @keyframes screen-glow {
            0%, 100% { opacity: 0.75; }
            50% { opacity: 1; }
        }

        @keyframes ambient-float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-6px) rotate(2.5deg); }
        }

        .char-3d-left {
            animation: breath-left 4s ease-in-out infinite;
            transform-box: fill-box;
            transform-origin: center bottom;
        }

        .char-3d-right {
            animation: breath-right 4.3s ease-in-out infinite;
            transform-box: fill-box;
            transform-origin: center bottom;
        }

        .hand-a {
            animation: typing-hand-a 0.55s ease-in-out infinite;
            transform-box: fill-box;
            transform-origin: center;
        }

        .hand-b {
            animation: typing-hand-b 0.55s ease-in-out infinite;
            transform-box: fill-box;
            transform-origin: center;
        }

        .screen-glow {
            animation: screen-glow 2.4s ease-in-out infinite;
        }

        .ambient-float {
            animation: ambient-float 4.8s ease-in-out infinite;
            transform-box: fill-box;
            transform-origin: center;
        }

        @media (prefers-reduced-motion: reduce) {
            .char-3d-left,
            .char-3d-right,
            .hand-a,
            .hand-b,
            .screen-glow,
            .ambient-float {
                animation: none;
            }
        }

        @media (max-width: 639px) {
            .char-3d-left,
            .char-3d-right { animation-duration: 6s; }
            .hand-a,
            .hand-b { animation-duration: 0.9s; }
            .ambient-float { animation: none; }
            .screen-glow { animation-duration: 3.5s; }
        }
    </style>
</head>
<body class="flex min-h-[100svh] items-start justify-center overflow-y-auto bg-slate-100 p-3 text-slate-900 antialiased sm:min-h-screen sm:p-6 lg:items-center">
    <div class="grid w-full max-w-5xl grid-cols-1 overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-2xl sm:rounded-[2rem] lg:min-h-[620px] lg:grid-cols-2">

        <!-- PANEL KANAN: Form Masuk -->
        <section class="order-2 flex flex-col justify-between bg-white p-4 sm:p-10 lg:order-2 lg:px-12 lg:py-11">
            <div class="my-0 mx-auto w-full max-w-md space-y-4 sm:my-auto sm:space-y-5">
                <!-- Judul Sambutan -->
                <div class="space-y-1.5 pt-1">
                    <h1 class="text-xl font-extrabold tracking-tight text-slate-900 sm:text-2xl">Selamat Datang Kembali!</h1>
                    <p class="text-xs text-slate-500 leading-relaxed">
                        Masuk ke portal PKL SMK untuk mengakses presensi, logbook, dan lembar penilaian berkala.
                    </p>
                </div>

                <!-- Alert Status / Error -->
                @if (session('error'))
                    <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-medium text-rose-800 flex items-center gap-2.5">
                        <i class="fa-solid fa-circle-exclamation text-rose-600 shrink-0" aria-hidden="true"></i>
                        <span>{{ session('error') }}</span>
                    </div>
                @endif
                @if ($errors->any())
                    <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-medium text-rose-800 flex items-center gap-2.5">
                        <i class="fa-solid fa-circle-exclamation text-rose-600 shrink-0" aria-hidden="true"></i>
                        <span>Role, username, atau password salah</span>
                    </div>
                @endif
                @if (session('status'))
                    <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-medium text-emerald-800 flex items-center gap-2.5">
                        <i class="fa-solid fa-circle-check text-emerald-600 shrink-0" aria-hidden="true"></i>
                        <span>{{ session('status') }}</span>
                    </div>
                @endif

                <!-- Form Login -->
                <form action="{{ route('login.store') }}" method="POST" class="space-y-3 sm:space-y-4">
                    @csrf

                    <!-- Pilih Peran -->
                    <div>
                        <label for="peran" class="block text-xs font-bold text-slate-700 mb-1.5">Masuk Sebagai / Peran Akun</label>
                        <div class="relative">
                            <i class="fa-regular fa-id-badge text-slate-400 text-sm absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true"></i>
                            <select id="peran" name="peran" required class="min-h-12 w-full appearance-none rounded-xl border border-slate-200 bg-white py-3 pl-10 pr-9 text-sm font-semibold text-slate-800 transition focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-500/15 sm:min-h-0 sm:py-2.5 sm:text-xs">
                                @foreach ($roles as $role => $label)
                                    <option value="{{ $role }}" @selected(old('peran', 'siswa') === $role)>{{ $label }}</option>
                                @endforeach
                            </select>
                            <i class="fa-solid fa-chevron-down text-slate-400 text-[10px] absolute right-3.5 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true"></i>
                        </div>
                    </div>

                    <!-- Username / NISN / NIP -->
                    <div>
                        <label for="username" class="block text-xs font-bold text-slate-700 mb-1.5">NISN / NIP / Username</label>
                        <div class="relative">
                            <i class="fa-regular fa-circle-user text-slate-400 text-sm absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true"></i>
                            <input id="username" name="username" type="text" value="{{ old('username') }}" maxlength="255" autocomplete="username" placeholder="Contoh: 0058291823" required class="min-h-12 w-full rounded-xl border border-slate-200 bg-white py-3 pl-10 pr-3.5 text-base font-semibold text-slate-800 placeholder:text-slate-400 transition focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-500/15 sm:min-h-0 sm:py-2.5 sm:text-xs">
                        </div>
                    </div>

                    <!-- Kata Sandi -->
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label for="password" class="block text-xs font-bold text-slate-700">Kata Sandi</label>
                            <a href="#kendala-kredensial" class="text-[11px] font-semibold text-sky-600 hover:underline">Lupa Kata Sandi?</a>
                        </div>
                        <div class="relative">
                            <i class="fa-solid fa-lock text-slate-400 text-xs absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true"></i>
                            <input id="password" name="password" type="password" autocomplete="current-password" placeholder="••••••••••••" required class="min-h-12 w-full rounded-xl border border-slate-200 bg-white py-3 pl-10 pr-12 text-base font-semibold text-slate-800 placeholder:text-slate-400 transition focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-500/15 sm:min-h-0 sm:py-2.5 sm:pr-10 sm:text-xs">
                            <button type="button" id="togglePasswordBtn" aria-label="Tampilkan atau sembunyikan kata sandi" class="absolute right-1 top-1/2 flex h-10 w-10 -translate-y-1/2 items-center justify-center text-slate-400 hover:text-slate-700 sm:right-3 sm:h-auto sm:w-auto sm:p-1">
                                <i id="togglePasswordIcon" class="fa-regular fa-eye text-sm" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Ingat Saya -->
                    <div class="flex items-center pt-0.5">
                        <label class="flex items-center gap-2.5 cursor-pointer select-none">
                            <input type="checkbox" name="remember" class="w-4 h-4 rounded border-slate-300 text-[#0F2444] focus:ring-sky-500">
                            <span class="text-xs font-medium text-slate-600">Ingat sesi saya di perangkat ini</span>
                        </label>
                    </div>

                    <!-- Tombol Masuk -->
                    <button type="submit" class="flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-[#0F2444] py-3 text-sm font-bold text-white shadow-md shadow-slate-900/10 transition hover:bg-[#17335E] focus:outline-none focus:ring-2 focus:ring-sky-500 focus:ring-offset-2 sm:min-h-0 sm:text-xs">
                        <span>Masuk ke Dashboard</span>
                        <i class="fa-solid fa-arrow-right text-[11px]" aria-hidden="true"></i>
                    </button>
                </form>

                @if ($canRegisterAdmin)
                    <template id="admin-registration-tab-template">
                        <div id="admin-registration-tab" class="rounded-xl border border-slate-200 bg-slate-50/70 px-4 py-3 flex items-center justify-between gap-3">
                            <div>
                                <div class="text-xs font-bold text-slate-800">Belum memiliki akun Admin PKL?</div>
                                <div class="text-[11px] text-slate-500">Daftarkan sekolah dan akun admin</div>
                            </div>
                            <a href="{{ route('register') }}" class="shrink-0 rounded-lg border border-slate-200 bg-white hover:bg-slate-100 px-3 py-1.5 text-xs font-bold text-slate-800 shadow-2xs transition flex items-center gap-1.5">
                                <span>Daftar</span>
                                <i class="fa-solid fa-arrow-right text-[10px]" aria-hidden="true"></i>
                            </a>
                        </div>
                    </template>
                    <div id="admin-registration-tab-slot"></div>
                @endif

                <!-- Info Kendala Kredensial -->
                <div id="kendala-kredensial" class="hidden items-start gap-3 rounded-xl border border-slate-200/80 bg-slate-50/80 p-3.5 sm:flex">
                    <div class="w-6 h-6 rounded-full bg-amber-100 text-amber-600 flex items-center justify-center shrink-0 mt-0.5 text-xs">
                        <i class="fa-solid fa-circle-question" aria-hidden="true"></i>
                    </div>
                    <div class="space-y-0.5">
                        <div class="text-xs font-bold text-slate-800">Kendala Kredensial?</div>
                        <p class="text-[11px] text-slate-500 leading-relaxed">
                            Hubungi Staf Administrasi / Kurikulum Sekolah Anda untuk verifikasi nomor induk dan pemulihan akun.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Footer Kanan -->
            <div class="mx-auto mt-4 hidden w-full max-w-md flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-6 text-[10px] text-slate-400 sm:flex">
                <div>
                    <div class="font-semibold text-slate-500">&copy; {{ date('Y') }} PKL.ID</div>
                    <div>Kemendikbudristek RI</div>
                </div>
                <div class="flex items-center gap-2 text-slate-400">
                    <span>Privasi</span>
                    <span>&bull;</span>
                    <span>Ketentuan Layanan</span>
                    <span>&bull;</span>
                    <span>Pusat Bantuan</span>
                </div>
            </div>
        </section>

        <!-- PANEL KIRI: Logo di Kiri Atas + Animasi 3D Realistis Siswa & Siswi SMK -->
        <section aria-label="Portal Monitoring Vokasi untuk siswa SMK" class="relative order-1 flex min-h-[140px] flex-col justify-between overflow-hidden bg-gradient-to-b from-[#08264E] via-[#0E437A] to-[#0A5FA0] p-3 text-white sm:min-h-[380px] sm:p-8 lg:order-1 lg:min-h-[620px]">
            <!-- Cahaya Latar -->
            <div class="pointer-events-none absolute -right-24 -top-20 h-72 w-72 rounded-full bg-sky-300/15 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-24 -left-20 h-80 w-80 rounded-full bg-cyan-400/20 blur-3xl"></div>

            <!-- Logo di Kiri Atas -->
            <div class="relative z-10 flex items-center justify-start">
                @include('layouts.partials.brand', ['href' => route('login'), 'caption' => 'Portal Monitoring Vokasi'])
            </div>

            <!-- Animasi 3D Proporsi Remaja SMK -->
            <div class="relative z-10 my-auto flex flex-col items-center justify-center py-1 text-center sm:py-2">
                <svg viewBox="0 0 480 350" role="img" aria-labelledby="smk-3d-title smk-3d-desc" class="w-full max-w-[96px] drop-shadow-2xl sm:max-w-[300px] lg:max-w-[385px]">
                    <title id="smk-3d-title">Animasi 3D siswa dan siswi SMK dengan laptop</title>
                    <desc id="smk-3d-desc">Ilustrasi 3D berproporsi remaja siswa laki-laki dan siswi SMK berseragam putih abu-abu bekerja dengan laptop di meja.</desc>
                    <defs>
                        <!-- Shading Kulit 3D -->
                        <linearGradient id="skin3d" x1="0" y1="0" x2="1" y2="1">
                            <stop offset="0%" stop-color="#F7C5A3" />
                            <stop offset="65%" stop-color="#E5A57E" />
                            <stop offset="100%" stop-color="#C8825B" />
                        </linearGradient>

                        <!-- Shading Kemeja Putih 3D -->
                        <linearGradient id="shirt3d" x1="0" y1="0" x2="1" y2="1">
                            <stop offset="0%" stop-color="#FFFFFF" />
                            <stop offset="70%" stop-color="#E2E8F0" />
                            <stop offset="100%" stop-color="#CBD5E1" />
                        </linearGradient>

                        <!-- Shading Seragam Abu-abu / Gelap 3D -->
                        <linearGradient id="uniform3d" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="#475569" />
                            <stop offset="55%" stop-color="#334155" />
                            <stop offset="100%" stop-color="#1E293B" />
                        </linearGradient>

                        <!-- Shading Rambut Gelap 3D -->
                        <linearGradient id="hair3d" x1="0" y1="0" x2="1" y2="1">
                            <stop offset="0%" stop-color="#334155" />
                            <stop offset="50%" stop-color="#1E293B" />
                            <stop offset="100%" stop-color="#0F172A" />
                        </linearGradient>

                        <!-- Shading Laptop Metal & Layar -->
                        <linearGradient id="laptopBody3d" x1="0" y1="0" x2="1" y2="1">
                            <stop offset="0%" stop-color="#F1F5F9" />
                            <stop offset="55%" stop-color="#CBD5E1" />
                            <stop offset="100%" stop-color="#64748B" />
                        </linearGradient>

                        <linearGradient id="screen3d" x1="0" y1="0" x2="1" y2="1">
                            <stop offset="0%" stop-color="#38BDF8" />
                            <stop offset="100%" stop-color="#0369A1" />
                        </linearGradient>

                        <radialGradient id="floorShadow" cx="50%" cy="50%" r="50%">
                            <stop offset="0%" stop-color="#04152B" stop-opacity="0.55" />
                            <stop offset="100%" stop-color="#04152B" stop-opacity="0" />
                        </radialGradient>
                    </defs>

                    <!-- Lingkaran & Bayangan 3D -->
                    <circle cx="240" cy="178" r="136" fill="#1E4E79" fill-opacity="0.38" />
                    <ellipse cx="240" cy="316" rx="160" ry="18" fill="url(#floorShadow)" />

                    <!-- Elemen Ikon Melayang -->
                    <g class="ambient-float">
                        <rect x="44" y="68" width="42" height="42" rx="12" fill="#133354" stroke="#7DD3FC" stroke-opacity="0.35" stroke-width="1.2" />
                        <path d="M60 85l-5 4 5 4M70 85l5 4-5 4M67 82l-4 14" fill="none" stroke="#E0F2FE" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                    </g>
                    <g class="ambient-float" style="animation-delay: -1.4s">
                        <rect x="394" y="80" width="42" height="42" rx="12" fill="#133354" stroke="#7DD3FC" stroke-opacity="0.35" stroke-width="1.2" />
                        <rect x="406" y="92" width="18" height="18" rx="3" fill="none" stroke="#E0F2FE" stroke-width="1.9" />
                        <path d="M411 88v4M419 88v4M411 110v4M419 110v4" stroke="#E0F2FE" stroke-width="1.9" stroke-linecap="round" />
                    </g>

                    <!-- KARAKTER KIRI: Siswa SMK Laki-laki (Proporsi Remaja) -->
                    <g class="char-3d-left">
                        <!-- Celana Panjang Seragam SMK -->
                        <path d="M126 226h74l6 82h-25l-6-48-6 48h-25z" fill="url(#uniform3d)" />
                        <!-- Sabuk -->
                        <rect x="126" y="223" width="74" height="6" rx="2" fill="#0F172A" />
                        <rect x="158" y="222" width="10" height="8" rx="1.5" fill="#E2E8F0" />

                        <!-- Torso Kemeja Putih Seragam SMK (Bahu Lebih Lebar & Proporsional) -->
                        <path d="M112 162c12-10 30-14 51-14s39 4 51 14l8 63H104z" fill="url(#shirt3d)" />
                        <!-- Bayangan Sisi Kanan Torso -->
                        <path d="M188 150c11 3 19 8 26 12l8 63h-22z" fill="#94A3B8" opacity="0.28" />

                        <!-- Kerah & Dasi SMK -->
                        <polygon points="151,148 163,163 175,148" fill="#F8FAFC" stroke="#94A3B8" stroke-width="1" />
                        <polygon points="160,161 166,161 168,196 163,202 158,196" fill="#334155" />
                        <!-- Badge Saku -->
                        <rect x="178" y="176" width="14" height="15" rx="2" fill="#F1F5F9" stroke="#64748B" stroke-width="1" />
                        <circle cx="185" cy="183.5" r="2.8" fill="#0284C7" />

                        <!-- Leher & Kepala Proporsional Remaja -->
                        <rect x="154" y="128" width="18" height="20" rx="7" fill="url(#skin3d)" />
                        <path d="M137 94c0-18 11-30 26-30s26 12 26 30v14c0 17-11 28-26 28s-26-11-26-28z" fill="url(#skin3d)" />

                        <!-- Rambut Remaja Bervolume 3D -->
                        <path d="M134 92c-1-22 12-36 31-36 20 0 32 13 30 34-8-9-18-13-29-11-9 2-17 8-24 17-5-2-8-3-8-4z" fill="url(#hair3d)" />
                        <path d="M144 65c8-5 19-6 28-2" fill="none" stroke="#64748B" stroke-width="2" stroke-linecap="round" opacity="0.55" />

                        <!-- Mata & Ekspresi Tenang -->
                        <ellipse cx="152" cy="100" rx="2.8" ry="3.4" fill="#0F172A" />
                        <ellipse cx="174" cy="100" rx="2.8" ry="3.4" fill="#0F172A" />
                        <circle cx="153" cy="99" r="1" fill="#FFFFFF" />
                        <circle cx="175" cy="99" r="1" fill="#FFFFFF" />
                        <path d="M147 92c3-2 6-2 9 0M170 92c3-2 6-2 9 0" fill="none" stroke="#1E293B" stroke-width="1.8" stroke-linecap="round" />
                        <path d="M158 114c3.5 3.2 7.5 3.2 11 0" fill="none" stroke="#9A3412" stroke-width="2" stroke-linecap="round" />

                        <!-- Lengan & Tangan Mengetik di Laptop -->
                        <path d="M112 166l-14 42 22 9 14-35" fill="url(#shirt3d)" />
                        <path d="M214 166l14 42-22 9-14-35" fill="url(#shirt3d)" />
                        <circle cx="112" cy="216" r="7.5" fill="url(#skin3d)" class="hand-a" />
                        <circle cx="212" cy="216" r="7.5" fill="url(#skin3d)" class="hand-b" />
                    </g>

                    <!-- KARAKTER KANAN: Siswi SMK (Proporsi Remaja) -->
                    <g class="char-3d-right">
                        <!-- Rambut Panjang Terurai 3D -->
                        <path d="M286 98c0-25 16-41 38-41s38 16 38 41v112c0 8-6 14-14 14h-48c-8 0-14-6-14-14z" fill="url(#hair3d)" />

                        <!-- Rok Seragam SMK 3D -->
                        <path d="M292 226h64l8 64h-80z" fill="url(#uniform3d)" />
                        <line x1="324" y1="226" x2="324" y2="290" stroke="#0F172A" stroke-width="1.6" />
                        <path d="M294 290v18h11v-18M343 290v18h11v-18" fill="url(#skin3d)" />

                        <!-- Torso Kemeja Putih Seragam SMK -->
                        <path d="M280 164c11-10 27-14 44-14s33 4 44 14l8 62h-104z" fill="url(#shirt3d)" />
                        <path d="M348 152c10 3 17 8 22 12l8 62h-20z" fill="#94A3B8" opacity="0.25" />

                        <!-- Kerah & Dasi SMK -->
                        <polygon points="313,150 324,164 335,150" fill="#F8FAFC" stroke="#94A3B8" stroke-width="1" />
                        <polygon points="321,163 327,163 329,196 324,202 319,196" fill="#475569" />
                        <!-- Badge Saku -->
                        <rect x="338" y="176" width="13" height="14" rx="2" fill="#F1F5F9" stroke="#64748B" stroke-width="1" />
                        <circle cx="344.5" cy="183" r="2.6" fill="#0284C7" />

                        <!-- Leher & Kepala Proporsional Remaja -->
                        <rect x="315" y="129" width="18" height="20" rx="7" fill="url(#skin3d)" />
                        <path d="M299 96c0-18 11-29 25-29s25 11 25 29v13c0 17-11 28-25 28s-25-11-25-28z" fill="url(#skin3d)" />

                        <!-- Poni & Rambut Depan 3D -->
                        <path d="M296 95c1-21 13-35 30-35 17 0 28 12 27 31-8-8-18-12-28-10-10 2-19 8-29 14z" fill="url(#hair3d)" />
                        <path d="M306 67c8-4 18-5 26-2" fill="none" stroke="#64748B" stroke-width="1.8" stroke-linecap="round" opacity="0.5" />

                        <!-- Mata & Senyum -->
                        <ellipse cx="313" cy="101" rx="2.8" ry="3.4" fill="#0F172A" />
                        <ellipse cx="335" cy="101" rx="2.8" ry="3.4" fill="#0F172A" />
                        <circle cx="314" cy="100" r="1" fill="#FFFFFF" />
                        <circle cx="336" cy="100" r="1" fill="#FFFFFF" />
                        <path d="M308 93c3-2 6-2 9 0M331 93c3-2 6-2 9 0" fill="none" stroke="#1E293B" stroke-width="1.8" stroke-linecap="round" />
                        <path d="M319 115c3.5 3 7.5 3 11 0" fill="none" stroke="#BE123C" stroke-width="2" stroke-linecap="round" />

                        <!-- Lengan & Tangan Mengoperasikan Laptop -->
                        <path d="M280 168l-14 40 22 9 14-34" fill="url(#shirt3d)" />
                        <path d="M368 168l14 40-22 9-14-34" fill="url(#shirt3d)" />
                        <circle cx="272" cy="216" r="7.5" fill="url(#skin3d)" class="hand-b" />
                        <circle cx="372" cy="216" r="7.5" fill="url(#skin3d)" class="hand-a" />
                    </g>

                    <!-- LAPTOP 3D DI ATAS MEJA -->
                    <g>
                        <!-- Laptop Kiri -->
                        <polygon points="104,174 196,174 190,224 98,224" fill="url(#laptopBody3d)" />
                        <polygon points="110,180 190,180 185,218 105,218" fill="url(#screen3d)" class="screen-glow" />
                        <polyline points="118,205 132,193 146,199 168,186" fill="none" stroke="#E0F2FE" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" />
                        <polygon points="94,224 194,224 202,232 86,232" fill="#CBD5E1" />

                        <!-- Laptop Kanan -->
                        <polygon points="284,174 376,174 382,224 290,224" fill="url(#laptopBody3d)" />
                        <polygon points="290,180 370,180 375,218 295,218" fill="url(#screen3d)" class="screen-glow" style="animation-delay: -1.1s" />
                        <rect x="304" y="190" width="28" height="4" rx="2" fill="#E0F2FE" fill-opacity="0.85" />
                        <rect x="304" y="199" width="44" height="4" rx="2" fill="#BAE6FD" fill-opacity="0.7" />
                        <polygon points="278,224 378,224 394,232 286,232" fill="#CBD5E1" />
                    </g>

                    <!-- MEJA 3D DENGAN TEBAL PERMUKAAN -->
                    <rect x="24" y="232" width="432" height="10" rx="4" fill="#E2E8F0" />
                    <rect x="24" y="241" width="432" height="6" rx="2" fill="#64748B" />
                </svg>

                <!-- Badge & Judul Bawah -->
                <div class="relative z-10 mt-1 hidden max-w-sm sm:block">
                    <span class="inline-flex items-center gap-2 rounded-full border border-sky-200/25 bg-[#1B4A77]/80 px-3.5 py-1.5 text-[10px] font-bold uppercase tracking-[0.15em] text-sky-100 backdrop-blur-sm">
                        <span class="h-1.5 w-1.5 rounded-full bg-cyan-300"></span> SMK Teknologi &amp; Industri
                    </span>
                    <h2 class="mt-3 text-xl font-extrabold tracking-tight text-white sm:text-2xl">Belajar, Berkarya, Siap Melangkah</h2>
                    <p class="mt-1.5 text-xs leading-relaxed text-sky-100/90 sm:text-sm">Pantau perjalanan praktik kerja lapanganmu dalam satu portal.</p>
                </div>
            </div>

            <!-- Footer Kiri -->
            <div class="relative z-10 hidden items-center justify-between border-t border-white/15 pt-3.5 text-[10px] font-medium text-sky-100/75 sm:flex">
                <span>Portal Monitoring Vokasi</span>
                <span>PKL.ID</span>
            </div>
        </section>

    </div>

    <script>
        const togglePasswordBtn = document.getElementById('togglePasswordBtn');
        const passwordInput = document.getElementById('password');
        const togglePasswordIcon = document.getElementById('togglePasswordIcon');

        if (togglePasswordBtn && passwordInput && togglePasswordIcon) {
            togglePasswordBtn.addEventListener('click', () => {
                const isHidden = passwordInput.type === 'password';
                passwordInput.type = isHidden ? 'text' : 'password';
                togglePasswordIcon.classList.toggle('fa-eye', !isHidden);
                togglePasswordIcon.classList.toggle('fa-eye-slash', isHidden);
            });
        }

        @if ($canRegisterAdmin)
        const roleSelect = document.getElementById('peran');
        const tabSlot = document.getElementById('admin-registration-tab-slot');
        const tabTemplate = document.getElementById('admin-registration-tab-template');

        function updateAdminRegistrationTab() {
            const isAdmin = roleSelect.value === 'admin';
            const tab = document.getElementById('admin-registration-tab');

            if (isAdmin && !tab) {
                tabSlot.replaceChildren(tabTemplate.content.cloneNode(true));
            } else if (!isAdmin && tab) {
                tab.remove();
            }
        }

        roleSelect.addEventListener('change', updateAdminRegistrationTab);
        updateAdminRegistrationTab();
        @endif
    </script>
</body>
</html>
