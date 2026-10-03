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

        body {
            margin: 0;
            padding: 16px;
            background: #f8fafc;
            color: #0f172a;
            font-family: ui-sans-serif, system-ui, sans-serif;
            font-size: 16px;
        }

        .atas { max-width: 800px; margin: 0 auto 16px; }
        .atas h1 { margin: 0 0 4px; font-size: 20px; }
        .atas p { margin: 0; color: #475569; }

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
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
        }

        .kartu {
            break-inside: avoid;
            border: 1px solid #94a3b8;
            border-radius: 12px;
            background: #fff;
            padding: 12px 14px;
        }

        .sekolah { display: flex; align-items: center; gap: 6px; margin: 0; font-size: 13px; color: #475569; text-transform: uppercase; letter-spacing: .04em; }
        .sekolah img { width: 24px; height: 24px; object-fit: contain; }
        .nama { margin: 6px 0 2px; font-size: 18px; font-weight: 700; }
        .kelas { font-size: 14px; color: #475569; }

        .baris { display: flex; justify-content: space-between; gap: 8px; margin-top: 10px; }
        .baris div { flex: 1; }
        .label { font-size: 12px; color: #475569; text-transform: uppercase; letter-spacing: .04em; }
        .nilai { font-family: ui-monospace, monospace; font-size: 20px; font-weight: 700; letter-spacing: .06em; }

        .alamat { margin: 10px 0 0; font-size: 13px; color: #334155; }
        .alamat b { font-family: ui-monospace, monospace; }

        .catatan { margin-top: 10px; border-top: 1px dashed #cbd5e1; padding-top: 8px; font-size: 12px; color: #475569; }

        @media print {
            body { background: #fff; padding: 0; }
            .atas { display: none; }
            .lembar { max-width: none; gap: 8px; }
        }

        @page { margin: 12mm; }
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
                <p class="sekolah">
                    @if ($logo)<img src="{{ $logo }}" alt="">@endif
                    {{ $sekolah }}
                </p>
                <p class="nama">{{ $satu['nama'] }}</p>
                <p class="kelas">
                    {{ $kelas->nama }}@if ($satu['nomor_induk']) · NISN {{ $satu['nomor_induk'] }}@endif
                </p>

                <div class="baris">
                    <div>
                        <p class="label">Username</p>
                        <p class="nilai">{{ $satu['identitas'] }}</p>
                    </div>
                    <div>
                        <p class="label">Kata sandi</p>
                        <p class="nilai">{{ $satu['kata_sandi'] ?? 'belum ada' }}</p>
                    </div>
                </div>

                <p class="alamat">Masuk lewat <b>{{ $alamatMasuk }}</b></p>

                <p class="catatan">{{ $catatan }}</p>
            </div>
        @endforeach
    </div>
</body>
</html>
