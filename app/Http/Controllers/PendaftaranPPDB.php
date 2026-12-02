<?php

namespace App\Http\Controllers;

use App\Http\Requests\DocumentFilterRequest;
use App\Http\Requests\StorePendaftarRequest;
use App\Http\Requests\UpdatePendaftarRequest;
use App\Http\Requests\UpdatePesertaStatusRequest;
use App\Models\Jurusan;
use App\Models\PesertaPPDB;
use App\Models\PpdbSetting;
use App\Models\TahunAjaranPeriode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Inertia\Response;

class PendaftaranPPDB extends Controller
{
    private const int STATUS_DITOLAK = 2;

    public function listPendaftar(DocumentFilterRequest $request): Response
    {
        [$periode, $tahun, $years] = $this->resolvePeriodeContext($request->input('tahun'));
        $search = $request->input('search');

        $pesertappdb = PesertaPPDB::inPeriode($periode)
            ->with(['jurusan']) // Eager load relationships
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

        return inertia('Admin/Ppdb/ListPendaftar', compact('pesertappdb', 'tahun', 'years'));
    }

    public function listPendaftarJurusan(DocumentFilterRequest $request, $jurusan): Response
    {
        [$periode, $tahun, $years] = $this->resolvePeriodeContext($request->input('tahun'));
        $search = $request->input('search');

        $pesertappdb = PesertaPPDB::inPeriode($periode)
            ->with(['jurusan'])
            ->whereJurusanId($jurusan)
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

        return inertia('Admin/Ppdb/ListPendaftar', compact('pesertappdb', 'tahun', 'years', 'jurusan'));
    }

    public function tambahPendaftar()
    {
        $jurusan = Jurusan::all();

        return inertia('Admin/Ppdb/Create', [
            'jurusan' => $jurusan,
            'tahunAjaran' => PpdbSetting::tahunAjaran(),
        ]);
    }

    public function submitPendaftar(StorePendaftarRequest $request)
    {
        $data = $request->validated();

        $data['jurusan_id'] = $request->input('pilihan_jurusan');
        unset($data['pilihan_jurusan']);
        $data['penerima_kip'] = $request->boolean('penerima_kip') ? 'y' : 'n';
        $data['rekomendasi_mwc'] = $request->boolean('rekomendasi_mwc') ? 1 : 0;
        $data['bertindik'] = $request->boolean('bertindik') ? 1 : 0;
        $data['bertato'] = $request->boolean('bertato') ? 1 : 0;
        $data['yatim_piatu'] = $request->boolean('yatim_piatu') ? 1 : 0;
        $data['diterima'] = $request->boolean('bertato') ? self::STATUS_DITOLAK : ($data['diterima'] ?? 0);
        $data['no_hp_ayah'] = $request->input('no_ayah');
        $data['no_hp_ibu'] = $request->input('no_ibu');

        // Gabungkan alamat jika alamat_lengkap tidak diisi
        if (empty($data['alamat_lengkap'])) {
            $alamatParts = array_filter([
                $data['dukuh'] ? "Dk. {$data['dukuh']}" : '',
                $data['rt'] || $data['rw'] ? "RT {$data['rt']} / RW {$data['rw']}" : '',
                $data['desa_kelurahan'],
                $data['kecamatan'],
                $data['kabupaten_kota'],
                $data['provinsi'],
                $data['kode_pos'] ? "Kode Pos {$data['kode_pos']}" : '',
            ]);

            $data['alamat_lengkap'] = implode(', ', $alamatParts);
        }

        $data['akademik'] = [
            'kelas' => explode('/', $request->input('peringkat'))[0] ?? '',
            'semester' => explode('/', $request->input('peringkat'))[1] ?? '',
            'peringkat' => explode('/', $request->input('peringkat'))[2] ?? '',
            'hafidz' => $request->input('hafidz') ?? '',
        ];

        $data['non_akademik'] = [
            'jenis_lomba' => $request->input('jenis_lomba') ?? '',
            'juara_ke' => $request->input('juara_ke') ?? '',
            'juara_tingkat' => $request->input('juara_tingkat') ?? '',
        ];

        unset($data['peringkat'], $data['hafidz'], $data['jenis_lomba'], $data['juara_ke'], $data['juara_tingkat'], $data['no_ayah'], $data['no_ibu']);

        PesertaPPDB::create($data);

        session()->flash('success', 'peserta ppdb di tambahkan');

        return back();
    }

    // show daftar ulang

    public function listDaftarUlang(DocumentFilterRequest $request, $jurusan = null): Response
    {
        [$periode, $tahun, $years] = $this->resolvePeriodeContext($request->input('tahun'));
        $search = $request->input('search');

        $pesertappdb = PesertaPPDB::with('jurusan')
            ->has('kwitansi')
            ->when($jurusan, fn ($q) => $q->whereJurusanId($jurusan))
            ->inPeriode($periode)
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

        return inertia('Admin/Ppdb/ListDaftarUlang', compact('pesertappdb', 'tahun', 'years', 'jurusan'));
    }

    public function listBelumDaftarUlang(DocumentFilterRequest $request, $jurusan = null): Response
    {
        [$periode, $tahun, $years] = $this->resolvePeriodeContext($request->input('tahun'));
        $search = $request->input('search');

        $pesertappdb = PesertaPPDB::with('jurusan')
            ->doesntHave('kwitansi')
            ->when($jurusan, fn ($q) => $q->whereJurusanId($jurusan))
            ->inPeriode($periode)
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

        return inertia('Admin/Ppdb/ListBelumDaftarUlang', compact('pesertappdb', 'tahun', 'years', 'jurusan'));
    }

    public function showPeserta($id)
    {
        $peserta = PesertaPPDB::with('jurusan')->findOrFail($id);

        return inertia('Admin/Ppdb/Show', compact('peserta'));
    }

    /*
    * Edit data peserta
    */
    public function edit($id)
    {
        $peserta = PesertaPPDB::findOrFail($id);
        $jurusan = Jurusan::all();

        return inertia('Admin/Ppdb/Edit', [
            'peserta' => $peserta,
            'jurusan' => $jurusan,
            'tahunAjaran' => PpdbSetting::tahunAjaran(),
        ]);
    }

    public function update(UpdatePendaftarRequest $request, $id): RedirectResponse
    {
        $data = $request->validated();

        $ppdb = PesertaPPDB::findOrFail($id);
        $jurusan = Jurusan::findOrFail($request->input('pilihan_jurusan'));

        // check apakah peserta memgubah jurusan
        if ($ppdb->jurusan_id != $jurusan->id) {
            $suffix = $ppdb->created_at?->format('m-y') ?? now()->format('m-y');
            $data['no_pendaftaran'] = $jurusan->abbreviation.'-'.Str::padLeft($ppdb->no_urut, 3, '0').'-'.$suffix;

            session()->flash('warning', 'Peserta memilih jurusan berbeda. Pastikan untuk mencetak kembali dokumen pendaftaran.');
        }

        $data['jurusan_id'] = $jurusan->id;
        unset($data['pilihan_jurusan']);

        $data['penerima_kip'] = $request->boolean('penerima_kip') ? 'y' : 'n';
        $data['rekomendasi_mwc'] = $request->boolean('rekomendasi_mwc') ? 1 : 0;
        $data['bertindik'] = $request->boolean('bertindik') ? 1 : 0;
        $data['bertato'] = $request->boolean('bertato') ? 1 : 0;
        $data['yatim_piatu'] = $request->boolean('yatim_piatu') ? 1 : 0;
        $data['no_hp_ayah'] = $request->input('no_ayah');
        $data['no_hp_ibu'] = $request->input('no_ibu');

        // Gabungkan alamat jika alamat_lengkap tidak diisi
        if (empty($data['alamat_lengkap'])) {
            $alamatParts = array_filter([
                $data['dukuh'] ? "Dk. {$data['dukuh']}" : '',
                $data['rt'] || $data['rw'] ? "RT {$data['rt']} / RW {$data['rw']}" : '',
                $data['desa_kelurahan'],
                $data['kecamatan'],
                $data['kabupaten_kota'],
                $data['provinsi'],
                $data['kode_pos'] ? "Kode Pos {$data['kode_pos']}" : '',
            ]);

            $data['alamat_lengkap'] = implode(', ', $alamatParts);
        }

        $data['akademik'] = [
            'kelas' => explode('/', $request->input('peringkat'))[0] ?? '',
            'semester' => explode('/', $request->input('peringkat'))[1] ?? '',
            'peringkat' => explode('/', $request->input('peringkat'))[2] ?? '',
            'hafidz' => $request->input('hafidz') ?? '',
        ];

        $data['non_akademik'] = [
            'jenis_lomba' => $request->input('jenis_lomba') ?? '',
            'juara_ke' => $request->input('juara_ke') ?? '',
            'juara_tingkat' => $request->input('juara_tingkat') ?? '',
        ];

        unset($data['peringkat'], $data['hafidz'], $data['jenis_lomba'], $data['juara_ke'], $data['juara_tingkat'], $data['no_ayah'], $data['no_ibu']);

        $ppdb->update($data);

        session()->flash('success', 'Data peserta telah di ubah');

        return redirect()->route('ppdb.show.peserta', $ppdb->id);
    }

    // formulir section
    public function mendaftar(StorePendaftarRequest $request)
    {
        $data = $request->validated();

        $data['jurusan_id'] = $request->input('pilihan_jurusan');
        unset($data['pilihan_jurusan']);
        $data['penerima_kip'] = $request->boolean('penerima_kip') ? 'y' : 'n';
        $data['rekomendasi_mwc'] = $request->boolean('rekomendasi_mwc') ? 1 : 0;
        $data['bertindik'] = $request->boolean('bertindik') ? 1 : 0;
        $data['bertato'] = $request->boolean('bertato') ? 1 : 0;
        $data['yatim_piatu'] = $request->boolean('yatim_piatu') ? 1 : 0;
        $data['diterima'] = $request->boolean('bertato') ? self::STATUS_DITOLAK : ($data['diterima'] ?? 0);
        $data['no_hp_ayah'] = $request->input('no_ayah');
        $data['no_hp_ibu'] = $request->input('no_ibu');

        // Gabungkan alamat jika alamat_lengkap tidak diisi
        if (empty($data['alamat_lengkap'])) {
            $alamatParts = array_filter([
                $data['dukuh'] ? "Dk. {$data['dukuh']}" : '',
                $data['rt'] || $data['rw'] ? "RT {$data['rt']} / RW {$data['rw']}" : '',
                $data['desa_kelurahan'],
                $data['kecamatan'],
                $data['kabupaten_kota'],
                $data['provinsi'],
                $data['kode_pos'] ? "Kode Pos {$data['kode_pos']}" : '',
            ]);

            $data['alamat_lengkap'] = implode(', ', $alamatParts);
        }

        $data['akademik'] = [
            'kelas' => explode('/', $request->input('peringkat'))[0] ?? '',
            'semester' => explode('/', $request->input('peringkat'))[1] ?? '',
            'peringkat' => explode('/', $request->input('peringkat'))[2] ?? '',
            'hafidz' => $request->input('hafidz') ?? '',
        ];

        $data['non_akademik'] = [
            'jenis_lomba' => $request->input('jenis_lomba') ?? '',
            'juara_ke' => $request->input('juara_ke') ?? '',
            'juara_tingkat' => $request->input('juara_tingkat') ?? '',
        ];

        unset($data['peringkat'], $data['hafidz'], $data['jenis_lomba'], $data['juara_ke'], $data['juara_tingkat'], $data['no_ayah'], $data['no_ibu']);

        $ppdb = PesertaPPDB::create($data);

        $message = $request->boolean('bertato')
            ? 'Pendaftaran tercatat dengan nomor '.$ppdb->no_pendaftaran.'. Mohon maaf, berdasarkan ketentuan sekolah peserta bertato tidak dapat diterima.'
            : 'Terima kasih, anda berhasil mendaftar dengan nomor pendaftaran '.$ppdb->no_pendaftaran;

        session()->flash($request->boolean('bertato') ? 'warning' : 'success', $message);

        return redirect()->route('ppdb.register');
    }

    public function terimaPeserta(UpdatePesertaStatusRequest $request, $uuid)
    {
        $request->validated();

        $peserta = PesertaPPDB::with(['jurusan', 'kwitansi'])->findOrFail($uuid);

        $peserta->diterima = $request->input('status') == 'y' ? 1 : 2;
        $peserta->save();

        $msg = $request->input('status') == 'y' ? 'Peserta Diterima' : 'Peserta Ditolak';

        session()->flash('success', $msg);

        return back();
    }

    public function hapusPeserta($uuid)
    {
        $peserta = PesertaPPDB::findOrFail($uuid);

        $peserta->delete();

        session()->flash('success', 'Peserta telah dihapus');

        return redirect()->route('ppdb.list.pendaftar');
    }

    /**
     * Resolve periode aktif/terpilih dan daftar pilihan tahun ajaran untuk filter daftar peserta.
     *
     * @return array{0: ?TahunAjaranPeriode, 1: string, 2: list<string>}
     */
    private function resolvePeriodeContext(mixed $tahunInput): array
    {
        $periode = TahunAjaranPeriode::resolveFilter($tahunInput);
        $tahun = $periode?->nama ?? PpdbSetting::tahunAjaran();
        $years = TahunAjaranPeriode::options();

        if ($years === []) {
            $years = [$tahun];
        }

        return [$periode, $tahun, $years];
    }
}
