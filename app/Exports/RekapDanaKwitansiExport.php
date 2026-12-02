<?php

namespace App\Exports;

use App\Exports\Concerns\StyledExcelExport;
use App\Models\PpdbSetting;
use App\Models\TahunAjaranPeriode;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class RekapDanaKwitansiExport implements FromCollection, ShouldAutoSize, WithCustomStartCell, WithEvents, WithHeadings, WithMapping
{
    use StyledExcelExport;

    public $danaKelola;

    public $jenisPembayaran;

    public TahunAjaranPeriode|string|int|null $tahun;

    protected $index = 0;

    /**
     * __construct
     *
     * @param  mixed  $danaKelola
     * @param  mixed  $jenisPembayaran
     * @return void
     */
    public function __construct($danaKelola, $jenisPembayaran, TahunAjaranPeriode|string|int|null $tahun = null)
    {
        $this->danaKelola = $danaKelola;
        $this->jenisPembayaran = $jenisPembayaran;
        $this->tahun = $tahun;
    }

    public function exportTitle(): string
    {
        return 'Rekap Dana Pembayaran PPDB TA '.$this->periodeLabel();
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

    /**
     * @return Collection
     */
    public function collection()
    {
        return $this->jenisPembayaran;
    }

    public function headings(): array
    {
        return [
            'No',
            'Jenis Pembayaran',
            'Jumlah Dana',
            'Jumlah Kwitansi',
        ];
    }

    public function map($row): array
    {
        $this->index++;

        return [
            $this->index,
            $row->first()->jenis_pembayaran,
            $row->sum('nominal'),
            $row->count(),
        ];
    }
}
