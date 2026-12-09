<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $judul }}</title>
    {{-- Halaman cetak berdiri sendiri tanpa Tailwind, sama seperti daftar hadir
         siswa, supaya hasil di kertas tidak berubah kalau kelas tampilan
         aplikasi berubah. Kop dan dasar CSS-nya kembar dengan daftar-hadir. --}}
    <style>
        * { box-sizing: border-box; }

        html { -webkit-text-size-adjust: 100%; text-size-adjust: 100%; }

        body {
            margin: 0;
            padding: 16px;
            background: #f8fafc;
            color: #0f172a;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 12px;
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
            text-decoration: none;
        }

        .lembar {
            /* Selebar isi kertas A4 mendatar, juga di layar. Di HP lembar ini
               diperkecil utuh lewat skrip di akhir halaman, jadi tampilannya
               sama dengan hasil cetak dan tidak ada yang terlipat. */
            width: 277mm;
            box-sizing: content-box;
            margin: 0 auto;
            padding: 24px;
            border: 1px solid #cbd5e1;
            background: #fff;
            color: #000;
        }

        p { margin: 0; }

        /* Logo kedua di kiri, logo sekolah di kanan. Kalau hanya satu, sisi
           lainnya pengimbang selebar logo supaya tulisan tetap di tengah. Garis
           bawah ganda lewat ::after, karena bayangan tidak selalu tercetak. */
        .kop { position: relative; display: flex; align-items: center; gap: 4mm; margin-bottom: 2.5mm; padding-bottom: 1mm; border-bottom: 2.5px solid #000; }
        .kop::after { content: ''; position: absolute; left: 0; right: 0; bottom: -4px; border-bottom: 1px solid #000; }
        .kop img, .kop .pengimbang { flex: none; width: 12mm; height: 12mm; object-fit: contain; }
        .kop .teks { flex: 1; min-width: 0; text-align: center; line-height: 1.2; }
        .kop .sekolah { font-size: 14px; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; }
        .kop .judul { font-size: 16px; font-weight: 700; }
        .kop .ujian { font-size: 11px; font-weight: 600; letter-spacing: .03em; text-transform: uppercase; }
        .kop .alamat { font-size: 10px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

        table { width: 100%; border-collapse: collapse; }

        .info { margin-bottom: 2mm; }
        .info td { padding: .3mm 0; vertical-align: top; }
        .info .label { width: 30mm; }

        /* Mendatar supaya kelas jarang terlipat dan barisnya tidak perlu
           dirapatkan. Lebar kolom tetap lewat <colgroup>, jumlahnya 277 mm.
           Pengawas, mata pelajaran, dan tanda tangan diisi tangan, jadi
           ketiganya diberi ruang lega. Tinggi baris dari controller: satu
           lembar kalau masih lega, selain itu dua lembar.

           Gaya formal hitam, dengan warna abu hanya untuk bagian penting:
           judul kolom abu tua bertulisan putih dan pemisah jenjang abu muda.
           Keputusan pemilik produk 1 Desember 2026. Biru dari gambar
           contohnya, warna sekolah, dan merah marun tidak dipilih. Garis luar
           dan garis bawah kepala tabel lebih tebal supaya kerangkanya tegas. */
        .daftar { font-size: 12px; table-layout: fixed; border: 1.5px solid #000; }
        .daftar th, .daftar td { border: 1px solid #000; padding: .6mm 2.5mm; vertical-align: middle; }
        .daftar th { height: 7mm; background: #404040; color: #fff; font-size: 11px; letter-spacing: .04em; text-align: center; border-bottom-width: 1.5px; }
        .daftar td { height: var(--tinggi-baris); line-height: 1.25; }
        .daftar thead { display: table-header-group; }
        tr { break-inside: avoid; }

        /* Susunan kolom NO, WAKTU, PENGAWAS, KELAS, RUANG, MATA PELAJARAN,
           TTD, permintaan pemilik produk 1 Desember 2026. */
        .no { width: 14mm; text-align: center; font-variant-numeric: tabular-nums; }
        .waktu { width: 36mm; white-space: nowrap; text-align: center; font-variant-numeric: tabular-nums; }
        .nama { width: 72mm; }
        .kelas { width: 46mm; text-align: center; }
        /* Tiap nama kelas terlipat utuh, bukan di tengah namanya. Nama yang
           lebih lebar dari kolom tetap terlipat di dalamnya. */
        .satu-kelas { display: inline-block; }
        .ruang { width: 38mm; text-align: center; }
        .mapel { width: 38mm; }
        .ttd { width: 33mm; }

        /* Pemisah jenjang di dalam tabel, bukan kolom, supaya kolomnya tetap tujuh. */
        .daftar .pemisah { height: 6mm; background: #e7e7e7; font-weight: 700; text-align: left; text-transform: uppercase; letter-spacing: .04em; }

        @media print {
            body { background: #fff; padding: 0; }
            .atas { display: none; }
            /* A4 mendatar dikurangi margin 10 mm, tidak mengikuti lebar layar HP. */
            .lembar { width: 277mm; zoom: 1 !important; max-width: none; padding: 0; border: 0; }
            /* Tanpa ini Chrome tidak mencetak latar abu. */
            th, .pemisah { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }

        @page { size: A4 landscape; margin: 10mm; }
    </style>
</head>
<body>
    {{-- Satu ruang bisa lebih dari satu baris kalau kelasnya berganti, jadi
         yang dihitung baris. --}}
    @php($jumlahBaris = $kelompok->sum(fn ($satu) => $satu['baris']->count()))
    <div class="atas">
        <h1>{{ $judul }}</h1>
        @if ($jumlahBaris === 0)
            <p>Belum ada ruang berisi siswa di hari ini.</p>
        @else
            <p>{{ $jumlahBaris }} baris. Cetak lalu serahkan ke pengawas untuk diisi dan ditandatangani.</p>
            <button type="button" class="tombol" onclick="window.print()">Cetak</button>
        @endif
    </div>

    @if ($jumlahBaris > 0)
    <div class="lembar">
        <div class="kop">
            @if ($logo || $logoKedua)
                @if ($logoKedua)<img src="{{ $logoKedua }}" alt="">@else<div class="pengimbang"></div>@endif
            @endif
            <div class="teks">
                <p class="judul">DAFTAR HADIR PENGAWAS UJIAN</p>
                <p class="sekolah">{{ $sekolah }}</p>
                <p class="ujian">{{ $ujian ? $ujian.' · ' : '' }}Tahun Pelajaran {{ $tahunPelajaran }}</p>
                @if ($alamat !== '')<p class="alamat">{{ $alamat }}</p>@endif
            </div>
            @if ($logo || $logoKedua)
                @if ($logo)<img src="{{ $logo }}" alt="">@else<div class="pengimbang"></div>@endif
            @endif
        </div>

        <table class="info">
            <tr>
                <td class="label">Hari, tanggal</td>
                <td>: <strong>{{ $hari }}</strong></td>
            </tr>
        </table>

        <table class="daftar" style="--tinggi-baris: {{ $tinggiBaris }}mm">
            <colgroup>
                <col class="no">
                <col class="waktu">
                <col class="nama">
                <col class="kelas">
                <col class="ruang">
                <col class="mapel">
                <col class="ttd">
            </colgroup>
            <thead>
                <tr>
                    <th class="no">NO</th>
                    <th class="waktu">WAKTU</th>
                    <th class="nama">PENGAWAS</th>
                    <th class="kelas">KELAS</th>
                    <th class="ruang">RUANG</th>
                    <th class="mapel">MATA PELAJARAN</th>
                    <th class="ttd">TTD</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($kelompok as $satuJenjang)
                    {{-- Satu baris pemisah hanya kalau hari itu lebih dari satu
                         jenjang. --}}
                    @if ($kelompok->count() > 1)
                        <tr><td class="pemisah" colspan="7">{{ $satuJenjang['nama'] }}</td></tr>
                    @endif
                    @foreach ($satuJenjang['baris'] as $baris)
                        <tr>
                            <td class="no">{{ $baris['nomor'] }}</td>
                            <td class="waktu">{{ $baris['waktu'] }}</td>
                            <td class="nama"></td>
                            {{-- Kelas yang dipecah ke beberapa ruang ditebalkan
                                 beserta nomor bagiannya. --}}
                            <td class="kelas">@foreach ($baris['kelas'] as $kelas)<span class="satu-kelas">@if ($kelas['bagian'])<strong>{{ $kelas['nama'] }} ({{ $kelas['bagian'] }})</strong>@else{{ $kelas['nama'] }}@endif{{ $loop->last ? '' : ',' }}</span>{{ $loop->last ? '' : ' ' }}@endforeach</td>
                            <td class="ruang">{{ $baris['ruang'] }}</td>
                            <td class="mapel"></td>
                            <td class="ttd"></td>
                        </tr>
                    @endforeach
                @endforeach
            </tbody>
        </table>
    </div>
    @endif

    <script>
        // Lembar selebar kertas diperkecil utuh supaya muat di layar HP.
        // Cetakan memakai zoom 1 lewat @media print.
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
