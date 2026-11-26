<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\PaketUjian;
use App\Models\Pengguna;
use App\Models\SesiUjian;
use App\Support\JadwalSiswa;
use App\Support\KunciPaket;
use App\Support\SasaranMapel;
use App\Support\SegelPaket;
use App\Support\TampilanSekolah;
use App\Support\TutupSesi;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

// Guru menjadwalkan ulangan hariannya sendiri, keputusan pemilik produk 30
// Oktober 2026. Satu jadwal untuk satu kelas tujuan, ruangnya kelas itu, dan
// guru itu sendiri yang menjaga lewat menu Pengawasan. Jadwal pertama
// mengunci paketnya dengan aturan yang sama seperti operator mengunci UTS.
//
// Halaman ini tidak pernah membawa soal, jadi paket yang tersegel sampai jam
// ulangan tetap bisa dibuka gurunya tanpa tercatat sebagai percobaan.
class JadwalUlanganController extends Controller
{
    use MemilikiPaket;

    public function lihat(Request $request, PaketUjian $paket): Response
    {
        $this->pastikanUlangan($request, $paket);

        $paket->load(['mapel:id,nama,jurusan,agama', 'kelas.siswa' => fn ($q) => $q->orderByRaw('anggota_kelas.nomor_absen nulls last')->orderBy('nama')]);

        $jadwal = SesiUjian::whereHas('peserta', fn ($q) => $q->where('paket_id', $paket->id))
            ->withCount(['peserta', 'peserta as terkumpul_count' => fn ($q) => $q->where('status', 'dikumpulkan')])
            ->orderBy('jadwal_mulai')
            ->get();

        return Inertia::render('Guru/JadwalUlangan', [
            'paket' => [
                'id' => $paket->id,
                'nama' => $paket->nama,
                'mapel' => $paket->mapel->nama,
                'jenjang' => PaketUjian::namaTingkat($paket->tingkat),
                'status' => $paket->status,
                'durasi_menit' => $paket->durasi_menit,
                'tampilkan_nilai' => $paket->tampilkan_nilai,
                'jumlah_soal' => $paket->soal()->count(),
            ],
            'belumBisa' => $paket->status === 'draf' ? KunciPaket::alasanIsi($paket) : null,
            'bolehLihatSoal' => ! SegelPaket::tersegel($paket),
            // Mapel jurusan dan agama hanya siswa yang cocok, keputusan
            // pemilik produk 13 November 2026.
            'kelas' => $paket->kelas->map(fn (Kelas $kelas) => [
                'id' => $kelas->id,
                'nama' => $kelas->nama,
                'siswa' => $kelas->siswa
                    ->filter(fn (Pengguna $siswa) => SasaranMapel::berlaku($paket->mapel, $siswa))
                    ->map(fn (Pengguna $siswa) => [
                        'id' => $siswa->id,
                        'nama' => $siswa->nama,
                        'nomor_absen' => $siswa->pivot->nomor_absen,
                    ])->values(),
            ]),
            'sudah' => JadwalSiswa::sudahIkut($paket),
            'jadwal' => $jadwal->map(fn (SesiUjian $sesi) => [
                'id' => $sesi->id,
                'kelas' => $sesi->ruangan,
                'hari' => $sesi->jadwal_mulai->translatedFormat('l, j F Y'),
                'jam' => $sesi->jadwal_mulai->format('H:i').' sampai '.$sesi->jadwal_selesai->format('H:i'),
                'status' => $sesi->status,
                'waktu_habis' => TutupSesi::waktuHabis($sesi),
                'jumlah_siswa' => $sesi->peserta_count,
                'terkumpul' => $sesi->terkumpul_count,
                'bisa_dibatalkan' => $sesi->status === 'terjadwal',
            ]),
        ]);
    }

    public function simpan(Request $request, PaketUjian $paket): RedirectResponse
    {
        $this->pastikanUlangan($request, $paket);

        $isian = $request->validate([
            'kelas_id' => ['required', 'integer', Rule::in($paket->kelas()->pluck('kelas.id')->all())],
            'jadwal_mulai' => ['required', 'date', 'after_or_equal:today'],
            // Durasi milik paket, jadi hanya ditanyakan di jadwal pertama.
            'durasi_menit' => [Rule::requiredIf($paket->status === 'draf'), 'nullable', 'integer', 'between:5,480'],
            'siswa_id' => ['required', 'array', 'min:1'],
            'siswa_id.*' => ['integer'],
        ], [
            'kelas_id.in' => 'Pilih salah satu kelas tujuan paket ini.',
            'jadwal_mulai.after_or_equal' => 'Tanggalnya sudah lewat.',
            'siswa_id.required' => 'Centang dulu siswa yang ikut.',
        ], [
            'kelas_id' => 'kelas',
            'jadwal_mulai' => 'tanggal dan jam',
            'durasi_menit' => 'durasi',
            'siswa_id' => 'siswa',
        ]);

        $kelas = Kelas::findOrFail($isian['kelas_id']);
        $mulai = Carbon::parse($isian['jadwal_mulai']);
        $bentrok = $kelas->nama.' sudah punya jadwal di jam itu.';

        try {
            $jumlah = DB::transaction(function () use ($request, $paket, $isian, $kelas, $mulai, $bentrok) {
                // Dua jadwal paket yang sama yang disimpan bersamaan tidak
                // boleh sama sama mengunci atau sama sama menghitung siswa.
                $paket = PaketUjian::whereKey($paket->id)->lockForUpdate()->firstOrFail();

                // Durasi milik paket, kecuali jadwal pertama yang menetapkannya.
                $selesai = $mulai->copy()->addMinutes($paket->status === 'draf' ? (int) $isian['durasi_menit'] : $paket->durasi_menit);

                // Ruang kelas itu yang jamnya bertumpuk ditolak, termasuk jam
                // mulai yang sama. Dulu hanya yang persis sama, jadi ulangan
                // 08.00 bisa menumpuk di atas ujian kelas itu 07.30.
                $sudahAda = SesiUjian::where('tahun_ajaran_id', $paket->tahun_ajaran_id)
                    ->where('ruangan', $kelas->nama)
                    ->where('jadwal_mulai', '<', $selesai)
                    ->where('jadwal_selesai', '>', $mulai)
                    ->exists();

                if ($sudahAda) {
                    throw ValidationException::withMessages(['jadwal_mulai' => $bentrok]);
                }

                $siswa = SasaranMapel::saring($kelas->siswa(), $paket->mapel)
                    ->whereIn('pengguna.id', $isian['siswa_id'])->pluck('pengguna.id')
                    ->diff(JadwalSiswa::sudahIkut($paket));

                if ($siswa->isEmpty()) {
                    throw ValidationException::withMessages(['siswa_id' => 'Siswa yang dicentang sudah dijadwalkan semua.']);
                }

                // Siswa yang sudah punya ujian lain di jam itu, misalnya
                // ulangan guru lain, sama dengan jadwal operator. Audit 25
                // November 2026.
                if ($sibuk = JadwalSiswa::sibuk($siswa->all(), $mulai, $selesai)) {
                    throw ValidationException::withMessages(['siswa_id' => $sibuk]);
                }

                if ($paket->status === 'draf') {
                    $paket->update(['durasi_menit' => $isian['durasi_menit']]);

                    if ($alasan = KunciPaket::alasanIsi($paket)) {
                        throw ValidationException::withMessages(['jadwal_mulai' => $alasan]);
                    }

                    KunciPaket::kunci($paket, $request->user());
                }

                $sesi = SesiUjian::create([
                    'tahun_ajaran_id' => $paket->tahun_ajaran_id,
                    'nama' => SesiUjian::susunNama(TampilanSekolah::sebutan($request->user()->sekolah)[PaketUjian::ULANGAN], $kelas->nama, $mulai),
                    'ruangan' => $kelas->nama,
                    'pengawas_id' => $request->user()->id,
                    'jadwal_mulai' => $mulai,
                    'jadwal_selesai' => $selesai,
                    'status' => 'terjadwal',
                ]);

                foreach ($siswa as $id) {
                    $sesi->peserta()->create(['siswa_id' => $id, 'paket_id' => $paket->id, 'status' => 'belum_masuk']);
                }

                return $siswa->count();
            });
        } catch (UniqueConstraintViolationException) {
            // Pelanggaran indeks unik membatalkan seluruh transaksi di
            // PostgreSQL, jadi ditangkap di luarnya.
            throw ValidationException::withMessages(['jadwal_mulai' => $bentrok]);
        }

        return redirect('/guru/paket/'.$paket->id.'/jadwal')
            ->with('berhasil', 'Ulangan dijadwalkan untuk '.$jumlah.' siswa '.$kelas->nama.'.');
    }

    // Untuk salah ketik yang baru ketahuan sesudah dijadwalkan. Selama token
    // belum dibuka belum ada siswa yang menerima soalnya, jadi paket yang tidak
    // lagi punya jadwal boleh kembali draf dan soalnya diperbaiki.
    public function batal(Request $request, PaketUjian $paket, SesiUjian $sesi): RedirectResponse
    {
        $this->pastikanUlangan($request, $paket);

        abort_unless(
            $sesi->pengawas_id === $request->user()->id
                && $sesi->peserta()->where('paket_id', $paket->id)->exists()
                && ! $sesi->peserta()->where('paket_id', '!=', $paket->id)->exists(),
            404,
        );

        // Urutan kunci paket lalu ruang, sama dengan simpan. Membuka token
        // hanya mengunci ruang, jadi keduanya tidak saling menunggu.
        $hasil = DB::transaction(function () use ($paket, $sesi) {
            PaketUjian::whereKey($paket->id)->lockForUpdate()->first();

            if (SesiUjian::whereKey($sesi->id)->lockForUpdate()->value('status') !== 'terjadwal') {
                return 'dibuka';
            }

            $sesi->delete();

            if ($paket->peserta()->exists()) {
                return 'dibatalkan';
            }

            $paket->update(['status' => 'draf', 'disetujui_oleh' => null, 'dikunci_pada' => null]);

            return 'draf';
        });

        return match ($hasil) {
            'dibuka' => back()->with('pesan', 'Token ulangan ini sudah dibuka, jadi jadwalnya tidak bisa dibatalkan.'),
            'draf' => redirect('/guru/paket/'.$paket->id)->with('berhasil', 'Jadwal dibatalkan. Soalnya bisa diperbaiki lagi.'),
            default => back()->with('berhasil', 'Jadwal dibatalkan.'),
        };
    }

    public function tampilkanNilai(Request $request, PaketUjian $paket): RedirectResponse
    {
        $this->pastikanUlangan($request, $paket);

        $paket->update($request->validate(['tampilkan_nilai' => ['required', 'boolean']]));

        return back()->with('berhasil', 'Tersimpan.');
    }
}
