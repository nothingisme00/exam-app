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
use App\Support\GambarSoal;
use App\Support\HapusPaket;
use App\Support\SegelPaket;
use App\Support\SoalDalamPaket;
use App\Support\SoalYatim;
use App\Support\TampilanSekolah;
use App\Support\UrutanSoal;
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
                    'catatan_panitia' => $paket->catatan_panitia,
                    'jumlah_soal' => $paket->soal_count,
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
            'mapel' => Mapel::where('sekolah_id', $sekolahId)->orderBy('nama')->get(['id', 'nama', 'jurusan']),
            // Ulangan harian di depan, supaya bawaan layar tetap jenis terakhir.
            'jenisUjian' => [PaketUjian::ULANGAN, ...PaketUjian::JENIS_UJIAN],
            // Ketentuan tiap jenis ujian tahun ini, hanya untuk diberitahukan
            // ke guru. Jenis yang belum ditetapkan operator tidak ada di sini.
            'ketentuan' => $tahun ? PeriodeSetoran::where('tahun_ajaran_id', $tahun->id)
                ->get(['jenis_ujian', 'jumlah_soal_ditulis', 'jumlah_soal_dikerjakan', 'durasi_menit']) : [],
            'jenjang' => $tahun ? Kelas::where('tahun_ajaran_id', $tahun->id)
                ->orderBy('tingkat')->orderBy('nama')
                ->get(['id', 'nama', 'tingkat', 'jurusan'])
                ->groupBy('tingkat')
                ->map(fn ($kelas, $tingkat) => [
                    'tingkat' => $tingkat,
                    'nama' => PaketUjian::namaTingkat($tingkat),
                    'kelas' => $kelas->map(fn (Kelas $satu) => ['id' => $satu->id, 'nama' => $satu->nama, 'jurusan' => $satu->jurusan])->values(),
                ])
                ->values() : [],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $sekolahId = $request->user()->sekolah_id;
        $tahun = TahunAjaran::aktif($sekolahId);

        if ($tahun === null) {
            return back()->with('pesan', 'Operator belum mengatur tahun ajaran. Hubungi operator dulu.');
        }

        $isian = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'mapel_id' => ['required', 'integer', Rule::exists('mapel', 'id')->where('sekolah_id', $sekolahId)],
            'jenis_ujian' => ['required', Rule::in([PaketUjian::ULANGAN, ...PaketUjian::JENIS_UJIAN])],
            'kelas_ids' => ['required', 'array', 'min:1'],
            'kelas_ids.*' => ['integer', Rule::exists('kelas', 'id')->where('tahun_ajaran_id', $tahun->id)],
        ], [
            'nama.required' => 'Beri nama paketnya.',
            'mapel_id.required' => 'Pilih mata pelajarannya.',
            'jenis_ujian.required' => 'Pilih jenis ujiannya.',
            'kelas_ids.required' => 'Pilih minimal satu kelas.',
            'kelas_ids.*.exists' => 'Ada kelas yang tidak dikenal. Muat ulang halaman ini.',
        ]);

        // Semua kelas satu jenjang, karena bank soal memilah soal lama lewat
        // jenjang paket asalnya.
        $tingkat = Kelas::whereIn('id', $isian['kelas_ids'])->distinct()->pluck('tingkat');

        if ($tingkat->count() > 1) {
            throw ValidationException::withMessages(['kelas_ids' => 'Pilih kelas dari satu jenjang saja. Buat paket lain untuk jenjang berikutnya.']);
        }

        // Mapel jurusan hanya untuk kelas yang jurusannya persis sama, keputusan
        // pemilik produk 13 Oktober 2026. Layar sudah menyaring kelasnya.
        $jurusan = Mapel::whereKey($isian['mapel_id'])->value('jurusan');

        if ($jurusan !== null && Kelas::whereIn('id', $isian['kelas_ids'])->where('jurusan', $jurusan)->count() !== count(array_unique($isian['kelas_ids']))) {
            throw ValidationException::withMessages(['kelas_ids' => 'Pilih kelas '.$jurusan.' saja untuk mapel ini.']);
        }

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
        $ulangan = $isian['jenis_ujian'] === PaketUjian::ULANGAN;
        $ketentuan = $ulangan ? null : PeriodeSetoran::where('tahun_ajaran_id', $tahun->id)
            ->where('jenis_ujian', $isian['jenis_ujian'])
            ->first();

        if (! $ulangan && $ketentuan?->jumlah_soal_ditulis === null) {
            $sebutan = TampilanSekolah::sebutan($request->user()->sekolah)[$isian['jenis_ujian']];

            throw ValidationException::withMessages([
                'jenis_ujian' => 'Operator belum menetapkan jumlah soal '.$sebutan.'. Hubungi operator dulu.',
            ]);
        }

        $paket = DB::transaction(function () use ($request, $isian, $sekolahId, $tahun, $tingkat, $ketentuan) {
            $paket = PaketUjian::create([
                'sekolah_id' => $sekolahId,
                'tahun_ajaran_id' => $tahun->id,
                'mapel_id' => $isian['mapel_id'],
                'nama' => $isian['nama'],
                'jenis_ujian' => $isian['jenis_ujian'],
                'tingkat' => $tingkat->first(),
                'durasi_menit' => $ketentuan?->durasi_menit,
                'jumlah_soal_ditulis' => $ketentuan?->jumlah_soal_ditulis,
                'jumlah_soal_dikerjakan' => $ketentuan?->jumlah_soal_dikerjakan,
                'dibuat_oleh' => $request->user()->id,
                'status' => 'draf',
            ]);

            $paket->kelas()->attach(array_unique($isian['kelas_ids']));

            return $paket;
        });

        return redirect('/guru/paket/'.$paket->id)
            ->with('berhasil', 'Paket dibuat. Silakan mulai menulis soal.');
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
                'dikunci_pada' => $paket->dikunci_pada?->translatedFormat('j F Y'),
            ],
            'bisaDiubah' => $bisaDiubah,
            'isiTersegel' => $tersegel,
            // Total bobot sengaja tidak dikirim. Dengan soal pengacak, bobot
            // tiap siswa yang berjumlah 100, bukan bobot seluruh paket, jadi
            // angka totalnya menyesatkan. Dulu juga tampil 117.44000000000001.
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
                'pilihan' => $satu->pilihan->sortBy('urutan')->values()
                    ->map(fn ($pilih) => ['teks' => $pilih->teks, 'benar' => $pilih->benar, 'tetap' => $pilih->tetap])->all(),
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

    // Menulis soal dan memasukkannya ke paket adalah satu langkah. Kalau
    // dipisah, ada keadaan di mana soal sudah tersimpan tetapi belum masuk
    // paket, dan guru tidak punya cara melihatnya lagi.
    public function tulisSoal(Request $request, PaketUjian $paket): RedirectResponse
    {
        if ($tolak = $this->tolakKalauBukanDraf($request, $paket)) {
            return $tolak;
        }

        SoalDalamPaket::tulis(
            $paket,
            $request->user(),
            SoalDalamPaket::periksa($request),
            $request->hasFile('gambar') ? GambarSoal::simpan($request->file('gambar')) : null,
        );

        return back()->with('berhasil', 'Soal tersimpan.');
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

        SoalDalamPaket::ubah(
            $paket,
            $soal,
            SoalDalamPaket::periksa($request),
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

        // Satu transaksi, kalau tidak soal yang sudah lepas dari paket tetapi
        // gagal terhapus jadi yatim yang tidak terlihat layar manapun.
        DB::transaction(function () use ($paket, $soal) {
            $paket->soal()->detach($soal->id);
            SoalYatim::bersihkan([$soal->id]);
            UrutanSoal::rapikan($paket);
        });

        return back()->with('berhasil', 'Soal dikeluarkan.');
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

        // Pemeriksaan yang sama dengan saat operator mengunci, supaya paket
        // tidak diajukan lalu macet di meja operator.
        if ($alasan = BobotOtomatis::periksa($paket)) {
            return back()->with('pesan', $alasan);
        }

        // Catatan panitia dibersihkan supaya guru tidak melihat keluhan lama
        // yang sudah dia perbaiki.
        $paket->update(['status' => 'diajukan', 'catatan_panitia' => null]);

        return redirect('/guru/paket')->with('berhasil', 'Paket diajukan.');
    }
}
