<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Keputusan pemilik produk 20 September 2026. Layar superadmin diperdalam
// menjadi pengelolaan langganan sungguhan, bukan satu tanggal yang ditimpa
// terus menerus.
//
// Alasan tiap tabel:
//
// paket_langganan  Harga dan lama berlangganan perlu ditulis sekali lalu
//                  dipakai berulang, supaya perpanjangan tidak diketik ulang
//                  dan tidak berbeda beda antar sekolah.
//
// langganan        Satu baris satu periode. Tanpa ini tidak ada cara menjawab
//                  pertanyaan sederhana seperti sekolah ini sudah bayar
//                  berapa kali dan kapan terakhir. Kolom nama_paket dan harga
//                  disalin saat dibuat, supaya riwayat lama tetap terbaca
//                  meski paketnya nanti dihapus atau harganya naik.
//
// pengaturan       Nilai yang sekarang masih tertanam di kode, misalnya
//                  ambang peringatan jatuh tempo dan kontak bantuan. Bentuk
//                  kunci dan nilai dipilih supaya menambah satu pengaturan
//                  baru tidak perlu migrasi lagi.
//
// jejak_superadmin Tabel tersendiri, bukan log_audit. PRD bagian 12 mengunci
//                  log_audit pada empat kejadian ujian dan tidak boleh
//                  bertambah. Tindakan superadmin bukan kejadian ujian, jadi
//                  tempatnya memang terpisah. Nama pelaku dan nama sekolah
//                  ikut disalin supaya jejaknya tetap terbaca setelah akun
//                  atau sekolahnya dihapus.
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TABLE paket_langganan (
                id          bigserial PRIMARY KEY,
                nama        varchar(60) NOT NULL UNIQUE,
                harga       bigint NOT NULL DEFAULT 0,   -- rupiah penuh, bukan sen
                lama_bulan  smallint NOT NULL CHECK (lama_bulan > 0),
                batas_siswa integer,                     -- kosong berarti tanpa batas
                batas_guru  integer,
                keterangan  text,
                aktif       boolean NOT NULL DEFAULT true,
                created_at  timestamptz NOT NULL DEFAULT now(),
                updated_at  timestamptz NOT NULL DEFAULT now()
            );

            CREATE TABLE langganan (
                id           bigserial PRIMARY KEY,
                sekolah_id   bigint NOT NULL REFERENCES sekolah (id) ON DELETE CASCADE,
                paket_id     bigint REFERENCES paket_langganan (id) ON DELETE SET NULL,
                nama_paket   varchar(60) NOT NULL,
                mulai        date NOT NULL,
                sampai       date NOT NULL,
                harga        bigint NOT NULL DEFAULT 0,
                dibayar_pada date,
                cara_bayar   varchar(40),
                catatan      text,
                dicatat_oleh bigint REFERENCES pengguna (id) ON DELETE SET NULL,
                created_at   timestamptz NOT NULL DEFAULT now(),
                updated_at   timestamptz NOT NULL DEFAULT now(),
                CHECK (sampai >= mulai)
            );

            CREATE INDEX langganan_sekolah ON langganan (sekolah_id, sampai DESC);

            CREATE TABLE pengaturan (
                kunci      varchar(60) PRIMARY KEY,
                nilai      text,
                created_at timestamptz NOT NULL DEFAULT now(),
                updated_at timestamptz NOT NULL DEFAULT now()
            );

            CREATE TABLE jejak_superadmin (
                id           bigserial PRIMARY KEY,
                pengguna_id  bigint REFERENCES pengguna (id) ON DELETE SET NULL,
                nama_pelaku  varchar(150) NOT NULL,
                aksi         varchar(40) NOT NULL,
                sekolah_id   bigint REFERENCES sekolah (id) ON DELETE SET NULL,
                nama_sekolah varchar(150),
                keterangan   text NOT NULL,
                created_at   timestamptz NOT NULL DEFAULT now()
            );

            CREATE INDEX jejak_superadmin_waktu ON jejak_superadmin (created_at DESC);

            ALTER TABLE sekolah
                ADD COLUMN paket_id        bigint REFERENCES paket_langganan (id) ON DELETE SET NULL,
                ADD COLUMN diarsipkan_pada timestamptz;
        SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            ALTER TABLE sekolah
                DROP COLUMN IF EXISTS diarsipkan_pada,
                DROP COLUMN IF EXISTS paket_id;

            DROP TABLE IF EXISTS jejak_superadmin;
            DROP TABLE IF EXISTS pengaturan;
            DROP TABLE IF EXISTS langganan;
            DROP TABLE IF EXISTS paket_langganan;
        SQL);
    }
};
