<?php

use App\Models\PpdbSetting;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        PpdbSetting::query()->each(function (PpdbSetting $setting): void {
            $body = is_array($setting->body) ? $setting->body : [];

            $setting->update([
                'body' => array_merge($body, [
                    'tahun_ajaran' => $body['tahun_ajaran'] ?? '2027/2028',
                    'periode_pendaftaran_mulai' => $body['periode_pendaftaran_mulai'] ?? '',
                ]),
            ]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        PpdbSetting::query()->each(function (PpdbSetting $setting): void {
            $body = is_array($setting->body) ? $setting->body : [];

            unset($body['tahun_ajaran'], $body['periode_pendaftaran_mulai']);

            $setting->update(['body' => $body]);
        });
    }
};
