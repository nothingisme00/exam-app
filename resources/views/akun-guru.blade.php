<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Akun guru{{ $simulasi ? ' simulasi' : '' }} {{ $sekolah }}</title>
    {{-- Halaman cetak berdiri sendiri tanpa Tailwind, sama seperti kartu
         ujian dan daftar hadir. Kopnya kembar dengan laporan-nilai.blade.php,
         daftar-hadir.blade.php, dan rapor.blade.php, kalau satu diubah ubah
         yang lain. Tanpa tanda tangan, pilihan pemilik produk 12 November
         2026. --}}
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
            font-family: Arial, Helvetica, sans-serif;
            font-size: 13px;
        }

        .atas { max-width: 800px; margin: 0 auto 16px; }
        .atas h1 { margin: 0 0 4px; font-size: 20px; }
        .atas p { margin: 0; color: #475569; font-size: 16px; }
        .atas .rahasia { margin-top: 8px; color: #92400e; }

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
        }

        .lembar {
            /* Selebar isi kertas A4, juga di layar. Di HP lembar ini
               diperkecil utuh lewat skrip di akhir halaman, jadi tampilannya
               sama dengan hasil cetak dan tidak ada yang terlipat. */
            width: 190mm;
            box-sizing: content-box;
            margin: 0 auto;
            padding: 24px;
            border: 1px solid #cbd5e1;
            background: #fff;
        }

        p { margin: 0; }

        .kop { display: flex; align-items: center; gap: 4mm; margin-bottom: 3mm; padding-bottom: 2mm; border-bottom: 2px solid #0f172a; }
        .kop img, .kop .pengimbang { flex: none; width: 14mm; height: 14mm; object-fit: contain; }
        .kop .teks { flex: 1; text-align: center; }
        .kop .sekolah { font-size: 14px; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; }
        .kop .judul { font-size: 16px; font-weight: 700; }

        table { width: 100%; border-collapse: collapse; }

        .info { margin-bottom: 3mm; }
        .info td { padding: .3mm 0; vertical-align: top; }
        .info .label { width: 30mm; }

        .daftar th, .daftar td { border: 1px solid #0f172a; padding: 1.2mm 2mm; vertical-align: middle; line-height: 1.2; }
        .daftar th { height: 7mm; background: #dbeafe; font-family: Arial, Helvetica, sans-serif; text-align: center; }
        tr { break-inside: avoid; }

        .no { width: 14mm; text-align: center; }
        .kode { width: 40mm; font-family: ui-monospace, Consolas, monospace; font-size: 13px; letter-spacing: .03em; }
        .kelas { width: 34mm; }
        .daftar .diganti { color: #475569; font-family: Arial, Helvetica, sans-serif; font-style: italic; }

        .catatan { margin-top: 3mm; font-size: 11px; font-style: italic; }

        @media print {
            body { background: #fff; padding: 0; }
            .atas { display: none; }
            .lembar { width: 190mm; zoom: 1 !important; max-width: none; padding: 0; border: 0; }
            th { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }

        @media (max-width: 600px) {
            body { padding: 8px; }
            .lembar { padding: 12px; }
            .kode { width: auto; }
        }

        @page { size: A4 portrait; margin: 10mm; }
    </style>
</head>
<body>
    <div class="atas">
        <h1>Akun guru{{ $simulasi ? ' simulasi' : '' }}</h1>
        <p>{{ $guru->count() }} guru. Untuk menyimpan sebagai PDF, tekan Cetak lalu pilih Simpan sebagai PDF.</p>
        <p>Tidak tersimpan berarti guru sudah mengganti kata sandinya sendiri, atau akunnya dibuat sebelum tabel ini ada. Buat kata sandi baru di halaman guru itu kalau perlu.</p>
        @if ($simulasi)
            <p>Akun latihan, hanya untuk simulasi. Kelas berarti lembar jawaban kelas itu dikoreksi guru tersebut.</p>
        @endif
        <p class="rahasia">Siapapun yang memegang tabel ini bisa masuk sebagai guru dan membaca soalnya. Bagikan hanya ke orang yang berhak.</p>
        <button type="button" class="tombol" onclick="window.print()">Cetak</button>
    </div>

    <div class="lembar">
        <div class="kop">
            @if ($logo || $logoKedua)
                @if ($logoKedua)<img src="{{ $logoKedua }}" alt="">@else<div class="pengimbang"></div>@endif
            @endif
            <div class="teks">
                <p class="judul">DAFTAR AKUN GURU{{ $simulasi ? ' SIMULASI' : '' }}</p>
                <p class="sekolah">{{ $sekolah }}</p>
                <p>Aplikasi {{ $aplikasi }}@if ($tahunAjaran) · Tahun Pelajaran {{ $tahunAjaran }}@endif</p>
            </div>
            @if ($logo || $logoKedua)
                @if ($logo)<img src="{{ $logo }}" alt="">@else<div class="pengimbang"></div>@endif
            @endif
        </div>

        <table class="info">
            <tr>
                <td class="label">Alamat masuk</td>
                <td>: {{ $alamatMasuk }}</td>
            </tr>
            <tr>
                <td class="label">Jumlah guru</td>
                <td>: {{ $guru->count() }} orang</td>
            </tr>
            <tr>
                <td class="label">Tanggal cetak</td>
                <td>: {{ now()->translatedFormat('j F Y') }}</td>
            </tr>
        </table>

        <table class="daftar">
            <thead>
                <tr>
                    <th class="no">Nomor</th>
                    <th>Nama</th>
                    <th class="kode">Username</th>
                    <th class="kode">Kata sandi</th>
                    @if ($simulasi)<th class="kelas">Kelas</th>@endif
                </tr>
            </thead>
            <tbody>
                @foreach ($guru as $satu)
                    <tr>
                        <td class="no">{{ $loop->iteration }}</td>
                        <td>{{ $satu->nama }}</td>
                        <td class="kode">{{ $satu->identitas }}</td>
                        @if ($satu->kata_sandi_kartu)
                            <td class="kode">{{ $satu->kata_sandi_kartu }}</td>
                        @else
                            <td class="kode diganti">Tidak tersimpan</td>
                        @endif
                        @if ($simulasi)<td class="kelas">{{ $kelasPegangan->get($satu->id, '-') }}</td>@endif
                    </tr>
                @endforeach
            </tbody>
        </table>

        <p class="catatan">Rahasia. Diserahkan hanya kepada guru yang bersangkutan.</p>
    </div>
    <script>
        // Lembar selebar kertas diperkecil utuh supaya muat di layar HP,
        // laporan pemilik produk 18 November 2026: tabel terpotong dan isian
        // patah per kata. Cetakan memakai zoom 1 lewat @media print.
        (function () {
            function pas() {
                document.querySelectorAll('.lembar').forEach(function (lembar) {
                    lembar.style.zoom = ''
                    var skala = (document.documentElement.clientWidth - 32) / lembar.offsetWidth
                    lembar.style.zoom = skala < 1 ? skala : ''
                })
            }

            pas()
            window.addEventListener('resize', pas)
        })()
    </script>
</body>
</html>
