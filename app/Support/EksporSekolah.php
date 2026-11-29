<?php

namespace App\Support;

use App\Enums\Peran;
use App\Models\PaketUjian;
use App\Models\Pengguna;
use App\Models\PesertaUjian;
use App\Models\Sekolah;
use App\Models\Soal;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

// Seluruh data satu sekolah dalam satu berkas Excel berisi beberapa lembar.
//
// Dibuat untuk sekolah yang berhenti berlangganan. Data ujian adalah catatan
// resmi sekolah, bukan milik aplikasi, jadi mereka harus bisa membawanya
// pergi tanpa meminta tolong siapapun.
//
// Kata sandi tidak pernah ikut, termasuk kata sandi kartu siswa. Berkas ini
// berpindah lewat surel dan pesan singkat, dan kata sandi di dalamnya akan
// tersebar selamanya.
class EksporSekolah
{
    public static function namaBerkas(Sekolah $sekolah): string
    {
        // Sekolah latihan bernama "Latihan · ...", jadi dipakai nama aslinya.
        return $sekolah->adalahLatihan()
            ? 'Data simulasi '.Sekolah::findOrFail($sekolah->latihan_untuk_id)->nama.'.xlsx'
            : 'Data '.$sekolah->nama.'.xlsx';
    }

    public static function buat(Sekolah $sekolah): Spreadsheet
    {
        $lembar = new Spreadsheet;
        $lembar->removeSheetByIndex(0);

        self::tulis($lembar, 'Siswa', ['NISN', 'USERNAME', 'NAMA', 'JURUSAN', 'AGAMA', 'KELAS'], self::siswa($sekolah));
        self::tulis($lembar, 'Guru', ['USERNAME', 'NAMA', 'PERAN', 'AKTIF'], self::staf($sekolah));
        self::tulis($lembar, 'Bank Soal', ['ID', 'MAPEL', 'JENIS', 'BAB', 'LEVEL', 'SOAL'], self::soal($sekolah));
        self::tulis($lembar, 'Paket Ujian', ['NAMA', 'MAPEL', 'JENIS', 'STATUS', 'JUMLAH SOAL'], self::paket($sekolah));
        self::tulis($lembar, 'Nilai', ['PAKET', 'NISN', 'NAMA', 'NILAI', 'STATUS'], self::nilai($sekolah));

        $lembar->setActiveSheetIndex(0);

        return $lembar;
    }

    private static function tulis(Spreadsheet $lembar, string $nama, array $judul, array $baris): void
    {
        $kertas = new Worksheet($lembar, $nama);
        $lembar->addSheet($kertas);

        foreach ($judul as $nomor => $teks) {
            $kertas->setCellValue([$nomor + 1, 1], $teks);
            $kertas->getColumnDimensionByColumn($nomor + 1)->setWidth($nomor === count($judul) - 1 ? 60 : 20);
        }

        $kepala = $kertas->getStyle([1, 1, count($judul), 1]);
        $kepala->getFont()->setBold(true);
        $kepala->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E2E8F0');

        foreach ($baris as $urut => $isi) {
            foreach (array_values($isi) as $kolom => $nilai) {
                // Isian yang diketik orang dan diawali tanda sama dengan akan
                // dijalankan Excel sebagai rumus. Sisanya dibiarkan supaya
                // angka tetap terbaca angka.
                is_string($nilai) && str_starts_with($nilai, '=')
                    ? $kertas->setCellValueExplicit([$kolom + 1, $urut + 2], $nilai, DataType::TYPE_STRING)
                    : $kertas->setCellValue([$kolom + 1, $urut + 2], $nilai);
            }
        }

        $kertas->freezePane('A2');
    }

    private static function siswa(Sekolah $sekolah): array
    {
        return Pengguna::where('sekolah_id', $sekolah->id)
            ->where('peran', Peran::Siswa)
            ->with('kelas')
            ->orderBy('nama')
            ->get()
            ->map(fn (Pengguna $satu) => [
                $satu->nomor_induk,
                $satu->identitas,
                $satu->nama,
                $satu->jurusan,
                $satu->agama,
                $satu->kelas->pluck('nama')->implode(', '),
            ])
            ->all();
    }

    private static function staf(Sekolah $sekolah): array
    {
        return Pengguna::where('sekolah_id', $sekolah->id)
            ->whereIn('peran', [Peran::Operator, Peran::Guru])
            ->orderBy('nama')
            ->get()
            ->map(fn (Pengguna $satu) => [
                $satu->identitas,
                $satu->nama,
                $satu->peran->label(),
                $satu->aktif ? 'ya' : 'tidak',
            ])
            ->all();
    }

    // Soal dari paket yang masih disegel dibuang. Isinya tidak boleh dibaca
    // siapapun termasuk operator sampai ujiannya mulai, dan berkas ini tidak
    // boleh jadi pintu belakangnya.
    private static function soal(Sekolah $sekolah): array
    {
        $tersegel = PaketUjian::where('sekolah_id', $sekolah->id)
            ->get()
            ->filter(fn (PaketUjian $paket) => SegelPaket::tersegel($paket))
            ->modelKeys();

        return Soal::where('sekolah_id', $sekolah->id)
            ->whereDoesntHave('paketUjian', fn ($paket) => $paket->whereKey($tersegel))
            ->with('mapel')
            ->orderBy('id')
            ->get()
            ->map(fn (Soal $satu) => [
                $satu->id,
                $satu->mapel?->nama,
                $satu->jenis,
                $satu->bab,
                $satu->level,
                $satu->teks,
            ])
            ->all();
    }

    private static function paket(Sekolah $sekolah): array
    {
        return PaketUjian::where('sekolah_id', $sekolah->id)
            ->with('mapel')
            ->withCount('soal')
            ->orderBy('nama')
            ->get()
            ->map(fn (PaketUjian $satu) => [
                $satu->nama,
                $satu->mapel?->nama,
                $satu->jenis_ujian,
                $satu->status,
                $satu->soal_count,
            ])
            ->all();
    }

    private static function nilai(Sekolah $sekolah): array
    {
        return PesertaUjian::whereHas('paket', fn ($isi) => $isi->where('sekolah_id', $sekolah->id))
            ->with(['paket', 'siswa'])
            ->orderBy('paket_id')
            ->get()
            ->map(fn (PesertaUjian $satu) => [
                $satu->paket?->nama,
                $satu->siswa?->nomor_induk,
                $satu->siswa?->nama,
                $satu->nilai,
                $satu->status,
            ])
            ->all();
    }
}
