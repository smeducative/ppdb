<?php

namespace App\Exports;

use App\Exports\Concerns\StyledExcelExport;
use App\Models\PesertaPPDB;
use App\Models\PpdbSetting;
use App\Models\TahunAjaranPeriode;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class BelumDaftarUlangExport implements FromCollection, ShouldAutoSize, WithCustomStartCell, WithEvents, WithHeadings, WithMapping
{
    use StyledExcelExport;

    protected TahunAjaranPeriode|string|int|null $tahun;

    protected $jurusan;

    public function __construct(TahunAjaranPeriode|string|int|null $tahun = null, $jurusan = null)
    {
        $this->tahun = $tahun;
        $this->jurusan = $jurusan;
    }

    public function exportTitle(): string
    {
        return 'Data Peserta Belum Daftar Ulang PPDB TA '.$this->periodeLabel();
    }

    /**
     * @return Collection
     */
    public function collection()
    {
        return PesertaPPDB::with('jurusan')
            ->doesntHave('kwitansi')
            ->when($this->jurusan != null, fn ($q) => $q->whereJurusanId($this->jurusan))
            ->inPeriode($this->resolvePeriode())
            ->get();
    }

    protected function resolvePeriode(): ?TahunAjaranPeriode
    {
        if ($this->tahun instanceof TahunAjaranPeriode) {
            return $this->tahun;
        }

        return TahunAjaranPeriode::resolveFilter($this->tahun);
    }

    protected function periodeLabel(): string
    {
        if ($this->tahun instanceof TahunAjaranPeriode) {
            return $this->tahun->nama;
        }

        $normalized = TahunAjaranPeriode::normalizeFilterInput($this->tahun);

        if ($normalized !== null) {
            return $normalized;
        }

        return TahunAjaranPeriode::resolveFilter()?->nama ?? PpdbSetting::tahunAjaran();
    }

    public function headings(): array
    {
        return [
            'No',
            'No Pendaftaran',
            'Nama Lengkap',
            'Jurusan',
            'Asal Sekolah',
            'Tahun Lulus',
            'Status',
            'No HP',
            'Alamat Lengkap',
        ];
    }

    public function map($row): array
    {
        static $index = 0;
        $index++;

        return [
            $index,
            $row->no_pendaftaran,
            $row->nama_lengkap,
            $row->jurusan->nama ?? '-',
            $row->asal_sekolah,
            $row->tahun_lulus,
            $row->diterima == 1 ? 'Diterima' : ($row->diterima == 2 ? 'Ditolak' : 'Belum Diverifikasi'),
            $row->no_hp,
            $row->alamat_lengkap,
        ];
    }
}
