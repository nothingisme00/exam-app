<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $judul }}</title>
    {{-- Halaman cetak berdiri sendiri tanpa Tailwind, sama seperti daftar
         hadir. Kop dan kotak keterangannya kembar dengan daftar-hadir.blade.php,
         dan kopnya juga dengan rapor.blade.php, kalau satu diubah ubah yang
         lain. --}}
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
        .atas .catatan { margin-top: 8px; color: #92400e; font-weight: 600; }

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

        /* Tiap kelas mulai di lembar baru, supaya bisa diserahkan ke wali
           kelasnya masing masing. */
        .lembar + .lembar { margin-top: 16px; break-before: page; page-break-before: always; }

        p { margin: 0; }

        /* Kop dan blok bawah berupa tabel, bukan flex, karena halaman ini
           juga dibuat PDF oleh dompdf di server (unduh zip per mapel), dan
           dompdf tidak mengenal flex. */
        .kop { margin-bottom: 3mm; border-bottom: 2px solid #0f172a; }
        .kop td { padding: 0 0 2mm; vertical-align: middle; }
        .kop .logo { width: 14mm; }
        .kop img { display: block; width: 14mm; height: 14mm; object-fit: contain; }
        .kop .teks { padding-left: 4mm; padding-right: 4mm; text-align: center; }
        .kop .sekolah { font-size: 14px; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; }
        .kop .judul { font-size: 16px; font-weight: 700; }

        table { width: 100%; border-collapse: collapse; }

        .info { margin-bottom: 3mm; }
        .info td { padding: .3mm 0; vertical-align: top; }
        .info .label { width: 30mm; }
        .info .label-kanan { width: 24mm; }
        .info .isi-kanan { width: 36mm; }

        .daftar { font-size: 12px; }
        /* Jarak sel dirapatkan supaya kelas 40 siswa muat selembar bersama
           blok keterangan dan tanda tangan. Dengan 1 mm, kelas 36 siswa
           melempar tanda tangan sendirian ke lembar kedua. */
        .daftar th, .daftar td { border: 1px solid #0f172a; padding: .3mm 1.5mm; vertical-align: middle; line-height: 1.2; }
        .daftar th { height: 7mm; background: #dbeafe; text-align: center; }
        tr { break-inside: avoid; page-break-inside: avoid; }

        .no { width: 14mm; text-align: center; }
        .nisn { width: 24mm; }
        .angka { width: 16mm; text-align: center; }
        /* Menggantikan kolom Keterangan, keputusan pemilik produk 4 Desember
           2026. Catatan dari rumah dan keluar halaman tetap ada di Excel. */
        .waktu { width: 20mm; text-align: center; white-space: nowrap; }

        /* Benar dan Salah per tipe soal, permintaan pemilik produk 13 Desember
           2026. Lembar tetap tegak, jadi kolom angka dirapatkan dan judulnya
           dua baris. Empat tipe menyisakan Nama sekitar 39 mm. */
        .per-tipe th, .per-tipe td { padding: .3mm .8mm; }
        /* Hanya judul kolom yang dikecilkan, supaya Benar dan Salah muat 9 mm.
           Isi tabel tetap 12 piksel. */
        .per-tipe th { font-size: 10px; }
        .per-tipe th.total { font-weight: 800; }
        .per-tipe .sebagian { width: 11mm; }
        .per-tipe td.total { font-weight: 700; }
        .per-tipe .no { width: 9mm; }
        .per-tipe .nisn { width: 20mm; }
        .per-tipe .angka { width: 9mm; }
        .per-tipe .lebar { width: 12mm; }
        .per-tipe .waktu { width: 16mm; }

        .bawah { margin-top: 4mm; break-inside: avoid; page-break-inside: avoid; }
        .bawah .kiri, .bawah .tanda-tangan { padding: 0; vertical-align: top; }
        .jumlah { width: auto; }
        .jumlah td { padding: .3mm 1mm .3mm 0; }
        .isian { display: inline-block; min-width: 12mm; border-bottom: 1px solid #0f172a; text-align: center; }
        .tanda-tangan { width: 60mm; text-align: center; }
        .tanda-tangan .ruang { height: 14mm; }

        @media print {
            body { background: #fff; padding: 0; }
            .atas { display: none; }
            .lembar { width: 190mm; zoom: 1 !important; max-width: none; padding: 0; border: 0; }
            .lembar + .lembar { margin-top: 0; }
            th { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }

        @page { size: A4 portrait; margin: 10mm; }
    </style>
</head>
<body>
    <div class="atas">
        <h1>{{ count($laporan) > 1 ? $judul : 'Daftar nilai '.$laporan[0]['paket']->nama }}</h1>
        <p>{{ $ringkas }}</p>
        {{-- Hanya operator, yang boleh mencetak sebelum nilainya lengkap. --}}
        @foreach ($laporan as $isi)
            @if ($isi['catatan'])<p class="catatan">{{ count($laporan) > 1 ? $isi['paket']->mapel->nama.': ' : '' }}{{ $isi['catatan'] }}</p>@endif
        @endforeach
        <button type="button" class="tombol" onclick="window.print()">Cetak</button>
    </div>

    {{-- Satu paket satu putaran, isinya LaporanNilai::data. Semua .lembar
         wajib bersaudara langsung di body, supaya .lembar + .lembar mengganti
         halaman dan skrip zoom HP menemukannya. --}}
    @foreach ($laporan as $isi)
    @php(extract($isi))
    @foreach ($kelas as $namaKelas => $siswa)
        {{-- Mengikuti dibaca dari status, karena nilai siswa yang esainya belum
             dikoreksi masih kosong di cetakan operator. Rata rata hanya dari
             nilai yang sudah ada. --}}
        @php($ikut = $siswa->where('status', 'dikumpulkan'))
        @php($bernilai = $siswa->whereNotNull('nilai'))
        <div class="lembar">
            <table class="kop">
                <tr>
                    {{-- Sel logo yang kosong jadi pengimbang, supaya tulisan kop tetap di tengah. --}}
                    @if ($logo || $logoKedua)
                        <td class="logo">@if ($logoKedua)<img src="{{ $logoKedua }}" alt="">@endif</td>
                    @endif
                    <td class="teks">
                        <p class="judul">DAFTAR NILAI PESERTA UJIAN</p>
                        <p class="sekolah">{{ $sekolah }}</p>
                        <p>{{ $jenis }} · {{ $tahunAjaran }}</p>
                    </td>
                    @if ($logo || $logoKedua)
                        <td class="logo">@if ($logo)<img src="{{ $logo }}" alt="">@endif</td>
                    @endif
                </tr>
            </table>

            <table class="info">
                <tr>
                    <td class="label">Mata pelajaran</td>
                    <td>: {{ $paket->mapel->nama }}</td>
                    <td class="label-kanan">Kelas</td>
                    <td class="isi-kanan">: {{ $namaKelas !== '' ? $namaKelas : '-' }}</td>
                </tr>
                <tr>
                    <td class="label">Guru</td>
                    <td>: {{ $guru }}</td>
                    <td class="label-kanan">Jumlah soal</td>
                    <td class="isi-kanan">: {{ $jumlahSoal }}</td>
                </tr>
            </table>

            {{-- Kolom per tipe hanya kalau paket lebih dari satu tipe, lihat
                 AnalisisButir::kolomJenis. --}}
            @php($perTipe = $adaBenar && $kolomJenis)
            {{-- PG kompleks bisa bernilai sebagian, jadi ia dan Semua soal
                 mendapat kolom Sebagian, permintaan pemilik produk 13 Desember 2026. --}}
            @php($adaSebagian = $perTipe && collect($kolomJenis)->contains('sebagian', true))
            @php($baris = $perTipe ? ' rowspan="2"' : '')
            <table class="daftar{{ $perTipe ? ' per-tipe' : '' }}">
                <thead>
                    <tr>
                        <th class="no"{!! $baris !!}>Nomor</th>
                        <th class="nisn"{!! $baris !!}>NISN</th>
                        <th{!! $baris !!}>Nama</th>
                        @if ($perTipe)
                            @foreach ($kolomJenis as $tipe)
                                <th colspan="{{ isset($tipe['maks']) ? 1 : (! empty($tipe['sebagian']) ? 3 : 2) }}">{{ $tipe['nama'] }}</th>
                            @endforeach
                            <th class="total" colspan="{{ $adaSebagian ? 3 : 2 }}">Semua soal</th>
                        @elseif ($adaBenar)
                            <th class="angka">Benar</th><th class="angka">Salah</th>
                        @endif
                        <th class="angka{{ $perTipe ? ' lebar' : '' }}"{!! $baris !!}>Nilai</th>
                        <th class="angka"{!! $baris !!}>Nilai Bulat</th>
                        <th class="waktu"{!! $baris !!}>Waktu</th>
                    </tr>
                    @if ($perTipe)
                        <tr>
                            @foreach ($kolomJenis as $tipe)
                                @if (isset($tipe['maks']))
                                    <th class="angka lebar">Skor /{{ $tipe['maks'] }}</th>
                                @else
                                    <th class="angka">Benar</th>
                                    @if (! empty($tipe['sebagian']))<th class="angka sebagian">Sebagian</th>@endif
                                    <th class="angka">Salah</th>
                                @endif
                            @endforeach
                            <th class="angka total">Benar</th>
                            @if ($adaSebagian)<th class="angka total sebagian">Sebagian</th>@endif
                            <th class="angka total">Salah</th>
                        </tr>
                    @endif
                </thead>
                <tbody>
                    @foreach ($siswa as $satu)
                        <tr>
                            <td class="no">{{ $loop->iteration }}</td>
                            <td class="nisn">{{ $satu['nomor_induk'] ?? $satu['identitas'] }}</td>
                            <td>{{ $satu['nama'] }}</td>
                            {{-- Salah adalah soal dikerjakan dikurangi yang benar, jadi soal
                                 yang dikosongkan ikut terhitung salah. --}}
                            @if ($perTipe)
                                @foreach ($kolomJenis as $tipe)
                                    @php($angka = $satu['per_jenis'][$tipe['jenis']] ?? 0)
                                    {{-- Esai cukup jumlah skornya, tipe lain benar lalu salah. --}}
                                    <td class="angka">{{ $satu['nilai'] === null ? '-' : $angka }}</td>
                                    @isset($tipe['soal'])
                                        @php($sebagian = ! empty($tipe['sebagian']) ? ($satu['sebagian'] ?? 0) : 0)
                                        @if (! empty($tipe['sebagian']))
                                            <td class="angka">{{ $satu['nilai'] === null ? '-' : $sebagian }}</td>
                                        @endif
                                        <td class="angka">{{ $satu['nilai'] === null ? '-' : max(0, $tipe['soal'] - $angka - $sebagian) }}</td>
                                    @endisset
                                @endforeach
                            @endif
                            {{-- Semua soal paling kanan sebelum Nilai dan lebih tebal
                                 selama ada kolom per tipe, permintaan pemilik produk
                                 13 Desember 2026. --}}
                            @if ($adaBenar)
                                <td class="angka{{ $perTipe ? ' total' : '' }}">{{ $satu['nilai'] === null ? '-' : $satu['jumlah_benar'] }}</td>
                                @if ($adaSebagian)
                                    <td class="angka total">{{ $satu['nilai'] === null ? '-' : ($satu['sebagian'] ?? 0) }}</td>
                                @endif
                                <td class="angka{{ $perTipe ? ' total' : '' }}">{{ $satu['nilai'] === null ? '-' : max(0, $jumlahSoal - $satu['jumlah_benar'] - ($adaSebagian ? ($satu['sebagian'] ?? 0) : 0)) }}</td>
                            @endif
                            <td class="angka">{{ $satu['nilai'] ?? '-' }}</td>
                            {{-- Setengah dibulatkan ke atas, permintaan pemilik produk
                                 9 Desember 2026. --}}
                            <td class="angka">{{ $satu['nilai'] === null ? '-' : (int) round((float) $satu['nilai']) }}</td>
                            <td class="waktu">{{ $satu['lama_menit'] === null ? '-' : $satu['lama_menit'].' menit' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <table class="bawah"><tr>
                <td class="kiri">
                    <p>Keterangan:</p>
                    <table class="jumlah">
                        <tr>
                            <td>1. Jumlah siswa</td>
                            <td>: <span class="isian">{{ $siswa->count() }}</span> orang</td>
                        </tr>
                        <tr>
                            <td>2. Mengikuti ujian</td>
                            <td>: <span class="isian">{{ $ikut->count() }}</span> orang</td>
                        </tr>
                        <tr>
                            <td>3. Tidak mengikuti ujian</td>
                            <td>: <span class="isian">{{ $siswa->count() - $ikut->count() }}</span> orang</td>
                        </tr>
                        <tr>
                            <td>4. Rata rata nilai kelas</td>
                            <td>: <span class="isian">{{ $bernilai->isEmpty() ? '-' : round($bernilai->avg('nilai'), 2) }}</span></td>
                        </tr>
                    </table>
                </td>

                <td class="tanda-tangan">
                    <p>{{ now()->translatedFormat('j F Y') }}</p>
                    <p>Guru mata pelajaran</p>
                    <div class="ruang"></div>
                    <p>({{ $guru }})</p>
                </td>
            </tr></table>
        </div>
    @endforeach
    @endforeach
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
