<?php

namespace App\Http\Controllers;

use App\Exports\RekapDanaKwitansiExport;
use App\Exports\RekapRiwayatKwitansiExport;
use App\Http\Requests\DocumentFilterRequest;
use App\Http\Requests\StoreKwitansiRequest;
use App\Models\Kwitansi;
use App\Models\PesertaPPDB;
use App\Models\PpdbSetting;
use App\Models\TahunAjaranPeriode;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use PDF;

class KwitansiController extends Controller
{
    // show kwitansi   \
    // show kwitansi
    public function showPesertaDiterima(DocumentFilterRequest $request)
    {
        $periode = TahunAjaranPeriode::resolveFilter($request->input('tahun'));
        $tahun = $periode?->nama ?? PpdbSetting::tahunAjaran();
        $jurusan = $request->input('jurusan');
        $search = $request->input('search');

        $pesertappdb = PesertaPPDB::with('jurusan', 'kwitansi')
            ->where('diterima', 1)
            ->inPeriode($periode)
            ->when($jurusan, fn ($q) => $q->whereJurusanId($jurusan))
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('nama_lengkap', 'like', "%{$search}%")
                        ->orWhere('no_pendaftaran', 'like', "%{$search}%")
                        ->orWhere('asal_sekolah', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate($request->input('per_page', 10))
            ->withQueryString();

        $years = TahunAjaranPeriode::options() ?: [$tahun];

        $kwitansies = Kwitansi::whereHas('pesertaPpdb', function ($q) use ($periode, $jurusan) {
            $q->where('diterima', 1)
                ->inPeriode($periode)
                ->when($jurusan, fn ($qr) => $qr->whereJurusanId($jurusan));
        })->whereNull('deleted_at')->get();

        $danaKelola = $kwitansies->sum('nominal');

        $jenisPembayaran = $kwitansies
            ->groupBy(fn ($item) => Str::title($item->jenis_pembayaran))
            ->map(fn ($group) => [
                'count' => $group->count(),
                'total' => $group->sum('nominal'),
            ]);

        return inertia('Admin/Kwitansi/Index', compact(
            'pesertappdb', 'tahun', 'years', 'jurusan',
            'danaKelola', 'jenisPembayaran'
        ));
    }

    public function showJurusanPeserta($jurusan)
    {
        return redirect()->route('ppdb.kwitansi.show', ['jurusan' => $jurusan]);
    }

    public function tambahKwitansi($uuid)
    {
        $peserta = PesertaPPDB::with(['jurusan', 'kwitansi' => fn ($query) => $query->withTrashed()->latest()->with('penerima', 'deletedBy')])->findOrFail($uuid);

        return inertia('Admin/Kwitansi/Create', compact('peserta'));
    }

    public function storeKwitansi(StoreKwitansiRequest $request, $uuid)
    {
        $data = $request->validated();

        $peserta = PesertaPPDB::findOrFail($uuid);

        $peserta->kwitansi()->create($data + ['user_id' => $request->user()->id]);

        session()->flash('success', 'Kwitansi Berhasil di Tambahkan');

        return back();
    }

    public function hapusKwitansi($id)
    {
        /** @var Kwitansi $kwitansi */
        $kwitansi = Kwitansi::findOrFail($id);

        $kwitansi->delete();

        session()->flash('success', 'Kwitansi Berhasil di Hapus');

        return back();
    }

    public function cetakKwitansi($uuid)
    {
        $pesertappdb = PesertaPPDB::with(['jurusan', 'kwitansi'])->where('diterima', 1)->findOrFail($uuid);

        // $pdf = PDF::loadView('pdf.cetak-kwitansi', $peserta);

        // return $pdf->stream('kwitansi-' . Str::slug($peserta->nama_lengkap) . '.pdf');

        return view('pdf.cetak-kwitansi', compact('pesertappdb'));
    }

    public function cetakKwitansiSingle($uuid, $id)
    {
        $pesertappdb = PesertaPPDB::with([
            'jurusan',
            'kwitansi' => function ($query) use ($id) {
                $query->whereId($id);
            },
        ])->where('diterima', 1)->findOrFail($uuid);

        // $pdf = PDF::loadView('pdf.cetak-kwitansi', $peserta);

        // return $pdf->stream('kwitansi-' . Str::slug($peserta->nama_lengkap) . '.pdf');

        return view('pdf.cetak-kwitansi', compact('pesertappdb'));
    }

    /**
     * rekap kwitansi
     *
     * @return void
     */
    public function rekapKwitansi(DocumentFilterRequest $request)
    {
        $periode = TahunAjaranPeriode::resolveFilter($request->input('tahun'));
        $tahun = $periode?->nama ?? PpdbSetting::tahunAjaran();
        $search = $request->input('search');
        $jenisPembayaranFilter = $request->input('jenis_pembayaran');
        $statusFilter = $request->input('status');

        $kwitansiesAll = Kwitansi::withTrashed()
            ->whereHas('pesertaPpdb', fn ($q) => $q->inPeriode($periode))
            ->get();

        $kwitansiesActive = $kwitansiesAll->filter(fn ($d) => is_null($d->deleted_at));

        $danaKelola = $kwitansiesActive->sum('nominal');

        $jenisPembayaran = $kwitansiesActive
            ->groupBy(fn ($item) => Str::title($item->jenis_pembayaran))
            ->map(fn ($group) => [
                'count' => $group->count(),
                'total' => $group->sum('nominal'),
            ]);

        $kwitansiesHistory = Kwitansi::withTrashed()
            ->with(['pesertaPpdb', 'penerima', 'deletedBy'])
            ->whereHas('pesertaPpdb', fn ($q) => $q->inPeriode($periode))
            ->when($search, function ($query, $search) {
                $query->whereHas('pesertaPpdb', function ($q) use ($search) {
                    $q->where('nama_lengkap', 'like', "%{$search}%")
                        ->orWhere('no_pendaftaran', 'like', "%{$search}%");
                });
            })
            ->when($jenisPembayaranFilter, function ($query, $jenisPembayaranFilter) {
                $query->where('jenis_pembayaran', $jenisPembayaranFilter);
            })
            ->when($statusFilter === 'active', function ($query) {
                $query->whereNull('deleted_at');
            })
            ->when($statusFilter === 'deleted', function ($query) {
                $query->whereNotNull('deleted_at');
            })
            ->latest()
            ->paginate($request->input('per_page', 50))
            ->withQueryString();

        $years = TahunAjaranPeriode::options() ?: [$tahun];

        $allJenisPembayaran = Kwitansi::query()
            ->whereHas('pesertaPpdb', fn ($q) => $q->inPeriode($periode))
            ->pluck('jenis_pembayaran')
            ->map(fn ($item) => Str::title($item))
            ->unique()
            ->values()
            ->all();

        return inertia('Admin/Kwitansi/Rekap', compact(
            'kwitansiesHistory', 'danaKelola', 'jenisPembayaran', 'tahun',
            'years', 'allJenisPembayaran', 'search', 'jenisPembayaranFilter', 'statusFilter'
        ));
    }

    public function cetakRekapDanaKwitansi(DocumentFilterRequest $request)
    {
        $periode = TahunAjaranPeriode::resolveFilter($request->input('tahun'));
        $tahun = $periode?->nama ?? PpdbSetting::tahunAjaran();
        $tahunSlug = str_replace('/', '-', $tahun);

        $kwitansies = Kwitansi::withTrashed()
            ->whereHas('pesertaPpdb', fn ($q) => $q->inPeriode($periode))
            ->whereNull('deleted_at')
            ->latest()
            ->get();

        $danaKelola = $kwitansies->sum('nominal');

        $jenisPembayaran = $kwitansies->map(function ($item) {
            $item->jenis_pembayaran = Str::title($item->jenis_pembayaran);

            return $item;
        })->groupBy('jenis_pembayaran');

        return Excel::download(
            new RekapDanaKwitansiExport($danaKelola, $jenisPembayaran, $periode ?? $tahun),
            'rekap-dana-kwitansi-ppdb-'.$tahunSlug.'.xlsx'
        );
    }

    public function cetakRekapRiwayatKwitansi(DocumentFilterRequest $request)
    {
        $periode = TahunAjaranPeriode::resolveFilter($request->input('tahun'));
        $tahun = $periode?->nama ?? PpdbSetting::tahunAjaran();
        $tahunSlug = str_replace('/', '-', $tahun);

        $kwitansies = Kwitansi::withTrashed()
            ->with(['pesertaPpdb', 'penerima', 'deletedBy'])
            ->whereHas('pesertaPpdb', fn ($q) => $q->inPeriode($periode))
            ->latest()
            ->get();

        return Excel::download(
            new RekapRiwayatKwitansiExport($kwitansies, $periode ?? $tahun),
            'rekap-riwayat-kwitansi-ppdb-'.$tahunSlug.'.xlsx'
        );
    }
}
