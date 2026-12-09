<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Rapor {{ $sekolah->adalahLatihan() ? 'simulasi ' : '' }}{{ $kelas->nama }}</title>
    {{-- Rapor wali kelas, PRD bagian 7.11, format umum Kurikulum Merdeka.
         Berdiri sendiri tanpa Tailwind seperti daftar nilai. Kopnya kembar
         dengan laporan-nilai.blade.php dan daftar-hadir.blade.php, kalau satu
         diubah ubah yang lain. Satu siswa mulai di lembar baru. --}}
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

        .lembar + .lembar { margin-top: 16px; break-before: page; }

        p { margin: 0; }

        .kop { display: flex; align-items: center; gap: 4mm; margin-bottom: 3mm; padding-bottom: 2mm; border-bottom: 2px solid #0f172a; }
        .kop img, .kop .pengimbang { flex: none; width: 14mm; height: 14mm; object-fit: contain; }
        .kop .teks { flex: 1; text-align: center; }
        .kop .sekolah { font-size: 14px; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; }
        .kop .judul { font-size: 16px; font-weight: 700; }

        table { width: 100%; border-collapse: collapse; }

        .info { margin-bottom: 4mm; }
        .info td { padding: .3mm 0; vertical-align: top; }
        .info .label { width: 34mm; }
        .info .label-kanan { width: 30mm; }
        .info .isi-kanan { width: 40mm; }

        h2 { margin: 4mm 0 1.5mm; font-size: 13px; }

        .tabel th, .tabel td { border: 1px solid #0f172a; padding: 1mm 1.5mm; vertical-align: top; line-height: 1.3; }
        .tabel th { background: #dbeafe; text-align: center; }
        .tabel .kelompok td { background: #f1f5f9; font-weight: 700; }
        tr { break-inside: avoid; }

        .no { width: 9mm; text-align: center; }
        .angka { width: 18mm; text-align: center; }
        .mapel { width: 52mm; }

        .catatan { min-height: 14mm; border: 1px solid #0f172a; padding: 1.5mm; }

        .tanda-tangan { display: flex; justify-content: space-between; gap: 8mm; margin-top: 6mm; break-inside: avoid; }
        .tanda-tangan > div { width: 60mm; text-align: center; }
        .tanda-tangan .ruang { height: 16mm; }
        .kepala { margin: 4mm auto 0; width: 70mm; text-align: center; break-inside: avoid; }
        /* Tanda tangan digital kepala sekolah, letaknya sama dengan kartu ujian. */
        .kepala .ruang { position: relative; height: 16mm; }
        .kepala .ruang img {
            position: absolute;
            left: 50%;
            bottom: -2.5mm;
            transform: translateX(-50%);
            max-width: 50mm;
            max-height: 18.5mm;
            object-fit: contain;
        }

        @media print {
            body { background: #fff; padding: 0; }
            .atas { display: none; }
            .lembar { width: 190mm; zoom: 1 !important; max-width: none; padding: 0; border: 0; }
            .lembar + .lembar { margin-top: 0; }
            th, .kelompok td { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }

        @page { size: A4 portrait; margin: 10mm; }
    </style>
</head>
<body>
    <div class="atas">
        <h1>Rapor {{ $kelas->nama }}</h1>
        <p>{{ $siswa->count() }} siswa. Tiap siswa dicetak di lembar sendiri.</p>
        <button type="button" class="tombol" onclick="window.print()">Cetak</button>
    </div>

    @foreach ($siswa as $satu)
        <div class="lembar">
            <div class="kop">
                @if ($logo || $logoKedua)
                    @if ($logoKedua)<img src="{{ $logoKedua }}" alt="">@else<div class="pengimbang"></div>@endif
                @endif
                <div class="teks">
                    <p class="judul">{{ $judul }}</p>
                    <p class="sekolah">{{ $sekolah->nama }}</p>
                </div>
                @if ($logo || $logoKedua)
                    @if ($logo)<img src="{{ $logo }}" alt="">@else<div class="pengimbang"></div>@endif
                @endif
            </div>

            <table class="info">
                <tr>
                    <td class="label">Nama peserta didik</td>
                    <td>: {{ $satu['nama'] }}</td>
                    <td class="label-kanan">Kelas</td>
                    <td class="isi-kanan">: {{ $kelas->nama }}</td>
                </tr>
                <tr>
                    <td class="label">NISN</td>
                    <td>: {{ $satu['nisn'] ?? '-' }}</td>
                    <td class="label-kanan">Fase</td>
                    <td class="isi-kanan">: {{ $fase }}</td>
                </tr>
                <tr>
                    <td class="label">Sekolah</td>
                    <td>: {{ $sekolah->nama }}</td>
                    <td class="label-kanan">Semester</td>
                    <td class="isi-kanan">: {{ $semester }}</td>
                </tr>
                <tr>
                    <td class="label">Alamat</td>
                    <td>: {{ $sekolah->alamat ?? '-' }}</td>
                    <td class="label-kanan">Tahun pelajaran</td>
                    <td class="isi-kanan">: {{ $tahunPelajaran }}</td>
                </tr>
            </table>

            <table class="tabel">
                <thead>
                    <tr>
                        <th class="no">No</th>
                        <th class="mapel">Mata pelajaran</th>
                        <th class="angka">Nilai akhir</th>
                        <th>Capaian kompetensi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach (['Umum' => 'A. Kelompok mata pelajaran umum', 'Kejuruan' => 'B. Kelompok mata pelajaran kejuruan'] as $kunci => $judulKelompok)
                        @if ($satu['mapel']->has($kunci))
                            <tr class="kelompok"><td colspan="4">{{ $judulKelompok }}</td></tr>
                            @foreach ($satu['mapel'][$kunci] as $mapel)
                                <tr>
                                    <td class="no">{{ $loop->iteration }}</td>
                                    <td>{{ $mapel['nama'] }}</td>
                                    <td class="angka">{{ $mapel['nilai'] ?? '-' }}</td>
                                    <td>{{ $mapel['deskripsi'] ?? '' }}</td>
                                </tr>
                            @endforeach
                        @endif
                    @endforeach
                </tbody>
            </table>

            <h2>Ekstrakurikuler</h2>
            <table class="tabel">
                <thead>
                    <tr>
                        <th class="no">No</th>
                        <th>Kegiatan</th>
                        <th class="mapel">Predikat</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($satu['ekskul'] as $ekskul)
                        <tr>
                            <td class="no">{{ $loop->iteration }}</td>
                            <td>{{ $ekskul->nama }}</td>
                            <td>{{ $ekskul->predikat }}</td>
                        </tr>
                    @empty
                        <tr><td class="no">-</td><td>-</td><td>-</td></tr>
                    @endforelse
                </tbody>
            </table>

            <h2>Ketidakhadiran</h2>
            <table class="tabel" style="width: 90mm">
                <tr><td>Sakit</td><td class="angka">{{ $satu['rapor']->sakit ?? 0 }} hari</td></tr>
                <tr><td>Izin</td><td class="angka">{{ $satu['rapor']->izin ?? 0 }} hari</td></tr>
                <tr><td>Tanpa keterangan</td><td class="angka">{{ $satu['rapor']->alpa ?? 0 }} hari</td></tr>
            </table>

            <h2>Catatan wali kelas</h2>
            <div class="catatan">{{ $satu['rapor']->catatan ?? '' }}</div>

            @if ($satu['rapor']?->kenaikan)
                <h2>Keputusan</h2>
                <div class="catatan">
                    {{ [
                        'naik' => 'Naik ke '.$naikKe,
                        'tidak_naik' => 'Tidak naik kelas',
                        'lulus' => 'Lulus',
                        'tidak_lulus' => 'Tidak lulus',
                    ][$satu['rapor']->kenaikan] }}
                </div>
            @endif

            <div class="tanda-tangan">
                <div>
                    <p>&nbsp;</p>
                    <p>Orang tua/Wali</p>
                    <div class="ruang"></div>
                    <p>(.................................)</p>
                </div>
                <div>
                    <p>{{ $tempatTanggal ?: ' ' }}</p>
                    <p>Wali kelas</p>
                    <div class="ruang"></div>
                    <p>({{ $wali }})</p>
                </div>
            </div>

            <div class="kepala">
                <p>Mengetahui,</p>
                <p>Kepala sekolah</p>
                <div class="ruang">@if ($ttdKepala)<img src="{{ $ttdKepala }}" alt="">@endif</div>
                <p>({{ $kepala ?: '.................................' }})</p>
                @if ($nipKepala)<p>{{ $sebutanNomorKepala }} {{ $nipKepala }}</p>@endif
            </div>
        </div>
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
