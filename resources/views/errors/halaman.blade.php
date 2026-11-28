<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $kode }}</title>
    {{-- Berdiri sendiri tanpa berkas tampilan, supaya tetap terbaca walaupun
         galatnya justru membuat berkas tampilan gagal dimuat. --}}
    <style>
        body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center;
               background: #f1f5f9; color: #0f172a; font: 16px/1.5 system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif; }
        main { box-sizing: border-box; width: calc(100% - 32px); margin: 16px; max-width: 26rem; padding: 24px; background: #fff; border: 2px solid #e2e8f0; border-radius: 8px; }
        p { margin: 0 0 20px; }
        .kode { margin-bottom: 8px; color: #64748b; font-size: 14px; }
        a { display: inline-block; padding: 10px 16px; border-radius: 8px; background: #1d4ed8; color: #fff; text-decoration: none; font-weight: 600; }
    </style>
</head>
<body>
    <main>
        <p class="kode">Kode {{ $kode }}</p>
        <p>{{ $isi }}</p>
        <a href="/" target="_top">Ke beranda</a>
    </main>
</body>
</html>
