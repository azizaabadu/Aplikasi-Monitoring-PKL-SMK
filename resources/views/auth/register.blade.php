<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pendaftaran Akun - PKL.ID</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }

        .strength-bar {
            transition: transform 0.35s cubic-bezier(0.22, 1, 0.36, 1), background-color 0.3s ease, box-shadow 0.3s ease, opacity 0.3s ease;
            transform-origin: left center;
        }

        .strength-badge {
            transition: color 0.25s ease, transform 0.25s ease;
        }

        .req-item {
            transition: color 0.25s ease, transform 0.25s ease;
        }
    </style>
</head>
<body class="bg-slate-100 min-h-screen flex items-center justify-center p-2">

    <!-- Container Utama: Dikecilkan ukurannya & dirapatkan secara alami -->
    <div class="w-full max-w-[960px] bg-white rounded-xl shadow-lg overflow-hidden flex flex-col lg:flex-row">
        
        <!-- PANEL KIRI: Branding & Informasi Vokasi -->
        <div class="lg:w-[37%] bg-gradient-to-b from-[#0B1E3F] via-[#0F294A] to-[#0A1833] text-white p-5 lg:p-6 flex flex-col justify-between relative overflow-hidden">
            <!-- Background Glow Effects -->
            <div class="absolute -top-20 -left-20 w-60 h-60 bg-blue-600/20 rounded-full blur-3xl pointer-events-none"></div>
            
            <!-- Top Badge -->
            <div>
                <div class="inline-flex items-center gap-1.5 bg-white/10 backdrop-blur-md border border-white/15 px-2.5 py-0.5 rounded-full text-[9px] font-medium tracking-wide text-blue-100">
                    <svg class="w-3 h-3 text-blue-400" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                    KEMENDIKBUDRISTEK REPUBLIK INDONESIA
                </div>
            </div>

            <!-- Center Logo & Platform Info -->
            <div class="my-auto py-5 flex flex-col items-center text-center">
                <!-- Logo Kotak Putih -->
                <div class="w-16 h-16 bg-white rounded-xl shadow-xl flex items-center justify-center p-2.5 mb-3.5">
                    <div class="w-full h-full bg-gradient-to-br from-blue-700 to-blue-900 rounded-lg flex items-center justify-center shadow-inner">
                        <span class="text-white font-extrabold text-sm tracking-wider">PKL</span>
                    </div>
                </div>

                <div class="inline-flex items-center gap-1.5 bg-white/10 backdrop-blur-sm px-2.5 py-0.5 rounded-full text-[9.5px] font-semibold text-blue-200 tracking-wider mb-2 border border-white/10">
                    <span class="w-1.5 h-1.5 rounded-full bg-cyan-400 animate-pulse"></span>
                    PLATFORM VOKASI NASIONAL
                </div>

                <h1 class="text-xl font-bold tracking-tight text-white mb-1">PKL.ID</h1>
                <p class="text-[11px] text-slate-300 max-w-[230px] leading-relaxed">
                    Menghubungkan Sekolah Menengah Kejuruan dengan Dunia Usaha dan Dunia Industri secara terintegrasi.
                </p>
            </div>

            <!-- Footer Kiri -->
            <div class="pt-3 border-t border-white/10 flex justify-between text-[9.5px] text-slate-400 font-medium">
                <span>Sistem Informasi Terpadu</span>
                <span>Republik Indonesia</span>
            </div>
        </div>

        <!-- PANEL KANAN: Form Pendaftaran -->
        <div class="lg:w-[63%] bg-white p-4 sm:p-5 flex flex-col justify-between">
            
            <div>
                <!-- Header Status & Judul -->
                <div class="flex flex-wrap items-center justify-between gap-2 mb-2.5 pb-2 border-b border-slate-100">
                    <div class="flex items-center gap-1.5 text-slate-800 font-bold text-xs">
                        <div class="w-5 h-5 rounded-md bg-[#0B1E3F] flex items-center justify-center text-white">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5z"/></svg>
                        </div>
                        <div>
                            <div class="leading-tight">PKL.ID</div>
                            <div class="text-[8.5px] text-slate-400 font-semibold tracking-wider">SISTEM INFORMASI PKL NASIONAL</div>
                        </div>
                    </div>
                    <div class="inline-flex items-center gap-1 bg-slate-100 text-slate-700 border border-slate-200/80 px-2 py-0.5 rounded-full text-[10px] font-semibold">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                        Server SMK Terhubung
                    </div>
                </div>

                <!-- Teks Instruksi -->
                <div class="mb-2.5">
                    <h2 class="text-xs font-bold text-slate-900">Pendaftaran Akun Portal PKL</h2>
                    <p class="text-[10.5px] text-slate-500">Pilih peran akun Anda lalu lengkapi data sesuai identitas yang berlaku.</p>
                </div>

                <!-- Step Bar Indicator -->
                <div class="grid grid-cols-2 gap-2 mb-2.5">
                    <!-- Step 1 -->
                    <div class="flex items-center gap-2 p-1.5 rounded-lg bg-slate-50 border border-slate-200/60">
                        <div class="w-5 h-5 rounded-full bg-slate-900 text-white flex items-center justify-center text-[10px] font-bold shrink-0">✓</div>
                        <div class="text-[10px] overflow-hidden">
                            <p class="font-bold text-slate-800 leading-tight">Langkah 1</p>
                            <p class="text-[9px] text-slate-500 truncate">Peran & Identitas Pengguna</p>
                        </div>
                    </div>
                    <!-- Step 2 -->
                    <div class="flex items-center gap-2 p-1.5 rounded-lg bg-[#0B1E3F] text-white">
                        <div class="w-5 h-5 rounded-full bg-sky-500 text-white flex items-center justify-center text-[10px] font-bold shrink-0">2</div>
                        <div class="text-[10px] overflow-hidden">
                            <p class="font-bold text-white leading-tight">Langkah 2</p>
                            <p class="text-[9px] text-blue-200 truncate">Akun & Kredensial Masuk</p>
                        </div>
                    </div>
                </div>

                @if ($errors->any())
                    <div role="alert" class="mb-2.5 p-2 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-[10px] font-medium">
                        <span class="font-bold block mb-0.5">Periksa kembali data pendaftaran:</span>
                        <ul class="list-disc list-inside space-y-0.5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @php $selectedPeran = old('peran', 'siswa'); @endphp

                <!-- FORM INPUT GRID -->
                <form action="{{ route('register.store') }}" method="POST" class="space-y-2">
                    @csrf
                    
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        <!-- Pilihan Peran (Tanpa Admin demi keamanan) -->
                        <div class="sm:col-span-2">
                            <label for="peranSelect" class="block text-[10px] font-semibold text-slate-700 mb-0.5">Daftar Sebagai / Peran Akun</label>
                            <select id="peranSelect" name="peran" onchange="renderRoleFields()" required class="w-full px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-[11px] font-semibold text-slate-800 focus:outline-none focus:ring-1 focus:ring-blue-600 cursor-pointer">
                                <option value="siswa" {{ $selectedPeran == 'siswa' ? 'selected' : '' }}>Siswa SMK (Praktik Kerja Lapangan)</option>
                                <option value="orang_tua" {{ $selectedPeran == 'orang_tua' ? 'selected' : '' }}>Orang Tua / Wali Siswa</option>
                                <option value="guru" {{ $selectedPeran == 'guru' ? 'selected' : '' }}>Guru Pembimbing Sekolah</option>
                                <option value="pembimbing_dudi" {{ $selectedPeran == 'pembimbing_dudi' ? 'selected' : '' }}>Pembimbing Lapangan (DUDI)</option>
                                <option value="kepala_sekolah" {{ $selectedPeran == 'kepala_sekolah' ? 'selected' : '' }}>Kepala Sekolah</option>
                            </select>
                        </div>

                        <!-- USERNAME: Selalu muncul & aktif untuk SEMUA peran -->
                        <div>
                            <label class="block text-[10px] font-semibold text-slate-700 mb-0.5">Username (Untuk Login Semua Peran)</label>
                            <div class="relative flex items-center">
                                <span class="absolute left-2.5 text-slate-400">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                </span>
                                <input type="text" name="username" value="{{ old('username') }}" placeholder="Contoh: warda_pplg" required class="w-full pl-7 pr-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-[11px] font-medium text-slate-700 focus:outline-none focus:ring-1 focus:ring-blue-600">
                            </div>
                        </div>

                        <!-- NAMA LENGKAP: Selalu muncul & aktif untuk SEMUA peran -->
                        <div>
                            <label id="labelNama" class="block text-[10px] font-semibold text-slate-700 mb-0.5">Nama Lengkap</label>
                            <div class="relative flex items-center">
                                <span class="absolute left-2.5 text-slate-400">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                </span>
                                <input type="text" id="inputNama" name="nama" value="{{ old('nama') }}" placeholder="Masukkan nama lengkap" required class="w-full pl-7 pr-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-[11px] font-medium text-slate-700 focus:outline-none focus:ring-1 focus:ring-blue-600">
                            </div>
                        </div>

                        <!-- NISN (Khusus Siswa) -->
                        <div class="role-field" data-roles="siswa">
                            <div class="flex justify-between items-center mb-0.5">
                                <label class="text-[10px] font-semibold text-slate-700">NISN (10 Digit)</label>
                                <span class="text-[9px] font-semibold text-emerald-600 bg-emerald-50 px-1 py-0.2 rounded">Khusus Siswa</span>
                            </div>
                            <div class="relative flex items-center">
                                <span class="absolute left-2.5 text-slate-400">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2"/></svg>
                                </span>
                                <input type="text" name="nisn" value="{{ old('nisn') }}" placeholder="Masukkan NISN siswa" class="w-full pl-7 pr-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-[11px] font-medium text-slate-700 focus:outline-none focus:ring-1 focus:ring-blue-600">
                            </div>
                        </div>

                        <!-- NISN Anak yang Dipantau (Khusus Orang Tua) -->
                        <div class="role-field hidden" data-roles="orang_tua">
                            <label class="block text-[10px] font-semibold text-slate-700 mb-0.5">NISN Siswa yang Dipantau</label>
                            <div class="relative flex items-center">
                                <span class="absolute left-2.5 text-slate-400">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2"/></svg>
                                </span>
                                <input type="text" name="nisn_anak" value="{{ old('nisn_anak') }}" placeholder="Masukkan NISN anak" class="w-full pl-7 pr-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-[11px] font-medium text-slate-700 focus:outline-none focus:ring-1 focus:ring-blue-600">
                            </div>
                        </div>

                        <!-- NIP (Khusus Guru & Kepala Sekolah) -->
                        <div class="role-field hidden" data-roles="guru,kepala_sekolah">
                            <label class="block text-[10px] font-semibold text-slate-700 mb-0.5">NIP (Nomor Induk Pegawai)</label>
                            <div class="relative flex items-center">
                                <span class="absolute left-2.5 text-slate-400">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2"/></svg>
                                </span>
                                <input type="text" name="nip" value="{{ old('nip') }}" placeholder="Masukkan NIP" class="w-full pl-7 pr-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-[11px] font-medium text-slate-700 focus:outline-none focus:ring-1 focus:ring-blue-600">
                            </div>
                        </div>

                        <!-- Asal Sekolah (Siswa, Guru, Kepala Sekolah) -->
                        <div class="role-field" data-roles="siswa,guru,kepala_sekolah">
                            <label class="block text-[10px] font-semibold text-slate-700 mb-0.5">Asal Sekolah (SMK)</label>
                            <div class="relative flex items-center">
                                <span class="absolute left-2.5 text-slate-400">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                                </span>
                                <input type="text" name="sekolah" value="{{ old('sekolah') }}" placeholder="Masukkan nama asal sekolah" class="w-full pl-7 pr-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-[11px] font-medium text-slate-700 focus:outline-none focus:ring-1 focus:ring-blue-600">
                            </div>
                        </div>

                        <!-- Konsentrasi Keahlian / Jurusan (Khusus Siswa) -->
                        <div class="role-field" data-roles="siswa">
                            <label class="block text-[10px] font-semibold text-slate-700 mb-0.5">Konsentrasi Keahlian / Jurusan</label>
                            <div class="relative flex items-center">
                                <span class="absolute left-2.5 text-slate-400 pointer-events-none">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4"/></svg>
                                </span>
                                <select name="jurusan" class="w-full pl-7 pr-7 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-[11px] font-medium text-slate-700 appearance-none truncate focus:outline-none focus:ring-1 focus:ring-blue-600 cursor-pointer">
                                    <option value="" disabled {{ old('jurusan') ? '' : 'selected' }}>Pilih jurusan</option>
                                    <option value="PPLG" {{ old('jurusan') == 'PPLG' ? 'selected' : '' }}>PPLG (Pengembangan Perangkat Lunak & Gim)</option>
                                    <option value="TJKT" {{ old('jurusan') == 'TJKT' ? 'selected' : '' }}>TJKT (Teknik Jaringan Komputer & Telekomunikasi)</option>
                                    <option value="DKV" {{ old('jurusan') == 'DKV' ? 'selected' : '' }}>DKV (Desain Komunikasi Visual)</option>
                                    <option value="AKL" {{ old('jurusan') == 'AKL' ? 'selected' : '' }}>AKL (Akuntansi dan Keuangan Lembaga)</option>
                                    <option value="MPLB" {{ old('jurusan') == 'MPLB' ? 'selected' : '' }}>MPLB (Manajemen Perkantoran & Layanan Bisnis)</option>
                                    <option value="BDP" {{ old('jurusan') == 'BDP' ? 'selected' : '' }}>PM (Pemasaran / Bisnis Digital)</option>
                                    <option value="TO" {{ old('jurusan') == 'TO' ? 'selected' : '' }}>TO (Teknik Otomotif)</option>
                                    <option value="TE" {{ old('jurusan') == 'TE' ? 'selected' : '' }}>TE (Teknik Elektronika)</option>
                                </select>
                                <span class="absolute right-2.5 text-slate-400 pointer-events-none">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                </span>
                            </div>
                        </div>

                        <!-- Kelas / Rombongan Belajar (Khusus Siswa) -->
                        <div class="role-field" data-roles="siswa">
                            <label class="block text-[10px] font-semibold text-slate-700 mb-0.5">Kelas / Rombongan Belajar</label>
                            <div class="relative flex items-center">
                                <span class="absolute left-2.5 text-slate-400">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                                </span>
                                <input type="text" name="kelas" value="{{ old('kelas') }}" placeholder="Contoh: XII PPLG 1" class="w-full pl-7 pr-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-[11px] font-medium text-slate-700 focus:outline-none focus:ring-1 focus:ring-blue-600">
                            </div>
                        </div>

                        <!-- Nama Instansi / DUDI (Khusus Pembimbing DUDI) -->
                        <div class="role-field hidden" data-roles="pembimbing_dudi">
                            <label class="block text-[10px] font-semibold text-slate-700 mb-0.5">Nama Perusahaan / Instansi (DUDI)</label>
                            <div class="relative flex items-center">
                                <span class="absolute left-2.5 text-slate-400">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                                </span>
                                <input type="text" name="nama_dudi" value="{{ old('nama_dudi') }}" placeholder="Contoh: PT Solusi Teknologi" class="w-full pl-7 pr-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-[11px] font-medium text-slate-700 focus:outline-none focus:ring-1 focus:ring-blue-600">
                            </div>
                        </div>

                        <!-- Alamat (Orang Tua & Pembimbing DUDI) -->
                        <div class="role-field hidden" data-roles="orang_tua,pembimbing_dudi">
                            <label class="block text-[10px] font-semibold text-slate-700 mb-0.5">Alamat</label>
                            <input type="text" name="alamat" value="{{ old('alamat') }}" placeholder="Masukkan alamat lengkap" class="w-full px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-[11px] font-medium text-slate-700 focus:outline-none focus:ring-1 focus:ring-blue-600">
                        </div>

                        <!-- NOMOR WHATSAPP: Selalu muncul untuk SEMUA peran -->
                        <div>
                            <div class="flex justify-between items-center mb-0.5">
                                <label class="text-[10px] font-semibold text-slate-700">Nomor WhatsApp Aktif</label>
                                <span class="text-[9px] text-slate-400">Kontak</span>
                            </div>
                            <div class="flex">
                                <span class="inline-flex items-center px-2 bg-slate-100 border border-r-0 border-slate-200 rounded-l-lg text-[10.5px] font-semibold text-slate-600">+62</span>
                                <input type="text" name="no_wa" value="{{ old('no_wa') }}" placeholder="812xxxxxxxx" class="w-full px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-r-lg text-[11px] font-medium text-slate-700 focus:outline-none focus:ring-1 focus:ring-blue-600">
                            </div>
                        </div>

                        <!-- ALAMAT EMAIL: Selalu muncul untuk SEMUA peran -->
                        <div class="sm:col-span-2">
                            <div class="flex justify-between items-center mb-0.5">
                                <label class="text-[10px] font-semibold text-slate-700">Alamat Email Aktif</label>
                                <span class="text-[9px] font-semibold text-teal-600">Digunakan untuk Masuk</span>
                            </div>
                            <div class="relative flex items-center">
                                <span class="absolute left-2.5 text-slate-400">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 12a4 4 0 10-8 0 4 4 0 008 0zm0 0v1.5a2.5 2.5 0 005 0V12a9 9 0 10-9 9m4.5-1.206a8.959 8.959 0 01-4.5 1.207"/></svg>
                                </span>
                                <input type="email" name="email" value="{{ old('email') }}" placeholder="Masukkan email aktif" required class="w-full pl-7 pr-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-[11px] font-medium text-slate-700 focus:outline-none focus:ring-1 focus:ring-blue-600">
                            </div>
                        </div>

                        <!-- KATA SANDI BARU: Selalu muncul untuk SEMUA peran -->
                        <div>
                            <label class="block text-[10px] font-semibold text-slate-700 mb-0.5">Kata Sandi Baru</label>
                            <div class="relative flex items-center">
                                <span class="absolute left-2.5 text-slate-400">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                </span>
                                <input type="password" id="password" name="password" oninput="updatePasswordStrength()" placeholder="Buat kata sandi" required class="w-full pl-7 pr-7 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-[11px] font-medium text-slate-700 focus:outline-none focus:ring-1 focus:ring-blue-600">
                                <button type="button" onclick="togglePass()" class="absolute right-2 text-slate-400 hover:text-slate-600 cursor-pointer">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                </button>
                            </div>
                        </div>

                        <!-- KONFIRMASI KATA SANDI: Selalu muncul untuk SEMUA peran -->
                        <div>
                            <label class="block text-[10px] font-semibold text-slate-700 mb-0.5">Konfirmasi Kata Sandi</label>
                            <div class="relative flex items-center">
                                <span class="absolute left-2.5 text-slate-400">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                </span>
                                <input type="password" id="password_confirmation" name="password_confirmation" placeholder="Ulangi kata sandi" required class="w-full pl-7 pr-7 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-[11px] font-medium text-slate-700 focus:outline-none focus:ring-1 focus:ring-blue-600">
                                <span class="absolute right-2 text-emerald-500">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Indikator Kekuatan Sandi Real-Time & Beranimasi -->
                    <div id="strengthBox" class="bg-slate-50 border border-slate-200/80 p-2 rounded-lg transition-colors duration-300">
                        <div class="flex justify-between items-center text-[9.5px] font-bold mb-1">
                            <span class="text-slate-500 tracking-wider">
                                KEKUATAN SANDI: <span id="strengthLabel" class="strength-badge text-slate-400">BELUM DIISI</span>
                            </span>
                            <span id="strengthPercent" class="strength-badge text-slate-400">0%</span>
                        </div>
                        <div class="grid grid-cols-4 gap-1 mb-1.5 overflow-hidden">
                            <div class="h-1 bg-slate-200 rounded-full overflow-hidden">
                                <div id="bar-1" class="strength-bar h-full w-full bg-slate-300 rounded-full scale-x-0"></div>
                            </div>
                            <div class="h-1 bg-slate-200 rounded-full overflow-hidden">
                                <div id="bar-2" class="strength-bar h-full w-full bg-slate-300 rounded-full scale-x-0"></div>
                            </div>
                            <div class="h-1 bg-slate-200 rounded-full overflow-hidden">
                                <div id="bar-3" class="strength-bar h-full w-full bg-slate-300 rounded-full scale-x-0"></div>
                            </div>
                            <div class="h-1 bg-slate-200 rounded-full overflow-hidden">
                                <div id="bar-4" class="strength-bar h-full w-full bg-slate-300 rounded-full scale-x-0"></div>
                            </div>
                        </div>
                        <div class="flex flex-wrap gap-x-3 gap-y-0.5 text-[9px] font-medium">
                            <span id="req-length" class="req-item text-slate-400">○ Min. 8 karakter</span>
                            <span id="req-symbol" class="req-item text-slate-400">○ Angka &amp; Simbol</span>
                            <span id="req-case" class="req-item text-slate-400">○ Huruf Besar &amp; Kecil</span>
                        </div>
                    </div>

                    <!-- Checkbox Persetujuan -->
                    <div class="flex items-start gap-1.5">
                        <input type="checkbox" id="terms" name="terms" required class="mt-0.5 rounded border-slate-300 text-[#0B1E3F]">
                        <label for="terms" class="text-[9.5px] text-slate-600 leading-tight">
                            Saya menyatakan kebenaran data di atas, menyetujui <a href="#" class="text-slate-900 font-semibold underline">Ketentuan Layanan</a>, <a href="#" class="text-slate-900 font-semibold underline">Kebijakan Privasi</a>, serta bersedia mematuhi <span class="font-semibold text-slate-800">Pakta Integritas PKL</span>.
                        </label>
                    </div>

                    <button type="submit" class="w-full bg-[#0B1E3F] hover:bg-slate-900 text-white py-2 px-3 rounded-lg text-[11px] font-bold tracking-wide transition shadow-md flex items-center justify-center gap-1.5 cursor-pointer">
                        Daftar Akun Sekarang 
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                    </button>
                </form>

                <div class="text-center mt-2">
                    <p class="text-[10px] text-slate-500">
                        Sudah memiliki akun PKL terverifikasi? <a href="{{ route('login') }}" class="text-slate-900 font-bold underline">Masuk ke Login</a>
                    </p>
                </div>
            </div>

            <!-- Footer Bawah Lengkap Utuh -->
            <div class="mt-2.5 pt-2 border-t border-slate-100 flex flex-col items-center gap-1">
                <div class="flex flex-wrap items-center justify-center gap-2.5 text-[9px] text-slate-500 font-medium">
                    <span class="flex items-center gap-1"><svg class="w-2.5 h-2.5 text-teal-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg> Didukung 5.000+ DUDI</span>
                    <span class="text-slate-300">•</span>
                    <span class="flex items-center gap-1"><svg class="w-2.5 h-2.5 text-teal-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg> Enkripsi SSL 256-bit</span>
                    <span class="text-slate-300">•</span>
                    <span class="flex items-center gap-1"><svg class="w-2.5 h-2.5 text-teal-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg> Sinkronisasi Dapodik Harian</span>
                </div>

                <div class="text-center text-[8.5px] text-slate-400">
                    <p>© 2025 PKL.ID • Direktorat Sekolah Menengah Kejuruan Kemendikbudristek RI</p>
                    <div class="flex justify-center gap-2 mt-0.5 font-medium">
                        <a href="#" class="hover:underline">Bantuan Pendaftaran</a>
                        <span>•</span>
                        <a href="#" class="hover:underline">Panduan Siswa SMK</a>
                        <span>•</span>
                        <a href="#" class="hover:underline">Call Center Vokasi</a>
                    </div>
                </div>
            </div>

        </div>

    </div>

    <script>
        function togglePass() {
            const p1 = document.getElementById('password');
            const p2 = document.getElementById('password_confirmation');
            const type = p1.type === 'password' ? 'text' : 'password';
            p1.type = type;
            p2.type = type;
        }

        function updatePasswordStrength() {
            const val = document.getElementById('password').value || '';
            const labelEl = document.getElementById('strengthLabel');
            const percentEl = document.getElementById('strengthPercent');
            const boxEl = document.getElementById('strengthBox');
            const bars = [
                document.getElementById('bar-1'),
                document.getElementById('bar-2'),
                document.getElementById('bar-3'),
                document.getElementById('bar-4')
            ];

            const reqLength = document.getElementById('req-length');
            const reqSymbol = document.getElementById('req-symbol');
            const reqCase = document.getElementById('req-case');

            const hasLength = val.length >= 8;
            const hasNumberAndSymbol = /\d/.test(val) && /[^A-Za-z0-9]/.test(val);
            const hasMixedCase = /[a-z]/.test(val) && /[A-Z]/.test(val);

            function setReqStyle(el, text, met, palette) {
                el.textContent = (met ? '✓ ' : '○ ') + text;
                if (val.length === 0) {
                    el.className = 'req-item text-slate-400';
                } else if (met) {
                    el.className = `req-item ${palette.activeText} font-semibold`;
                } else {
                    el.className = `req-item ${palette.inactiveText}`;
                }
            }

            if (val.length === 0) {
                labelEl.textContent = 'BELUM DIISI';
                percentEl.textContent = '0%';
                labelEl.className = 'strength-badge text-slate-400';
                percentEl.className = 'strength-badge text-slate-400';
                boxEl.className = 'bg-slate-50 border border-slate-200/80 p-2 rounded-lg transition-colors duration-300';

                bars.forEach((bar) => {
                    bar.className = 'strength-bar h-full w-full bg-slate-300 rounded-full scale-x-0';
                });

                setReqStyle(reqLength, 'Min. 8 karakter', false, {});
                setReqStyle(reqSymbol, 'Angka & Simbol', false, {});
                setReqStyle(reqCase, 'Huruf Besar & Kecil', false, {});
                return;
            }

            const metCount = [hasLength, hasNumberAndSymbol, hasMixedCase].filter(Boolean).length;

            let activeBars = 1;
            let percent = '25%';
            let labelText = 'LEMAH';
            let colorClass = 'bg-rose-500';
            let glowClass = 'shadow-[0_0_8px_rgba(244,63,94,0.45)]';
            let badgeClass = 'text-rose-600';
            let boxBorderClass = 'bg-rose-50/40 border-rose-200/80';
            let palette = { activeText: 'text-emerald-600', inactiveText: 'text-rose-500' };

            if (metCount === 3) {
                activeBars = 4;
                percent = '100%';
                labelText = 'SANGAT KUAT';
                colorClass = 'bg-emerald-500';
                glowClass = 'shadow-[0_0_8px_rgba(16,185,129,0.5)]';
                badgeClass = 'text-emerald-600';
                boxBorderClass = 'bg-emerald-50/40 border-emerald-200/80';
                palette = { activeText: 'text-emerald-600', inactiveText: 'text-rose-500' };
            } else if (metCount === 2) {
                activeBars = 3;
                percent = '70%';
                labelText = 'MENDEKATI KUAT';
                colorClass = 'bg-amber-400';
                glowClass = 'shadow-[0_0_8px_rgba(251,191,36,0.45)]';
                badgeClass = 'text-amber-600';
                boxBorderClass = 'bg-amber-50/40 border-amber-200/80';
                palette = { activeText: 'text-amber-600', inactiveText: 'text-amber-500/80' };
            } else if (metCount === 1 && val.length >= 4) {
                activeBars = 2;
                percent = '45%';
                labelText = 'MASIH KURANG';
                colorClass = 'bg-amber-400';
                glowClass = 'shadow-[0_0_8px_rgba(251,191,36,0.35)]';
                badgeClass = 'text-amber-600';
                boxBorderClass = 'bg-amber-50/30 border-amber-200/70';
                palette = { activeText: 'text-amber-600', inactiveText: 'text-rose-500' };
            }

            labelEl.textContent = labelText;
            percentEl.textContent = percent;
            labelEl.className = `strength-badge ${badgeClass}`;
            percentEl.className = `strength-badge ${badgeClass}`;
            boxEl.className = `p-2 rounded-lg border transition-colors duration-300 ${boxBorderClass}`;

            bars.forEach((bar, idx) => {
                if (idx < activeBars) {
                    bar.className = `strength-bar h-full w-full ${colorClass} ${glowClass} rounded-full scale-x-100`;
                } else {
                    bar.className = 'strength-bar h-full w-full bg-slate-300 rounded-full scale-x-0';
                }
            });

            setReqStyle(reqLength, 'Min. 8 karakter', hasLength, palette);
            setReqStyle(reqSymbol, 'Angka & Simbol', hasNumberAndSymbol, palette);
            setReqStyle(reqCase, 'Huruf Besar & Kecil', hasMixedCase, palette);
        }

        function renderRoleFields() {
            const peran = document.getElementById('peranSelect').value;
            const fields = document.querySelectorAll('.role-field');

            fields.forEach((field) => {
                const allowedRoles = (field.getAttribute('data-roles') || '').split(',');
                const isAllowed = allowedRoles.includes(peran);

                field.classList.toggle('hidden', !isAllowed);
                field.querySelectorAll('input, select').forEach((el) => {
                    el.disabled = !isAllowed;
                });
            });

            const labelNama = document.getElementById('labelNama');
            const inputNama = document.getElementById('inputNama');
            if (peran === 'orang_tua') {
                labelNama.textContent = 'Nama Lengkap Orang Tua / Wali';
                inputNama.placeholder = 'Masukkan nama orang tua / wali';
            } else if (peran === 'pembimbing_dudi') {
                labelNama.textContent = 'Nama Pembimbing Lapangan';
                inputNama.placeholder = 'Masukkan nama pembimbing DUDI';
            } else {
                labelNama.textContent = 'Nama Lengkap';
                inputNama.placeholder = 'Masukkan nama lengkap';
            }
        }

        document.addEventListener('DOMContentLoaded', () => {
            renderRoleFields();
            updatePasswordStrength();
        });
    </script>
</body>
</html>