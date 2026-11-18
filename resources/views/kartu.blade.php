<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kartu ujian {{ $kelas->nama }}</title>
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

        .tombol {
            display: inline-block;
            margin-top: 12px;
            padding: 12px 20px;
            border: 0;
            border-radius: 8px;
            background: #1d4ed8;
            color: #fff;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
        }

        .lembar {
            max-width: 800px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
        }

        .kartu {
            break-inside: avoid;
            border: 1px solid #94a3b8;
            border-radius: 8px;
            background: #fff;
            padding: 2.5mm 4mm;
        }

        /* Kop sama dengan daftar hadir. Pengimbang selebar logo di kanan
           menjaga tulisan tetap di tengah kartu. */
        .kop { display: flex; align-items: center; gap: 3mm; padding-bottom: 2mm; border-bottom: 2px solid #0f172a; }
        .kop img, .kop .pengimbang { flex: none; width: 13mm; height: 13mm; object-fit: contain; }
        .kop .teks { flex: 1; text-align: center; }
        .kop .judul { font-size: 16px; font-weight: 700; letter-spacing: .04em; }
        /* 12,5 piksel supaya nama sekolah panjang tetap dua baris. Di 13
           piksel ia terlipat tiga dan delapan kartu tidak muat selembar. */
        .kop .sekolah { font-size: 12.5px; font-weight: 700; text-transform: uppercase; }
        .kop .tahun { font-size: 12px; }

        .data { width: 100%; margin-top: 2mm; border-collapse: collapse; font-size: 15px; }
        .data td { padding: .3mm 0; vertical-align: baseline; }
        .data .label { width: 24mm; white-space: nowrap; }
        .data .titik { width: 3mm; }
        .data .rahasia { font-family: ui-monospace, monospace; font-size: 19px; font-weight: 700; letter-spacing: .06em; }

        .catatan { margin-top: 2mm; border-top: 1px dashed #94a3b8; padding-top: 1.5mm; font-size: 12px; color: #475569; }

        @media screen and (max-width: 600px) {
            .lembar { grid-template-columns: 1fr; }
        }

        @media print {
            body { background: #fff; padding: 0; }
            .atas { display: none; }
            .lembar { max-width: none; gap: 8px; }
        }

        @page { size: A4 portrait; margin: 10mm; }
    </style>
</head>
<body>
    <div class="atas">
        <h1>Kartu ujian {{ $kelas->nama }}</h1>
        <p>{{ $siswa->count() }} kartu. Gunting per kotak, lalu bagikan ke siswa.</p>
        <p>Token ruangan tidak tercetak di kartu. Pengawas menuliskannya di papan tulis saat sesi dimulai.</p>
        <button type="button" class="tombol" onclick="window.print()">Cetak</button>
    </div>

    <div class="lembar">
        @foreach ($siswa as $satu)
            <div class="kartu">
                <div class="kop">
                    @if ($logo)<img src="{{ $logo }}" alt="">@endif
                    <div class="teks">
                        <p class="judul">KARTU PESERTA UJIAN</p>
                        <p class="sekolah">{{ $sekolah }}</p>
                        <p class="tahun">Tahun Pelajaran {{ $tahunAjaran }}</p>
                    </div>
                    @if ($logo)<div class="pengimbang"></div>@endif
                </div>

                <table class="data">
                    <tr><td class="label">Nama</td><td class="titik">:</td><td><b>{{ $satu['nama'] }}</b></td></tr>
                    <tr><td class="label">Kelas</td><td class="titik">:</td><td>{{ $kelas->nama }}</td></tr>
                    @if ($satu['nomor_induk'])
                        <tr><td class="label">NISN</td><td class="titik">:</td><td>{{ $satu['nomor_induk'] }}</td></tr>
                    @endif
                    <tr><td class="label">Username</td><td class="titik">:</td><td class="rahasia">{{ $satu['identitas'] }}</td></tr>
                    <tr><td class="label">Kata sandi</td><td class="titik">:</td><td class="rahasia">{{ $satu['kata_sandi'] ?? 'belum ada' }}</td></tr>
                </table>

                <p class="catatan">{{ $catatan }}</p>
            </div>
        @endforeach
    </div>
</body>
</html>
