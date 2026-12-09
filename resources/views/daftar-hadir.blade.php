<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $judul }}</title>
    {{-- Halaman cetak berdiri sendiri tanpa Tailwind, sama seperti kartu
         ujian, supaya hasil di kertas tidak berubah kalau kelas tampilan
         aplikasi berubah. Ukuran lembar ditulis dalam milimeter karena
         tinggi baris dihitung controller supaya satu ruang muat selembar A4. --}}
    <style>
        * { box-sizing: border-box; }

        /* Chrome di Android membesarkan huruf sendiri saat menyusun halaman
           untuk kertas, karena lebar kertas tidak sama dengan lebar layar HP.
           Baris jadi tinggi dan kolom terlipat, jadi cetakan dari HP pengawas
           berantakan padahal di laptop rapi. Laporan 18 November 2026. */
        html { -webkit-text-size-adjust: 100%; text-size-adjust: 100%; }

        body {
            margin: 0;
            padding: 16px;
            background: #f8fafc;
            color: #0f172a;
            /* Arial atas pilihan pemilik produk 9 Oktober 2026, supaya hasil
               cetak sama di komputer manapun yang mencetaknya. */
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
            text-decoration: none;
        }

        /* Tab jenjang dan hari, sama dengan pilihan ujian di kartu ujian. Yang
           tidak terpilih berbingkai. */
        .pilihan { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin-top: 12px; }
        .label-pilihan { flex-basis: 100%; color: #475569; font-size: 16px; }
        .pilihan .tombol { margin-top: 0; }
        .pilihan .lain { background: #fff; color: #1d4ed8; box-shadow: inset 0 0 0 2px #1d4ed8; }
        .pilihan .hitung { margin-left: 4px; font-size: 14px; font-weight: 400; opacity: .85; }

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

        /* Ruang gabungan dua mapel dicetak satu lembar per mapel. */
        .lembar + .lembar { margin-top: 16px; break-before: page; }

        p { margin: 0; }

        /* Logo kedua di kiri, logo sekolah di kanan, sama dengan kartu ujian
           (ditukar atas permintaan pemilik produk 28 November 2026). Kalau
           hanya satu, sisi lainnya pengimbang selebar logo supaya tulisan tetap
           di tengah.
           Garis bawah ganda, tebal lalu tipis lewat ::after, karena bayangan
           tidak selalu ikut tercetak. Kop tidak lagi kembar dengan
           laporan-nilai sejak 28 November 2026. */
        .kop { position: relative; display: flex; align-items: center; gap: 4mm; margin-bottom: 3mm; padding-bottom: 1.5mm; border-bottom: 2.5px solid #0f172a; }
        .kop::after { content: ''; position: absolute; left: 0; right: 0; bottom: -4px; border-bottom: 1px solid #0f172a; }
        .kop img, .kop .pengimbang { flex: none; width: 16mm; height: 16mm; object-fit: contain; }
        .kop .teks { flex: 1; min-width: 0; text-align: center; line-height: 1.2; }
        .kop .sekolah { font-size: 15px; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; }
        .kop .judul { font-size: 17px; font-weight: 700; }
        .kop .ujian { font-size: 12px; font-weight: 600; letter-spacing: .03em; text-transform: uppercase; }
        .kop .alamat { font-size: 10.5px; color: #334155; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

        table { width: 100%; border-collapse: collapse; }

        .info { margin-bottom: 3mm; }
        .info td { padding: .3mm 0; vertical-align: top; }
        .info .label { width: 30mm; }
        .info .label-kanan { width: 14mm; }
        .info .isi-kanan { width: 36mm; }

        /* Lebar kolom tetap, supaya nama panjang terlipat di kolomnya sendiri
           dan tidak mendorong kolom lain keluar lembar. Lebarnya dipasang di
           <colgroup>, karena tabel berlebar tetap membaca lebar dari baris
           pertama, dan judul Tanda tangan menggabung dua kolom. Sampai 27
           November 2026 lebar tanda tangan tidak pernah terpakai, jadi Nama
           dan dua kotak tanda tangan berbagi rata sekitar 35 mm dan nama
           sering terlipat. */
        .daftar { font-size: 12px; table-layout: fixed; }
        .daftar th, .daftar td { border: 1px solid #0f172a; padding: .5mm 1.5mm; vertical-align: middle; }
        .daftar th { height: 7mm; background: #dbeafe; text-align: center; }
        /* Jarak baris dan sel dirapatkan supaya tulisan tidak memaksa baris
           lebih tinggi dari 5 mm. Tanpa ini ruang 38 siswa melempar blok
           tanda tangan pengawas sendirian ke lembar kedua. */
        .daftar td { height: var(--tinggi-baris); padding-top: .2mm; padding-bottom: .2mm; line-height: 1.2; }
        tr { break-inside: avoid; }

        .no { width: 14mm; text-align: center; }
        .nisn { width: 22mm; }
        /* XII FARMASI A muat sebaris, permintaan pemilik produk 27 November
           2026. Dulu 22 mm dan X FARMASI A terlipat dua baris. Sengaja tanpa
           nowrap, supaya nama kelas yang lebih panjang lagi terlipat di selnya
           sendiri, bukan menimpa kolom tanda tangan. */
        .kelas { width: 28mm; }

        /* Tanda tangan zig-zag. Nomor ganjil di separuh kiri dan genap di
           separuh kanan, supaya tanda tangan siswa yang berurutan tidak
           saling menimpa walaupun barisnya rapat. */
        .daftar .ttd { width: 24mm; font-size: 10px; vertical-align: top; }
        .ttd-kiri { border-right: 0; }
        .ttd-kanan { border-left: 0; }
        .ket { width: 22mm; }

        /* Ruang yang terlalu besar untuk selembar lanjut ke lembar kedua.
           Blok jumlah dan tanda tangan pengawas tidak boleh terbelah. */
        .bawah { display: flex; justify-content: space-between; gap: 8mm; margin-top: 4mm; break-inside: avoid; }
        .jumlah { width: auto; }
        .jumlah td { padding: .3mm 1mm .3mm 0; }
        .isian { display: inline-block; min-width: 12mm; border-bottom: 1px solid #0f172a; text-align: center; }
        .tanda-tangan { width: 60mm; text-align: center; }
        .tanda-tangan .ruang { height: 14mm; }

        @media print {
            body { background: #fff; padding: 0; }
            .atas { display: none; }
            /* A4 dikurangi margin 10 mm, tidak mengikuti lebar layar HP. */
            .lembar { width: 190mm; zoom: 1 !important; max-width: none; padding: 0; border: 0; }
            .lembar + .lembar { margin-top: 0; }
            th { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }

        @page { size: A4 portrait; margin: 10mm; }
    </style>
</head>
<body>
    @php($jumlahLembar = $ruang->sum(fn ($satu) => $satu['lembar']->count()))
    <div class="atas">
        <h1>{{ $judul }}</h1>
        @if ($ruang->isEmpty())
            <p>Belum ada siswa di jadwal ini.</p>
        @else
            <p>{{ $ruang->count() > 1 ? $ruang->count().' ruang, ' : '' }}{{ $ruang->sum(fn ($satu) => $satu['lembar']->sum('jumlah')) }} peserta{{ $jumlahLembar > 1 ? ', '.$jumlahLembar.' lembar' : '' }}. Cetak lalu edarkan untuk ditandatangani siswa.</p>
            @foreach ($tab as $baris)
                <div class="pilihan">
                    <span class="label-pilihan">{{ $baris['label'] }}</span>
                    @foreach ($baris['pilihan'] as $satu)
                        <a href="{{ $satu['alamat'] }}" class="tombol {{ $satu['aktif'] ? '' : 'lain' }}" @if ($satu['aktif']) aria-current="true" @endif>{{ $satu['label'] }}@if ($satu['lembar'] !== null)<span class="hitung">{{ $satu['lembar'] }} lembar</span>@endif</a>
                    @endforeach
                </div>
            @endforeach
            <button type="button" class="tombol" onclick="window.print()">Cetak</button>
        @endif
    </div>

    {{-- Semua .lembar wajib bersaudara langsung di body, supaya ganti halaman
         lewat .lembar + .lembar dan skrip zoom di bawah tetap jalan saat
         banyak ruang dicetak sekaligus. --}}
    @foreach ($ruang as ['sesi' => $sesi, 'nomorSesi' => $nomorSesi, 'tahunPelajaran' => $tahunPelajaran, 'lembar' => $lembar, 'pengawas' => $pengawas])
    @foreach ($lembar as $satuLembar)
    <div class="lembar">
        <div class="kop">
            @if ($logo || $logoKedua)
                @if ($logoKedua)<img src="{{ $logoKedua }}" alt="">@else<div class="pengimbang"></div>@endif
            @endif
            <div class="teks">
                <p class="judul">DAFTAR HADIR PESERTA UJIAN</p>
                <p class="sekolah">{{ $sekolah }}</p>
                <p class="ujian">{{ $satuLembar['ujian'] ? $satuLembar['ujian'].' · ' : '' }}Tahun Pelajaran {{ $tahunPelajaran }}</p>
                @if ($alamat !== '')<p class="alamat">{{ $alamat }}</p>@endif
            </div>
            @if ($logo || $logoKedua)
                @if ($logo)<img src="{{ $logo }}" alt="">@else<div class="pengimbang"></div>@endif
            @endif
        </div>

        {{-- Ruang di baris sendiri selebar lembar, karena nama ruang gabungan
             seperti X FARMASI A + X FARMASI B terlipat di kolom kanan. --}}
        <table class="info">
            <tr>
                <td class="label">Mata pelajaran</td>
                <td>: {{ $satuLembar['mapel'] }}</td>
                {{-- Nomor sesi tidak dicetak sejak 29 November 2026, jamnya
                     saja, keputusan pemilik produk. --}}
                <td class="label-kanan">Pukul</td>
                <td class="isi-kanan">: {{ $sesi->jadwal_mulai->format('H:i') }} - {{ $sesi->jadwal_selesai->format('H:i') }}</td>
            </tr>
            <tr>
                <td class="label">Hari, tanggal</td>
                <td>: {{ $sesi->jadwal_mulai->translatedFormat('l, j F Y') }}</td>
                <td class="label-kanan"></td>
                <td class="isi-kanan"></td>
            </tr>
            <tr>
                <td class="label">Ruang</td>
                <td colspan="3">: <strong>{{ $sesi->ruangan }}</strong></td>
            </tr>
            {{-- Kelas yang duduk di ruang itu, selebar lembar seperti Ruang,
                 karena daftar kelas ruang campur jenjang bisa panjang. --}}
            @if ($satuLembar['kelas'] !== '')
            <tr>
                <td class="label">Kelas</td>
                <td colspan="3">: <strong>{{ $satuLembar['kelas'] }}</strong></td>
            </tr>
            @endif
        </table>

        <table class="daftar" style="--tinggi-baris: {{ $satuLembar['tinggiBaris'] }}mm">
            <colgroup>
                <col class="no">
                <col class="nisn">
                <col>
                <col class="kelas">
                <col class="ttd">
                <col class="ttd">
                <col class="ket">
            </colgroup>
            <thead>
                <tr>
                    <th class="no">Nomor</th>
                    {{-- NISN, bukan username, keputusan pemilik produk 27 November
                         2026. Username separuh kunci masuk siswa, dan kertas
                         ini beredar di ruang untuk ditandatangani. --}}
                    <th class="nisn">NISN</th>
                    <th>Nama</th>
                    <th class="kelas">Kelas</th>
                    <th colspan="2">Tanda tangan</th>
                    <th class="ket">Keterangan</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($satuLembar['peserta'] as $satu)
                    <tr>
                        {{-- Nomornya baris buku absen, bukan nomor baris lembar ini. --}}
                        @php($nomor = $satu['absen'] === null ? '' : $satu['absen'].'.')
                        <td class="no">{{ $satu['absen'] }}</td>
                        <td class="nisn">{{ $satu['nisn'] }}</td>
                        <td>{{ $satu['nama'] }}</td>
                        <td class="kelas">{{ $satu['kelas'] }}</td>
                        <td class="ttd ttd-kiri">{{ $loop->odd ? $nomor : '' }}</td>
                        <td class="ttd ttd-kanan">{{ $loop->even ? $nomor : '' }}</td>
                        <td class="ket">{{ $satu['dari_rumah'] ? 'Dari rumah' : ($satu['tidak_hadir'] ? 'Tidak hadir' : '') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        {{-- Selama sesi belum dibuka, jumlah hadir diisi tangan oleh pengawas. --}}
        <div class="bawah">
            <div>
                <p>Keterangan:</p>
                <table class="jumlah">
                    <tr>
                        <td>1. Jumlah peserta yang seharusnya hadir</td>
                        <td>: <span class="isian">{{ $satuLembar['jumlah'] }}</span> orang</td>
                    </tr>
                    <tr>
                        <td>2. Jumlah peserta yang tidak hadir</td>
                        <td>: <span class="isian">{{ $satuLembar['tidakHadir'] ?? '' }}</span> orang</td>
                    </tr>
                    <tr>
                        <td>3. Jumlah peserta hadir</td>
                        <td>: <span class="isian">{{ $satuLembar['hadir'] ?? '' }}</span> orang</td>
                    </tr>
                </table>
            </div>

            <div class="tanda-tangan">
                <p>Pengawas</p>
                <div class="ruang"></div>
                <p>({{ $pengawas ?? '.................................' }})</p>
            </div>
        </div>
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
