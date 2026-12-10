# Konsep Arsitektur Multi-Tenant: Aplikasi Monitoring PKL SMK

Dokumen ini merancang transformasi aplikasi Monitoring PKL SMK dari satu sekolah menjadi banyak SMK dalam satu platform (multi-tenant), dengan DUDI sebagai mitra bersama lintas sekolah. Dokumen ini adalah acuan semua tahap pengerjaan. Bagian 8 (Keputusan Final) mengalahkan bagian lain jika ada pertentangan.

## Status saat ini

- Tahap 1–4 telah diterapkan dan diuji: tabel sekolah dan kemitraan tersedia, data lama di-backfill ke SMK Negeri 1 Batam (NPSN 10403982), scoping tenant berjalan, dan constraint sekolah serta unique komposit diterapkan.
  - Audit route Tahap 5 menemukan seluruh route berautentikasi/ber-role memakai `ResolveTenant`; tes memeriksa seluruh route tersebut secara dinamis. Cakupan uji akses lintas sekolah tetap per fitur dan belum membangkitkan request untuk setiap kombinasi route-parameter.
- Email unik per sekolah, sementara username tetap unik global.
- MySQL memakai trigger untuk memastikan `users.sekolah_id` wajib bagi semua peran selain `pembimbing_dudi`; SQLite memakai trigger SQLite.
- Kuota disimpan per kombinasi sekolah, DUDI, dan periode. `dudis.kuota` tetap ada untuk kompatibilitas data lama dan tidak boleh ditulis oleh kode aplikasi baru.
  - Foto logbook baru memakai disk privat dan route yang memeriksa pemilik jurnal. Foto logbook lama di disk publik tetap dapat diakses langsung sampai dipindahkan dengan perintah `app:secure-legacy-logbook-photos`; jalankan sesuai petunjuk README setelah backup.
- Empat halaman prototipe yang belum memiliki sumber data sekarang menampilkan keadaan kosong, tanpa nama atau angka contoh.
- Laravel menyajikan disk `local` lewat URL bertanda tangan. Boost browser logging dinonaktifkan secara default selain lingkungan lokal dan dapat diaktifkan eksplisit lewat `BOOST_ENABLED`.
  - Belum ada pemeriksaan browser manual untuk Tahap 5; verifikasi yang tercatat adalah test otomatis dan audit route/source.

---

## 1. Latar Belakang dan Kondisi Saat Ini

- Ada 6 peran pada `App\Models\User`: `admin`, `kepala_sekolah`, `guru`, `pembimbing_dudi`, `siswa`, `orang_tua`. Kolom peran di tabel `users` bernama `peran` (enum), bukan `role`.
- Data operasional (`gurus`, `siswas`, `periode_pkl`, `jurusan`, `penempatans`, `absensis`, `jurnals`, `penilaians`, `pemberitahuan`, `rubrik_penilaians`) masih diasumsikan milik satu sekolah.
- Identitas sekolah di beberapa layout Blade masih ditulis statis (nama sekolah dan NPSN).
- Tabel `siswas` punya kolom teks `asal_sekolah`, dan portal DUDI sudah memfilter siswa berdasarkan asal sekolah.
- Satu DUDI sudah bisa punya lebih dari satu akun login (tabel `dudi_user`).

Teks `asal_sekolah` saja tidak cukup untuk banyak sekolah karena:
1. Tidak ada batas isolasi data. Admin, guru, atau kepala sekolah SMK A berisiko melihat atau mengubah data SMK B.
2. Aturan unik saat ini bersifat global (`siswas.nis`, `gurus.nip`, `jurusan.nama_jurusan`, `rubrik_penilaians`), padahal tiap sekolah punya data sendiri.
3. Kuota DUDI, rubrik penilaian, dan pemberitahuan internal harus berdiri sendiri per sekolah.

---

## 2. Model Arsitektur

Dipilih: **satu database dengan isolasi per baris (`sekolah_id`)**.

| Aspek | Satu database + `sekolah_id` | Database per tenant |
| :--- | :--- | :--- |
| Biaya dan infrastruktur | Rendah | Tinggi |
| Migrasi | Sekali untuk semua | Harus ke setiap database |
| DUDI lintas sekolah | Mudah, satu query | Sulit, butuh database pusat |
| Isolasi | Logis (constraint, scope, policy, test) | Fisik |

Alasan: DUDI adalah mitra bersama yang menerima siswa dari beberapa sekolah, dan hosting tetap sederhana. Isolasi ditegakkan lewat constraint database, global scope Eloquent, middleware, policy, dan test otomatis.

---

## 3. Klasifikasi Data

### A. Data master tenant
- **`sekolahs`** (tabel baru): `id`, `nama_sekolah`, `npsn` (unik), `alamat`, `kabupaten_kota`, `telepon`, `email`, `logo_path`, `aktif`, `timestamps`.
- Tidak ada peran `super_admin` pada tahap ini. Sekolah dibuat oleh admin yang mendaftar sendiri (lihat bagian 4 dan 8).

### B. Data milik sekolah (wajib `sekolah_id`)
Setiap sekolah hanya boleh membaca dan mengubah baris dengan `sekolah_id` miliknya.

- `users`: wajib `sekolah_id` untuk `admin`, `kepala_sekolah`, `guru`, `siswa`, `orang_tua`. Boleh kosong hanya untuk `pembimbing_dudi`.
- `jurusan`: unik `(sekolah_id, nama_jurusan)`
- `periode_pkl`
- `gurus`: unik `(sekolah_id, nip)`
- `siswas`: unik `(sekolah_id, nis)`
- `orang_tuas`
- `pilihan_mitras`
- `penempatans`
- `absensis`
- `jurnals`: unik `(siswa_id, tanggal)` tetap
- `kunjungan_monitorings`
- `penilaians`
- `rubrik_penilaians`: unik `(sekolah_id, komponen, nilai_min)`
- `pemberitahuan`
- `sertifikat_dudi`
- Data MoU per sekolah dipindah ke `dudi_sekolah`. Tabel `mitra_dudis` saat ini kosong dan tidak punya relasi ke `dudis`, jadi tidak dipakai sebagai kemitraan.

Tabel yang hanya mengikuti `user_id` tidak perlu `sekolah_id` sendiri: `notifikasi_dibaca`, `pemberitahuan_dibaca`, `dudi_menu_dibaca`, `dudi_profile_histories`, `sessions`.

### C. Data mitra industri lintas sekolah
- **`dudis`**: profil perusahaan (`nama_dudi`, `bidang_usaha`, `alamat`, `pimpinan`, `kontak`, `aktif`, dan seterusnya). Tidak punya `sekolah_id`. Kolom tambahan:
  - `dibuat_oleh_sekolah_id`: sekolah pembuat profil.
  - `nomor_identitas_usaha`: nullable, unik.
  - `nama_normalisasi`: huruf kecil, tanpa tanda baca dan spasi ganda, awalan badan usaha (PT, CV) dihilangkan, terindeks. Dipakai untuk pencarian dan deteksi kemiripan.
- **`dudi_user`**: satu DUDI boleh punya banyak akun login. Satu akun login hanya terhubung ke satu DUDI.
- **`dudi_sekolah`** (pivot kemitraan): `dudi_id`, `sekolah_id`, `status` (`menunggu`, `aktif`, `ditolak`, `dibatalkan`), data MoU per sekolah, tanggal, `dibuat_oleh`. Unik pada `(sekolah_id, dudi_id)`.
- **`dudi_kuotas`**: kuota per `(sekolah_id, dudi_id, periode_pkl_id)`. Kolom global `dudis.kuota` tidak dihapus tetapi tidak dipakai kode baru. Unique lama `(dudi_id, periode_pkl_id)` diganti komposit dengan `sekolah_id`.
- **`dudi_partnership_requests`** dan **`dudi_cancellation_requests`**: wajib mencatat `sekolah_id` pengaju.
- **`dudi_feedback`**: mencatat `sekolah_id` agar masukan untuk sekolah hanya diterima Guru, Kepala Sekolah, dan Admin sekolah terkait.

---

## 4. Autentikasi dan Identitas Pengguna

1. **Username** unik secara global (`users.username` unique). Login tetap Role + Username + Password dalam satu halaman untuk semua peran. Pesan gagal selalu sama: "Role, username, atau password salah". Akun nonaktif ditolak. Untuk peran terikat sekolah, sekolah nonaktif juga ditolak. Tidak ada login Google atau Belajar.id.
2. **Pembuatan akun**:
   - Admin mendaftar sendiri lewat tab "Daftar", yang hanya muncul saat peran Admin dipilih dan ditegakkan di backend (403 untuk peran lain). Wajib `ADMIN_REGISTRATION_CODE`. Registrasi membuat sekolah baru dan akun admin dalam satu transaksi.
   - Form registrasi: nama sekolah, NPSN, alamat, kontak, nama, username, password, konfirmasi password.
   - Admin sekolah hanya bisa membuat, melihat, mengedit, mereset password, dan menonaktifkan akun dengan `sekolah_id` miliknya. Satu sekolah boleh punya beberapa admin.
   - Peran lain (siswa, orang tua, guru, kepala sekolah, DUDI) tidak bisa mendaftar sendiri. Admin membuat akun lalu memberikan username, password, dan peran.
3. **Pembimbing DUDI**: `sekolah_id` kosong, terhubung ke DUDI lewat `dudi_user`. Di portal DUDI, penempatan, presensi, logbook, dan penilaian dikelompokkan per sekolah dan bisa difilter per sekolah mitra.
4. **Orang tua** terikat satu sekolah. Anak di dua sekolah berarti dua akun.
5. `sekolah_id` selalu diambil dari akun di server, tidak pernah dari input client.

---

## 5. Mekanisme Isolasi Data di Laravel

### Lapisan 1: Konteks tenant (`TenantContext`)
- Service `App\Support\TenantContext` (scoped per request) menyimpan `sekolahId` aktif.
- Middleware `ResolveTenant`: jika user punya `sekolah_id`, konteks dikunci ke nilai itu. Jika sekolah nonaktif, sesi ditolak dengan pesan jelas.
- Jika user adalah `pembimbing_dudi`, `TenantContext` bernilai `null` dan akses dibatasi lewat relasi `dudi_user` dan kemitraan aktif di `dudi_sekolah`.

### Lapisan 2: Global scope dan trait `BelongsToSekolah`
- Model milik sekolah memakai trait ini. Saat query, scope menambahkan `WHERE <tabel>.sekolah_id = ?`. Saat insert, `sekolah_id` diisi dari `TenantContext`, tidak dari request.
- Route model binding (misalnya `/admin/accounts/{user}`) otomatis mengembalikan 404 jika record milik sekolah lain.
- Jalur DUDI memakai scope terpisah: data siswa, penempatan, dan jurnal hanya dari sekolah yang berstatus `aktif` di `dudi_sekolah`.

### Lapisan 3: Validasi request dan otorisasi
- Semua `Rule::unique` dan `Rule::exists` menyertakan constraint `sekolah_id`.
- Relasi lintas record harus satu sekolah. Contoh: guru hanya menilai siswa dari sekolah yang sama dan bimbingannya.
- Nama sekolah, NPSN, dan logo di layout diambil dari data sekolah, bukan teks statis.

### Lapisan 4: Penyimpanan file
- Lampiran disimpan per folder sekolah, misalnya `sekolah_{id}/logbook/...`.
- Endpoint unduh dan tampil memverifikasi `sekolah_id` (peran sekolah) atau keterkaitan penempatan aktif (peran DUDI).

---

## 6. Roadmap Implementasi Bertahap

1. **Fondasi tabel dan backfill.** Buat `sekolahs` dan `dudi_sekolah`, tambah kolom `sekolah_id` (nullable), kolom baru di `dudis`, dan migrasi backfill ke satu sekolah default. Tanpa perubahan UI, auth, atau controller.
2. **TenantContext, middleware, global scope, policy, dan test isolasi dua sekolah.**
3. **Controller, validasi, dan view.** Registrasi admin yang membuat sekolah, Manajemen Akun per sekolah, pengaturan Data Sekolah, layout dinamis, alur pencarian DUDI, pengajuan dan persetujuan kemitraan, kuota per sekolah.
4. **Pengetatan constraint.** `sekolah_id` menjadi NOT NULL dan unique menjadi komposit. Dikerjakan setelah scoping berjalan, karena insert dari kode lama akan gagal jika NOT NULL dipasang lebih awal.
5. **Audit akhir** isolasi lintas tenant pada semua route dan dashboard.

---

## 7. Checklist Pengujian Keamanan

- [ ] Admin sekolah A tidak dapat melihat, mengedit, mereset password, atau menonaktifkan akun sekolah B.
- [ ] Guru dan kepala sekolah A tidak dapat mengakses presensi, logbook, penempatan, atau nilai siswa sekolah B lewat manipulasi ID.
- [ ] Siswa dan orang tua sekolah A tidak menerima pemberitahuan dari sekolah B.
- [ ] NIS, NIP, nama jurusan, dan rubrik yang sama dapat dipakai independen di sekolah A dan B.
- [ ] DUDI yang bermitra aktif dengan sekolah A dan B melihat siswa kedua sekolah itu, dikelompokkan per sekolah, dan tidak melihat siswa sekolah C.
- [ ] Siswa sekolah pengaju tidak terlihat oleh DUDI selama kemitraan masih berstatus `menunggu`.
- [ ] Endpoint registrasi menolak semua peran selain admin (403) dan wajib `ADMIN_REGISTRATION_CODE`.
- [ ] Registrasi admin membuat sekolah dan admin dalam satu transaksi (gagal salah satu, batal keduanya).
- [ ] Admin sekolah B bisa melihat profil DUDI buatan sekolah A, tetapi tidak bisa mengubahnya, mereset password, atau melihat kredensialnya.
- [ ] DUDI dengan nomor identitas usaha yang sama tidak bisa dibuat dua kali.
- [ ] Pemutusan kemitraan oleh sekolah A tidak mengubah kemitraan sekolah B.
- [ ] Queue, cron, dan test berjalan tanpa kebocoran state tenant antar request.

---

## 8. Keputusan Final

### Umum
- Penamaan: tabel `sekolahs`, kolom `sekolah_id`, pivot `dudi_sekolah`, kolom `dibuat_oleh_sekolah_id`.
- Kolom peran di `users` bernama `peran`. Kode baru tidak memakai nama `role`.
- Username unik global. Tidak ada subdomain dan tidak ada `super_admin` pada tahap ini.
- Admin mendaftar sendiri dan membuat sekolah (wajib `ADMIN_REGISTRATION_CODE`). Satu sekolah boleh punya beberapa admin.
- Orang tua terikat satu sekolah.
- Kolom lama `siswas.dudi_id` dan `dudis.kuota` tidak dihapus, tetapi tidak ditulis kode baru. `penempatans` dan `dudi_kuotas` adalah sumber kebenaran.
- `siswas.asal_sekolah` tidak dipetakan otomatis ke `sekolahs`. Pemetaannya menunggu konfirmasi.
- Sekolah default untuk data lama dibuat saat backfill. Semua data lama dipetakan ke sekolah ini.
- Pengetatan NOT NULL dan unique komposit dikerjakan setelah backfill terverifikasi dan scoping berjalan.

### Alur pendaftaran DUDI
1. Admin sekolah mencari dulu di menu "Mitra DUDI" (nama, kota, atau nomor identitas usaha).
2. Jika DUDI sudah ada: admin memilih lalu mengajukan kemitraan. Tidak ada profil atau akun baru.
3. Jika belum ada: admin itu membuat profil dan akun DUDI. Sekolahnya tercatat sebagai pembuat (`dibuat_oleh_sekolah_id`) dan kemitraannya langsung `aktif`.
4. Sebelum menyimpan DUDI baru, sistem memeriksa kemiripan nama, alamat, dan nomor identitas usaha, lalu menawarkan "Gunakan DUDI ini". Nomor identitas usaha yang sama ditolak.
5. Admin sekolah lain hanya mencari dan mengajukan kemitraan. Ia tidak membuat akun dan tidak menerima kredensial DUDI.

### Hak akses DUDI
- Semua admin sekolah bisa mencari dan melihat profil DUDI (hanya baca). Username, password, dan data sekolah lain tidak terlihat, termasuk lewat respons API.
- Hanya admin sekolah pembuat yang boleh mengubah profil, mengelola akun login, mereset password, atau menonaktifkan akun DUDI.
- Jika sekolah pembuat nonaktif, kepemilikan tidak dipindah otomatis. Profil DUDI menjadi hanya baca. Ini keterbatasan yang dicatat.

### Status kemitraan
- Sekolah pembuat DUDI: kemitraan langsung `aktif`.
- Sekolah lain: mengajukan (`menunggu`), lalu DUDI menyetujui (`aktif`) atau menolak (`ditolak`).
- Pemutusan memakai alur cancellation yang sudah ada (`dibatalkan`) dan hanya memengaruhi sekolah yang memutus. Profil dan akun DUDI tidak terhapus.
- Data siswa sekolah pengaju baru terlihat oleh DUDI setelah status `aktif`.
- Penempatan siswa hanya boleh dibuat jika sekolah siswa punya kemitraan `aktif` dengan DUDI tersebut.

### Gaya
- Tanpa emoji, gradient dekoratif, glassmorphism, ilustrasi generik, atau teks pemasaran.
- Pakai komponen, warna, dan gaya yang sudah ada. Teks antarmuka bahasa Indonesia yang singkat dan konsisten.
- Kode tanpa komentar yang mengulang isi baris, tanpa TODO, data dummy, `console.log`, atau `dd()`, dan tanpa dependensi baru kecuali terpaksa.

### Pengelolaan akun oleh admin (Tahap 3B)
- Admin boleh membuat admin lain, hanya untuk sekolahnya sendiri. Admin tidak boleh menonaktifkan
  atau menurunkan peran dirinya sendiri, dan admin aktif terakhir sebuah sekolah tidak boleh dinonaktifkan.
- Impor Excel (.xlsx) dan CSV untuk siswa, guru, orang tua, dan DUDI. Kepala sekolah dan admin dibuat manual.
- Template diunduh per role. File divalidasi penuh dengan pratinjau; jika ada baris salah, tidak ada yang tersimpan
  dan daftar error per baris ditampilkan. Penyimpanan dalam satu transaksi.
- Username dan password awal dibuat otomatis. File kredensial diunduh sekali, password tidak disimpan sebagai teks biasa.
- Orang tua dihubungkan ke siswa lewat NIS. Impor DUDI wajib melewati pengecekan duplikat dan tidak boleh
  membuat akun untuk DUDI yang sudah ada.
- Form akun hanya menampilkan kolom sesuai peran yang dipilih. Jurusan berupa pilihan dari jurusan sekolah,
  DUDI berupa pilihan dari mitra aktif sekolah.
- Tampilan: profesional dan konsisten memakai komponen yang sudah ada. Tabel dengan pencarian, filter peran,
  dan paginasi, tanpa dekorasi berlebihan.

### Registrasi admin (Tahap 3A)
- Jika ADMIN_REGISTRATION_CODE kosong, registrasi ditutup (bukan terbuka). Repositori ini publik, jadi default harus aman.

### Keputusan operasional di luar konsep awal
- Kolom email mengikuti unique komposit `(sekolah_id, email)`; username tetap unique global.
- Constraint `users.sekolah_id` untuk peran sekolah ditegakkan dengan trigger pada MySQL karena constraint CHECK tidak kompatibel dengan foreign key yang digunakan migrasi.
- Unique kuota memakai `(sekolah_id, dudi_id, periode_pkl_id)` agar satu DUDI dapat memiliki kuota terpisah bagi tiap sekolah pada periode yang sama.
