<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $judul }}</title>
    {{-- Laporan resmi leger nilai, dicetak atau disimpan sebagai PDF lewat
         browser, permintaan pemilik produk 3 Desember 2026. Berdiri sendiri
         tanpa Tailwind. Kop dan dasar CSS-nya kembar dengan absen-pengawas. --}}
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

        /* Tab jenjang, hanya di layar. */
        .tab { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 12px; }
        .tab a { padding: 10px 14px; line-height: 20px; border: 1px solid #cbd5e1; border-radius: 8px; background: #fff; color: #0f172a; font-size: 14px; text-decoration: none; }
        .tab a.aktif { border-color: #1d4ed8; background: #1d4ed8; color: #fff; font-weight: 600; }

        .lembar {
            /* Selebar isi kertas A4 mendatar, juga di layar. Di HP diperkecil
               utuh lewat skrip di akhir halaman. */
            width: 277mm;
            box-sizing: content-box;
            margin: 0 auto;
            padding: 24px;
            border: 1px solid #cbd5e1;
            background: #fff;
            color: #000;
        }

        /* Tiap kelas mulai di halaman baru. Semua .lembar wajib bersaudara
           langsung di body. */
        .lembar + .lembar { margin-top: 16px; break-before: page; }

        p { margin: 0; }

        .kop { position: relative; display: flex; align-items: center; gap: 4mm; margin-bottom: 3mm; padding-bottom: 1mm; border-bottom: 2.5px solid #000; }
        .kop::after { content: ''; position: absolute; left: 0; right: 0; bottom: -4px; border-bottom: 1px solid #000; }
        .kop img, .kop .pengimbang { flex: none; width: 14mm; height: 14mm; object-fit: contain; }
        .kop .teks { flex: 1; min-width: 0; text-align: center; line-height: 1.25; }
        .kop .sekolah { font-size: 15px; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; }
        .kop .judul { font-size: 16px; font-weight: 700; letter-spacing: .06em; }
        .kop .ujian { font-size: 11px; font-weight: 600; letter-spacing: .03em; text-transform: uppercase; }
        .kop .alamat { font-size: 10px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

        table { width: 100%; border-collapse: collapse; }

        .info { margin: 4mm 0 2.5mm; }
        .info td { padding: .4mm 0; vertical-align: top; }
        .info .label { width: 28mm; }
        .info .kanan { width: 38mm; padding-left: 10mm; }

        .daftar { font-size: 11px; table-layout: fixed; border: 1.5px solid #000; }
        .daftar th, .daftar td { border: 1px solid #000; padding: .8mm 1.5mm; vertical-align: middle; line-height: 1.25; }
        .daftar th { background: #404040; color: #fff; font-size: 10px; letter-spacing: .03em; text-align: center; border-bottom-width: 1.5px; }
        .daftar thead { display: table-header-group; }
        .daftar td { height: 5mm; }
        tr { break-inside: avoid; }

        .no { width: 9mm; text-align: center; font-variant-numeric: tabular-nums; }
        .nisn { width: 22mm; text-align: center; font-variant-numeric: tabular-nums; }
        .nama { width: 58mm; }
        .ket { width: 34mm; font-size: 9px; line-height: 1.15 !important; }
        .nilai { padding-left: .4mm !important; padding-right: .4mm !important; text-align: center; font-variant-numeric: tabular-nums; }

        /* Kelas bermapel banyak menulis judul mapel tegak, supaya 15 mapel
           tetap muat di kertas mendatar. */
        .tegak { height: 27mm; vertical-align: bottom !important; }
        .tegak span { display: inline-block; max-height: 25mm; writing-mode: vertical-rl; transform: rotate(180deg); text-align: left; }

        /* Sel tanpa angka menyebut sebabnya, kecil dan abu. */
        .alasan { color: #475569; font-size: 9.5px; }
        .rapat .alasan { font-size: 7.5px; line-height: 1.1 !important; }
        .rata td { background: #e7e7e7; font-weight: 700; border-top-width: 1.5px; }

        .arti { margin-top: 1.5mm; color: #334155; font-size: 9.5px; }

        .tanda-tangan { display: flex; justify-content: space-between; margin-top: 4mm; break-inside: avoid; }
        .tanda-tangan > div { width: 70mm; text-align: center; line-height: 1.4; }
        .tanda-tangan .ruang { position: relative; height: 14mm; }
        /* Tanda tangan digital kepala sekolah, letaknya sama dengan rapor. */
        .tanda-tangan .ruang img {
            position: absolute;
            left: 50%;
            bottom: -2.5mm;
            transform: translateX(-50%);
            max-width: 50mm;
            max-height: 18.5mm;
            object-fit: contain;
        }
        .tanda-tangan .nama-ttd { font-weight: 700; text-decoration: underline; }

        @media print {
            body { background: #fff; padding: 0; }
            .atas { display: none; }
            .lembar { width: 277mm; zoom: 1 !important; max-width: none; padding: 0; border: 0; }
            .lembar + .lembar { margin-top: 0; }
            /* Tanpa ini Chrome tidak mencetak latar abu. */
            th, .rata td { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }

        @page { size: A4 landscape; margin: 10mm; }
    </style>
</head>
<body>
    <div class="atas">
        <h1>{{ $judul }}</h1>
        <p>{{ $kelas->count() }} kelas. Tiap kelas dicetak di lembar sendiri. Pilih Simpan sebagai PDF di jendela cetak untuk menyimpannya.</p>
        @if ($tab)
            <div class="tab">
                @foreach ($tab as $satu)
                    <a href="{{ $satu['alamat'] }}" @class(['aktif' => $satu['aktif']])>{{ $satu['nama'] }}</a>
                @endforeach
            </div>
        @endif
        @if ($kelas->isNotEmpty())
            <button type="button" class="tombol" onclick="window.print()">Cetak</button>
        @endif
    </div>

    @foreach ($kelas as $blok)
        @php
            $tegak = count($blok['kolom']) > 6;
            $tulisan = collect($blok['siswa'])->flatMap(fn ($siswa) => array_column($siswa['sel'], 'teks'))->filter()->unique();
        @endphp
        <div class="lembar">
            <div class="kop">
                @if ($logo || $logoKedua)
                    @if ($logoKedua)<img src="{{ $logoKedua }}" alt="">@else<div class="pengimbang"></div>@endif
                @endif
                <div class="teks">
                    <p class="sekolah">{{ $sekolah }}</p>
                    <p class="judul">LEGER NILAI</p>
                    <p class="ujian">{{ $ujian }} · Semester {{ $semester }} · Tahun Pelajaran {{ $tahunPelajaran }}</p>
                    @if ($alamat !== '')<p class="alamat">{{ $alamat }}</p>@endif
                </div>
                @if ($logo || $logoKedua)
                    @if ($logo)<img src="{{ $logo }}" alt="">@else<div class="pengimbang"></div>@endif
                @endif
            </div>

            <table class="info">
                <tr>
                    <td class="label">Kelas</td>
                    <td>: <strong>{{ $blok['nama'] }}</strong></td>
                    <td class="kanan">Jumlah siswa</td>
                    <td>: {{ count($blok['siswa']) }} siswa</td>
                </tr>
                <tr>
                    <td class="label">Wali kelas</td>
                    <td>: {{ $blok['wali'] ?: '-' }}</td>
                    <td class="kanan">Mata pelajaran</td>
                    <td>: {{ count($blok['kolom']) }}</td>
                </tr>
            </table>

            <table @class(["daftar", "rapat" => $tegak])>
                <colgroup>
                    <col class="no">
                    <col class="nisn">
                    <col class="nama">
                    @foreach ($blok['kolom'] as $kolom)<col>@endforeach
                    <col class="ket">
                </colgroup>
                <thead>
                    <tr>
                        <th>NO</th>
                        <th>NISN</th>
                        <th>NAMA SISWA</th>
                        @foreach ($blok['kolom'] as $kolom)
                            <th @class(['tegak' => $tegak])><span>{{ $kolom['judul'] }}</span></th>
                        @endforeach
                        <th>KETERANGAN</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($blok['siswa'] as $siswa)
                        <tr>
                            <td class="no">{{ $siswa['absen'] ?? $loop->iteration }}</td>
                            <td class="nisn">{{ $siswa['nisn'] }}</td>
                            <td class="nama">{{ $siswa['nama'] }}</td>
                            @foreach ($blok['kolom'] as $kolom)
                                @php($sel = $siswa['sel'][$kolom['kunci']])
                                @if ($sel['teks'] === null)
                                    <td class="nilai">{{ $sel['nilai'] === null ? '' : number_format($sel['nilai'], 2, ',', '.') }}</td>
                                @else
                                    <td class="nilai alasan">{{ $sel['teks'] }}</td>
                                @endif
                            @endforeach
                            <td class="ket">{{ $siswa['catatan'] }}</td>
                        </tr>
                    @endforeach
                    <tr class="rata">
                        <td colspan="3">Rata-rata kelas</td>
                        @foreach ($blok['kolom'] as $kolom)
                            <td class="nilai">{{ $blok['rata'][$kolom['kunci']] === null ? '' : number_format($blok['rata'][$kolom['kunci']], 2, ',', '.') }}</td>
                        @endforeach
                        <td></td>
                    </tr>
                </tbody>
            </table>

            @if ($tulisan->isNotEmpty())
                <p class="arti">Keterangan: {{ $tulisan->map(fn ($teks) => $teks.' = '.lcfirst($arti[$teks][2]))->implode(' · ') }}.</p>
            @endif

            <div class="tanda-tangan">
                <div>
                    <p>Mengetahui,</p>
                    <p>Kepala sekolah</p>
                    <div class="ruang">@if ($ttdKepala)<img src="{{ $ttdKepala }}" alt="">@endif</div>
                    <p class="nama-ttd">{{ $kepala ?: '.................................' }}</p>
                    @if ($nipKepala)<p>{{ $sebutanNomorKepala }} {{ $nipKepala }}</p>@endif
                </div>
                <div>
                    <p>{{ $tempatTanggal }}</p>
                    <p>Wali kelas</p>
                    <div class="ruang"></div>
                    <p class="nama-ttd">{{ $blok['wali'] ?: '.................................' }}</p>
                </div>
            </div>
        </div>
    @endforeach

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
