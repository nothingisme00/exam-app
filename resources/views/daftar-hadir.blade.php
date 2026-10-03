<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daftar hadir {{ $sesi->ruangan }}</title>
    {{-- Halaman cetak berdiri sendiri tanpa Tailwind, sama seperti kartu
         ujian, supaya hasil di kertas tidak berubah kalau kelas tampilan
         aplikasi berubah. --}}
    <style>
        * { box-sizing: border-box; }

        body {
            margin: 0;
            padding: 16px;
            background: #f8fafc;
            color: #0f172a;
            font-family: ui-sans-serif, system-ui, sans-serif;
            font-size: 14px;
        }

        .atas { max-width: 800px; margin: 0 auto 16px; }
        .atas h1 { margin: 0 0 4px; font-size: 20px; }
        .atas p { margin: 0; color: #475569; font-size: 16px; }

        .tombol {
            display: inline-block;
            margin-top: 12px;
            padding: 12px 20px;
            border: 0;
            border-radius: 12px;
            background: #1d4ed8;
            color: #fff;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
        }

        .lembar {
            max-width: 800px;
            margin: 0 auto;
            padding: 24px;
            border: 1px solid #cbd5e1;
            background: #fff;
        }

        .kop { margin-bottom: 12px; padding-bottom: 8px; border-bottom: 2px solid #0f172a; text-align: center; }
        .kop p { margin: 0; }
        .kop img { display: block; width: 56px; height: 56px; margin: 0 auto 6px; object-fit: contain; }
        .kop .sekolah { font-size: 16px; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; }
        .kop .judul { margin: 4px 0; font-size: 18px; font-weight: 700; }

        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #0f172a; padding: 6px 8px; vertical-align: top; }
        th { background: #f1f5f9; font-size: 13px; text-align: left; }
        tr { break-inside: avoid; }

        .no { width: 56px; text-align: center; }
        .identitas { width: 110px; }
        td.identitas { font-family: ui-monospace, monospace; }

        /* Tanda tangan zig-zag. Nomor ganjil di separuh kiri dan genap di
           separuh kanan, supaya tanda tangan siswa yang berurutan tidak
           saling menimpa. */
        .ttd { width: 80px; height: 40px; font-size: 12px; }
        .ttd-kiri { border-right: 0; }
        .ttd-kanan { border-left: 0; }
        .ket { width: 100px; }

        /* Ruang berisi 30 siswa lanjut ke lembar kedua. Blok jumlah dan tanda
           tangan pengawas tidak boleh terbelah di pergantian lembar. */
        .bawah { display: flex; justify-content: space-between; gap: 24px; margin-top: 16px; break-inside: avoid; }
        .isian { display: inline-block; min-width: 48px; border-bottom: 1px solid #0f172a; text-align: center; }
        .tanda-tangan { width: 220px; text-align: center; }
        .tanda-tangan .ruang { height: 64px; }

        @media print {
            body { background: #fff; padding: 0; }
            .atas { display: none; }
            .lembar { max-width: none; padding: 0; border: 0; }
            th { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }

        @page { size: A4 portrait; margin: 12mm; }
    </style>
</head>
<body>
    <div class="atas">
        <h1>Daftar hadir {{ $sesi->ruangan }}</h1>
        <p>{{ $jumlah }} peserta. Cetak lalu edarkan untuk ditandatangani siswa.</p>
        <button type="button" class="tombol" onclick="window.print()">Cetak</button>
    </div>

    <div class="lembar">
        <div class="kop">
            @if ($logo)<img src="{{ $logo }}" alt="">@endif
            <p class="sekolah">{{ $sekolah }}</p>
            <p class="judul">DAFTAR HADIR PESERTA UJIAN</p>
            <p>{{ $sesi->nama }} · {{ $sesi->ruangan }}</p>
            <p>
                {{ $sesi->jadwal_mulai->translatedFormat('l, j F Y') }} ·
                {{ $sesi->jadwal_mulai->format('H:i') }} sampai {{ $sesi->jadwal_selesai->format('H:i') }}
            </p>
        </div>

        <table>
            <thead>
                <tr>
                    <th class="no">Nomor</th>
                    <th class="identitas">Username</th>
                    <th>Nama</th>
                    <th>Kelas</th>
                    <th colspan="2">Tanda tangan</th>
                    <th class="ket">Keterangan</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($peserta as $satu)
                    <tr>
                        <td class="no">{{ $loop->iteration }}</td>
                        <td class="identitas">{{ $satu['identitas'] }}</td>
                        <td>{{ $satu['nama'] }}</td>
                        <td>{{ $satu['kelas'] }}</td>
                        <td class="ttd ttd-kiri">{{ $loop->odd ? $loop->iteration.'.' : '' }}</td>
                        <td class="ttd ttd-kanan">{{ $loop->even ? $loop->iteration.'.' : '' }}</td>
                        <td class="ket">{{ $satu['tidak_hadir'] ? 'Tidak hadir' : '' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        {{-- Selama sesi belum dibuka, jumlah hadir diisi tangan oleh pengawas. --}}
        <div class="bawah">
            <p>
                Jumlah peserta {{ $jumlah }} ·
                Hadir <span class="isian">{{ $hadir ?? '' }}</span> ·
                Tidak hadir <span class="isian">{{ $tidakHadir ?? '' }}</span>
            </p>

            <div class="tanda-tangan">
                <p>Pengawas</p>
                <div class="ruang"></div>
                <p>({{ $pengawas ?? '.................................' }})</p>
            </div>
        </div>
    </div>
</body>
</html>
