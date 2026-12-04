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
    </style>
</head>
<body class="min-h-screen bg-slate-100 text-slate-900 antialiased flex items-center justify-center p-4 sm:p-6">
    <div class="w-full max-w-5xl bg-white rounded-3xl shadow-2xl overflow-hidden grid grid-cols-1 lg:grid-cols-2 border border-slate-200/80">

        <!-- PANEL KIRI: Branding PKL.ID -->
        <section class="bg-gradient-to-br from-[#061833] via-[#0B254B] to-[#081C3A] text-white p-7 sm:p-10 flex flex-col justify-between relative overflow-hidden min-h-[420px] lg:min-h-[640px]">
            <div class="absolute -left-24 -top-24 w-72 h-72 bg-sky-500/15 rounded-full blur-3xl pointer-events-none"></div>
            <div class="absolute -right-24 -bottom-24 w-72 h-72 bg-blue-600/15 rounded-full blur-3xl pointer-events-none"></div>

            <!-- Badge Atas -->
            <div class="relative z-10">
                <span class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-white/10 border border-white/15 text-[10px] font-semibold tracking-wider uppercase text-slate-200 backdrop-blur-sm">
                    <i class="fa-solid fa-shield-halved text-sky-300 text-xs" aria-hidden="true"></i>
                    KEMENTERIAN PENDIDIKAN, KEBUDAYAAN, RISET, DAN TEKNOLOGI
                </span>
            </div>

            <!-- Logo & Judul Tengah -->
            <div class="relative z-10 my-auto py-10 flex flex-col items-center text-center">
                <div class="w-36 h-36 sm:w-44 sm:h-44 rounded-3xl bg-white shadow-2xl shadow-slate-950/50 flex flex-col items-center justify-center p-5 mb-7 ring-1 ring-white/40">
                    <svg viewBox="0 0 120 120" class="w-24 h-24 sm:w-28 sm:h-28" aria-hidden="true">
                        <defs>
                            <linearGradient id="pklBlueA" x1="0%" y1="0%" x2="100%" y2="100%">
                                <stop offset="0%" stop-color="#38BDF8" />
                                <stop offset="100%" stop-color="#1E40AF" />
                            </linearGradient>
                            <linearGradient id="pklBlueB" x1="100%" y1="0%" x2="0%" y2="100%">
                                <stop offset="0%" stop-color="#1D4ED8" />
                                <stop offset="100%" stop-color="#0F172A" />
                            </linearGradient>
                        </defs>
                        <rect x="30" y="30" width="60" height="60" rx="10" transform="rotate(45 60 60)" fill="none" stroke="url(#pklBlueA)" stroke-width="9" />
                        <rect x="40" y="40" width="40" height="40" rx="7" transform="rotate(45 60 60)" fill="none" stroke="url(#pklBlueB)" stroke-width="7" />
                        <path d="M22 60 L44 38 M76 82 L98 60 M60 22 L82 44 M38 76 L60 98" stroke="#38BDF8" stroke-width="4" stroke-linecap="round" opacity="0.7" />
                        <text x="60" y="66" text-anchor="middle" font-family="Plus Jakarta Sans, sans-serif" font-weight="900" font-size="22" fill="#0F2444" letter-spacing="1">PKL</text>
                    </svg>
                    <span class="text-[7px] font-bold tracking-[0.18em] text-slate-400 uppercase mt-1">INNOVATION THROUGH GEOMETRY</span>
                </div>

                <h2 class="text-3xl font-extrabold tracking-tight text-white">PKL.ID</h2>

                <span class="inline-flex items-center gap-2 mt-3 px-4 py-1.5 rounded-full bg-sky-400/15 border border-sky-400/25 text-sky-300 text-[11px] font-bold tracking-[0.14em] uppercase">
                    <span class="w-2 h-2 rounded-full bg-cyan-400"></span>
                    PLATFORM VOKASI NASIONAL
                </span>

                <p class="mt-4 text-xs sm:text-sm text-slate-300 max-w-sm leading-relaxed">
                    Menghubungkan Sekolah Menengah Kejuruan dengan Dunia Usaha dan Dunia Industri secara terintegrasi.
                </p>
            </div>

            <!-- Footer Kiri -->
            <div class="relative z-10 pt-4 border-t border-white/10 flex items-center justify-between text-[11px] text-slate-400 font-medium">
                <span>Sistem Informasi Terpadu</span>
                <span>Republik Indonesia</span>
            </div>
        </section>

        <!-- PANEL KANAN: Form Masuk -->
        <section class="bg-white p-6 sm:p-10 lg:px-12 lg:py-9 flex flex-col justify-between">
            <div class="max-w-md w-full mx-auto space-y-5 my-auto">

                <!-- Header Brand Mini -->
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-slate-50 border border-slate-200 shadow-xs flex items-center justify-center shrink-0">
                        <svg viewBox="0 0 64 64" class="w-7 h-7" aria-hidden="true">
                            <rect x="16" y="16" width="32" height="32" rx="6" transform="rotate(45 32 32)" fill="none" stroke="#1E40AF" stroke-width="5" />
                            <text x="32" y="36" text-anchor="middle" font-family="Plus Jakarta Sans, sans-serif" font-weight="900" font-size="11" fill="#0F2444">PKL</text>
                        </svg>
                    </div>
                    <div>
                        <div class="text-sm font-extrabold text-slate-900 leading-none">PKL.ID</div>
                        <div class="text-[10px] font-bold text-slate-400 uppercase tracking-wider mt-1">SISTEM INFORMASI PKL NASIONAL</div>
                    </div>
                </div>

                <!-- Judul Sambutan -->
                <div class="space-y-1.5 pt-1">
                    <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Selamat Datang Kembali!</h1>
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
                <form action="{{ route('login.store') }}" method="POST" class="space-y-4">
                    @csrf

                    <!-- Pilih Peran -->
                    <div>
                        <label for="peran" class="block text-xs font-bold text-slate-700 mb-1.5">Masuk Sebagai / Peran Akun</label>
                        <div class="relative">
                            <i class="fa-regular fa-id-badge text-slate-400 text-sm absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true"></i>
                            <select id="peran" name="peran" required class="w-full appearance-none rounded-xl border border-slate-200 bg-white pl-10 pr-9 py-2.5 text-xs font-semibold text-slate-800 focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-500/15 transition">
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
                            <input id="username" name="username" type="text" value="{{ old('username') }}" maxlength="255" autocomplete="username" placeholder="Contoh: 0058291823" required class="w-full rounded-xl border border-slate-200 bg-white pl-10 pr-3.5 py-2.5 text-xs font-semibold text-slate-800 placeholder:text-slate-400 focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-500/15 transition">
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
                            <input id="password" name="password" type="password" autocomplete="current-password" placeholder="••••••••••••" required class="w-full rounded-xl border border-slate-200 bg-white pl-10 pr-10 py-2.5 text-xs font-semibold text-slate-800 placeholder:text-slate-400 focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-500/15 transition">
                            <button type="button" id="togglePasswordBtn" aria-label="Tampilkan atau sembunyikan kata sandi" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-700 p-1">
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
                    <button type="submit" class="w-full py-3 rounded-xl bg-[#0F2444] hover:bg-[#17335E] text-white text-xs font-bold shadow-md shadow-slate-900/10 transition flex items-center justify-center gap-2 focus:outline-none focus:ring-2 focus:ring-sky-500 focus:ring-offset-2">
                        <span>Masuk ke Dashboard</span>
                        <i class="fa-solid fa-arrow-right text-[11px]" aria-hidden="true"></i>
                    </button>
                </form>

                <!-- Registrasi Admin Pertama (Hanya muncul jika $canRegisterAdmin & peran admin dipilih) -->
                @if ($canRegisterAdmin)
                    <template id="admin-registration-tab-template">
                        <div id="admin-registration-tab" class="rounded-xl border border-slate-200 bg-slate-50/70 px-4 py-3 flex items-center justify-between gap-3">
                            <div>
                                <div class="text-xs font-bold text-slate-800">Belum memiliki akun Admin PKL?</div>
                                <div class="text-[11px] text-slate-500">Daftarkan akun administrator pertama sekolah</div>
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
                <div id="kendala-kredensial" class="rounded-xl border border-slate-200/80 bg-slate-50/80 p-3.5 flex items-start gap-3">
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
            <div class="max-w-md w-full mx-auto pt-6 mt-4 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 text-[10px] text-slate-400">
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
