-- =============================================================
-- Aplikasi Ujian Sekolah
-- Skema database, PostgreSQL 16+
-- Versi rancangan 1, untuk diperiksa sebelum diterjemahkan ke
-- migrasi Laravel.
--
-- Perubahan setelah versi 1:
-- 18 November 2026, link pengawas pendek.
-- kunci_pengawas di sesi_ujian dan sekolah jadi varchar(32), karena char(32)
-- mengisi kunci enam huruf dengan spasi. Indeks unik sesi_kunci_pengawas
-- ditambah. Definisinya di migrasi 2026_11_18_000200.
--
-- 18 November 2026, simulasi gladi bersih.
-- sekolah.latihan_untuk_id ditambah. Sekolah latihan buatan operator ditandai
-- lewat kolom ini supaya tidak ikut terhitung sekolah aktif di layar masuk
-- dan layar superadmin. Definisinya di migrasi 2026_11_18_000100.
--
-- 13 Oktober 2026, kode cadangan superadmin.
-- pengguna.dua_langkah_cadangan ditambah, larik sidik HMAC delapan kode sekali
-- pakai untuk masuk tanpa HP. Kode aslinya tidak pernah disimpan. Definisinya
-- di migrasi 2026_10_13_000400.
--
-- 13 Oktober 2026, kode dari HP untuk superadmin.
-- pengguna.dua_langkah_rahasia dan pengguna.dua_langkah_terakhir ditambah.
-- Kata sandi superadmin saja terlalu tipis untuk akun yang bisa memperpanjang
-- semua sekolah. Definisinya di migrasi 2026_10_13_000300.
--
-- 13 Oktober 2026, langganan dibayar lewat payment gateway.
-- langganan.referensi_bayar ditambah, unik dan boleh kosong. Gateway bisa
-- mengirim kabar lunas yang sama berkali kali, dan indeks unik menjamin satu
-- pembayaran hanya memperpanjang sekali. Kosong untuk periode yang dicatat
-- tangan. Definisinya di migrasi 2026_10_13_000200.
--
-- 5 Oktober 2026, ketentuan paket per jenis ujian.
-- periode_setoran.jumlah_soal_min berganti nama jadi jumlah_soal_ditulis dan
-- boleh kosong, lalu jumlah_soal_dikerjakan dan durasi_menit ditambah di
-- sebelahnya. Paket yang dibuat guru mewarisi ketiganya, jadi guru tahu
-- targetnya sejak paketnya lahir. Definisinya di migrasi 2026_10_05_000100.
--
-- 3 Oktober 2026, guru yang membuat paket dan memilih kelas tujuannya.
-- Tabel pengampu dihapus, diganti paket_kelas. Hak guru sekarang lewat
-- paket_ujian.dibuat_oleh. Username dibuat sistem, jadi NISN siswa dan NIP
-- guru pindah ke pengguna.nomor_induk. pengguna.remember_token ditambah
-- supaya perangkat guru diingat. paket_ujian.durasi_menit boleh kosong
-- sampai operator mengaturnya. Definisinya di migrasi 2026_10_03_000100.
--
-- 27 September 2026, operator yang membuat paket dan mengatur aturannya.
-- paket_ujian.jumlah_soal_ditulis dan jumlah_soal_dikerjakan ditambah untuk
-- soal pengacak. paket_soal.bobot pindah ke numeric karena bobot non-esai
-- dihitung otomatis dan tidak selalu bulat. peserta_ujian.soal_terpilih
-- ditambah untuk menyimpan soal yang diterima tiap siswa. acak_pilihan
-- tetap ada tetapi tidak dibaca lagi, pilihan selalu diacak.
-- pilihan_soal.tetap ditambah supaya guru bisa menahan satu pilihan di
-- posisinya, misalnya "Semua jawaban benar" di E.
-- Tabel stimulus dan kolom soal.stimulus_id ditambah untuk soal cerita
-- berkelompok. Definisinya ada di migrasi 2026_09_27_000300.
--
-- 20 September 2026, empat tabel ditambah untuk pengelolaan pelanggan oleh
-- superadmin yaitu paket_langganan, langganan, pengaturan, dan
-- jejak_superadmin. Kolom sekolah.paket_id dan sekolah.diarsipkan_pada ikut
-- ditambah. Alasan tiap tabel ditulis di atas definisinya masing masing.
--
-- 20 September 2026, susunan peran diubah atas keputusan pemilik produk.
-- admin dan panitia dilebur menjadi operator, dan superadmin ditambah
-- sebagai pemilik sistem lintas sekolah. Karena superadmin bukan warga
-- sekolah manapun, pengguna.sekolah_id boleh kosong dan keunikan
-- identitasnya dijaga indeks tersendiri.
--
-- 20 September 2026, kolom sekolah.berlangganan_sampai dan
-- sekolah.catatan_langganan ditambah. Superadmin perlu mencatat sampai
-- kapan tiap sekolah berhak memakai aplikasi ini.
--
-- 20 September 2026, kolom paket_ujian.catatan_panitia ditambah atas
-- persetujuan pemilik produk. Panitia yang mengembalikan paket perlu
-- menuliskan apa yang harus diperbaiki, kalau tidak guru hanya melihat
-- paketnya kembali jadi draf tanpa tahu sebabnya.
--
-- 19 September 2026, kolom pengguna.kata_sandi_kartu ditambah atas
-- persetujuan pemilik produk. Tanpa kolom itu kartu ujian siswa tidak bisa
-- dicetak ulang, karena kata_sandi hanya berisi hash yang tidak bisa dibaca
-- balik oleh siapapun termasuk admin.
--
-- Catatan penamaan:
-- Nama tabel dan kolom domain memakai Bahasa Indonesia.
-- Pasangan created_at / updated_at tetap Bahasa Inggris karena
-- itu konvensi Laravel, bukan data domain. Menerjemahkannya
-- memaksa setiap model menimpa konstanta bawaan tanpa manfaat.
-- =============================================================

-- pengawas dibuat sendiri saat link pengawas satu ruang dibuka, tanpa kata sandi yang bisa diketik
CREATE TYPE peran_pengguna  AS ENUM ('superadmin', 'operator', 'guru', 'siswa', 'pengawas');
-- kategori: satu pernyataan, pilihannya selalu Benar dan Salah (16 November 2026)
CREATE TYPE jenis_soal      AS ENUM ('pg', 'pgk', 'esai', 'kategori');
CREATE TYPE level_kognitif  AS ENUM ('pengetahuan', 'aplikasi', 'penalaran');
CREATE TYPE status_soal     AS ENUM ('aktif', 'arsip');
CREATE TYPE status_paket    AS ENUM ('draf', 'diajukan', 'terkunci', 'selesai');
CREATE TYPE status_sesi     AS ENUM ('terjadwal', 'berjalan', 'ditutup');
CREATE TYPE status_peserta  AS ENUM ('belum_masuk', 'mengerjakan', 'dikumpulkan');


-- ---------- 1. Fondasi sekolah ----------

CREATE TABLE sekolah (
    id          bigserial PRIMARY KEY,
    nama        varchar(150) NOT NULL,
    npsn        varchar(20),
    alamat      text,
    aktif       boolean NOT NULL DEFAULT true,
    berlangganan_sampai date,   -- kosong berarti belum ada batas, dan itu dianggap berlaku
    diarsipkan_pada     timestamptz,   -- berhenti berlangganan, datanya tetap utuh
    catatan_langganan   text,
    -- Alamat masuk sekolah, misalnya gim untuk namadomain.id/gim. Ditetapkan
    -- superadmin, huruf kecil, dan tidak boleh sama dengan awal alamat aplikasi.
    kode        varchar(30) UNIQUE,
    -- Rahasia di dalam link pengawas bersama, tempat pengawas mengetik nama
    -- lalu memilih ruangnya sendiri. Diganti operator kalau bocor.
    kunci_pengawas varchar(32) UNIQUE,
    -- Logo, warna, nama aplikasi, sebutan UTS dan UAS, dan lima pesan, diatur
    -- operator. Kunci yang tidak ada berarti bawaan di TampilanSekolah::BAWAAN,
    -- jadi tempat baru tidak butuh migrasi. Keputusan pemilik produk 30
    -- September 2026.
    tampilan    jsonb NOT NULL DEFAULT '{}',
    -- Terisi berarti sekolah latihan untuk simulasi gladi bersih milik sekolah
    -- itu, dibuat operator. Kosong berarti sekolah sungguhan.
    latihan_untuk_id bigint UNIQUE REFERENCES sekolah (id) ON DELETE CASCADE,
    -- Mode pengawas, diatur operator (27 November 2026). False berarti ruang
    -- UTS dan UAS terbuka sendiri 10 menit sebelum mulai tanpa daftar hadir,
    -- link pengawas tidak berlaku, dan siswa yang terkunci dibuka operator.
    -- Ulangan harian tidak ikut, karena dijaga gurunya sendiri.
    pakai_pengawas boolean NOT NULL DEFAULT true,
    created_at  timestamptz NOT NULL DEFAULT now(),
    updated_at  timestamptz NOT NULL DEFAULT now()
);

CREATE TABLE tahun_ajaran (
    id          bigserial PRIMARY KEY,
    sekolah_id  bigint NOT NULL REFERENCES sekolah (id) ON DELETE CASCADE,
    nama        varchar(20) NOT NULL,                      -- '2026/2027'
    semester    smallint NOT NULL CHECK (semester IN (1, 2)),
    aktif       boolean NOT NULL DEFAULT false,
    tanggal_rapor_tengah date,                         -- tanggal di tanda tangan rapor
    tanggal_rapor_akhir  date,
    created_at  timestamptz NOT NULL DEFAULT now(),
    updated_at  timestamptz NOT NULL DEFAULT now(),
    UNIQUE (sekolah_id, nama, semester)
);

-- Menjamin hanya ada satu tahun ajaran aktif per sekolah.
CREATE UNIQUE INDEX satu_tahun_ajaran_aktif
    ON tahun_ajaran (sekolah_id) WHERE aktif;


-- ---------- 2. Akun ----------

CREATE TABLE pengguna (
    id                  bigserial PRIMARY KEY,
    sekolah_id          bigint REFERENCES sekolah (id) ON DELETE CASCADE,   -- kosong hanya untuk superadmin
    peran               peran_pengguna NOT NULL,
    nama                varchar(150) NOT NULL,
    identitas           varchar(50) NOT NULL,   -- username untuk masuk, dibuat sistem untuk siswa dan guru
    nomor_induk         varchar(50),            -- NISN untuk siswa, NIP untuk guru, boleh kosong
    -- Jurusan dan agama siswa (13 November 2026). Satu kelas boleh berisi
    -- beberapa jurusan, dan mapel jurusan serta mapel agama dicocokkan ke sini,
    -- bukan ke kelas.jurusan. Agama salah satu dari SasaranMapel::AGAMA.
    jurusan             varchar(50),
    agama               varchar(20),
    kata_sandi          varchar(255) NOT NULL,
    kata_sandi_kartu    varchar(500),   -- kata sandi apa adanya untuk kartu siswa dan tabel akun guru, dikunci kunci aplikasi
    email               varchar(150),
    aktif               boolean NOT NULL DEFAULT true,
    remember_token      varchar(100),
    dua_langkah_rahasia text,           -- kunci kode dari HP superadmin, dikunci kunci aplikasi
    dua_langkah_terakhir bigint,        -- langkah waktu kode terakhir, supaya kode tidak dipakai dua kali
    dua_langkah_cadangan jsonb,         -- sidik kode cadangan sekali pakai yang belum dipakai
    terakhir_masuk_pada timestamptz,
    created_at          timestamptz NOT NULL DEFAULT now(),
    updated_at          timestamptz NOT NULL DEFAULT now(),
    UNIQUE (sekolah_id, identitas)
);

CREATE INDEX pengguna_peran ON pengguna (sekolah_id, peran) WHERE aktif;

CREATE UNIQUE INDEX pengguna_nomor_induk
    ON pengguna (sekolah_id, nomor_induk) WHERE nomor_induk IS NOT NULL;

-- UNIQUE di atas tidak menjaga superadmin, karena PostgreSQL menganggap dua
-- NULL berbeda. Indeks ini yang menjaganya.
CREATE UNIQUE INDEX superadmin_identitas ON pengguna (identitas) WHERE sekolah_id IS NULL;


-- ---------- 3. Struktur akademik ----------

CREATE TABLE kelas (
    id              bigserial PRIMARY KEY,
    sekolah_id      bigint NOT NULL REFERENCES sekolah (id) ON DELETE CASCADE,
    tahun_ajaran_id bigint NOT NULL REFERENCES tahun_ajaran (id) ON DELETE CASCADE,
    nama            varchar(50) NOT NULL,                  -- 'XII DKV 1'
    tingkat         smallint NOT NULL CHECK (tingkat BETWEEN 7 AND 13),
    jurusan         varchar(50),   -- isi awal jurusan siswa baru, tidak dipakai mencocokkan mapel
    wali_kelas_id   bigint REFERENCES pengguna (id) ON DELETE SET NULL,
    created_at      timestamptz NOT NULL DEFAULT now(),
    updated_at      timestamptz NOT NULL DEFAULT now(),
    UNIQUE (tahun_ajaran_id, nama)
);

-- Keanggotaan kelas otomatis terikat tahun ajaran lewat kelas,
-- jadi kenaikan kelas tidak butuh tabel riwayat tersendiri.
CREATE TABLE anggota_kelas (
    kelas_id    bigint NOT NULL REFERENCES kelas (id) ON DELETE CASCADE,
    siswa_id    bigint NOT NULL REFERENCES pengguna (id) ON DELETE CASCADE,
    nomor_absen smallint,
    PRIMARY KEY (kelas_id, siswa_id)
);

CREATE INDEX anggota_kelas_siswa ON anggota_kelas (siswa_id);

CREATE TABLE mapel (
    id          bigserial PRIMARY KEY,
    sekolah_id  bigint NOT NULL REFERENCES sekolah (id) ON DELETE CASCADE,
    kode        varchar(20) NOT NULL,
    nama        varchar(100) NOT NULL,
    -- Keduanya kosong berarti mapel umum, untuk seluruh kelas. Paling banyak
    -- satu yang terisi. Mapel jurusan (13 Oktober 2026) dan mapel agama
    -- (13 November 2026) hanya untuk siswa yang pengguna.jurusan atau
    -- pengguna.agama-nya sama persis.
    jurusan     varchar(50),
    agama       varchar(20),
    -- Jenjang tempat mapel ini diajarkan, misalnya [10] untuk Kelas X (15
    -- Desember 2026). Kosong berarti semua jenjang. Guru tidak melihat mapel
    -- yang bukan untuk jenjang yang dipilihnya.
    tingkat     jsonb,
    created_at  timestamptz NOT NULL DEFAULT now(),
    updated_at  timestamptz NOT NULL DEFAULT now(),
    UNIQUE (sekolah_id, kode)
);

-- Tabel pengampu dihapus 3 Oktober 2026. Hak guru sekarang lewat
-- paket_ujian.dibuat_oleh, dan kelas tujuan lewat paket_kelas.


-- ---------- 4. Bank soal ----------

CREATE TABLE soal (
    id          bigserial PRIMARY KEY,
    sekolah_id  bigint NOT NULL REFERENCES sekolah (id) ON DELETE CASCADE,
    mapel_id    bigint NOT NULL REFERENCES mapel (id) ON DELETE RESTRICT,
    induk_id    bigint REFERENCES soal (id) ON DELETE SET NULL,  -- versi pertama dari soal ini
    versi       smallint NOT NULL DEFAULT 1,
    jenis       jenis_soal NOT NULL,
    teks        text NOT NULL,
    gambar      varchar(255),
    bab         varchar(100),
    level       level_kognitif,
    tingkat     smallint CHECK (tingkat BETWEEN 7 AND 13),
    bobot       smallint NOT NULL DEFAULT 1 CHECK (bobot BETWEEN 1 AND 100),
    status      status_soal NOT NULL DEFAULT 'aktif',
    pembuat_id  bigint REFERENCES pengguna (id) ON DELETE SET NULL,
    sidik_teks  char(64),   -- hash teks ternormalisasi, untuk deteksi soal kembar
    created_at  timestamptz NOT NULL DEFAULT now(),
    updated_at  timestamptz NOT NULL DEFAULT now()
);

-- Perakitan paket otomatis menyaring dengan tiga kolom ini sekaligus.
CREATE INDEX soal_rakit ON soal (mapel_id, bab, level) WHERE status = 'aktif';
CREATE INDEX soal_sidik ON soal (sekolah_id, sidik_teks);

-- Satu baris per pilihan jawaban. Kolom benar tidak pernah ikut
-- dalam query yang melayani perangkat siswa.
CREATE TABLE pilihan_soal (
    id      bigserial PRIMARY KEY,
    soal_id bigint NOT NULL REFERENCES soal (id) ON DELETE CASCADE,
    urutan  smallint NOT NULL,        -- 0 = A, 1 = B, dan seterusnya
    teks    text NOT NULL,
    benar   boolean NOT NULL DEFAULT false,
    tetap   boolean NOT NULL DEFAULT false,  -- tidak ikut diacak, misalnya "Semua jawaban benar"
    gambar  varchar(255),             -- nama berkas di folder soal/, teks boleh kosong kalau ada gambar
    UNIQUE (soal_id, urutan)
);

CREATE INDEX pilihan_soal_induk ON pilihan_soal (soal_id);


-- ---------- 5. Paket ujian ----------

CREATE TABLE paket_ujian (
    id              bigserial PRIMARY KEY,
    sekolah_id      bigint NOT NULL REFERENCES sekolah (id) ON DELETE CASCADE,
    tahun_ajaran_id bigint NOT NULL REFERENCES tahun_ajaran (id) ON DELETE RESTRICT,
    mapel_id        bigint NOT NULL REFERENCES mapel (id) ON DELETE RESTRICT,
    nama            varchar(150) NOT NULL,
    jenis_ujian     varchar(20) NOT NULL,    -- UTS, UAS, atau UH (ulangan harian, dipegang guru)
    -- Jenjang seperti kelas.tingkat, diisi dari kelas tujuan yang dipilih
    -- guru. Bank soal memilah soal lama lewat kolom ini. Kosong hanya untuk
    -- paket lama yang jenjangnya tidak bisa ditebak.
    tingkat         smallint CHECK (tingkat BETWEEN 7 AND 13),
    -- Kosong sampai operator mengatur. Mengunci menolak paket tanpa durasi.
    durasi_menit    smallint CHECK (durasi_menit BETWEEN 5 AND 480),
    acak_soal       boolean NOT NULL DEFAULT true,
    acak_pilihan    boolean NOT NULL DEFAULT true,   -- tidak dibaca lagi, pilihan selalu diacak
    tampilkan_nilai boolean NOT NULL DEFAULT false,
    jumlah_soal_ditulis    smallint CHECK (jumlah_soal_ditulis > 0),     -- target guru, semua jenis
    jumlah_soal_dikerjakan smallint CHECK (jumlah_soal_dikerjakan > 0),  -- per siswa, termasuk esai
    -- Tipe soal yang boleh ditulis, disalin dari periode_setoran saat paket
    -- lahir, misalnya ["pg","esai"]. Kosong berarti semua tipe boleh.
    jenis_soal_boleh jsonb,
    -- KKM diisi guru, 8 Desember 2026. Tidak mengubah nilai, hanya untuk
    -- menghitung siswa di bawahnya di beranda guru. Kosong berarti tanpa KKM.
    kkm             smallint CHECK (kkm BETWEEN 0 AND 100),
    status          status_paket NOT NULL DEFAULT 'draf',
    dibuat_oleh     bigint REFERENCES pengguna (id) ON DELETE SET NULL,
    disetujui_oleh  bigint REFERENCES pengguna (id) ON DELETE SET NULL,
    catatan_panitia text,                      -- alasan paket dikembalikan ke guru
    -- Kapan terakhir dikembalikan operator, dengan atau tanpa catatan.
    -- Dikosongkan saat guru mengirim lagi. Kunci pop up di perangkat guru.
    dikembalikan_pada timestamptz,
    dikunci_pada    timestamptz,
    -- Kiriman pertama guru ke operator. Dibandingkan dengan tenggat
    -- periode_setoran untuk tanda Terlambat. Kiriman ulang sesudah
    -- dikembalikan tidak menimpanya.
    diajukan_pada   timestamptz,
    -- Jawaban mentah siswa dibuang sebulan sesudah ujian terakhir paket ini
    -- selesai. Penandanya di sini supaya layar Hasil bisa membedakan tidak ada
    -- yang menjawab dari jawabannya sudah dibuang. Nilai dan skor tidak ikut
    -- terbuang karena tersimpan di peserta_ujian.
    jawaban_dibuang_pada timestamptz,
    created_at      timestamptz NOT NULL DEFAULT now(),
    updated_at      timestamptz NOT NULL DEFAULT now()
);

CREATE INDEX paket_daftar ON paket_ujian (tahun_ajaran_id, status);

-- Kelas tujuan paket, dipilih guru saat membuat paket. Semuanya satu
-- jenjang. Penempatan peserta memperingatkan kelas yang tidak ada di sini,
-- tetapi tidak melarang, karena ujian susulan dan kelas gabungan itu sah.
CREATE TABLE paket_kelas (
    paket_id bigint NOT NULL REFERENCES paket_ujian (id) ON DELETE CASCADE,
    kelas_id bigint NOT NULL REFERENCES kelas (id) ON DELETE CASCADE,
    PRIMARY KEY (paket_id, kelas_id)
);

CREATE INDEX paket_kelas_kelas ON paket_kelas (kelas_id);

-- Teks induk soal cerita. Beberapa soal dalam satu paket memakai bacaan
-- yang sama. Soal soal itu selalu dikerjakan semua siswa, tidak diundi,
-- dan tampil berurutan. Karena soal ditulis sebelum paket ini ada di
-- berkas, kolom soal.stimulus_id ditambah lewat ALTER di migrasinya.
CREATE TABLE stimulus (
    id         bigserial PRIMARY KEY,
    paket_id   bigint NOT NULL REFERENCES paket_ujian (id) ON DELETE CASCADE,
    teks       text NOT NULL,
    gambar     varchar(255),
    created_at timestamptz NOT NULL DEFAULT now(),
    updated_at timestamptz NOT NULL DEFAULT now()
);

CREATE INDEX stimulus_paket ON stimulus (paket_id);

ALTER TABLE soal ADD COLUMN stimulus_id bigint REFERENCES stimulus (id) ON DELETE SET NULL;

-- Bobot disalin ke sini saat soal dimasukkan ke paket. Untuk soal
-- non-esai, bobotnya ditimpa saat paket dikunci, yaitu sisa dari 100
-- sesudah skor esai dibagi rata. Mengubah bobot setelahnya tidak boleh
-- mengubah nilai ujian yang sudah berjalan.
CREATE TABLE paket_soal (
    paket_id bigint NOT NULL REFERENCES paket_ujian (id) ON DELETE CASCADE,
    soal_id  bigint NOT NULL REFERENCES soal (id) ON DELETE RESTRICT,
    urutan   smallint NOT NULL,
    bobot    numeric(6, 2) NOT NULL CHECK (bobot > 0 AND bobot <= 100),
    tetap    boolean NOT NULL DEFAULT false,  -- tetap di nomornya saat soal diacak, dan selalu dikerjakan
    PRIMARY KEY (paket_id, soal_id)
);


-- ---------- 6. Pelaksanaan ujian ----------

-- Sesi adalah satu ruang pada satu waktu, bukan satu kelas. Satu
-- ruang boleh berisi siswa dari beberapa kelas, dan setiap peserta
-- membawa paket ujiannya sendiri. Token berlaku untuk seluruh ruang.
CREATE TABLE sesi_ujian (
    id                bigserial PRIMARY KEY,
    tahun_ajaran_id   bigint NOT NULL REFERENCES tahun_ajaran (id) ON DELETE RESTRICT,
    nama              varchar(100) NOT NULL,   -- 'UAS · Ruang 3 · 07:30', ditulis server, tidak diketik operator
    ruangan           varchar(50) NOT NULL,
    pengawas_id       bigint REFERENCES pengguna (id) ON DELETE SET NULL,
    jadwal_mulai      timestamptz NOT NULL,
    jadwal_selesai    timestamptz NOT NULL,
    token             char(6),
    token_dibuka_pada timestamptz,
    kunci_pengawas    varchar(32), -- rahasia di dalam link pengawas, enam huruf sejak 18 November 2026. Diganti operator kalau bocor
    perangkat_pengawas char(64),  -- sidik SHA-256 kuki HP pertama yang membuka link
    status            status_sesi NOT NULL DEFAULT 'terjadwal',
    dari_rumah        boolean NOT NULL DEFAULT false, -- susulan dari rumah sejak 3 Desember 2026: terbuka sendiri, tanpa pengawas dan token
    created_at        timestamptz NOT NULL DEFAULT now(),
    updated_at        timestamptz NOT NULL DEFAULT now(),
    UNIQUE (tahun_ajaran_id, ruangan, jadwal_mulai),
    CHECK (jadwal_selesai > jadwal_mulai)
);

CREATE INDEX sesi_jadwal ON sesi_ujian (jadwal_mulai);

-- Kunci link pengawas enam huruf tidak boleh kembar antarruang.
CREATE UNIQUE INDEX sesi_kunci_pengawas ON sesi_ujian (kunci_pengawas)
    WHERE kunci_pengawas IS NOT NULL;

-- Tabel paling sering disentuh selama ujian berlangsung.
CREATE TABLE peserta_ujian (
    id                  bigserial PRIMARY KEY,
    sesi_id             bigint NOT NULL REFERENCES sesi_ujian (id) ON DELETE CASCADE,
    siswa_id            bigint NOT NULL REFERENCES pengguna (id) ON DELETE RESTRICT,
    paket_id            bigint NOT NULL REFERENCES paket_ujian (id) ON DELETE RESTRICT,
    status              status_peserta NOT NULL DEFAULT 'belum_masuk',
    seed_acak           integer,      -- menghasilkan ulang urutan soal dan pilihan
    token_sesi          char(32),     -- hanya satu perangkat aktif per peserta
    mulai_pada          timestamptz,
    waktu_selesai       timestamptz,  -- titik waktu mutlak, bukan hasil hitungan
    dikumpulkan_pada    timestamptz,
    dikumpulkan_oleh_id bigint REFERENCES pengguna (id) ON DELETE SET NULL, -- pengawas atau operator. Kosong berarti perangkat sendiri atau waktu habis
    terakhir_sinkron    timestamptz,
    skor                numeric(7, 2),
    nilai               numeric(5, 2),
    dirilis             boolean NOT NULL DEFAULT false,
    jumlah_buka_kembali smallint NOT NULL DEFAULT 0,
    hadir               boolean NOT NULL DEFAULT false, -- ditandai pengawas. Token saja bukan bukti hadir
    sampai_jam_sesi     boolean NOT NULL DEFAULT false, -- dipilih pengawas untuk siswa terlambat. Waktunya berakhir di jam selesai sesi
    dari_rumah          boolean NOT NULL DEFAULT false, -- diizinkan operator mengerjakan dari rumah, tanpa token dan tanpa centang pengawas
    jumlah_keluar       smallint NOT NULL DEFAULT 0,    -- berapa kali halaman ujian ditinggalkan, dihitung perangkat
    jumlah_terputus     smallint NOT NULL DEFAULT 0,    -- berapa kali HP diam lebih dari 2 menit lalu berkabar lagi, dihitung server. Untuk Laporan gladi sejak 28 November 2026
    terkunci            boolean NOT NULL DEFAULT false, -- keluar halaman dan menunggu Izinkan lanjut dari pengawas
    soal_terpilih       jsonb,        -- soal yang diterima, diundi sekali saat mulai. Kosong berarti semua
    created_at          timestamptz NOT NULL DEFAULT now(),
    updated_at          timestamptz NOT NULL DEFAULT now(),
    -- Satu siswa boleh beberapa baris di satu jadwal, satu per paket, sejak
    -- 7 Desember 2026: susulan beberapa ujian dikerjakan berurutan menurut id
    -- di jadwal yang sama dengan satu token. Lihat App\Support\UjianBeruntun.
    CONSTRAINT peserta_ujian_sesi_siswa_paket UNIQUE (sesi_id, siswa_id, paket_id)
);

-- Papan pantau pengawas menyegar setiap setengah menit.
CREATE INDEX peserta_pantau ON peserta_ujian (sesi_id, status);

-- Rekap nilai dan analisis butir soal membaca per paket, bukan per sesi,
-- karena satu paket bisa tersebar di banyak ruang.
CREATE INDEX peserta_paket ON peserta_ujian (paket_id);

-- Setiap kiriman jawaban mencari kepesertaan lewat siswa_id, dan UNIQUE di
-- atas tidak terpakai untuk itu karena diawali sesi_id.
CREATE INDEX peserta_siswa ON peserta_ujian (siswa_id);

CREATE TABLE jawaban (
    id              bigserial PRIMARY KEY,
    peserta_id      bigint NOT NULL REFERENCES peserta_ujian (id) ON DELETE CASCADE,
    soal_id         bigint NOT NULL REFERENCES soal (id) ON DELETE RESTRICT,
    pilihan_ids     bigint[],       -- merujuk pilihan_soal.id, lebih dari satu untuk PGK
    teks            text,           -- untuk soal esai
    ragu            boolean NOT NULL DEFAULT false,
    skor            numeric(6, 2),
    versi_lokal     integer NOT NULL DEFAULT 0,   -- penjaga idempoten saat sinkronisasi
    diperbarui_pada timestamptz NOT NULL DEFAULT now(),
    UNIQUE (peserta_id, soal_id)
);

-- Analisis butir soal dan koreksi esai membaca per soal.
CREATE INDEX jawaban_per_soal ON jawaban (soal_id);


-- ---------- 7. Jejak dan pengawasan ----------

CREATE TABLE buka_kembali (
    id                 bigserial PRIMARY KEY,
    peserta_id         bigint NOT NULL REFERENCES peserta_ujian (id) ON DELETE CASCADE,
    oleh_id            bigint REFERENCES pengguna (id) ON DELETE SET NULL,
    alasan             varchar(30) NOT NULL,
    catatan            text,
    tambahan_menit     smallint NOT NULL CHECK (tambahan_menit BETWEEN 1 AND 480),  -- sisa waktu saat HP terakhir mengirim
    jawaban_beku       jsonb NOT NULL,   -- salinan jawaban sebelum dibuka, untuk sengketa
    waktu_selesai_lama timestamptz,
    created_at         timestamptz NOT NULL DEFAULT now()
);

CREATE INDEX buka_kembali_peserta ON buka_kembali (peserta_id);

CREATE TABLE log_audit (
    id         bigserial PRIMARY KEY,
    sekolah_id bigint NOT NULL REFERENCES sekolah (id) ON DELETE CASCADE,
    aktor_id   bigint REFERENCES pengguna (id) ON DELETE SET NULL,
    aksi       varchar(40) NOT NULL,   -- lihat_paket_terkunci, buka_kembali, ubah_nilai, perangkat_baru
    obyek_tipe varchar(30) NOT NULL,
    obyek_id   bigint,
    rincian    jsonb,
    ip         inet,
    created_at timestamptz NOT NULL DEFAULT now()
);

CREATE INDEX log_audit_telusur ON log_audit (sekolah_id, created_at DESC);


-- ---------- 8. Ketentuan dan papan pantau pengumpulan soal ----------

-- Satu baris per jenis ujian per tahun ajaran, berisi ketentuan yang berlaku
-- untuk seluruh guru, yaitu tenggat setoran dan tiga angka aturan paket.
-- Paket yang dibuat guru lahir mewarisi ketiga angka itu, jadi guru langsung
-- tahu berapa soal yang diminta dan operator tidak perlu mengisi apapun
-- sebelum mengunci. Ketentuan angkanya ditambah 5 Oktober 2026.
--
-- Ketiganya boleh kosong, artinya sekolah itu belum menetapkan ketentuannya
-- dan paketnya lahir kosong seperti sebelumnya. Mengubah ketentuan tidak
-- menyentuh paket yang sudah ada, karena ini nilai bawaan, bukan aturan yang
-- hidup terus.
CREATE TABLE periode_setoran (
    id              bigserial PRIMARY KEY,
    tahun_ajaran_id bigint NOT NULL REFERENCES tahun_ajaran (id) ON DELETE CASCADE,
    jenis_ujian     varchar(20) NOT NULL,
    tenggat         date NOT NULL,
    -- Senama dengan kolom di paket_ujian, karena nilainya memang disalin ke
    -- sana saat guru membuat paket. Dulu bernama jumlah_soal_min.
    jumlah_soal_ditulis    smallint CHECK (jumlah_soal_ditulis > 0),
    jumlah_soal_dikerjakan smallint CHECK (jumlah_soal_dikerjakan > 0),
    durasi_menit           smallint CHECK (durasi_menit BETWEEN 5 AND 480),
    -- Durasi yang berbeda per jenjang, misalnya {"11": 30}, sejak 17 November
    -- 2026. Jenjang yang tidak tertulis, dan paket tanpa jenjang, memakai
    -- durasi_menit. Kosong berarti satu durasi untuk semua jenjang.
    durasi_per_tingkat     jsonb,
    -- Tipe soal yang boleh dipakai guru, dicentang operator sejak 22
    -- November 2026. Tiap tipe yang dicentang wajib ada paling sedikit satu
    -- soal sebelum paket dikirim. Kosong berarti semua tipe boleh. Hanya
    -- berlaku untuk paket yang lahir sesudahnya.
    jenis_soal_boleh       jsonb,
    created_at     timestamptz NOT NULL DEFAULT now(),
    updated_at      timestamptz NOT NULL DEFAULT now(),
    UNIQUE (tahun_ajaran_id, jenis_ujian)
);


-- ---------- 10. Pelanggan dan pengaturan sistem ----------
--
-- Bagian ini milik superadmin, bukan milik sekolah manapun. Tidak ada satu
-- kolompun di sini yang menyentuh soal, jawaban, atau nilai.

-- Harga dan lama berlangganan ditulis sekali lalu dipakai berulang, supaya
-- perpanjangan tidak diketik ulang dan tidak berbeda beda antar sekolah.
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

-- Satu baris satu periode. Kolom nama_paket dan harga disalin saat dibuat,
-- supaya riwayat lama tetap terbaca meski paketnya dihapus atau harganya naik.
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
    dicatat_oleh bigint REFERENCES pengguna (id) ON DELETE SET NULL, -- kosong kalau dari gateway
    referensi_bayar varchar(60) UNIQUE,      -- nomor transaksi gateway
    created_at   timestamptz NOT NULL DEFAULT now(),
    updated_at   timestamptz NOT NULL DEFAULT now(),
    CHECK (sampai >= mulai)
);

CREATE INDEX langganan_sekolah ON langganan (sekolah_id, sampai DESC);

-- Nilai yang dulu tertanam di kode. Bentuk kunci dan nilai dipilih supaya
-- menambah satu pengaturan baru tidak perlu migrasi lagi.
CREATE TABLE pengaturan (
    kunci      varchar(60) PRIMARY KEY,
    nilai      text,
    created_at timestamptz NOT NULL DEFAULT now(),
    updated_at timestamptz NOT NULL DEFAULT now()
);

-- Tabel tersendiri, bukan log_audit. Bagian 12 PRD mengunci log_audit pada
-- empat kejadian ujian dan tidak boleh bertambah, dan tindakan superadmin
-- bukan kejadian ujian. Nama pelaku dan nama sekolah ikut disalin supaya
-- jejaknya tetap terbaca setelah akun atau sekolahnya dihapus.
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

-- Ditulis di bawah karena paket_langganan baru ada di bagian ini. Di migrasi
-- Laravel kolomnya ditambah lewat ALTER yang sama.
ALTER TABLE sekolah
    ADD COLUMN paket_id bigint REFERENCES paket_langganan (id) ON DELETE SET NULL;


-- ---------- 11. Buku nilai dan rapor ----------
-- Keputusan pemilik produk 28 Oktober 2026, PRD bagian 7.11. Satu baris kelas
-- sudah berarti satu kelas di satu semester, karena tahun_ajaran berisi satu
-- baris per semester, jadi semuanya cukup menempel ke kelas.

-- Satu buku untuk satu mapel di satu kelas, dipegang satu guru. Guru
-- mengambilnya sendiri, dan UNIQUE (kelas_id, mapel_id) yang menolak guru
-- kedua. guru_id kosong berarti bukunya dilepas operator dan bebas diambil
-- lagi, nilainya tetap. mapel_id sengaja NO ACTION, bukan RESTRICT, supaya
-- menghapus sekolah lewat CASCADE tetap jalan karena diperiksa di akhir
-- pernyataan.
CREATE TABLE buku_nilai (
    id                  bigserial PRIMARY KEY,
    sekolah_id          bigint NOT NULL REFERENCES sekolah (id) ON DELETE CASCADE,
    kelas_id            bigint NOT NULL REFERENCES kelas (id) ON DELETE CASCADE,
    mapel_id            bigint NOT NULL REFERENCES mapel (id),
    guru_id             bigint REFERENCES pengguna (id) ON DELETE SET NULL,
    bobot_harian        smallint NOT NULL DEFAULT 40 CHECK (bobot_harian BETWEEN 0 AND 100),
    bobot_uts           smallint NOT NULL DEFAULT 30 CHECK (bobot_uts BETWEEN 0 AND 100),
    bobot_uas           smallint NOT NULL DEFAULT 30 CHECK (bobot_uas BETWEEN 0 AND 100),
    batas_atas          smallint NOT NULL DEFAULT 85,
    batas_bawah         smallint NOT NULL DEFAULT 70,
    kalimat_atas        text,
    kalimat_tengah      text,
    kalimat_bawah       text,
    dikirim_tengah_pada timestamptz,
    dikirim_akhir_pada  timestamptz,   -- terisi berarti buku terkunci
    created_at          timestamptz NOT NULL DEFAULT now(),
    updated_at          timestamptz NOT NULL DEFAULT now(),
    UNIQUE (kelas_id, mapel_id),
    CHECK (bobot_harian + bobot_uts + bobot_uas = 100),
    CHECK (batas_bawah >= 0 AND batas_bawah < batas_atas AND batas_atas <= 100)
);

CREATE INDEX buku_nilai_guru ON buku_nilai (guru_id);

-- Kolom nilai harian yang dinamai guru, misalnya Harian 1 atau Tugas 1.
--
-- paket_id terisi untuk kolom yang dibuat sendiri dari satu ulangan harian
-- (30 Oktober 2026). Nilainya dibaca dari peserta_ujian, dan baris
-- nilai_harian kolom itu berarti angka pengganti guru, misalnya remedial.
-- Kosong untuk kolom yang diketik guru.
CREATE TABLE kolom_nilai (
    id            bigserial PRIMARY KEY,
    buku_nilai_id bigint NOT NULL REFERENCES buku_nilai (id) ON DELETE CASCADE,
    nama          varchar(30) NOT NULL,
    urutan        smallint NOT NULL,
    paket_id      bigint REFERENCES paket_ujian (id) ON DELETE CASCADE,
    created_at    timestamptz NOT NULL DEFAULT now(),
    updated_at    timestamptz NOT NULL DEFAULT now(),
    CONSTRAINT kolom_nilai_paket UNIQUE (buku_nilai_id, paket_id)
);

CREATE INDEX kolom_nilai_buku ON kolom_nilai (buku_nilai_id, urutan);

-- Baris yang tidak ada berarti nol, keputusan pemilik produk: kolom kosong
-- dihitung nol.
CREATE TABLE nilai_harian (
    kolom_id  bigint NOT NULL REFERENCES kolom_nilai (id) ON DELETE CASCADE,
    siswa_id  bigint NOT NULL REFERENCES pengguna (id) ON DELETE CASCADE,
    nilai     smallint NOT NULL CHECK (nilai BETWEEN 0 AND 100),
    PRIMARY KEY (kolom_id, siswa_id)
);

-- Yang ditulis guru per siswa di luar kolom harian. Angka pengganti UTS dan
-- UAS tidak menimpa peserta_ujian, jadi nilai dari aplikasi tetap tercatat.
CREATE TABLE nilai_buku (
    buku_nilai_id bigint NOT NULL REFERENCES buku_nilai (id) ON DELETE CASCADE,
    siswa_id      bigint NOT NULL REFERENCES pengguna (id) ON DELETE CASCADE,
    uts_ganti     smallint CHECK (uts_ganti BETWEEN 0 AND 100),
    uas_ganti     smallint CHECK (uas_ganti BETWEEN 0 AND 100),
    deskripsi     text,            -- kalimat capaian pengganti untuk siswa ini
    PRIMARY KEY (buku_nilai_id, siswa_id)
);

-- Salinan beku saat guru menekan Kirim. Rapor hanya membaca tabel ini, karena
-- nilai harian berjalan terus sesudah rapor tengah semester dikirim.
CREATE TABLE nilai_rapor (
    buku_nilai_id bigint NOT NULL REFERENCES buku_nilai (id) ON DELETE CASCADE,
    siswa_id      bigint NOT NULL REFERENCES pengguna (id) ON DELETE CASCADE,
    jenis         varchar(10) NOT NULL CHECK (jenis IN ('tengah', 'akhir')),
    nilai         smallint,        -- kosong kalau tidak ada satupun bagian yang terisi
    deskripsi     text,
    PRIMARY KEY (buku_nilai_id, jenis, siswa_id)
);

-- Isian wali kelas per siswa per rapor.
CREATE TABLE rapor_siswa (
    kelas_id   bigint NOT NULL REFERENCES kelas (id) ON DELETE CASCADE,
    siswa_id   bigint NOT NULL REFERENCES pengguna (id) ON DELETE CASCADE,
    jenis      varchar(10) NOT NULL CHECK (jenis IN ('tengah', 'akhir')),
    sakit      smallint NOT NULL DEFAULT 0 CHECK (sakit BETWEEN 0 AND 200),
    izin       smallint NOT NULL DEFAULT 0 CHECK (izin BETWEEN 0 AND 200),
    alpa       smallint NOT NULL DEFAULT 0 CHECK (alpa BETWEEN 0 AND 200),
    catatan    text,
    kenaikan   varchar(12) CHECK (kenaikan IN ('naik', 'tidak_naik', 'lulus', 'tidak_lulus')),
    created_at timestamptz NOT NULL DEFAULT now(),
    updated_at timestamptz NOT NULL DEFAULT now(),
    PRIMARY KEY (kelas_id, jenis, siswa_id)
);

-- Ekskul diisi wali kelas, berlaku satu semester dan tampil di kedua rapor.
CREATE TABLE ekskul_siswa (
    id         bigserial PRIMARY KEY,
    kelas_id   bigint NOT NULL REFERENCES kelas (id) ON DELETE CASCADE,
    siswa_id   bigint NOT NULL REFERENCES pengguna (id) ON DELETE CASCADE,
    nama       varchar(50) NOT NULL,
    predikat   varchar(12) NOT NULL CHECK (predikat IN ('Sangat baik', 'Baik', 'Cukup')),
    created_at timestamptz NOT NULL DEFAULT now(),
    updated_at timestamptz NOT NULL DEFAULT now()
);

CREATE INDEX ekskul_siswa_kelas ON ekskul_siswa (kelas_id, siswa_id);

-- ---------- 12. Notifikasi HP pengawas ----------
-- Keputusan pemilik produk 13 November 2026, PRD bagian 11.4. HP pengawas
-- yang minta dikabari lewat notifikasi browser (Web Push) saat siswa di
-- ruangnya keluar halaman, supaya alarmnya tetap sampai walaupun pengawas
-- sedang membuka aplikasi lain. Per ruang, bukan per akun, supaya operator
-- hanya dikabari ruang yang papan pantaunya pernah ia buka. Server tetap
-- memeriksa wewenang memantau tiap kali mengirim, jadi pengawas yang linknya
-- diganti tidak dikabari lagi. endpoint hanya dari layanan push yang dikenal.
CREATE TABLE notifikasi_pengawas (
    id            bigserial PRIMARY KEY,
    pengguna_id   bigint NOT NULL REFERENCES pengguna (id) ON DELETE CASCADE,
    sesi_id       bigint NOT NULL REFERENCES sesi_ujian (id) ON DELETE CASCADE,
    endpoint      text NOT NULL,
    kunci_p256dh  text NOT NULL,
    kunci_auth    text NOT NULL,
    created_at    timestamptz,
    updated_at    timestamptz,
    UNIQUE (sesi_id, endpoint)
);

-- ---------- 13. Pesan operator ke pengawas ----------
-- Keputusan pemilik produk 3 Desember 2026, PRD bagian 11.4. Satu arah dengan
-- tanda dibaca. Satu baris per ruang tujuan, jadi tanda dibaca per ruang, dan
-- kiriman ke semua ruang yang sedang dijaga berbagi satu kelompok supaya
-- beranda operator menulisnya sebagai satu pesan. Sampai ke papan pantau lewat
-- tanya yang sudah ada, bukan alamat API baru. Tidak masuk log_audit.
CREATE TABLE pesan_pengawas (
    id              bigserial PRIMARY KEY,
    sesi_id         bigint NOT NULL REFERENCES sesi_ujian (id) ON DELETE CASCADE,
    pengirim_id     bigint REFERENCES pengguna (id) ON DELETE SET NULL,
    kelompok        uuid NOT NULL,
    isi             varchar(200) NOT NULL,
    dibaca_pada     timestamptz,
    dibaca_oleh_id  bigint REFERENCES pengguna (id) ON DELETE SET NULL,
    created_at      timestamptz
);

CREATE INDEX pesan_pengawas_sesi ON pesan_pengawas (sesi_id);
