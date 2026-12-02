<?php

namespace App\Http\Controllers;

use App\Http\Requests\DocumentFilterRequest;
use App\Models\PesertaPPDB;
use App\Models\PpdbSetting;
use App\Models\TahunAjaranPeriode;
use Illuminate\Contracts\View\View;
use Inertia\Response;

class FormulirController extends Controller
{
    public function showJurusanPeserta(DocumentFilterRequest $request, $jurusan): Response
    {
        $periode = TahunAjaranPeriode::resolveFilter($request->input('tahun'));
        $tahun = $periode?->nama ?? PpdbSetting::tahunAjaran();
        $years = TahunAjaranPeriode::options();

        if ($years === []) {
            $years = [$tahun];
        }

        $search = $request->input('search');

        $pesertappdb = PesertaPPDB::with('jurusan')
            ->whereJurusanId($jurusan)
            // ->whereDiterima(1)
            ->inPeriode($periode)
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('nama_lengkap', 'like', "%{$search}%")
                        ->orWhere('no_pendaftaran', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate($request->input('per_page', 10))
            ->withQueryString();

        return inertia('Admin/Document/Index', [
            'pesertappdb' => $pesertappdb,
            'tahun' => $tahun,
            'years' => $years,
            'jurusan' => $jurusan,
            'title' => 'Formulir Pendaftaran Peserta PPDB',
            'printSingleRoute' => 'ppdb.cetak.formulir',
            'printAllRoute' => 'ppdb.cetak.formulir.semua',
            'showSettings' => false,
        ]);
    }

    public function cetakFormulir(DocumentFilterRequest $request, $jurusan): View
    {
        $periode = TahunAjaranPeriode::resolveFilter($request->input('tahun'));

        $pesertappdb = PesertaPPDB::with(['jurusan'])
            ->whereJurusanId($jurusan)
            // ->whereDiterima(1)
            ->inPeriode($periode)
            ->get();

        return view('pdf.cetak-formulir', compact('pesertappdb'));
    }

    public function cetakFormulirSingle($uuid): View
    {
        $pesertappdb = PesertaPPDB::with(['jurusan'])
            ->whereId($uuid)
            ->get();

        return view('pdf.cetak-formulir', compact('pesertappdb'));
    }
}
