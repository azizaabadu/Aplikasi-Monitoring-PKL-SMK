<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#f2f7fc">
    <title>Daftar Sekolah - PKL.ID</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            color-scheme: light;
            font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif;
            font-synthesis: none;
            text-rendering: optimizeLegibility;
        }

        body {
            font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif;
            background-color: #f2f7fc;
            background-image: radial-gradient(circle at 12% 16%, rgba(73, 170, 220, .13), transparent 25rem),
                radial-gradient(circle at 89% 86%, rgba(43, 108, 170, .10), transparent 27rem);
        }

        .registration-shell {
            animation: registration-enter .72s cubic-bezier(.2, .8, .2, 1) both;
        }

        .registration-aside {
            animation: aside-enter .8s cubic-bezier(.2, .8, .2, 1) .06s both;
        }

        .registration-form {
            animation: form-enter .8s cubic-bezier(.2, .8, .2, 1) .13s both;
        }

        .registration-field {
            transition: border-color .18s ease, box-shadow .18s ease, background-color .18s ease;
        }

        .registration-field:focus {
            border-color: #1782bd;
            background-color: #fff;
            box-shadow: 0 0 0 4px rgba(23, 130, 189, .12);
            outline: none;
        }

        .registration-submit {
            transition: transform .18s ease, box-shadow .18s ease, background-color .18s ease;
        }

        .registration-submit:hover {
            transform: translateY(-1px);
            box-shadow: 0 12px 24px rgba(10, 78, 126, .22);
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
            animation: typing-hand-a .55s ease-in-out infinite;
            transform-box: fill-box;
            transform-origin: center;
        }

        .hand-b {
            animation: typing-hand-b .55s ease-in-out infinite;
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

        .ambient-float-delayed {
            animation-delay: -1.4s;
        }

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
            0%, 100% { opacity: .75; }
            50% { opacity: 1; }
        }

        @keyframes ambient-float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-6px) rotate(2.5deg); }
        }

        @keyframes registration-enter {
            from { opacity: 0; transform: translateY(18px) scale(.99); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }

        @keyframes aside-enter {
            from { opacity: 0; transform: translateX(-16px); }
            to { opacity: 1; transform: translateX(0); }
        }

        @keyframes form-enter {
            from { opacity: 0; transform: translateX(14px); }
            to { opacity: 1; transform: translateX(0); }
        }

        @media (max-width: 767px) {
            body { padding: 18px 14px; }
            .registration-shell { border-radius: 22px; }
            .registration-aside { min-height: 260px; }
            .registration-form { padding: 24px 20px; }
        }

        @media (prefers-reduced-motion: reduce) {
            .registration-shell,
            .registration-aside,
            .registration-form,
            .char-3d-left,
            .char-3d-right,
            .hand-a,
            .hand-b,
            .screen-glow,
            .ambient-float {
                animation: none;
            }

            *, *::before, *::after {
                scroll-behavior: auto !important;
                transition-duration: .01ms !important;
            }
        }
    </style>
</head>
fitur-ui-siswa
<body class="min-h-screen bg-slate-100 px-4 py-10 text-slate-900">
    <main class="mx-auto w-full max-w-2xl rounded-xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <header class="mb-6">
            <p class="text-xs font-bold uppercase tracking-[0.14em] text-sky-800">PKL.ID</p>
            <h1 class="mt-2 text-2xl font-extrabold tracking-tight">Daftarkan Sekolah</h1>
            <p class="mt-1 text-sm text-slate-600">Isi data sekolah dan akun admin. Kode registrasi wajib diisi.</p>
        </header>

        @if ($errors->any())
            <div role="alert" class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                <ul class="list-inside list-disc space-y-1">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>

<body class="min-h-screen px-4 py-8 text-slate-900 sm:px-6 sm:py-10">
    <main class="registration-shell mx-auto grid w-full max-w-5xl overflow-hidden rounded-[2rem] border border-slate-200/80 bg-white shadow-2xl lg:min-h-[620px] lg:grid-cols-2">
                <!-- PANEL KIRI: Logo di Kiri Atas + Animasi 3D Realistis Siswa & Siswi SMK -->
        <section aria-label="Portal Monitoring Vokasi untuk siswa SMK" class="registration-aside relative flex min-h-[380px] flex-col justify-between overflow-hidden bg-gradient-to-b from-[#08264E] via-[#0E437A] to-[#0A5FA0] p-6 text-white sm:p-8 lg:min-h-[620px]">
            <!-- Cahaya Latar -->
            <div class="pointer-events-none absolute -right-24 -top-20 h-72 w-72 rounded-full bg-sky-300/15 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-24 -left-20 h-80 w-80 rounded-full bg-cyan-400/20 blur-3xl"></div>

            <!-- Logo di Kiri Atas -->
            <div class="relative z-10 flex items-center justify-start">
                @include('layouts.partials.brand', ['href' => route('login'), 'caption' => 'Portal Monitoring Vokasi'])main
            </div>

            <!-- Animasi 3D Proporsi Remaja SMK -->
            <div class="relative z-10 my-auto flex flex-col items-center justify-center py-2 text-center">
                <svg viewBox="0 0 480 350" role="img" aria-labelledby="smk-3d-title smk-3d-desc" class="w-full max-w-[385px] drop-shadow-2xl">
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
                <div class="relative z-10 mt-1 max-w-sm">
                    <span class="inline-flex items-center gap-2 rounded-full border border-sky-200/25 bg-[#1B4A77]/80 px-3.5 py-1.5 text-[10px] font-bold uppercase tracking-[0.15em] text-sky-100 backdrop-blur-sm">
                        <span class="h-1.5 w-1.5 rounded-full bg-cyan-300"></span> SMK Teknologi &amp; Industri
                    </span>
                    <h2 class="mt-3 text-xl font-extrabold tracking-tight text-white sm:text-2xl">Belajar, Berkarya, Siap Melangkah</h2>
                    <p class="mt-1.5 text-xs leading-relaxed text-sky-100/90 sm:text-sm">Pantau perjalanan praktik kerja lapanganmu dalam satu portal.</p>
                </div>
            </div>

            <!-- Footer Kiri -->
            <div class="relative z-10 flex items-center justify-between border-t border-white/15 pt-3.5 text-[10px] font-medium text-sky-100/75">
                <span>Portal Monitoring Vokasi</span>
                <span>PKL.ID</span>
            </div>
        </section>

        <section class="registration-form bg-white px-6 py-6 sm:px-9 sm:py-8 lg:px-10">
            <header class="mb-5">
                <div class="mb-3 inline-flex items-center gap-2 rounded-full bg-sky-50 px-3 py-1.5 text-[11px] font-bold text-sky-800 ring-1 ring-sky-100">
                    <span class="grid h-5 w-5 place-items-center rounded-full bg-sky-700 text-[10px] text-white">01</span>
                    Pendaftaran sekolah
                </div>
                <h1 class="text-3xl font-extrabold tracking-tight text-[#10294b] sm:text-4xl">Daftarkan Sekolah</h1>
                <p class="mt-2 max-w-xl text-sm leading-6 text-slate-600">Lengkapi informasi sekolah dan akun admin untuk mulai menggunakan PKL.ID.</p>
            </header>

            @if ($errors->any())
                <div role="alert" class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                    <p class="mb-1 font-bold">Pendaftaran belum dapat dilanjutkan</p>
                    <ul class="list-inside list-disc space-y-1">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            @endif

            <form action="{{ route('register.store') }}" method="POST" class="space-y-5">
                @csrf
                <input type="hidden" name="peran" value="admin">

                <section class="space-y-3">
                    <div class="flex items-center gap-3 border-b border-slate-100 pb-3">
                        <span class="grid h-9 w-9 place-items-center rounded-xl bg-sky-50 text-sm font-extrabold text-sky-800">1</span>
                        <div>
                            <h2 class="text-sm font-bold text-slate-900">Profil Sekolah</h2>
                            <p class="mt-0.5 text-xs text-slate-500">Identitas resmi sekolah yang akan terdaftar.</p>
                        </div>
                    </div>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label for="nama_sekolah" class="mb-1.5 block text-sm font-semibold text-slate-700">Nama sekolah <span class="text-rose-600">*</span></label>
                            <input id="nama_sekolah" name="nama_sekolah" type="text" value="{{ old('nama_sekolah') }}" maxlength="255" autocomplete="organization" required class="registration-field w-full rounded-xl border border-slate-300 bg-slate-50/60 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400">
                            @error('nama_sekolah')<p class="mt-1.5 text-xs text-rose-700">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="npsn" class="mb-1.5 block text-sm font-semibold text-slate-700">NPSN <span class="text-rose-600">*</span></label>
                            <input id="npsn" name="npsn" type="text" value="{{ old('npsn') }}" inputmode="numeric" maxlength="8" autocomplete="off" required class="registration-field w-full rounded-xl border border-slate-300 bg-slate-50/60 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400">
                            @error('npsn')<p class="mt-1.5 text-xs text-rose-700">{{ $message }}</p>@enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label for="alamat" class="mb-1.5 block text-sm font-semibold text-slate-700">Alamat sekolah</label>
                            <textarea id="alamat" name="alamat" rows="2" maxlength="2000" autocomplete="street-address" class="registration-field w-full resize-y rounded-xl border border-slate-300 bg-slate-50/60 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400">{{ old('alamat') }}</textarea>
                            @error('alamat')<p class="mt-1.5 text-xs text-rose-700">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="kabupaten_kota" class="mb-1.5 block text-sm font-semibold text-slate-700">Kabupaten/kota</label>
                            <input id="kabupaten_kota" name="kabupaten_kota" type="text" value="{{ old('kabupaten_kota') }}" maxlength="255" autocomplete="address-level2" class="registration-field w-full rounded-xl border border-slate-300 bg-slate-50/60 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400">
                            @error('kabupaten_kota')<p class="mt-1.5 text-xs text-rose-700">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="telepon" class="mb-1.5 block text-sm font-semibold text-slate-700">Telepon sekolah</label>
                            <input id="telepon" name="telepon" type="tel" value="{{ old('telepon') }}" maxlength="50" autocomplete="tel" class="registration-field w-full rounded-xl border border-slate-300 bg-slate-50/60 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400">
                            @error('telepon')<p class="mt-1.5 text-xs text-rose-700">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </section>

                <section class="space-y-3 border-t border-slate-100 pt-5">
                    <div class="flex items-center gap-3 border-b border-slate-100 pb-3">
                        <span class="grid h-9 w-9 place-items-center rounded-xl bg-indigo-50 text-sm font-extrabold text-indigo-700">2</span>
                        <div>
                            <h2 class="text-sm font-bold text-slate-900">Akun Administrator</h2>
                            <p class="mt-0.5 text-xs text-slate-500">Akun ini digunakan untuk mengelola data sekolah.</p>
                        </div>
                    </div>
                    <div>
                        <label for="name" class="mb-1.5 block text-sm font-semibold text-slate-700">Nama admin <span class="text-rose-600">*</span></label>
                        <input id="name" name="name" type="text" value="{{ old('name') }}" maxlength="255" autocomplete="name" required class="registration-field w-full rounded-xl border border-slate-300 bg-slate-50/60 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400">
                        @error('name')<p class="mt-1.5 text-xs text-rose-700">{{ $message }}</p>@enderror
                    </div>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label for="username" class="mb-1.5 block text-sm font-semibold text-slate-700">Username <span class="text-rose-600">*</span></label>
                            <input id="username" name="username" type="text" value="{{ old('username') }}" maxlength="100" autocomplete="username" required class="registration-field w-full rounded-xl border border-slate-300 bg-slate-50/60 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400">
                            @error('username')<p class="mt-1.5 text-xs text-rose-700">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="registration_code" class="mb-1.5 block text-sm font-semibold text-slate-700">Kode registrasi admin <span class="text-rose-600">*</span></label>
                            <input id="registration_code" name="registration_code" type="password" autocomplete="off" required class="registration-field w-full rounded-xl border border-slate-300 bg-slate-50/60 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400">
                            @error('registration_code')<p class="mt-1.5 text-xs text-rose-700">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="password" class="mb-1.5 block text-sm font-semibold text-slate-700">Password <span class="text-rose-600">*</span></label>
                            <input id="password" name="password" type="password" minlength="8" autocomplete="new-password" required class="registration-field w-full rounded-xl border border-slate-300 bg-slate-50/60 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400">
                            @error('password')<p class="mt-1.5 text-xs text-rose-700">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="password_confirmation" class="mb-1.5 block text-sm font-semibold text-slate-700">Konfirmasi password <span class="text-rose-600">*</span></label>
                            <input id="password_confirmation" name="password_confirmation" type="password" minlength="8" autocomplete="new-password" required class="registration-field w-full rounded-xl border border-slate-300 bg-slate-50/60 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400">
                        </div>
                    </div>
                </section>

                <div class="border-t border-slate-100 pt-4">
                    <button type="submit" class="registration-submit flex w-full items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-[#12365d] to-[#087eae] px-4 py-3 text-sm font-bold text-white shadow-lg shadow-sky-900/15 focus:outline-none focus:ring-4 focus:ring-sky-200">
                        Buat akun sekolah
                        <span aria-hidden="true">→</span>
                    </button>
                    <p class="mt-3 text-center text-xs leading-5 text-slate-500">Dengan melanjutkan, data sekolah dan akun admin akan didaftarkan ke PKL.ID.</p>
                </div>
            </form>

            <p class="mt-5 text-center text-sm text-slate-600">Sudah memiliki akun? <a href="{{ route('login') }}" class="font-bold text-sky-800 hover:text-sky-950 hover:underline">Masuk ke akun</a></p>
        </section>

    </main>
</body>
</html>
