<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\PaketUjian;
use App\Models\PeriodeSetoran;
use App\Models\Soal;
use App\Models\Stimulus;
use App\Models\TahunAjaran;
use App\Support\BobotOtomatis;
use App\Support\EksporSoal;
use App\Support\GambarSoal;
use App\Support\HapusPaket;
use App\Support\SasaranMapel;
use App\Support\SegelPaket;
use App\Support\SetoranSoal;
use App\Support\SoalDalamPaket;
use App\Support\SoalYatim;
use App\Support\TampilanSekolah;
use App\Support\TipeSoal;
use App\Support\UrutanSoal;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

// Guru membuat paketnya sendiri lalu menulis soalnya, keputusan pemilik
// produk 3 Oktober 2026. Paket yang sudah diajukan ke operator tidak bisa
// disentuh lagi dari sini, dan yang sudah dikunci tidak oleh siapapun.
class PaketUjianController extends Controller
{
    use MemilikiPaket;

    public function index(Request $request): Response
    {
        $tahun = TahunAjaran::aktif($request->user()->sekolah_id);

        $tenggat = $tahun ? SetoranSoal::tenggat($tahun->id) : [];

        $daftar = $tahun
            ? PaketUjian::where('tahun_ajaran_id', $tahun->id)
                ->where('dibuat_oleh', $request->user()->id)
                ->with(['mapel:id,nama', 'kelas:id,nama'])
                ->withCount('soal')
                ->orderByDesc('id')
                ->get()
                ->map(fn (PaketUjian $paket) => [
                    'id' => $paket->id,
                    'nama' => $paket->nama,
                    'mapel' => $paket->mapel->nama,
                    'kelas' => $paket->kelas->pluck('nama')->implode(', '),
                    'jenis_ujian' => $paket->jenis_ujian,
                    'durasi_menit' => $paket->durasi_menit,
                    'status' => $paket->status,
                    'dikembalikan' => $paket->dikembalikan(),
                    'terlambat' => SetoranSoal::terlambat($paket, $tenggat),
                    'jumlah_soal' => $paket->soal_count,
                    'target' => $paket->jumlah_soal_ditulis,
                ])
            : collect();

        return Inertia::render('Guru/PaketUjian', [
            'tahunAjaran' => $tahun ? ['nama' => $tahun->nama, 'semester' => $tahun->semester] : null,
            'daftar' => $daftar,
        ]);
    }

    // Mapel dari daftar operator, kelas dari tahun ajaran aktif dipilah per
    // jenjang. Durasi dan jumlah soal tidak ditanyakan di sini, keduanya
    // diwarisi dari ketentuan jenis ujian dan hanya ditampilkan supaya guru
    // tahu targetnya sebelum menekan Buat paket.
    public function baru(Request $request): Response
    {
        $sekolahId = $request->user()->sekolah_id;
        $tahun = TahunAjaran::aktif($sekolahId);

        return Inertia::render('Guru/PaketBaru', [
            'adaTahunAjaran' => $tahun !== null,
            'mapel' => $this->daftarMapel($sekolahId),
            // Ulangan harian di depan, supaya bawaan layar tetap jenis terakhir.
            'jenisUjian' => [PaketUjian::ULANGAN, ...PaketUjian::JENIS_UJIAN],
            // Dari kartu Buat paket di beranda, supaya jenis yang ditagih
            // langsung terpilih.
            'jenisAwal' => in_array($request->query('jenis'), PaketUjian::JENIS_UJIAN, true) ? $request->query('jenis') : null,
            // Ketentuan tiap jenis ujian tahun ini, hanya untuk diberitahukan
            // ke guru. Jenis yang belum ditetapkan operator tidak ada di sini.
            'ketentuan' => $tahun ? PeriodeSetoran::where('tahun_ajaran_id', $tahun->id)
                ->get(['jenis_ujian', 'jumlah_soal_ditulis', 'jumlah_soal_dikerjakan', 'durasi_menit', 'durasi_per_tingkat', 'jenis_soal_boleh']) : [],
            'jenjang' => $tahun ? $this->pilihanJenjang($tahun->id) : [],
        ]);
    }

    // Untuk kotak Mata pelajaran di Paket baru dan kartu Ubah. Jurusan dan
    // agama ikut, supaya layar bisa memilah kotaknya dan menyaring kelas.
    private function daftarMapel(int $sekolahId): Collection
    {
        return Mapel::where('sekolah_id', $sekolahId)->orderBy('nama')->get(['id', 'nama', 'jurusan', 'agama']);
    }

    // Kelas satu tahun ajaran dipilah per jenjang, untuk Paket baru dan kartu
    // Ubah kelas tujuan. Tiap kelas membawa jumlah siswa per jurusan dan
    // agama, supaya layar bisa menyebut "12 siswa" dan menyembunyikan kelas
    // tanpa siswa yang cocok.
    private function pilihanJenjang(int $tahunAjaranId): array
    {
        $kelas = Kelas::where('tahun_ajaran_id', $tahunAjaranId)
            ->orderBy('tingkat')->orderBy('nama')
            ->get(['id', 'nama', 'tingkat']);
        $ringkas = SasaranMapel::ringkasKelas($kelas->pluck('id'));

        return $kelas->groupBy('tingkat')
            ->map(fn ($daftar, $tingkat) => [
                'tingkat' => $tingkat,
                'nama' => PaketUjian::namaTingkat($tingkat),
                'kelas' => $daftar->map(fn (Kelas $satu) => [
                    'id' => $satu->id, 'nama' => $satu->nama, 'ringkas' => $ringkas[$satu->id],
                ])->values(),
            ])
            ->values()
            ->all();
    }

    // Aturan isian nama dan kelas tujuan, dipakai Buat paket dan Ubah kelas
    // tujuan. Kelas dari tahun ajaran paketnya.
    private function aturanKelas(int $tahunAjaranId): array
    {
        return [
            'nama' => ['required', 'string', 'max:150'],
            'kelas_ids' => ['required', 'array', 'min:1'],
            'kelas_ids.*' => ['integer', Rule::exists('kelas', 'id')->where('tahun_ajaran_id', $tahunAjaranId)],
        ];
    }

    private const PESAN_KELAS = [
        'nama.required' => 'Beri nama paketnya.',
        'kelas_ids.required' => 'Pilih minimal satu kelas.',
        'kelas_ids.*.exists' => 'Ada kelas yang tidak dikenal. Muat ulang halaman ini.',
    ];

    // Semua kelas satu jenjang, karena bank soal memilah soal lama lewat
    // jenjang paket asalnya. Mapel jurusan dan mapel agama hanya untuk kelas
    // yang punya siswa cocok, keputusan pemilik produk 13 Oktober dan 13
    // November 2026. Layar sudah menyaring kelasnya. Mengembalikan jenjangnya.
    private function periksaKelas(array $kelasIds, Mapel $mapel): int
    {
        $tingkat = Kelas::whereIn('id', $kelasIds)->distinct()->pluck('tingkat');

        if ($tingkat->count() > 1) {
            throw ValidationException::withMessages(['kelas_ids' => 'Pilih kelas dari satu jenjang saja. Buat paket lain untuk jenjang berikutnya.']);
        }

        if ($mapel->jurusan !== null || $mapel->agama !== null) {
            $ringkas = SasaranMapel::ringkasKelas(array_unique($kelasIds));
            $kosong = Kelas::whereIn('id', array_keys(array_filter($ringkas, fn ($satu) => SasaranMapel::jumlahCocok($satu, $mapel) === 0)))
                ->orderBy('nama')->pluck('nama');

            if ($kosong->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'kelas_ids' => $kosong->implode(', ').' tidak punya siswa '.($mapel->jurusan ?? $mapel->agama).'.',
                ]);
            }
        }

        return $tingkat->first();
    }

    public function store(Request $request): RedirectResponse
    {
        $sekolahId = $request->user()->sekolah_id;
        $tahun = TahunAjaran::aktif($sekolahId);

        if ($tahun === null) {
            return back()->with('pesan', 'Operator belum mengatur tahun ajaran. Hubungi operator dulu.');
        }

        $isian = $request->validate([
            ...$this->aturanKelas($tahun->id),
            'mapel_id' => ['required', 'integer', Rule::exists('mapel', 'id')->where('sekolah_id', $sekolahId)],
            'jenis_ujian' => ['required', Rule::in([PaketUjian::ULANGAN, ...PaketUjian::JENIS_UJIAN])],
        ], [
            ...self::PESAN_KELAS,
            'mapel_id.required' => 'Pilih mata pelajarannya.',
            'jenis_ujian.required' => 'Pilih jenis ujiannya.',
        ]);

        $mapel = Mapel::find($isian['mapel_id']);
        $tingkat = $this->periksaKelas($isian['kelas_ids'], $mapel);

        $paket = DB::transaction(fn () => $this->buatPaket(
            $request, $tahun, $mapel, $isian['jenis_ujian'], $isian['nama'], $tingkat, $isian['kelas_ids'],
        ));

        return redirect('/guru/paket/'.$paket->id)
            ->with('berhasil', 'Paket dibuat. Silakan mulai menulis soal.');
    }

    // Dipakai Buat paket dan Salin ke jenjang lain. Dipanggil di dalam
    // transaksi pemanggilnya.
    private function buatPaket(Request $request, TahunAjaran $tahun, Mapel $mapel, string $jenis, string $nama, int $tingkat, array $kelasIds): PaketUjian
    {
        // Aturan paketnya datang dari ketentuan jenis ujian yang ditetapkan
        // operator di awal tahun, dan operator masih bisa mengubahnya sampai
        // paket dikunci. Sejak 10 Oktober 2026 paket belum bisa dibuat tanpa
        // target soal, supaya guru tahu berapa yang ditulis dan berapa yang
        // jadi pengacak sebelum mulai. Dikerjakan siswa yang kosong berarti
        // semua soal, dan durasi boleh menyusul.
        //
        // Ulangan harian tidak punya ketentuan operator. Guru menulis soal
        // sebanyak yang dia mau, semuanya dikerjakan, dan durasinya diisi
        // saat menjadwalkan.
        $ulangan = $jenis === PaketUjian::ULANGAN;
        $ketentuan = $ulangan ? null : PeriodeSetoran::where('tahun_ajaran_id', $tahun->id)
            ->where('jenis_ujian', $jenis)
            ->first();

        if (! $ulangan && $ketentuan?->jumlah_soal_ditulis === null) {
            $sebutan = TampilanSekolah::sebutan($request->user()->sekolah)[$jenis];

            throw ValidationException::withMessages([
                'jenis_ujian' => 'Operator belum menetapkan jumlah soal '.$sebutan.'. Hubungi operator dulu.',
            ]);
        }

        $paket = PaketUjian::create([
            'sekolah_id' => $tahun->sekolah_id,
            'tahun_ajaran_id' => $tahun->id,
            'mapel_id' => $mapel->id,
            'nama' => $nama,
            'jenis_ujian' => $jenis,
            'tingkat' => $tingkat,
            'durasi_menit' => $ketentuan?->durasiUntuk($tingkat),
            'jumlah_soal_ditulis' => $ketentuan?->jumlah_soal_ditulis,
            'jumlah_soal_dikerjakan' => $ketentuan?->jumlah_soal_dikerjakan,
            // Disalin, bukan dibaca dari ketentuan tiap kali, supaya mengubah
            // ketentuan hanya berlaku untuk paket baru.
            'jenis_soal_boleh' => $ketentuan?->jenis_soal_boleh,
            'dibuat_oleh' => $request->user()->id,
            'status' => 'draf',
        ]);

        $paket->kelas()->attach(array_unique($kelasIds));

        return $paket;
    }

    // Salin paket ke jenjang lain, keputusan pemilik produk 17 November 2026.
    // Guru mencentang kelas di beberapa jenjang, dan tiap jenjang jadi satu
    // paket draf berisi salinan soalnya. Paket yang disegel tidak bisa
    // disalin, karena menyalin berarti membaca isinya.
    public function salin(Request $request, PaketUjian $paket): RedirectResponse
    {
        $this->pastikanBolehAtasPaket($request, $paket);

        if (SegelPaket::tersegel($paket)) {
            SegelPaket::catatPercobaan($request, $paket);

            return back()->with('pesan', 'Paket ini masih disegel sampai ujiannya dimulai.');
        }

        $tahun = TahunAjaran::aktif($request->user()->sekolah_id);

        if ($tahun === null) {
            return back()->with('pesan', 'Operator belum mengatur tahun ajaran. Hubungi operator dulu.');
        }

        $isian = $request->validate(
            array_diff_key($this->aturanKelas($tahun->id), ['nama' => true]),
            self::PESAN_KELAS,
        );

        $perJenjang = Kelas::whereIn('id', $isian['kelas_ids'])->get(['id', 'tingkat'])->groupBy('tingkat');

        if ($perJenjang->has($paket->tingkat)) {
            throw ValidationException::withMessages([
                'kelas_ids' => 'Pilih jenjang selain '.PaketUjian::namaTingkat($paket->tingkat).'.',
            ]);
        }

        $mapel = $paket->mapel;

        foreach ($perJenjang as $kelas) {
            $this->periksaKelas($kelas->pluck('id')->all(), $mapel);
        }

        $sebutan = TampilanSekolah::sebutan($request->user()->sekolah)[$paket->jenis_ujian] ?? $paket->jenis_ujian;

        $baru = DB::transaction(fn () => $perJenjang->sortKeys()->map(function ($kelas, $tingkat) use ($request, $tahun, $mapel, $paket, $sebutan) {
            $satu = $this->buatPaket(
                $request, $tahun, $mapel, $paket->jenis_ujian,
                $sebutan.' - '.$mapel->nama.' - '.PaketUjian::namaTingkat($tingkat),
                $tingkat, $kelas->pluck('id')->all(),
            );

            SoalDalamPaket::salinPaket($paket, $satu, $request->user());

            return $satu;
        })->values());

        return $baru->count() === 1
            ? redirect('/guru/paket/'.$baru->first()->id)->with('berhasil', 'Paket disalin.')
            : redirect('/guru/paket')->with('berhasil', $baru->count().' paket dibuat.');
    }

    public function lihat(Request $request, PaketUjian $paket): Response
    {
        $this->pastikanBolehAtasPaket($request, $paket);

        // Diurutkan seperti yang dilihat siswa, supaya soal cerita yang
        // tersimpan terpencar di paket lama tetap tampil sebagai satu blok.
        $isi = UrutanSoal::urutkan($paket->soal()->with('pilihan')->orderBy('pivot_urutan')->get());
        $bisaDiubah = $paket->status === 'draf';
        $tersegel = SegelPaket::tersegel($paket);

        if ($tersegel) {
            SegelPaket::catatPercobaan($request, $paket);
        }

        return Inertia::render('Guru/PerakitanPaket', [
            'paket' => [
                'id' => $paket->id,
                'nama' => $paket->nama,
                'mapel' => $paket->mapel->nama,
                'jenjang' => PaketUjian::namaTingkat($paket->tingkat),
                'jenis_ujian' => $paket->jenis_ujian,
                'durasi_menit' => $paket->durasi_menit,
                'acak_soal' => $paket->acak_soal,
                'jumlah_soal_ditulis' => $paket->jumlah_soal_ditulis,
                'jumlah_soal_dikerjakan' => $paket->jumlah_soal_dikerjakan,
                'tampilkan_nilai' => $paket->tampilkan_nilai,
                'status' => $paket->status,
                'catatan_panitia' => $paket->catatan_panitia,
                'dikembalikan' => $paket->dikembalikan(),
                // Kosong berarti semua tipe boleh dan tidak ada yang wajib.
                'jenis_soal_boleh' => $paket->jenis_soal_boleh,
                'dikunci_pada' => $paket->dikunci_pada?->translatedFormat('j F Y'),
            ],
            'untuk' => $this->untuk($paket),
            // Pilihan kelas untuk kartu Ubah, baru diambil saat tombolnya
            // diketuk lewat router.reload, supaya halaman paket yang dibuka
            // berkali kali sehari tidak ikut menghitung siswa semua kelas.
            'pilihanKelas' => Inertia::optional(fn () => $bisaDiubah ? $this->pilihanJenjang($paket->tahun_ajaran_id) : []),
            // Daftar mapel untuk kartu yang sama, bentuknya sama dengan Paket baru.
            'pilihanMapel' => Inertia::optional(fn () => $bisaDiubah ? $this->daftarMapel($paket->sekolah_id) : []),
            // Kelas tahun ajaran aktif di jenjang lain, untuk kartu Salin ke
            // jenjang lain. Diambil saat tombolnya diketuk, sama dengan di atas.
            'pilihanSalin' => Inertia::optional(function () use ($request, $paket, $tersegel) {
                $tahun = TahunAjaran::aktif($request->user()->sekolah_id);

                return $tersegel || $tahun === null ? [] : array_values(array_filter(
                    $this->pilihanJenjang($tahun->id),
                    fn ($satu) => $satu['tingkat'] !== $paket->tingkat,
                ));
            }),
            'bisaDiubah' => $bisaDiubah,
            'isiTersegel' => $tersegel,
            // Jenis soal yang bisa diunduh ke Excel, satu berkas per jenis.
            'unduhan' => $tersegel ? [] : EksporSoal::ringkas($isi),
            // Total bobot sengaja tidak dikirim. Dengan soal pengacak, bobot
            // tiap siswa yang berjumlah 100, bukan bobot seluruh paket, jadi
            // angka totalnya menyesatkan. Dulu juga tampil 117.44000000000001.
            // Gantinya poin per tipe soal, sama dengan layar operator.
            'penilaian' => BobotOtomatis::rincian($paket),
            'ringkasan' => [
                'jumlah_soal' => $isi->count(),
            ],
            'soal' => $tersegel ? [] : $isi->map(fn (Soal $satu) => [
                'id' => $satu->id,
                'teks' => $satu->teks,
                'jenis' => $satu->jenis,
                'urutan' => $satu->pivot->urutan,
                'bobot' => $satu->pivot->bobot,
                'tetap' => $satu->pivot->tetap,
                'gambar' => GambarSoal::alamat($satu->gambar),
                'stimulus_id' => $satu->stimulus_id,
                // Layar guru pemilik paket, bukan perangkat siswa. Kunci boleh
                // tampil di sini supaya guru bisa memeriksa soalnya sendiri.
                // Nama gambar pilihan ikut, supaya formulir ubah soal bisa
                // mempertahankannya. Server hanya menerima nama milik soal itu.
                'pilihan' => $satu->pilihan->sortBy('urutan')->values()
                    ->map(fn ($pilih) => [
                        'teks' => $pilih->teks,
                        'benar' => $pilih->benar,
                        'tetap' => $pilih->tetap,
                        'gambar' => GambarSoal::alamat($pilih->gambar),
                        'gambar_nama' => $pilih->gambar,
                    ])->all(),
            ])->values()->all(),
            // Cerita dinomori menurut urutan dibuat, supaya guru menyebutnya
            // Cerita 1, Cerita 2 tanpa perlu memberi judul.
            'cerita' => $tersegel ? [] : $paket->stimulus()->orderBy('id')->get()
                ->values()
                ->map(fn (Stimulus $satu, int $urut) => [
                    'id' => $satu->id,
                    'nama' => 'Cerita '.($urut + 1),
                    'teks' => $satu->teks,
                    'gambar' => GambarSoal::alamat($satu->gambar),
                ])->all(),
        ]);
    }

    // Kelas tujuan paket beserta jumlah siswa yang ikut, misalnya "XI DKV 1,
    // XI TKJ 1" dan 6 siswa Kristen. Dulu tidak terlihat sama sekali sesudah
    // paketnya dibuat, karena keterangan bilah atas disembunyikan di HP.
    private function untuk(PaketUjian $paket): array
    {
        $kelas = $paket->kelas()->orderBy('nama')->get(['kelas.id', 'kelas.nama']);
        $mapel = $paket->mapel;

        return [
            'kelas' => $kelas->pluck('nama')->implode(', '),
            'kelas_ids' => $kelas->pluck('id')->all(),
            'tingkat' => $paket->tingkat,
            'siswa' => collect(SasaranMapel::ringkasKelas($kelas->pluck('id')))
                ->sum(fn ($satu) => SasaranMapel::jumlahCocok($satu, $mapel)),
            'mapel' => ['id' => $mapel->id, 'nama' => $mapel->nama, 'jurusan' => $mapel->jurusan, 'agama' => $mapel->agama],
        ];
    }

    // Kelas tujuan dan nama paket bisa diubah selama paket masih draf,
    // keputusan pemilik produk 13 November 2026, dan mapelnya sejak 21
    // November 2026. Dulu salah pilih hanya bisa dibetulkan dengan menghapus
    // paket. Jenis ujian tidak, karena target soal dan durasinya diwarisi dari
    // ketentuan jenis ujian saat paket lahir. Paket draf tidak pernah punya
    // peserta, jadi buku nilai dan rapor tidak tersentuh.
    public function ubah(Request $request, PaketUjian $paket): RedirectResponse
    {
        if ($tolak = $this->tolakKalauBukanDraf($request, $paket)) {
            return $tolak;
        }

        // mapel_id boleh tidak dikirim, untuk halaman paket yang masih
        // terbuka dari sebelum mapel bisa diubah.
        $isian = $request->validate([
            ...$this->aturanKelas($paket->tahun_ajaran_id),
            'mapel_id' => ['sometimes', 'required', 'integer', Rule::exists('mapel', 'id')->where('sekolah_id', $paket->sekolah_id)],
        ], [
            ...self::PESAN_KELAS,
            'mapel_id.required' => 'Pilih mata pelajarannya.',
        ]);

        $mapel = isset($isian['mapel_id']) ? Mapel::find($isian['mapel_id']) : $paket->mapel;
        $gantiMapel = $mapel->id !== $paket->mapel_id;
        $tingkat = $this->periksaKelas($isian['kelas_ids'], $mapel);
        $idSoal = $paket->soal()->pluck('soal.id')->all();

        // Satu baris soal di dua paket hanya ada di data dari sebelum 29
        // September 2026, dan baris itu tidak bisa bermapel dua.
        if ($gantiMapel && SoalDalamPaket::adaYangDipakaiPaketLain($idSoal)) {
            throw ValidationException::withMessages([
                'mapel_id' => 'Ada soal di paket ini yang juga dipakai paket lain, jadi mapelnya tidak bisa diganti.',
            ]);
        }

        DB::transaction(function () use ($paket, $isian, $tingkat, $mapel, $idSoal) {
            $paket->update(['nama' => $isian['nama'], 'tingkat' => $tingkat, 'mapel_id' => $mapel->id]);
            $paket->kelas()->sync(array_unique($isian['kelas_ids']));

            // Soalnya ikut pindah, karena soal.mapel_id menahan operator
            // menghapus mapel yang salah dipilih dan dihitung di layar Mata
            // pelajaran. Bank soal membaca mapel paketnya.
            Soal::whereIn('id', $idSoal)->update(['mapel_id' => $mapel->id]);
        });

        return back()->with('berhasil', $gantiMapel ? 'Mapel dan kelas tujuan tersimpan.' : 'Kelas tujuan tersimpan.');
    }

    // Menulis soal dan memasukkannya ke paket adalah satu langkah. Kalau
    // dipisah, ada keadaan di mana soal sudah tersimpan tetapi belum masuk
    // paket, dan guru tidak punya cara melihatnya lagi.
    public function tulisSoal(Request $request, PaketUjian $paket): RedirectResponse
    {
        if ($tolak = $this->tolakKalauBukanDraf($request, $paket)) {
            return $tolak;
        }

        $isian = SoalDalamPaket::periksa($request);
        $this->tolakTipe($paket, $isian['jenis']);
        $isian['gambar_pilihan'] = SoalDalamPaket::gambarPilihan($request);
        $gambar = $request->hasFile('gambar') ? GambarSoal::simpan($request->file('gambar')) : null;
        $sebelum = $paket->soal()->count();

        // Soal yang sama persis sudah ada biasanya kiriman ulang sesudah
        // balasan pertama hilang di jaringan lemah. Dibalas hijau karena
        // soalnya memang tersimpan, dan layar tetap mengosongkan formulirnya.
        // Karena itu target dihitung sesudah ditulis, bukan sebelum.
        $soal = DB::transaction(function () use ($paket, $request, $isian, $gambar, $sebelum) {
            $soal = SoalDalamPaket::tulis($paket, $request->user(), $isian, $gambar, lewatiKembar: true);

            if ($pesan = SoalDalamPaket::pesanTarget($paket, $sebelum, $paket->soal()->count())) {
                throw ValidationException::withMessages(['teks' => $pesan]);
            }

            return $soal;
        });

        return back()->with('berhasil', $soal->wasRecentlyCreated
            ? 'Soal tersimpan.'
            : 'Soal ini sudah tersimpan di nomor '.$soal->pivot->urutan.'.');
    }

    // Layar sudah menyembunyikan tombol tipe yang tidak dicentang operator.
    private function tolakTipe(PaketUjian $paket, string $jenis): void
    {
        if ($pesan = TipeSoal::pesanTolak($paket, [$jenis])) {
            throw ValidationException::withMessages(['jenis' => $pesan]);
        }
    }

    // Satu method untuk cerita baru dan cerita lama, karena kartunya sama.
    public function simpanCerita(Request $request, PaketUjian $paket, ?Stimulus $stimulus = null): RedirectResponse
    {
        if ($tolak = $this->tolakKalauBukanDraf($request, $paket)) {
            return $tolak;
        }

        abort_if($stimulus && $stimulus->paket_id !== $paket->id, 404);

        SoalDalamPaket::aturCerita($paket, $stimulus, $request);

        return back()->with('berhasil', 'Cerita tersimpan.');
    }

    // Soal di paket draf belum pernah diujikan, karena operator tidak bisa
    // mengembalikan paket yang sudah punya peserta dan bank soal selalu
    // menyalin. Jadi soalnya diubah di barisnya sendiri, bukan versi baru.
    public function ubahSoal(Request $request, PaketUjian $paket, Soal $soal): RedirectResponse
    {
        if ($tolak = $this->tolakKalauBukanDraf($request, $paket)) {
            return $tolak;
        }

        abort_unless($paket->soal()->whereKey($soal->id)->exists(), 404);

        // Hanya mungkin di data dari sebelum 29 September 2026, waktu bank
        // soal masih memakai satu baris soal bersama.
        if ($soal->paketUjian()->count() > 1 || $soal->pernahDiujikan()) {
            return back()->with('pesan', 'Soal ini dipakai paket lain. Keluarkan lalu tulis ulang.');
        }

        $isian = SoalDalamPaket::periksa($request);

        // Soal tipe lama boleh tetap tipenya, misalnya soal hasil Salin ke
        // jenjang lain, supaya guru bisa membetulkan teksnya dulu.
        if ($isian['jenis'] !== $soal->jenis) {
            $this->tolakTipe($paket, $isian['jenis']);
        }

        SoalDalamPaket::ubah(
            $paket,
            $soal,
            [...$isian, 'gambar_pilihan' => SoalDalamPaket::gambarPilihan($request, $soal)],
            $request->hasFile('gambar') ? GambarSoal::simpan($request->file('gambar')) : null,
            $request->boolean('hapus_gambar'),
        );

        return back()->with('berhasil', 'Perubahan tersimpan.');
    }

    // Soal soalnya tidak ikut terhapus, hanya lepas dari cerita dan jadi soal
    // biasa yang bisa ikut diundi.
    public function hapusCerita(Request $request, PaketUjian $paket, Stimulus $stimulus): RedirectResponse
    {
        if ($tolak = $this->tolakKalauBukanDraf($request, $paket)) {
            return $tolak;
        }

        abort_unless($stimulus->paket_id === $paket->id, 404);

        if (SoalDalamPaket::adaYangDipakaiPaketLain($stimulus->soal()->pluck('id')->all())) {
            return back()->with('pesan', 'Ada soal cerita ini yang dipakai paket lain. Keluarkan lalu tulis ulang.');
        }

        $stimulus->delete();

        return back()->with('berhasil', 'Cerita dihapus. Soalnya tetap ada.');
    }

    // Guru hanya boleh menghapus paket yang masih draf. Yang sudah diajukan
    // sedang di meja operator.
    public function destroy(Request $request, PaketUjian $paket): RedirectResponse
    {
        $this->pastikanBolehAtasPaket($request, $paket);

        if ($alasan = HapusPaket::alasanTolakGuru($paket)) {
            return back()->with('pesan', $alasan);
        }

        HapusPaket::hapus($paket);

        return redirect('/guru/paket')->with('berhasil', 'Paket dihapus.');
    }

    public function hapusSoal(Request $request, PaketUjian $paket, Soal $soal): RedirectResponse
    {
        if ($tolak = $this->tolakKalauBukanDraf($request, $paket)) {
            return $tolak;
        }

        // Dulu tidak dicocokkan, jadi soal yatim milik sekolah lain bisa
        // terhapus lewat paket draf sendiri. Audit 9 Oktober 2026.
        abort_unless($paket->soal()->whereKey($soal->id)->exists(), 404);

        // Sejak 19 November 2026 soalnya baru dihapus saat soal berikutnya
        // dikeluarkan, supaya kabar Urungkan bisa memasangnya lagi. Letaknya
        // dicatat di sesi guru, jadi Urungkan tidak mempercayai kiriman layar.
        // Yang tertinggal karena guru pergi disapu ujian:bersihkan-gambar.
        $letak = $paket->soal()->whereKey($soal->id)->first()->pivot;
        $catatan = [
            'soal' => $soal->id,
            'paket' => $paket->id,
            'nomor' => (int) $letak->urutan,
            'bobot' => $letak->bobot,
            'tetap' => (bool) $letak->tetap,
        ];
        $sebelumnya = $request->session()->pull(self::SOAL_DIKELUARKAN);

        DB::transaction(function () use ($paket, $soal, $sebelumnya) {
            $paket->soal()->detach($soal->id);

            if ($sebelumnya) {
                SoalYatim::bersihkan([$sebelumnya['soal']]);
            }

            UrutanSoal::rapikan($paket);
        });

        $request->session()->put(self::SOAL_DIKELUARKAN, $catatan);

        return back()
            ->with('berhasil', 'Soal '.$catatan['nomor'].' dikeluarkan.')
            ->with('urungkan', '/guru/paket/'.$paket->id.'/kembalikan-soal');
    }

    private const SOAL_DIKELUARKAN = 'soal_dikeluarkan';

    // Urungkan dari kabar sesudah soal dikeluarkan. Hanya soal yang dicatat
    // sesi guru ini untuk paket ini, dan hanya selama soal itu belum terpasang
    // di paket manapun. Ceritanya ikut kalau masih ada, dan tanda tidak
    // diacaknya kembali seperti semula.
    public function kembalikanSoal(Request $request, PaketUjian $paket): RedirectResponse
    {
        if ($tolak = $this->tolakKalauBukanDraf($request, $paket)) {
            return $tolak;
        }

        $catatan = $request->session()->get(self::SOAL_DIKELUARKAN);
        $soal = $catatan && $catatan['paket'] === $paket->id
            ? Soal::where('sekolah_id', $paket->sekolah_id)->whereDoesntHave('paketUjian')->find($catatan['soal'])
            : null;

        if ($soal === null) {
            return back()->with('pesan', 'Soal itu sudah tidak bisa dikembalikan.');
        }

        // Tempatnya bisa sudah diisi soal baru sebelum Urungkan ditekan.
        $jumlah = $paket->soal()->count();

        if ($pesan = SoalDalamPaket::pesanTarget($paket, $jumlah, $jumlah + 1)) {
            return back()->with('pesan', $pesan);
        }

        DB::transaction(function () use ($paket, $soal, $catatan) {
            if ($soal->stimulus_id && ! $paket->stimulus()->whereKey($soal->stimulus_id)->exists()) {
                $soal->update(['stimulus_id' => null]);
            }

            $paket->soal()->attach($soal->id, ['urutan' => 0, 'bobot' => $catatan['bobot'], 'tetap' => $catatan['tetap']]);
            UrutanSoal::taruh($paket, $soal->id, $catatan['nomor']);
        });

        $request->session()->forget(self::SOAL_DIKELUARKAN);

        return back()->with('berhasil', 'Soal '.$catatan['nomor'].' dikembalikan.');
    }

    // Salin soal ini, untuk soal mirip yang hanya berbeda angkanya. Salinannya
    // langsung di bawah aslinya, dan halaman membukanya di formulir.
    public function salinSoal(Request $request, PaketUjian $paket, Soal $soal): RedirectResponse
    {
        if ($tolak = $this->tolakKalauBukanDraf($request, $paket)) {
            return $tolak;
        }

        abort_unless($paket->soal()->whereKey($soal->id)->exists(), 404);

        $jumlah = $paket->soal()->count();

        if ($pesan = SoalDalamPaket::pesanTarget($paket, $jumlah, $jumlah + 1)) {
            return back()->with('pesan', $pesan);
        }

        SoalDalamPaket::gandakan($paket, $soal, $request->user());

        return back()->with('berhasil', 'Soal disalin.');
    }

    public function susun(Request $request, PaketUjian $paket): RedirectResponse
    {
        if ($tolak = $this->tolakKalauBukanDraf($request, $paket)) {
            return $tolak;
        }

        $isian = $request->validate([
            'soal' => ['required', 'array', 'min:1'],
            'soal.*.id' => ['required', 'integer'],
            'soal.*.tetap' => ['boolean'],
        ], [], ['soal' => 'daftar soal']);

        DB::transaction(function () use ($paket, $isian) {
            foreach (array_values($isian['soal']) as $urut => $satu) {
                $paket->soal()->updateExistingPivot($satu['id'], [
                    'urutan' => $urut + 1,
                    'tetap' => $satu['tetap'] ?? false,
                ]);
            }

            // Kiriman layar tidak dipercaya begitu saja. Soal satu cerita
            // dikumpulkan lagi supaya nomor guru sama dengan nomor siswa.
            UrutanSoal::rapikan($paket);
        });

        return back()->with('berhasil', 'Tersimpan.');
    }

    public function ajukan(Request $request, PaketUjian $paket): RedirectResponse
    {
        if ($tolak = $this->tolakKalauBukanDraf($request, $paket)) {
            return $tolak;
        }

        // Operator tidak melihat ulangan harian, jadi paket yang diajukan akan
        // macet di meja yang tidak pernah dibuka.
        if ($paket->adalahUlangan()) {
            return back()->with('pesan', 'Ulangan harian tidak dikirim ke operator. Tekan Jadwalkan.');
        }

        $jumlah = $paket->soal()->count();
        $target = $paket->jumlah_soal_ditulis ?? 1;

        if ($jumlah < $target) {
            return back()->with('pesan', 'Tulis '.$target.' soal dulu, baru '.$jumlah.'.');
        }

        // Soal tipe terlarang hanya bisa masuk lewat Salin ke jenjang lain.
        // Kembar dengan alasanBelumKirim di resources/js/soal/kirimPaket.js.
        $jenis = $paket->soal()->pluck('jenis');

        if ($alasan = TipeSoal::pesanTolak($paket, $jenis) ?? TipeSoal::kurang($paket, $jenis)) {
            return back()->with('pesan', $alasan);
        }

        // Pemeriksaan yang sama dengan saat operator mengunci, supaya paket
        // tidak diajukan lalu macet di meja operator.
        if ($alasan = BobotOtomatis::periksa($paket)) {
            return back()->with('pesan', $alasan);
        }

        // Catatan panitia dibersihkan supaya guru tidak melihat keluhan lama
        // yang sudah dia perbaiki. Hanya kiriman pertama yang dicatat, supaya
        // paket yang dikembalikan lalu dikirim ulang tidak jadi terlambat.
        $paket->update([
            'status' => 'diajukan',
            'catatan_panitia' => null,
            'dikembalikan_pada' => null,
            'diajukan_pada' => $paket->diajukan_pada ?? now(),
        ]);

        return redirect('/guru/paket')->with('berhasil', 'Paket diajukan.');
    }
}
