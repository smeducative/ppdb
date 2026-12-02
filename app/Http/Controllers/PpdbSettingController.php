<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePeriodeRequest;
use App\Http\Requests\UpdatePeriodeRequest;
use App\Http\Requests\UpdatePpdbSettingRequest;
use App\Models\PesertaPPDB;
use App\Models\PpdbSetting;
use App\Models\TahunAjaranPeriode;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Response;

class PpdbSettingController extends Controller
{
    public function index(): Response
    {
        $setting = PpdbSetting::latest()->first();
        $periodes = TahunAjaranPeriode::listForUi();
        $activePeriode = TahunAjaranPeriode::active()?->nama ?? PpdbSetting::tahunAjaran();

        return inertia('Admin/Settings/Ppdb', compact('setting', 'periodes', 'activePeriode'));
    }

    public function setBatasAkhir(UpdatePpdbSettingRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $batas = PpdbSetting::latest()->first();

        if (! $batas) {
            $batas = PpdbSetting::create(['body' => []]);
        }

        $existingBody = is_array($batas->body) ? $batas->body : [];

        $batas->update([
            'body' => array_merge($existingBody, [
                'batas_akhir_ppdb' => $validated['batas_akhir_ppdb'],
                'no_surat' => $validated['no_surat'],
                'hasil_seleksi' => $validated['hasil_seleksi'],
                'tahun_ajaran' => $validated['tahun_ajaran'],
                'periode_pendaftaran_mulai' => $validated['periode_pendaftaran_mulai'] ?? null,
            ]),
        ]);

        $matchingPeriode = TahunAjaranPeriode::query()->where('nama', $validated['tahun_ajaran'])->first();

        if ($matchingPeriode !== null) {
            $this->markActivePeriode($matchingPeriode);
        }

        session()->flash('success', 'Pengaturan PPDB telah di ubah');

        return back();
    }

    public function storePeriode(StorePeriodeRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $start = Carbon::parse((string) $validated['tanggal_mulai'])->toDateString();
        $end = Carbon::parse((string) $validated['tanggal_selesai'])->toDateString();
        $isActive = (bool) ($validated['is_active'] ?? false);

        DB::transaction(function () use ($validated, $start, $end, $isActive): void {
            if ($isActive) {
                TahunAjaranPeriode::query()->update(['is_active' => false]);
            }

            $periode = TahunAjaranPeriode::create([
                'nama' => trim((string) $validated['nama']),
                'tanggal_mulai' => $start,
                'tanggal_selesai' => $end,
                'is_active' => $isActive,
            ]);

            if ($isActive) {
                $this->syncPpdbSettingWithPeriode($periode);
            }
        });

        session()->flash('success', 'Periode tahun ajaran berhasil ditambahkan');

        return back();
    }

    public function updatePeriode(UpdatePeriodeRequest $request, TahunAjaranPeriode $periode): RedirectResponse
    {
        $validated = $request->validated();
        $oldNama = $periode->nama;
        $newNama = trim((string) $validated['nama']);
        $start = Carbon::parse((string) $validated['tanggal_mulai'])->toDateString();
        $end = Carbon::parse((string) $validated['tanggal_selesai'])->toDateString();
        $isActive = array_key_exists('is_active', $validated)
            ? (bool) $validated['is_active']
            : $periode->is_active;

        DB::transaction(function () use ($periode, $oldNama, $newNama, $start, $end, $isActive): void {
            if ($isActive) {
                TahunAjaranPeriode::query()->whereKeyNot($periode->id)->update(['is_active' => false]);
            }

            $periode->update([
                'nama' => $newNama,
                'tanggal_mulai' => $start,
                'tanggal_selesai' => $end,
                'is_active' => $isActive,
            ]);

            PesertaPPDB::withTrashed()
                ->inPeriode($periode)
                ->update(['semester' => $periode->nama]);

            if ($isActive || PpdbSetting::tahunAjaran() === $oldNama) {
                $this->syncPpdbSettingWithPeriode($periode);
            }
        });

        session()->flash('success', 'Periode tahun ajaran berhasil diperbarui');

        return back();
    }

    public function destroyPeriode(TahunAjaranPeriode $periode): RedirectResponse
    {
        $hasPeserta = PesertaPPDB::withTrashed()->inPeriode($periode)->exists();

        if ($hasPeserta) {
            return back()->with('error', "Periode {$periode->nama} tidak dapat dihapus karena masih memiliki data peserta.");
        }

        if ($periode->is_active) {
            return back()->with('error', "Periode aktif {$periode->nama} tidak dapat dihapus.");
        }

        $periode->delete();

        session()->flash('success', 'Periode tahun ajaran berhasil dihapus');

        return back();
    }

    private function markActivePeriode(TahunAjaranPeriode $periode): void
    {
        TahunAjaranPeriode::query()->whereKeyNot($periode->id)->update(['is_active' => false]);
        $periode->update(['is_active' => true]);
    }

    private function syncPpdbSettingWithPeriode(TahunAjaranPeriode $periode): void
    {
        $setting = PpdbSetting::latest()->first();

        if (! $setting) {
            return;
        }

        $body = is_array($setting->body) ? $setting->body : [];
        $setting->update([
            'body' => array_merge($body, [
                'tahun_ajaran' => $periode->nama,
            ]),
        ]);
    }
}
