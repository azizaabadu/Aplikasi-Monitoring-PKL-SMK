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
            .login-brand > a > span:first-child { width: 4rem; height: 4rem; }
            .login-brand > a > span:last-child span { font-size: 0.75rem; }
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
            <div class="mx-auto mt-5 flex w-full max-w-md items-center justify-center gap-1.5 border-t border-slate-100 pt-4 text-[10px] font-medium text-slate-400">
                <i class="fa-regular fa-copyright" aria-hidden="true"></i>
                <span>{{ date('Y') }} PKL.ID · Portal Monitoring Vokasi</span>
            </div>
        </section>

 fitur-ui-siswa
        <!-- PANEL KIRI: Logo di Kiri Atas + Animasi Siswa & Siswi SMK PPLG Berdiri Memegang Laptop (Navy) -->
        <section aria-label="Portal Monitoring Vokasi untuk siswa SMK" class="relative order-1 flex min-h-[140px] flex-col justify-between overflow-hidden bg-gradient-to-b from-[#08264E] via-[#0E437A] to-[#0A5FA0] p-3 text-white sm:min-h-[380px] sm:p-8 lg:order-1 lg:min-h-[620px]">

        <!-- PANEL KIRI: Logo di Kiri Atas + Animasi 3D Realistis Siswa & Siswi SMK -->
        <section aria-label="Portal Monitoring Vokasi untuk siswa SMK" class="relative order-1 flex min-h-[160px] flex-col justify-between overflow-hidden bg-gradient-to-b from-[#08264E] via-[#0E437A] to-[#0A5FA0] p-3 text-white sm:min-h-[380px] sm:p-8 lg:order-1 lg:min-h-[620px]">
 main
            <!-- Cahaya Latar -->
            <div class="pointer-events-none absolute -right-24 -top-20 h-72 w-72 rounded-full bg-sky-300/15 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-24 -left-20 h-80 w-80 rounded-full bg-cyan-400/20 blur-3xl"></div>

            <!-- Logo di Kiri Atas -->
            <div class="login-brand relative z-10 flex items-center justify-center lg:justify-start">
                @include('layouts.partials.brand', ['href' => route('login'), 'caption' => 'Portal Monitoring Vokasi'])
            </div>

            <!-- Animasi Siswa & Siswi SMK PPLG Berdiri Memegang Laptop (Baju Navy, Layar Menghadap Siswa) -->
            <div class="relative z-10 my-auto flex flex-col items-center justify-center py-1 text-center sm:py-2">
 fitur-ui-siswa
                <svg viewBox="0 0 480 350" role="img" aria-labelledby="smk-3d-title smk-3d-desc" class="w-full max-w-[96px] drop-shadow-2xl sm:max-w-[300px] lg:max-w-[385px]">
                    <title id="smk-3d-title">Animasi siswa dan siswi SMK PPLG berdiri sambil memegang laptop</title>
                    <desc id="smk-3d-desc">Ilustrasi siswa laki-laki dan siswi SMK jurusan Pengembangan Perangkat Lunak dan Gim (PPLG) berseragam navy berdiri sambil memegang laptop dengan layar menghadap siswa.</desc>

                <svg viewBox="0 0 480 350" role="img" aria-labelledby="smk-3d-title smk-3d-desc" class="hidden w-full max-w-[96px] drop-shadow-2xl sm:block sm:max-w-[300px] lg:max-w-[385px]">
                    <title id="smk-3d-title">Animasi 3D siswa dan siswi SMK dengan laptop</title>
                    <desc id="smk-3d-desc">Ilustrasi 3D berproporsi remaja siswa laki-laki dan siswi SMK berseragam putih abu-abu bekerja dengan laptop di meja.</desc>
main
                    <defs>
                        <!-- Shading Kulit 3D -->
                        <linearGradient id="skin3d" x1="0" y1="0" x2="1" y2="1">
                            <stop offset="0%" stop-color="#F7C5A3" />
                            <stop offset="65%" stop-color="#E5A57E" />
                            <stop offset="100%" stop-color="#C8825B" />
                        </linearGradient>

                        <!-- Shading Baju Kejuruan PPLG Navy -->
                        <linearGradient id="shirt3d" x1="0" y1="0" x2="1" y2="1">
                            <stop offset="0%" stop-color="#1E3A5F" />
                            <stop offset="70%" stop-color="#0F2444" />
                            <stop offset="100%" stop-color="#0A1A2E" />
                        </linearGradient>

                        <!-- Shading Celana/Rok Seragam Abu-abu Gelap -->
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

                        <!-- Shading Punggung Lid Laptop (menghadap siswa) -->
                        <linearGradient id="lidBack3d" x1="0" y1="0" x2="1" y2="1">
                            <stop offset="0%" stop-color="#1B3556" />
                            <stop offset="55%" stop-color="#0E2240" />
                            <stop offset="100%" stop-color="#06122A" />
                        </linearGradient>

                        <!-- Shading Basis Laptop / Keyboard -->
                        <linearGradient id="laptopBody3d" x1="0" y1="0" x2="1" y2="1">
                            <stop offset="0%" stop-color="#F1F5F9" />
                            <stop offset="55%" stop-color="#CBD5E1" />
                            <stop offset="100%" stop-color="#64748B" />
                        </linearGradient>

                        <radialGradient id="floorShadow" cx="50%" cy="50%" r="50%">
                            <stop offset="0%" stop-color="#04152B" stop-opacity="0.55" />
                            <stop offset="100%" stop-color="#04152B" stop-opacity="0" />
                        </radialGradient>
                    </defs>

                    <!-- Lingkaran Latar & Bayangan Lantai di Bawah Kaki -->
                    <circle cx="240" cy="170" r="142" fill="#1E4E79" fill-opacity="0.38" />
                    <ellipse cx="160" cy="322" rx="58" ry="9" fill="url(#floorShadow)" />
                    <ellipse cx="325" cy="322" rx="58" ry="9" fill="url(#floorShadow)" />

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

                    <!-- KARAKTER KIRI: Siswa SMK PPLG Laki-laki Berdiri Memegang Laptop -->
                    <g class="char-3d-left">
                        <!-- Celana Panjang Seragam SMK (Berdiri) -->
                        <path d="M138 212 L142 308 L160 308 L162 220 Z" fill="url(#uniform3d)" />
                        <path d="M168 220 L172 308 L190 308 L188 212 Z" fill="url(#uniform3d)" />
                        <line x1="151" y1="220" x2="151" y2="305" stroke="#0F172A" stroke-width="1" opacity="0.4" />
                        <line x1="180" y1="220" x2="180" y2="305" stroke="#0F172A" stroke-width="1" opacity="0.4" />
                        <!-- Sepatu -->
                        <ellipse cx="151" cy="312" rx="15" ry="6" fill="#0F172A" />
                        <ellipse cx="181" cy="312" rx="15" ry="6" fill="#0F172A" />

                        <!-- Torso Baju Kejuruan PPLG Navy -->
                        <path d="M118 142 Q128 132 152 130 Q176 130 198 142 L204 218 L112 218 Z" fill="url(#shirt3d)" />
                        <path d="M180 134 Q194 138 198 142 L204 218 L186 218 Z" fill="#06122A" opacity="0.4" />

                        <!-- Sabuk -->
                        <rect x="118" y="210" width="86" height="7" rx="2" fill="#0F172A" />
                        <rect x="155" y="210" width="12" height="7" rx="1.5" fill="#475569" />

                        <!-- Kerah Baju (Putih Kontras) -->
                        <polygon points="148,130 162,148 176,130" fill="#F8FAFC" stroke="#94A3B8" stroke-width="1" />
                        <!-- Aksen Garis PPLG (cyan tipis di dada atas) -->
                        <rect x="138" y="150" width="48" height="2" rx="1" fill="#38BDF8" opacity="0.7" />

                        <!-- Leher & Kepala Proporsional Remaja -->
                        <rect x="152" y="115" width="20" height="20" rx="7" fill="url(#skin3d)" />
                        <ellipse cx="162" cy="92" rx="26" ry="28" fill="url(#skin3d)" />

                        <!-- Rambut Remaja Bervolume 3D -->
                        <path d="M134 88c-1-22 12-36 31-36 20 0 32 13 30 34-8-9-18-13-29-11-9 2-17 8-24 17-5-2-8-3-8-4z" fill="url(#hair3d)" />
                        <path d="M144 60c8-5 19-6 28-2" fill="none" stroke="#64748B" stroke-width="2" stroke-linecap="round" opacity="0.55" />

                        <!-- Mata (mengarah ke bawah, melihat laptop) & Ekspresi Tenang -->
                        <ellipse cx="152" cy="99" rx="3" ry="2.4" fill="#FFFFFF" />
                        <ellipse cx="174" cy="99" rx="3" ry="2.4" fill="#FFFFFF" />
                        <circle cx="152" cy="100.5" r="1.8" fill="#0F172A" />
                        <circle cx="174" cy="100.5" r="1.8" fill="#0F172A" />
                        <circle cx="153" cy="100" r="0.7" fill="#FFFFFF" />
                        <circle cx="175" cy="100" r="0.7" fill="#FFFFFF" />
                        <path d="M147 90c3-2 6-2 9 0M170 90c3-2 6-2 9 0" fill="none" stroke="#1E293B" stroke-width="1.8" stroke-linecap="round" />
                        <path d="M158 113c3.5 3.2 7.5 3.2 11 0" fill="none" stroke="#9A3412" stroke-width="2" stroke-linecap="round" />

                        <!-- Lengan Turun Menjangkau Sisi Laptop -->
                        <path d="M118 144 L108 175 L122 195 L138 195 L138 180 L128 165 L126 146 Z" fill="url(#shirt3d)" />
                        <path d="M198 144 L210 175 L196 195 L182 195 L182 180 L192 165 L194 146 Z" fill="url(#shirt3d)" />

                        <!-- Punggung Lid Laptop (Layar Menghadap Siswa, Terlihat dari Belakang) -->
                        <polygon points="126,148 196,148 192,188 130,188" fill="url(#lidBack3d)" stroke="#2C4A75" stroke-width="1" />
                        <polyline points="129,151 193,151" fill="none" stroke="#3B5A85" stroke-width="1" opacity="0.6" />
                        <!-- Logo Merek Timbul (tidak menyala) di Punggung Lid -->
                        <circle cx="161" cy="168" r="5" fill="#2C4A75" stroke="#1E3A5F" stroke-width="0.6" />
                        <!-- Engsel Lid (garis tipis tempat lid menempel basis) -->
                        <line x1="130" y1="188" x2="192" y2="188" stroke="#475569" stroke-width="1.5" />
                        <!-- Basis Laptop / Keyboard (Menonjol ke Bawah) -->
                        <polygon points="130,188 192,188 200,200 124,200" fill="url(#laptopBody3d)" />
                        <!-- LED Daya Menyala (penanda laptop aktif; layar ada di sisi siswa) -->
                        <circle cx="161" cy="194" r="1.6" fill="#7DD3FC" class="screen-glow" />

                        <!-- Tangan Memegang Sisi Basis Laptop -->
                        <circle cx="138" cy="192" r="7.5" fill="url(#skin3d)" class="hand-a" />
                        <circle cx="186" cy="192" r="7.5" fill="url(#skin3d)" class="hand-b" />
                    </g>

                    <!-- KARAKTER KANAN: Siswi SMK PPLG Berdiri Memegang Laptop -->
                    <g class="char-3d-right">
                        <!-- Rambut Panjang Terurai di Belakang 3D -->
                        <path d="M298 92c0-22 14-36 32-36s32 14 32 36v128c0 6-4 10-10 10h-44c-6 0-10-4-10-10z" fill="url(#hair3d)" />

                        <!-- Sepatu -->
                        <ellipse cx="321" cy="312" rx="14" ry="6" fill="#0F172A" />
                        <ellipse cx="346" cy="312" rx="14" ry="6" fill="#0F172A" />

                        <!-- Kaki (Kulit) di Bawah Rok -->
                        <path d="M310 268 L314 308 L328 308 L330 275 Z" fill="url(#skin3d)" />
                        <path d="M338 275 L340 308 L354 308 L350 268 Z" fill="url(#skin3d)" />

                        <!-- Rok Seragam SMK -->
                        <path d="M298 210 L362 210 L372 270 L288 270 Z" fill="url(#uniform3d)" />
                        <line x1="330" y1="210" x2="330" y2="270" stroke="#0F172A" stroke-width="1.5" />

                        <!-- Torso Baju Kejuruan PPLG Navy -->
                        <path d="M288 142 Q298 132 322 130 Q346 130 366 142 L372 218 L282 218 Z" fill="url(#shirt3d)" />
                        <path d="M348 134 Q362 138 366 142 L372 218 L354 218 Z" fill="#06122A" opacity="0.4" />

                        <!-- Kerah Baju (Putih Kontras) -->
                        <polygon points="318,130 332,148 346,130" fill="#F8FAFC" stroke="#94A3B8" stroke-width="1" />
                        <!-- Aksen Garis PPLG (cyan tipis di dada atas) -->
                        <rect x="308" y="150" width="48" height="2" rx="1" fill="#38BDF8" opacity="0.7" />

                        <!-- Leher & Kepala Proporsional Remaja -->
                        <rect x="322" y="115" width="20" height="20" rx="7" fill="url(#skin3d)" />
                        <ellipse cx="332" cy="92" rx="26" ry="28" fill="url(#skin3d)" />

                        <!-- Poni & Rambut Depan 3D -->
                        <path d="M304 92c1-22 13-36 30-36 17 0 28 14 27 36-8-9-18-13-28-11-10 2-19 8-29 14z" fill="url(#hair3d)" />
                        <path d="M312 62c8-4 18-5 26-2" fill="none" stroke="#64748B" stroke-width="1.8" stroke-linecap="round" opacity="0.5" />

                        <!-- Mata (mengarah ke bawah, melihat laptop) & Senyum -->
                        <ellipse cx="322" cy="99" rx="3" ry="2.4" fill="#FFFFFF" />
                        <ellipse cx="344" cy="99" rx="3" ry="2.4" fill="#FFFFFF" />
                        <circle cx="322" cy="100.5" r="1.8" fill="#0F172A" />
                        <circle cx="344" cy="100.5" r="1.8" fill="#0F172A" />
                        <circle cx="323" cy="100" r="0.7" fill="#FFFFFF" />
                        <circle cx="345" cy="100" r="0.7" fill="#FFFFFF" />
                        <path d="M317 90c3-2 6-2 9 0M340 90c3-2 6-2 9 0" fill="none" stroke="#1E293B" stroke-width="1.8" stroke-linecap="round" />
                        <path d="M327 113c3.5 3 7.5 3 11 0" fill="none" stroke="#BE123C" stroke-width="2" stroke-linecap="round" />

                        <!-- Lengan Turun Menjangkau Sisi Laptop -->
                        <path d="M288 144 L278 175 L292 195 L308 195 L308 180 L298 165 L296 146 Z" fill="url(#shirt3d)" />
                        <path d="M368 144 L378 175 L364 195 L350 195 L350 180 L360 165 L362 146 Z" fill="url(#shirt3d)" />

                        <!-- Punggung Lid Laptop (Layar Menghadap Siswa, Terlihat dari Belakang) -->
                        <polygon points="296,148 366,148 362,188 300,188" fill="url(#lidBack3d)" stroke="#2C4A75" stroke-width="1" />
                        <polyline points="299,151 363,151" fill="none" stroke="#3B5A85" stroke-width="1" opacity="0.6" />
                        <!-- Logo Merek Timbul (tidak menyala) di Punggung Lid -->
                        <circle cx="331" cy="168" r="5" fill="#2C4A75" stroke="#1E3A5F" stroke-width="0.6" />
                        <!-- Engsel Lid (garis tipis tempat lid menempel basis) -->
                        <line x1="300" y1="188" x2="362" y2="188" stroke="#475569" stroke-width="1.5" />
                        <!-- Basis Laptop / Keyboard (Menonjol ke Bawah) -->
                        <polygon points="300,188 362,188 370,200 294,200" fill="url(#laptopBody3d)" />
                        <!-- LED Daya Menyala (penanda laptop aktif; layar ada di sisi siswa) -->
                        <circle cx="331" cy="194" r="1.6" fill="#7DD3FC" class="screen-glow" style="animation-delay: -1.1s" />

                        <!-- Tangan Memegang Sisi Basis Laptop -->
                        <circle cx="308" cy="192" r="7.5" fill="url(#skin3d)" class="hand-b" />
                        <circle cx="356" cy="192" r="7.5" fill="url(#skin3d)" class="hand-a" />
                    </g>
                </svg>

                <!-- Badge & Judul Bawah -->
                <div class="relative z-10 mt-1 hidden max-w-sm sm:block">
                    <span class="inline-flex items-center gap-2 rounded-full border border-sky-200/25 bg-[#1B4A77]/80 px-3.5 py-1.5 text-[10px] font-bold uppercase tracking-[0.15em] text-sky-100 backdrop-blur-sm">
                        <span class="h-1.5 w-1.5 rounded-full bg-cyan-300"></span> SMK Jurusan PPLG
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
