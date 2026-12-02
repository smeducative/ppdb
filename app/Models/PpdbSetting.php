<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PpdbSetting extends Model
{
    use HasFactory;

    public const TAHUN_AJARAN_DEFAULT = '2027/2028';

    protected $guarded = [];

    protected $casts = [
        'body' => 'array',
    ];

    /**
     * Tahun ajaran aktif berbasis waktu atau dari setting; fallback '2027/2028'.
     */
    public static function tahunAjaran(): string
    {
        $activeByTime = self::safeResolveActivePeriode();
        $value = self::settingBody()['tahun_ajaran'] ?? '';

        if (! is_string($value) || trim($value) === '') {
            return $activeByTime?->nama ?? self::TAHUN_AJARAN_DEFAULT;
        }

        $trimmed = trim($value);

        if ($activeByTime !== null && $trimmed !== $activeByTime->nama) {
            $configuredPeriode = self::safeFindPeriodeByNama($trimmed);

            if ($configuredPeriode !== null && $configuredPeriode->tanggal_selesai->lt(now()->startOfDay())) {
                return $activeByTime->nama;
            }
        }

        return $trimmed;
    }

    private static function safeResolveActivePeriode(): ?TahunAjaranPeriode
    {
        try {
            return TahunAjaranPeriode::resolveForDate(now()) ?? TahunAjaranPeriode::active();
        } catch (\Throwable) {
            return null;
        }
    }

    private static function safeFindPeriodeByNama(string $nama): ?TahunAjaranPeriode
    {
        try {
            return TahunAjaranPeriode::query()->where('nama', $nama)->first();
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Tanggal mulai pendaftaran (d-m-Y); kosong jika belum diisi.
     */
    public static function periodePendaftaranMulai(): string
    {
        $mulai = self::settingBody()['periode_pendaftaran_mulai'] ?? '';

        if (! is_string($mulai)) {
            return '';
        }

        return trim($mulai);
    }

    /**
     * Label periode pendaftaran, mis. "1 Januari 2027 - 30 Juni 2027";
     * hanya batas akhir jika tanggal mulai kosong; null jika tidak ada tanggal.
     * Akhir periode = batas_akhir_ppdb. Tidak mengarang tanggal.
     */
    public static function periodePendaftaranLabel(): ?string
    {
        $body = self::settingBody();

        $mulai = self::parsePeriodeDate((string) ($body['periode_pendaftaran_mulai'] ?? ''));
        $selesai = self::parsePeriodeDate((string) ($body['batas_akhir_ppdb'] ?? ''));

        if ($mulai !== null && $selesai !== null) {
            return sprintf('%s - %s', self::formatPeriode($mulai), self::formatPeriode($selesai));
        }

        if ($selesai !== null) {
            return self::formatPeriode($selesai);
        }

        if ($mulai !== null) {
            return self::formatPeriode($mulai);
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    private static function settingBody(): array
    {
        $body = static::latest()->first()?->body;

        return is_array($body) ? $body : [];
    }

    private static function parsePeriodeDate(string $value): ?Carbon
    {
        $value = trim($value);

        if ($value === '') {
            return null;
        }

        try {
            return Carbon::parse($value);
        } catch (\Throwable) {
            return null;
        }
    }

    private static function formatPeriode(Carbon $date): string
    {
        return $date->locale('id')->translatedFormat('j F Y');
    }
}
