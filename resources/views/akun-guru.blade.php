<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Akun guru {{ $sekolah }}</title>
    {{-- Halaman cetak berdiri sendiri tanpa Tailwind, sama seperti kartu
         ujian dan daftar hadir. --}}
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
        .atas .rahasia { margin-top: 8px; color: #92400e; }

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
        .kop .sekolah { font-size: 16px; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; }
        .kop .judul { margin: 4px 0; font-size: 18px; font-weight: 700; }

        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #0f172a; padding: 6px 8px; vertical-align: top; }
        th { background: #f1f5f9; font-size: 13px; text-align: left; }
        tr { break-inside: avoid; }

        .no { width: 56px; text-align: center; }
        .kode { font-family: ui-monospace, monospace; font-size: 15px; letter-spacing: .04em; }
        .diganti { color: #475569; font-style: italic; }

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
        <h1>Akun guru</h1>
        <p>{{ $guru->count() }} guru. Untuk menyimpan sebagai PDF, tekan Cetak lalu pilih Simpan sebagai PDF.</p>
        <p>Tidak tersimpan berarti guru sudah mengganti kata sandinya sendiri, atau akunnya dibuat sebelum tabel ini ada. Buat kata sandi baru di halaman guru itu kalau perlu.</p>
        <p class="rahasia">Siapapun yang memegang tabel ini bisa masuk sebagai guru dan membaca soalnya. Bagikan hanya ke orang yang berhak.</p>
        <button type="button" class="tombol" onclick="window.print()">Cetak</button>
    </div>

    <div class="lembar">
        <div class="kop">
            <p class="sekolah">{{ $sekolah }}</p>
            <p class="judul">DAFTAR AKUN GURU</p>
            <p>Masuk lewat {{ $alamatMasuk }}</p>
        </div>

        <table>
            <thead>
                <tr>
                    <th class="no">Nomor</th>
                    <th>Nama</th>
                    <th>NIP</th>
                    <th>Username</th>
                    <th>Kata sandi</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($guru as $satu)
                    <tr>
                        <td class="no">{{ $loop->iteration }}</td>
                        <td>{{ $satu->nama }}</td>
                        <td>{{ $satu->nomor_induk ?? '-' }}</td>
                        <td class="kode">{{ $satu->identitas }}</td>
                        @if ($satu->kata_sandi_kartu)
                            <td class="kode">{{ $satu->kata_sandi_kartu }}</td>
                        @else
                            <td class="diganti">Tidak tersimpan</td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</body>
</html>
