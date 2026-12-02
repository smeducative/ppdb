<?php

namespace App\Models;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class TahunAjaranPeriode extends Model
{
    use HasFactory;

    private const array MONTHS_ID = [
        1 => 'Jan',
        2 => 'Feb',
        3 => 'Mar',
        4 => 'Apr',
        5 => 'Mei',
        6 => 'Jun',
        7 => 'Jul',
        8 => 'Agu',
        9 => 'Sep',
        10 => 'Okt',
        11 => 'Nov',
        12 => 'Des',
    ];

    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Cari periode yang mencakup tanggal tertentu.
     */
    public static function resolveForDate(?CarbonInterface $date = null): ?self
    {
        $target = ($date ?? now())->toDateString();

        return self::query()
            ->whereDate('tanggal_mulai', '<=', $target)
            ->whereDate('tanggal_selesai', '>=', $target)
            ->orderByDesc('tanggal_mulai')
            ->first();
    }

    /**
     * Periode aktif berdasarkan waktu saat ini, fallback ke flag is_active atau periode terbaru.
     */
    public static function active(): ?self
    {
        return self::resolveForDate(now())
            ?? self::query()->where('is_active', true)->orderByDesc('tanggal_mulai')->first()
            ?? self::query()->orderByDesc('tanggal_mulai')->first();
    }

    /**
     * Cek apakah rentang tanggal bertabrakan dengan periode lain.
     */
    public static function hasOverlap(CarbonInterface $start, CarbonInterface $end, ?int $ignoreId = null): bool
    {
        $startDate = $start->toDateString();
        $endDate = $end->toDateString();

        return self::query()
            ->when($ignoreId !== null, fn ($query) => $query->whereKeyNot($ignoreId))
            ->whereDate('tanggal_mulai', '<=', $endDate)
            ->whereDate('tanggal_selesai', '>=', $startDate)
            ->exists();
    }

    /**
     * Normalisasi input filter (mendukung format '2027/2028' maupun kompatibilitas integer tahun '2026').
     */
    public static function normalizeFilterInput(mixed $input): ?string
    {
        if ($input === null) {
            return null;
        }

        if (is_int($input)) {
            return $input.'/'.($input + 1);
        }

        if (! is_string($input)) {
            return null;
        }

        $trimmed = trim($input);

        if ($trimmed === '') {
            return null;
        }

        if (preg_match('/^\d{4}$/', $trimmed) === 1) {
            $year = (int) $trimmed;

            return $year.'/'.($year + 1);
        }

        return $trimmed;
    }

    /**
     * Resolve periode dari input request; fallback ke periode aktif.
     */
    public static function resolveFilter(mixed $input = null): ?self
    {
        $normalized = self::normalizeFilterInput($input);

        if ($normalized !== null) {
            $matched = self::query()->where('nama', $normalized)->first();

            if ($matched !== null) {
                return $matched;
            }
        }

        return self::active();
    }

    /**
     * Daftar nama periode terurut dari terbaru.
     *
     * @return list<string>
     */
    public static function options(): array
    {
        return self::query()
            ->orderByDesc('tanggal_mulai')
            ->pluck('nama')
            ->all();
    }

    /**
     * Daftar ringkas periode untuk UI frontend.
     *
     * @return Collection<int, array{id: int, nama: string, tanggal_mulai: string, tanggal_selesai: string, is_active: bool}>
     */
    public static function listForUi(): Collection
    {
        return self::query()
            ->orderByDesc('tanggal_mulai')
            ->get()
            ->map(fn (self $periode): array => [
                'id' => $periode->id,
                'nama' => $periode->nama,
                'tanggal_mulai' => $periode->tanggal_mulai->format('Y-m-d'),
                'tanggal_selesai' => $periode->tanggal_selesai->format('Y-m-d'),
                'is_active' => $periode->is_active,
            ]);
    }

    /**
     * Ambil tahun awal numerik dari nama periode (mis. '2027/2028' -> 2027).
     */
    public static function parseStartYear(string $nama): int
    {
        if (preg_match('/^(\d{4})/', trim($nama), $matches) === 1) {
            return (int) $matches[1];
        }

        return now()->year;
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    public function dateRange(): array
    {
        return [
            $this->tanggal_mulai->copy()->startOfDay(),
            $this->tanggal_selesai->copy()->endOfDay(),
        ];
    }

    /**
     * Periode tepat sebelum periode ini berdasarkan tanggal_mulai.
     */
    public function previousPeriode(): ?self
    {
        return self::query()
            ->whereDate('tanggal_mulai', '<', $this->tanggal_mulai->toDateString())
            ->orderByDesc('tanggal_mulai')
            ->first();
    }

    /**
     * Urutan bulan kronologis dalam rentang periode (mis. Des, Jan, ..., Nov).
     *
     * @return list<array{key: string, year: int, month: int, label: string}>
     */
    public function monthsSequence(): array
    {
        $cursor = $this->tanggal_mulai->copy()->startOfMonth();
        $end = $this->tanggal_selesai->copy()->startOfMonth();
        $sequence = [];

        while ($cursor->lte($end)) {
            $sequence[] = [
                'key' => $cursor->format('Y-m'),
                'year' => (int) $cursor->year,
                'month' => (int) $cursor->month,
                'label' => self::MONTHS_ID[(int) $cursor->month],
            ];
            $cursor->addMonth();
        }

        return $sequence;
    }
}
