<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kartu {{ $simulasi ? 'simulasi ' : '' }}{{ $sebutanUjian }} {{ $judulHalaman }}</title>
    {{-- Halaman cetak berdiri sendiri tanpa Tailwind supaya hasil di kertas
         tidak berubah kalau kelas tampilan aplikasi berubah. --}}
    <style>
        * { box-sizing: border-box; }
        /* Chrome di Android membesarkan huruf sendiri saat mencetak, lihat
           daftar-hadir.blade.php. */
        html { -webkit-text-size-adjust: 100%; text-size-adjust: 100%; }

        body {
            margin: 0;
            padding: 16px;
            background: #f8fafc;
            color: #0f172a;
            /* Arial seperti daftar hadir, supaya hasil cetak sama di komputer
               manapun yang mencetaknya. */
            font-family: Arial, Helvetica, sans-serif;
            font-size: 16px;
        }

        p { margin: 0; }

        .atas { max-width: 800px; margin: 0 auto 16px; }
        .atas h1 { margin: 0 0 4px; font-size: 20px; }
        .atas p { color: #475569; }
        .atas .ingat { margin-top: 4px; color: #92400e; }

        .tombol {
            display: inline-block;
            margin-top: 12px;
            padding: 12px 20px;
            line-height: 20px;
            border: 0;
            border-radius: 8px;
            background: #1d4ed8;
            color: #fff;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
        }

        /* Pilihan ujian untuk judul kartu. Yang tidak terpilih berbingkai. */
        .pilihan { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin-top: 12px; }
        .label-pilihan { flex-basis: 100%; color: #475569; }
        .pilihan .tombol { margin-top: 0; }
        .pilihan .lain { background: #fff; color: #1d4ed8; box-shadow: inset 0 0 0 2px #1d4ed8; }
        .pilihan .hitung { margin-left: 4px; font-size: 14px; font-weight: 400; opacity: .85; }

        /* Delapan kartu per lembar A4, dua kolom empat baris. */
        .lembar {
            max-width: 800px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
        }
        /* Cetak semua kartu: tiap kelas satu .lembar yang mulai di kertas
           baru, supaya tumpukan bisa dipotong per kelas. */
        .lembar + .lembar { margin-top: 24px; break-before: page; }

        /* Bingkai ganda meniru contoh dari pemilik produk 18 November 2026.
           Bukan bayangan, karena bayangan belum tentu ikut tercetak. */
        .kartu {
            break-inside: avoid;
            /* Kaki didorong ke dasar kartu, supaya kartu bernama pendek
               sejajar dengan sebelahnya yang namanya dua baris. */
            display: flex;
            flex-direction: column;
            border: 4px double #0f172a;
            background: #fff;
            padding: 1.5mm 2.5mm;
            position: relative;
            overflow: hidden;
        }

        /* Tanda air kartu simulasi, keputusan pemilik produk 22 November 2026.
           Absolute supaya tinggi kartu tidak berubah dan delapan kartu per
           lembar tetap muat. Duduk di atas tulisan dan pucat, jadi tulisan
           di bawahnya tetap terbaca dan tanda airnya tidak bisa ditutupi. */
        .tanda-air {
            position: absolute;
            inset: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            transform: rotate(-25deg);
            font-size: 10mm;
            font-weight: 800;
            letter-spacing: .08em;
            color: rgba(15, 23, 42, .09);
            pointer-events: none;
        }

        /* Logo kedua (Tut Wuri) di kiri, logo sekolah di kanan. Sisi yang logonya
           kosong tetap diberi kotak selebar logo supaya judul di tengah. */
        .kop { display: flex; align-items: center; gap: 1.5mm; padding-bottom: .8mm; border-bottom: 2px solid #0f172a; }
        .kop img, .kop .pengimbang { flex: none; width: 10mm; height: 10mm; object-fit: contain; }
        .kop .teks { flex: 1; text-align: center; }
        /* Dua baris, karena KARTU PESERTA UJIAN AKHIR SEMESTER tidak muat
           sebaris di antara dua logo. */
        .kop .judul { font-size: 12px; font-weight: 700; line-height: 1.1; text-transform: uppercase; }
        .kop .sekolah { font-size: 10.5px; line-height: 1.15; font-weight: 700; text-transform: uppercase; }
        .kop .tahun { font-size: 10px; }

        /* Badan kartu memenuhi sisa tinggi kartu: tabel data selebar kartu di
           atas, lalu QR alamat masuk di kiri bawah dan tanda tangan kepala
           sekolah di kanan bawah. Pesan sekolah dibuang 21 November 2026
           supaya QR mendapat tempatnya. */
        .badan { flex: 1; display: flex; flex-direction: column; margin-top: .8mm; }
        .bawah { display: flex; align-items: flex-end; gap: 3mm; margin-top: auto; }
        /* Setinggi blok tanda tangan di sebelahnya, dari baris tanggal sampai
           baris terakhir: ruang 9 mm ditambah tiap baris tulisan 9,5 px kali
           1,2. Jumlah barisnya ditulis di --baris-ttd pada .lembar. Tidak bisa
           lewat aspect-ratio yang meregang, karena Chrome lalu menghitung
           tinggi baris dari lebar QR dan kartunya membengkak. */
        .qr { flex: none; width: calc(9mm + var(--baris-ttd) * 11.4px); height: calc(9mm + var(--baris-ttd) * 11.4px); }
        .qr svg { display: block; width: 100%; height: 100%; }

        .data { width: 100%; border-collapse: collapse; font-size: 14px; line-height: 1.12; }
        .data td { padding: 0; vertical-align: baseline; }
        .data .label { width: 1%; white-space: nowrap; }
        .data .titik { width: 3mm; text-align: center; }
        .data .nama { font-size: 14.5px; font-weight: 700; }
        .data .rahasia { font-family: ui-monospace, monospace; font-size: 15px; font-weight: 700; letter-spacing: .04em; }

        /* Blok tanda tangan selebar isinya dan menempel ke kanan bawah, seperti
           tanda tangan surat. Batas 55 mm cukup untuk tanggal sebaris. */
        .ttd { flex: none; max-width: 55mm; margin-left: auto; text-align: center; font-size: 9.5px; line-height: 1.2; }
        /* Tanda tangan digital duduk di tengah ruang dan menumpang sedikit ke
           nama di bawahnya seperti tanda tangan basah, tanpa menambah tinggi
           kartu. Latarnya sudah transparan dari TandaTangan::bersihkan. */
        .ttd .ruang { position: relative; height: 9mm; }
        .ttd .ruang img {
            position: absolute;
            left: 50%;
            bottom: -1.2mm;
            transform: translateX(-50%);
            max-width: 30mm;
            max-height: 10.2mm;
            object-fit: contain;
        }
        .ttd .nama-kepala { font-weight: 700; text-decoration: underline; }

        @media screen and (max-width: 600px) {
            .lembar { grid-template-columns: 1fr; }
        }

        @media print {
            body { background: #fff; padding: 0; }
            .atas { display: none; }
            .lembar { max-width: none; gap: 1.5mm; }
            .lembar + .lembar { margin-top: 0; }
            /* Kartu memenuhi ruang barisnya, supaya kartu yang datanya
               pendek ikut besar dan tidak menyisakan kosong di bawah lembar. */
            .kartu { min-height: 70mm; }
        }

        /* Ditakar lewat PDF Chrome 21 November 2026: ruang per baris 71,1 mm,
           kartu dipatok paling pendek 70 mm. Kartu terpanjang (judul PENILAIAN
           AKHIR SEMESTER, nama siswa 60 huruf dua baris, nama sekolah dua
           baris, NISN, dua logo, kepala sekolah bergelar, tanda tangan di
           ruang 9 mm, QR setinggi tanda tangan 21 mm) 70,3 mm. Kalau huruf, baris, atau QR ditambah,
           takar ulang supaya tetap delapan kartu per lembar. Tepi 4 mm mendekati batas
           cetak sebagian printer, naikkan ke 5 mm kalau bingkai terpotong. */
        @page { size: A4 portrait; margin: 4mm; }
    </style>
    @vite('resources/js/kartu.js')
</head>
<body data-alamat-masuk="{{ $alamatMasuk }}">
    <div class="atas">
        <h1>Kartu {{ $simulasi ? 'simulasi' : $sebutanUjian }} {{ $judulHalaman }}</h1>
        @if ($simulasi)
            <p class="ingat">Akun di kartu ini hanya untuk simulasi, berbeda dengan kartu ujian sungguhan.</p>
        @endif
        @if ($kelompok->count() > 1)
            <p>{{ $kelompok->count() }} kelas, {{ $jumlahKartu }} kartu. Tiap kelas mulai di lembar baru. Gunting per kotak, lalu bagikan ke siswa.</p>
        @else
            <p>{{ $jumlahKartu }} kartu. Gunting per kotak, lalu bagikan ke siswa.</p>
        @endif
        <p>Token ruangan tidak tercetak di kartu. Pengawas menuliskannya di papan tulis saat sesi dimulai.</p>
        <p>QR di kartu membuka {{ $alamatMasuk }}</p>
        @if ($alamatLokal)
            <p class="ingat">Alamat ini hanya terbuka di komputer ini. Buka halaman cetak lewat alamat yang dipakai siswa.</p>
        @endif
        @unless ($kepala)
            <p class="ingat">Nama kepala sekolah belum diisi di Pengaturan, jadi tempat namanya dikosongkan.</p>
        @endunless
        @if ($tabJenjang)
            <div class="pilihan">
                <span class="label-pilihan">Jenjang</span>
                @foreach ($tabJenjang as $satu)
                    <a href="{{ $satu['alamat'] }}" class="tombol {{ $satu['aktif'] ? '' : 'lain' }}" @if ($satu['aktif']) aria-current="true" @endif>{{ $satu['label'] }}<span class="hitung">{{ $satu['kartu'] }} kartu</span></a>
                @endforeach
            </div>
        @endif
        <div class="pilihan">
            <span class="label-pilihan">Judul kartu</span>
            @foreach ($pilihan as $jenis => $satu)
                <a href="{{ $satu['alamat'] }}" class="tombol {{ $jenis === $ujian ? '' : 'lain' }}" @if ($jenis === $ujian) aria-current="true" @endif>{{ $satu['sebutan'] }}</a>
            @endforeach
        </div>
        <button type="button" class="tombol" onclick="window.print()">Cetak</button>
    </div>

    {{-- Tanggal, Kepala Sekolah, nama, lalu NIP kalau ada. --}}
    @foreach ($kelompok as $bagian)
    <div class="lembar" style="--baris-ttd: {{ $nipKepala ? 4 : 3 }}">
        @foreach ($bagian['siswa'] as $satu)
            <div class="kartu">
                @if ($simulasi)
                    <div class="tanda-air" aria-hidden="true">SIMULASI</div>
                @endif
                <div class="kop">
                    @if ($logo || $logoKedua)
                        @if ($logoKedua)<img src="{{ $logoKedua }}" alt="">@else<div class="pengimbang"></div>@endif
                    @endif
                    <div class="teks">
                        <p class="judul">{{ $simulasi ? 'Kartu peserta simulasi' : 'Kartu peserta' }}<br>{{ $judulUjian }}</p>
                        <p class="sekolah">{{ $sekolah }}</p>
                        <p class="tahun">Tahun Pelajaran {{ $tahunAjaran }}</p>
                    </div>
                    @if ($logo || $logoKedua)
                        @if ($logo)<img src="{{ $logo }}" alt="">@else<div class="pengimbang"></div>@endif
                    @endif
                </div>

                <div class="badan">
                    <table class="data">
                        <tr><td class="label">Nama</td><td class="titik">:</td><td class="nama">{{ $satu['nama'] }}</td></tr>
                        <tr><td class="label">Kelas</td><td class="titik">:</td><td>{{ $bagian['kelas'] }}</td></tr>
                        @if ($satu['nomor_induk'])
                            <tr><td class="label">NISN</td><td class="titik">:</td><td>{{ $satu['nomor_induk'] }}</td></tr>
                        @endif
                        <tr><td class="label">Username</td><td class="titik">:</td><td class="rahasia">{{ $satu['identitas'] }}</td></tr>
                        <tr><td class="label">Kata sandi</td><td class="titik">:</td><td class="rahasia">{{ $satu['kata_sandi'] ?? 'belum ada' }}</td></tr>
                    </table>
                    <div class="bawah">
                        <div class="qr" role="img" aria-label="QR alamat masuk"></div>
                        <div class="ttd">
                            <p>{{ $tempatTanggal }}</p>
                            <p>Kepala Sekolah,</p>
                            <div class="ruang">@if ($ttdKepala)<img src="{{ $ttdKepala }}" alt="">@endif</div>
                            @if ($kepala)
                                <p class="nama-kepala">{{ $kepala }}</p>
                            @else
                                <p>(.................................)</p>
                            @endif
                            @if ($nipKepala)<p>{{ $sebutanNomorKepala }} {{ $nipKepala }}</p>@endif
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
    @endforeach
</body>
</html>
