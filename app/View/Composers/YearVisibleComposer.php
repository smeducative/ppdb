<?php

namespace App\View\Composers;

use App\Models\PesertaPPDB;
use App\Models\TahunAjaranPeriode;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class YearVisibleComposer
{
    public function __construct(protected PesertaPPDB $users) {}

    public function compose(View $view): void
    {
        $oldestYear = Cache::remember('oldest_year', 60 * 24 * 28, function (): int {
            $oldestPeriode = TahunAjaranPeriode::query()->orderBy('tanggal_mulai')->first();

            if ($oldestPeriode !== null) {
                return TahunAjaranPeriode::parseStartYear($oldestPeriode->nama);
            }

            $oldest = $this->users->oldest('created_at')->first();

            return $oldest ? (int) $oldest->created_at->year : (int) date('Y');
        });

        $view->with('years_visible', $oldestYear);
    }
}
