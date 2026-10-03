<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Hanya empat aksi yang dicatat. Mencatat semuanya membuat catatan tidak
// terbaca saat benar benar dibutuhkan.

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TABLE log_audit (
                id         bigserial PRIMARY KEY,
                sekolah_id bigint NOT NULL REFERENCES sekolah (id) ON DELETE CASCADE,
                aktor_id   bigint REFERENCES pengguna (id) ON DELETE SET NULL,
                aksi       varchar(40) NOT NULL,
                obyek_tipe varchar(30) NOT NULL,
                obyek_id   bigint,
                rincian    jsonb,
                ip         inet,
                created_at timestamptz NOT NULL DEFAULT now()
            );

            CREATE INDEX log_audit_telusur ON log_audit (sekolah_id, created_at DESC);
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS log_audit');
    }
};
