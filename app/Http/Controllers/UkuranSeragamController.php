<?php

namespace App\Http\Controllers;

use App\Http\Requests\DocumentFilterRequest;
use App\Http\Requests\UpdateUkuranSeragamRequest;
use App\Models\PesertaPPDB;
use App\Models\PpdbSetting;
use App\Models\TahunAjaranPeriode;
use App\Models\UkuranSeragam;
use Illuminate\Http\RedirectResponse;
use Inertia\Response;

class UkuranSeragamController extends Controller
{
    public function showJurusanPeserta(DocumentFilterRequest $request, $jurusan = null): Response
    {
        $periode = TahunAjaranPeriode::resolveFilter($request->input('tahun'));
        $tahun = $periode?->nama ?? PpdbSetting::tahunAjaran();
        $years = TahunAjaranPeriode::options();

        if ($years === []) {
            $years = [$tahun];
        }

        $search = $request->input('search');

        $pesertappdb = PesertaPPDB::with(['jurusan', 'ukuranSeragam'])->where('diterima', 1)
            ->when($jurusan, fn ($q) => $q->whereJurusanId($jurusan))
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

        return inertia('Admin/UkuranSeragam/Index', compact('pesertappdb', 'tahun', 'years', 'jurusan'));
    }

    public function ubahUkuranSeragam(UpdateUkuranSeragamRequest $request): RedirectResponse
    {
        $request->validated();

        $peserta = UkuranSeragam::updateOrCreate(
            ['peserta_ppdb_id' => $request->input('uuid')],
            [
                'baju' => $request->input('baju'),
                'jas' => $request->input('jas'),
                'sepatu' => $request->input('sepatu'),
                'peci' => $request->input('peci'),
                'seragam_praktik' => $request->boolean('seragam_praktik'),
                'baju_batik' => $request->boolean('baju_batik'),
                'seragam_olahraga' => $request->boolean('seragam_olahraga'),
                'jas_almamater' => $request->boolean('jas_almamater'),
                'kaos_bintalsik' => $request->boolean('kaos_bintalsik'),
                'atribut' => $request->boolean('atribut'),
                'kegiatan_bintalsik' => $request->boolean('kegiatan_bintalsik'),
            ]
        );

        session()->flash('success', 'data ukuran di ubah');

        return back();
    }
}
