<?php

namespace App\Http\Controllers\Superadmin;

use App\Enums\Peran;
use App\Http\Controllers\Controller;
use App\Models\Langganan;
use App\Models\PaketLangganan;
use App\Models\Pengguna;
use App\Models\Sekolah;
use App\Support\BatasAkun;
use App\Support\DaftarSekolah;
use App\Support\HapusSekolah;
use App\Support\JejakSuperadminPencatat;
use App\Support\KataSandiKartu;
use App\Support\PemakaianSekolah;
use App\Support\Pengaturan;
use App\Support\PerpanjangLangganan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

// Sekolah beserta akun operatornya. Keduanya dibuat sekaligus, karena sekolah
// tanpa operator tidak bisa dipakai siapapun dan hanya jadi baris kosong yang
// nanti terlupakan.
class SekolahController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Superadmin/Sekolah', [
            'daftar' => DaftarSekolah::ringkas(),
            'paket' => PaketLangganan::where('aktif', true)->orderBy('harga')->get(['id', 'nama', 'harga', 'lama_bulan']),
            'hariIni' => now()->toDateString(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $isian = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'npsn' => ['nullable', 'string', 'max:20'],
            'alamat' => ['nullable', 'string'],
            // Wajib sejak 13 Oktober 2026, keputusan pemilik produk. Kosong
            // dulu berarti tanpa batas, jadi sekolah baru tidak pernah perlu membayar.
            'berlangganan_sampai' => ['required', 'date', 'after_or_equal:today'],
            'paket_id' => ['nullable', 'integer', 'exists:paket_langganan,id'],
            'operator_nama' => ['required', 'string', 'max:150'],
            'operator_identitas' => ['required', ...BatasAkun::username()],
            'operator_kata_sandi' => ['required', ...BatasAkun::kataSandi()],
        ], [
            ...BatasAkun::pesan('operator_identitas', 'operator_kata_sandi'),
            // Pesan bawaannya menulis "sebelum today".
            'berlangganan_sampai.after_or_equal' => 'Berlaku sampai tidak boleh sebelum hari ini.',
        ], [
            'nama' => 'nama sekolah',
            'operator_nama' => 'nama operator',
            'operator_identitas' => 'nama pengguna operator',
            'operator_kata_sandi' => 'kata sandi operator',
            'berlangganan_sampai' => 'berlaku sampai',
            'paket_id' => 'paket',
        ]);

        $sekolah = DB::transaction(function () use ($isian, $request) {
            $sekolah = Sekolah::create([
                'nama' => $isian['nama'],
                'npsn' => $isian['npsn'] ?? null,
                'alamat' => $isian['alamat'] ?? null,
                'paket_id' => $isian['paket_id'] ?? null,
                'aktif' => true,
            ]);

            PerpanjangLangganan::awal($sekolah, $isian['berlangganan_sampai'], $request->user());

            Pengguna::create([
                'sekolah_id' => $sekolah->id,
                'peran' => Peran::Operator,
                'nama' => $isian['operator_nama'],
                'identitas' => $isian['operator_identitas'],
                'kata_sandi' => $isian['operator_kata_sandi'],
            ]);

            return $sekolah;
        });

        JejakSuperadminPencatat::catat($request, 'sekolah_dibuat', 'Sekolah dan akun operator pertamanya dibuat.', $sekolah);

        return redirect('/superadmin/sekolah/'.$sekolah->id)
            ->with('berhasil', 'Sekolah dan akun operatornya sudah dibuat.');
    }

    public function lihat(Sekolah $sekolah): Response
    {
        return Inertia::render('Superadmin/SekolahRinci', [
            'sekolah' => [
                'id' => $sekolah->id,
                'nama' => $sekolah->nama,
                'npsn' => $sekolah->npsn,
                'alamat' => $sekolah->alamat,
                'kode' => $sekolah->kode,
                'aktif' => $sekolah->aktif,
                'paket_id' => $sekolah->paket_id,
                'catatan_langganan' => $sekolah->catatan_langganan,
                'diarsipkan' => $sekolah->diarsipkan_pada !== null,
            ],
            // Lencana dan kalimat yang sama persis dengan Beranda.
            'keadaan' => DaftarSekolah::satu($sekolah),
            'operator' => $this->operator($sekolah),
            'riwayat' => $this->riwayat($sekolah),
            'pemakaian' => PemakaianSekolah::untuk($sekolah),
            // Paket yang ditawarkan, ditambah paket sekolah ini walaupun sudah
            // tidak ditawarkan, supaya pilihannya tidak tampak kosong.
            'paket' => PaketLangganan::where('aktif', true)
                ->when($sekolah->paket_id, fn ($isi, $id) => $isi->orWhere('id', $id))
                ->orderBy('harga')
                ->get()
                ->map(fn (PaketLangganan $satu) => [
                    'id' => $satu->id,
                    'nama' => $satu->nama,
                    'harga' => $satu->harga,
                    'lama_bulan' => $satu->lama_bulan,
                    'aktif' => $satu->aktif,
                    'sampai_baru' => PerpanjangLangganan::sampaiBerikutnya($sekolah, $satu->lama_bulan)->translatedFormat('j F Y'),
                ]),
            'lamaBawaan' => Pengaturan::angka('lama_langganan_bawaan_bulan'),
            'hariIni' => now()->toDateString(),
        ]);
    }

    // Terbaru di atas, karena yang dicari hampir selalu pembayaran terakhir.
    // Urutannya sama dengan PerpanjangLangganan::alasanTolakBatal, jadi
    // baris pertama satu satunya yang mungkin bisa dibatalkan.
    private function riwayat(Sekolah $sekolah): array
    {
        return $sekolah->langganan()
            ->with('pencatat')
            ->orderByDesc('sampai')->orderByDesc('id')
            ->get()
            ->map(fn (Langganan $satu, int $urutan) => [
                'id' => $satu->id,
                'nama_paket' => $satu->nama_paket,
                'mulai' => $satu->mulai->translatedFormat('j F Y'),
                'sampai' => $satu->sampai->translatedFormat('j F Y'),
                'harga' => $satu->harga,
                'dibayar_pada' => $satu->dibayar_pada?->translatedFormat('j F Y'),
                'cara_bayar' => $satu->cara_bayar,
                'catatan' => $satu->catatan,
                'dicatat_oleh' => $satu->pencatat?->nama,
                'referensi' => $satu->referensi_bayar,
                'bisa_dibatalkan' => $urutan === 0 && $satu->referensi_bayar === null,
                'berjalan' => $satu->sampai->copy()->endOfDay()->isFuture() && $satu->mulai->copy()->startOfDay()->isPast(),
            ])
            ->all();
    }

    // Paket yang dibayar sekolah lewat tombol Bayar operator. Tidak mencatat
    // periode apapun.
    public function paket(Request $request, Sekolah $sekolah): RedirectResponse
    {
        $isian = $request->validate([
            'paket_id' => ['nullable', 'integer', 'exists:paket_langganan,id'],
        ], [], ['paket_id' => 'paket']);

        $sekolah->update(['paket_id' => $isian['paket_id'] ?? null]);

        JejakSuperadminPencatat::catat(
            $request,
            'paket_sekolah_diubah',
            'Paket diganti '.($sekolah->paket?->nama ?? 'tanpa paket').'.',
            $sekolah,
        );

        return back()->with('berhasil', 'Paket sekolah sudah disimpan.');
    }

    // Alamat aplikasi seperti /masuk dan /siswa selalu menang atas alamat
    // sekolah, jadi kode yang sama tidak akan pernah bisa dibuka. Dihitung
    // dari rute yang terdaftar, supaya alamat baru ikut terjaga sendiri.
    private static function awalAlamatAplikasi(): array
    {
        return collect(Route::getRoutes()->getRoutes())
            ->map(fn ($rute) => explode('/', $rute->uri())[0])
            ->reject(fn (string $awal) => str_starts_with($awal, '{'))
            ->unique()
            ->values()
            ->all();
    }

    public function update(Request $request, Sekolah $sekolah): RedirectResponse
    {
        // Alamat masuk sekolah, misalnya gim untuk namadomain.id/gim. Selalu
        // disimpan huruf kecil supaya pencarian di routes/web.php cocok.
        $request->merge(['kode' => $request->filled('kode') ? strtolower($request->input('kode')) : null]);

        $isian = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'npsn' => ['nullable', 'string', 'max:20'],
            'alamat' => ['nullable', 'string'],
            'aktif' => ['required', 'boolean'],
            // Tanggal berlaku sengaja tidak di sini, hanya lewat riwayat di
            // PerpanjangLangganan. Formulir ini bisa terbuka lama, dan dulu
            // menyimpannya menimpa perpanjangan Tripay yang masuk sesudahnya.
            'catatan_langganan' => ['nullable', 'string'],
            // Pola yang sama dengan batasan rute di routes/web.php. Kode di
            // luar pola itu tersimpan tetapi tidak pernah bisa dibuka.
            'kode' => [
                'nullable', 'regex:/^[a-z0-9-]{2,30}$/',
                // Awalan alamat sekolah latihan, SimulasiSekolah::kode.
                'not_regex:/^latihan-/',
                Rule::notIn(self::awalAlamatAplikasi()),
                Rule::unique('sekolah', 'kode')->ignore($sekolah),
            ],
        ], [
            'kode.regex' => 'Kode berisi 2 sampai 30 huruf, angka, atau tanda hubung, tanpa spasi.',
            'kode.not_in' => 'Kode ini sudah dipakai alamat aplikasi. Pilih kode lain.',
            'kode.not_regex' => 'Awalan latihan- dipakai simulasi. Pilih kode lain.',
            'kode.unique' => 'Kode ini sudah dipakai sekolah lain. Pilih kode lain.',
        ], ['nama' => 'nama sekolah']);

        // Sekolah arsip hanya dinyalakan lewat Pulihkan. Dulu sakelar di
        // formulir ini diam diam menyalakannya lagi, sedangkan layar tetap
        // menyebutnya diarsipkan. Audit November 2026.
        if ($sekolah->diarsipkan_pada !== null) {
            unset($isian['aktif']);
        }

        $sekolah->update($isian);

        JejakSuperadminPencatat::catat($request, 'sekolah_diubah', 'Keterangan sekolah diubah.', $sekolah);

        return back()->with('berhasil', 'Perubahan sudah disimpan.');
    }

    public function operatorBaru(Request $request, Sekolah $sekolah): RedirectResponse
    {
        $isian = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'identitas' => [
                'required', ...BatasAkun::username(),
                Rule::unique('pengguna', 'identitas')->where('sekolah_id', $sekolah->id),
            ],
            'kata_sandi' => ['required', ...BatasAkun::kataSandi()],
        ], BatasAkun::pesan('identitas', 'kata_sandi'), [
            'nama' => 'nama operator',
            'identitas' => 'nama pengguna',
            'kata_sandi' => 'kata sandi',
        ]);

        Pengguna::create([
            'sekolah_id' => $sekolah->id,
            'peran' => Peran::Operator,
            'nama' => $isian['nama'],
            'identitas' => $isian['identitas'],
            'kata_sandi' => $isian['kata_sandi'],
        ]);

        JejakSuperadminPencatat::catat($request, 'operator_dibuat', "Akun operator {$isian['identitas']} dibuat.", $sekolah);

        return back()->with('berhasil', 'Akun operator sudah dibuat.');
    }

    // Operator yang lupa kata sandinya tidak punya siapapun di sekolahnya yang
    // bisa menolong, jadi hanya lewat sini jalannya. Dibuat sistem sejak 13
    // Oktober 2026 dan tidak disimpan apa adanya. Sejak November 2026 berupa
    // 16 huruf acak, bukan pola dua kata guru, karena username operator
    // diketik manusia. Kartu pesan bertahan sampai ditutup, supaya sempat
    // dicatat.
    public function kataSandiOperator(Request $request, Sekolah $sekolah, Pengguna $operator): RedirectResponse
    {
        $this->pastikanOperator($sekolah, $operator);

        $kataSandi = KataSandiKartu::operator();
        $operator->forceFill(['kata_sandi' => $kataSandi])->save();

        JejakSuperadminPencatat::catat($request, 'sandi_operator_diganti', "Kata sandi {$operator->identitas} diganti.", $sekolah);

        return back()->with('pesan', "Kata sandi baru {$operator->nama}: {$kataSandi}");
    }

    public function matikanOperator(Request $request, Sekolah $sekolah, Pengguna $operator): RedirectResponse
    {
        $this->pastikanOperator($sekolah, $operator);

        $operator->update(['aktif' => ! $operator->aktif]);

        JejakSuperadminPencatat::catat(
            $request,
            $operator->aktif ? 'operator_dinyalakan' : 'operator_dimatikan',
            "Akun operator {$operator->identitas} ".($operator->aktif ? 'dinyalakan' : 'dimatikan').'.',
            $sekolah,
        );

        return back()->with('berhasil', $operator->aktif
            ? 'Akun operator sudah dinyalakan.'
            : 'Akun operator sudah dimatikan.');
    }

    // Sekolah yang berhenti berlangganan diarsipkan, bukan dihapus. Nilai
    // ujian adalah catatan resmi sekolah, dan menghapusnya karena urusan
    // pembayaran tidak bisa dibenarkan. Mengarsipkan sekaligus mematikan,
    // supaya tidak ada satupun akunnya yang masih bisa masuk.
    public function arsip(Request $request, Sekolah $sekolah): RedirectResponse
    {
        $diarsipkan = $sekolah->diarsipkan_pada === null;

        $sekolah->update([
            'diarsipkan_pada' => $diarsipkan ? now() : null,
            'aktif' => ! $diarsipkan,
        ]);

        // Akun latihan sekolah itu ikut tidak bisa masuk.
        $sekolah->latihan()->update(['aktif' => ! $diarsipkan]);

        JejakSuperadminPencatat::catat(
            $request,
            $diarsipkan ? 'sekolah_diarsipkan' : 'sekolah_dipulihkan',
            $diarsipkan ? 'Sekolah diarsipkan.' : 'Sekolah dipulihkan dari arsip.',
            $sekolah,
        );

        return back()->with('berhasil', $diarsipkan
            ? 'Sekolah sudah diarsipkan. Datanya tetap utuh dan bisa dipulihkan.'
            : 'Sekolah sudah dipulihkan.');
    }

    // Menghapus sekolah yang sudah berhenti berlangganan, keputusan pemilik
    // produk 4 Oktober 2026. Satu satunya tuas yang membebaskan disk dalam
    // jumlah besar, dan satu satunya yang tidak bisa dibatalkan.
    //
    // Jejaknya dicatat sebelum barisnya hilang, supaya nomor sekolahnya masih
    // sah saat ditulis. Sesudah sekolahnya terhapus, FK jejak yang SET NULL
    // mengosongkan nomor itu sendiri dan nama sekolahnya tetap terbaca.
    public function destroy(Request $request, Sekolah $sekolah): RedirectResponse
    {
        if ($alasan = HapusSekolah::alasanTolak($sekolah)) {
            return back()->with('pesan', $alasan);
        }

        $nama = $sekolah->nama;

        DB::transaction(function () use ($request, $sekolah) {
            JejakSuperadminPencatat::catat(
                $request,
                'hapus_sekolah',
                'Sekolah dan seluruh datanya dihapus permanen.',
                $sekolah,
            );

            HapusSekolah::hapus($sekolah);
        });

        return redirect('/superadmin/sekolah')
            ->with('berhasil', $nama.' beserta seluruh datanya sudah dihapus.');
    }

    private function pastikanOperator(Sekolah $sekolah, Pengguna $operator): void
    {
        abort_unless(
            $operator->sekolah_id === $sekolah->id && $operator->peran === Peran::Operator,
            404,
        );
    }

    private function operator(Sekolah $sekolah): array
    {
        return Pengguna::where('sekolah_id', $sekolah->id)
            ->where('peran', Peran::Operator)
            ->orderBy('nama')
            ->get()
            ->map(fn (Pengguna $satu) => [
                'id' => $satu->id,
                'nama' => $satu->nama,
                'identitas' => $satu->identitas,
                'aktif' => $satu->aktif,
                'terakhir_masuk' => $satu->terakhir_masuk_pada?->translatedFormat('j F Y'),
            ])
            ->all();
    }
}
