<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Laporan simulasi {{ $sekolah }}</title>
    {{-- Laporan gladi, keputusan pemilik produk 28 November 2026. Halaman
         cetak berdiri sendiri tanpa Tailwind. Kop dan kotak keterangannya
         kembar dengan laporan-nilai.blade.php, kalau satu diubah ubah yang
         lain. Isinya dari SimulasiSekolah::laporan, sama dengan tab Laporan. --}}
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
            /* Selebar isi kertas A4, juga di layar. Di HP diperkecil utuh
               lewat skrip di akhir halaman, sama dengan lembar cetak lain. */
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
        .info .label { width: 44mm; }

        h2 { margin: 5mm 0 2mm; font-size: 14px; }

        .daftar { font-size: 12px; }
        .daftar th, .daftar td { border: 1px solid #0f172a; padding: .6mm 1.5mm; vertical-align: top; line-height: 1.25; }
        .daftar th { height: 7mm; background: #dbeafe; text-align: center; vertical-align: middle; }
        tr { break-inside: avoid; }

        .no { width: 12mm; text-align: center; }
        .angka { width: 18mm; text-align: center; }
        .sesi { width: 14mm; text-align: center; }
        .ruang { width: 30mm; }
        .nama { width: 52mm; }
        .kosong { color: #475569; font-style: italic; }

        @media print {
            body { background: #fff; padding: 0; }
            .atas { display: none; }
            .lembar { width: 190mm; zoom: 1 !important; max-width: none; padding: 0; border: 0; }
            th { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }

        @page { size: A4 portrait; margin: 10mm; }
    </style>
</head>
<body>
    <div class="atas">
        <h1>Laporan gladi bersih</h1>
        <p>Untuk menyimpan sebagai PDF, tekan Cetak lalu pilih Simpan sebagai PDF.</p>
        <button type="button" class="tombol" onclick="window.print()">Cetak</button>
    </div>

    <div class="lembar">
        <div class="kop">
            @if ($logo || $logoKedua)
                @if ($logoKedua)<img src="{{ $logoKedua }}" alt="">@else<div class="pengimbang"></div>@endif
            @endif
            <div class="teks">
                <p class="judul">LAPORAN GLADI BERSIH</p>
                <p class="sekolah">{{ $sekolah }}</p>
                <p>{{ $hari }}</p>
            </div>
            @if ($logo || $logoKedua)
                @if ($logo)<img src="{{ $logo }}" alt="">@else<div class="pengimbang"></div>@endif
            @endif
        </div>

        <table class="info">
            <tr><td class="label">Siswa ikut gladi</td><td>: {{ $laporan['jumlah']['siswa'] }} orang</td></tr>
            <tr><td class="label">Tidak masuk</td><td>: {{ $laporan['jumlah']['tidak_masuk'] }} orang</td></tr>
            <tr><td class="label">HP sempat terputus</td><td>: {{ $laporan['jumlah']['terputus'] }} orang</td></tr>
            <tr><td class="label">Keluar halaman</td><td>: {{ $laporan['jumlah']['keluar'] }} orang</td></tr>
            <tr><td class="label">Pindah HP</td><td>: {{ $laporan['jumlah']['pindah_hp'] }} orang</td></tr>
            <tr><td class="label">Tanggal cetak</td><td>: {{ now()->translatedFormat('j F Y, H.i') }}</td></tr>
        </table>

        @forelse ($laporan['sesi'] as $sesi)
            <h2>Pukul {{ $sesi['jam'] }}</h2>
            <table class="daftar">
                <thead>
                    <tr>
                        <th>Ruang</th>
                        <th class="angka">Siswa</th>
                        <th class="angka">Masuk</th>
                        <th class="angka">Tidak masuk</th>
                        <th class="angka">Selesai</th>
                        <th class="angka">Rata rata</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($sesi['ruang'] as $ruang)
                        <tr>
                            <td>{{ $ruang['ruang'] }}</td>
                            <td class="angka">{{ $ruang['siswa'] }}</td>
                            <td class="angka">{{ $ruang['masuk'] }}</td>
                            <td class="angka">{{ $ruang['tidak_masuk'] }}</td>
                            <td class="angka">{{ $ruang['selesai'] }}</td>
                            <td class="angka">{{ $ruang['menunggu_koreksi'] ? 'Menunggu koreksi' : ($ruang['rata_rata'] ?? '-') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @empty
            <p class="kosong">Belum ada ruang yang dibuka.</p>
        @endforelse

        <h2>Perlu diperhatikan</h2>
        @if ($laporan['perhatian'])
            <table class="daftar">
                <thead>
                    <tr>
                        <th class="no">Nomor</th>
                        <th class="nama">Nama</th>
                        <th class="sesi">Pukul</th>
                        <th class="ruang">Ruang</th>
                        <th>Catatan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($laporan['perhatian'] as $baris)
                        <tr>
                            <td class="no">{{ $loop->iteration }}</td>
                            <td class="nama">{{ $baris['nama'] }}@if ($baris['kelas'])<br>{{ $baris['kelas'] }}@endif</td>
                            <td class="sesi">{{ $baris['pukul'] }}</td>
                            <td class="ruang">{{ $baris['ruang'] }}</td>
                            <td>{{ implode(', ', $baris['catatan']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <p class="kosong">Tidak ada.</p>
        @endif
    </div>
    <script>
        // Lembar selebar kertas diperkecil utuh supaya muat di layar HP, sama
        // dengan lembar cetak lain. Cetakan memakai zoom 1 lewat @media print.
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
