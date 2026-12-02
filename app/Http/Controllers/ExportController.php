<?php

namespace App\Http\Controllers;

use App\Exports\PesertaPPDBExport;
use App\Exports\RekapSekolahExport;
use App\Exports\SeragamExport;
use App\Http\Requests\ExportPesertaRequest;
use App\Http\Requests\ExportSeragamRequest;
use App\Models\Jurusan;
use App\Models\PesertaPPDB;
use App\Models\PpdbSetting;
use App\Models\TahunAjaranPeriode;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

class ExportController extends Controller
{
    public function exportPesertaPpdb(ExportPesertaRequest $request)
    {
        $jurusan = $request->filled('jurusan') ? $request->input('jurusan') : null;
        $periode = TahunAjaranPeriode::resolveFilter($request->input('tahun'));
        $tahun = $periode?->nama ?? PpdbSetting::tahunAjaran();
        $tahunSlug = str_replace('/', '-', $tahun);
        $status = $request->input('status', 'semua');

        $abb = $jurusan ? Jurusan::find($jurusan) : null;

        $label = match ($status) {
            'diterima' => 'diterima_',
            'sudah_du' => 'sudah_daftar_ulang_',
            'belum_du' => 'belum_daftar_ulang_',
            default => '',
        };

        $filename = 'peserta_ppdb_'.$label.($abb ? $abb->abbreviation : 'Semua').'-'.$tahunSlug.'.xlsx';

        return Excel::download(new PesertaPPDBExport($jurusan, $periode ?? $tahun, $status), $filename);
    }

    public function exportSeragam(ExportSeragamRequest $request)
    {
        $jurusan = $request->filled('jurusan') ? $request->input('jurusan') : null;
        $periode = TahunAjaranPeriode::resolveFilter($request->input('tahun'));
        $tahun = $periode?->nama ?? PpdbSetting::tahunAjaran();
        $tahunSlug = str_replace('/', '-', $tahun);
        $status = $request->input('status', 'diterima');

        $abb = $jurusan ? Jurusan::find($jurusan) : null;

        $label = match ($status) {
            'sudah_du' => 'sudah_daftar_ulang_',
            'semua' => 'semua_',
            default => 'diterima_',
        };

        $filename = 'Ukuran-seragam-'.$label.($abb ? $abb->abbreviation : 'Semua').'-'.$tahunSlug.'.xlsx';

        return Excel::download(new SeragamExport($jurusan, $periode ?? $tahun, $status), $filename);
    }

    public function exportRekapSekolah(ExportPesertaRequest $request)
    {
        $periode = TahunAjaranPeriode::resolveFilter($request->input('tahun'));
        $tahun = $periode?->nama ?? PpdbSetting::tahunAjaran();
        $tahunSlug = str_replace('/', '-', $tahun);
        $status = $request->input('status', 'semua');

        $pendaftarPerSekolah = PesertaPPDB::select(DB::raw('asal_sekolah, count(asal_sekolah) as as_count'))
            ->inPeriode($periode)
            ->when($status === 'diterima', function ($query) {
                $query->whereDiterima(1);
            })
            ->when($status === 'sudah_du', function ($query) {
                $query->whereDiterima(1)->has('kwitansi');
            })
            ->when($status === 'belum_du', function ($query) {
                $query->doesntHave('kwitansi');
            })
            ->groupBy('asal_sekolah')
            ->orderByDesc('as_count')
            ->get();

        $label = match ($status) {
            'diterima' => 'diterima_',
            'sudah_du' => 'sudah_daftar_ulang_',
            'belum_du' => 'belum_daftar_ulang_',
            default => '',
        };

        return Excel::download(new RekapSekolahExport($periode ?? $tahun, $pendaftarPerSekolah), 'Rekap-sekolah-'.$label.$tahunSlug.'.xlsx');
    }

    public function exportBelumDaftarUlang(ExportPesertaRequest $request)
    {
        $jurusan = $request->filled('jurusan') ? $request->input('jurusan') : null;
        $periode = TahunAjaranPeriode::resolveFilter($request->input('tahun'));
        $tahun = $periode?->nama ?? PpdbSetting::tahunAjaran();
        $tahunSlug = str_replace('/', '-', $tahun);
        $status = $request->input('status', 'belum_du');

        $abb = $jurusan ? Jurusan::find($jurusan) : null;

        $filename = 'peserta_ppdb_belum_daftar_ulang_'.($abb ? $abb->abbreviation : 'Semua').'-'.$tahunSlug.'.xlsx';

        return Excel::download(new PesertaPPDBExport($jurusan, $periode ?? $tahun, $status), $filename);
    }
}
