<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Tambah kolom alasan_pengembalian pada tabel penempatan jika belum ada
        if (Schema::hasTable('penempatan') && ! Schema::hasColumn('penempatan', 'alasan_pengembalian')) {
            Schema::table('penempatan', function (Blueprint $table) {
                $table->text('alasan_pengembalian')->nullable()->after('disetujui_oleh');
            });
        }

        // 2. Tambah kolom pencatat pembacaaan pada umpan_balik (untuk Apresiasi & Masukan Sekolah - PRD 6.3)
        if (Schema::hasTable('umpan_balik')) {
            Schema::table('umpan_balik', function (Blueprint $table) {
                if (! Schema::hasColumn('umpan_balik', 'dibaca_oleh')) {
                    $table->unsignedBigInteger('dibaca_oleh')->nullable()->after('status');
                }
                if (! Schema::hasColumn('umpan_balik', 'dibaca_pada')) {
                    $table->timestamp('dibaca_pada')->nullable()->after('dibaca_oleh');
                }
            });

            // Pastikan enum status umpan_balik mendukung 'sudah_dibaca' (MySQL)
            try {
                DB::statement("ALTER TABLE umpan_balik MODIFY COLUMN status ENUM('baru','sedang_ditindaklanjuti','selesai','sudah_dibaca') NOT NULL DEFAULT 'baru'");
            } catch (Throwable $e) {
                // Abaikan jika kolom sudah varchar atau menggunakan driver non-MySQL
            }
        }

        // 3. Pastikan tabel hari_libur tersedia untuk perhitungan hari kerja akurat (PRD 6.6)
        if (! Schema::hasTable('hari_libur')) {
            Schema::create('hari_libur', function (Blueprint $table) {
                $table->id();
                $table->date('tanggal')->unique();
                $table->string('keterangan');
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('penempatan') && Schema::hasColumn('penempatan', 'alasan_pengembalian')) {
            Schema::table('penempatan', function (Blueprint $table) {
                $table->dropColumn('alasan_pengembalian');
            });
        }

        if (Schema::hasTable('umpan_balik')) {
            Schema::table('umpan_balik', function (Blueprint $table) {
                if (Schema::hasColumn('umpan_balik', 'dibaca_pada')) {
                    $table->dropColumn('dibaca_pada');
                }
                if (Schema::hasColumn('umpan_balik', 'dibaca_oleh')) {
                    $table->dropColumn('dibaca_oleh');
                }
            });
        }
    }
};
