<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdatePpdbSettingRequest;
use App\Models\PpdbSetting;
use Illuminate\Http\RedirectResponse;
use Inertia\Response;

class PpdbSettingController extends Controller
{
    public function index(): Response
    {
        $setting = PpdbSetting::latest()->first();

        return inertia('Admin/Settings/Ppdb', compact('setting'));
    }

    public function setBatasAkhir(UpdatePpdbSettingRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $batas = PpdbSetting::latest()->first();

        // Create if not exists (handling edge case if table is empty, though view assumed it exists)
        if (! $batas) {
            $batas = PpdbSetting::create(['body' => []]);
        }

        $existingBody = is_array($batas->body) ? $batas->body : [];

        // Merge, don't drop: keep any other keys already stored in body.
        $batas->update([
            'body' => array_merge($existingBody, [
                'batas_akhir_ppdb' => $validated['batas_akhir_ppdb'],
                'no_surat' => $validated['no_surat'],
                'hasil_seleksi' => $validated['hasil_seleksi'],
                'tahun_ajaran' => $validated['tahun_ajaran'],
                'periode_pendaftaran_mulai' => $validated['periode_pendaftaran_mulai'] ?? null,
            ]),
        ]);

        session()->flash('success', 'Pengaturan PPDB telah di ubah');

        return back();
    }
}
