<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\DocumentFilterRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Models\Jurusan;
use App\Models\PesertaPPDB;
use App\Models\PpdbSetting;
use App\Models\TahunAjaranPeriode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Inertia\Response;

class AdminController extends Controller
{
    /**
     * @var array<int, string>
     */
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

    public function dashboard(DocumentFilterRequest $request): Response
    {
        $periode = TahunAjaranPeriode::resolveFilter($request->validated('tahun'));
        $tahun = $periode?->nama ?? PpdbSetting::tahunAjaran();
        $previousPeriode = $periode?->previousPeriode();
        $lastYear = $previousPeriode?->nama ?? '';
        $years = TahunAjaranPeriode::options();

        if ($years === []) {
            $years = [$tahun];
        }

        $periodes = TahunAjaranPeriode::listForUi();
        $monthsSequence = $periode ? $periode->monthsSequence() : [];
        $monthsOrder = array_column($monthsSequence, 'label');

        $peserta = PesertaPPDB::select(DB::raw('jurusan_id, count(*) as c'))
            ->inPeriode($periode)
            ->groupBy('jurusan_id')
            ->get();

        $acc = PesertaPPDB::inPeriode($periode);

        // if (!$acc->count()) {
        //     return abort(404);
        // }

        $penerimaan = [
            'diterima' => (clone $acc)->where('diterima', 1)->count(),
            'ditolak' => (clone $acc)->where('diterima', 2)->count(),
        ];

        $pesertadu = PesertaPPDB::has('kwitansi')
            ->select(DB::raw('jurusan_id, count(*) as c'))
            ->inPeriode($periode)
            ->groupBy('jurusan_id')
            ->get();

        // based on id
        // tjk = 1,  atph = 3,
        // bdp = 4, tsm = 6, tkr = 7

        $count = [
            'tkj' => collect($peserta)->where('jurusan_id', 1)->first()->c ?? 0,
            'to' => collect($peserta)->where('jurusan_id', 2)->first()->c ?? 0,
            'atph' => collect($peserta)->where('jurusan_id', 3)->first()->c ?? 0,
            'bdp' => collect($peserta)->where('jurusan_id', 4)->first()->c ?? 0,
            'tsm' => collect($peserta)->where('jurusan_id', 6)->first()->c ?? 0,
            'tkr' => collect($peserta)->where('jurusan_id', 7)->first()->c ?? 0,
            'acp' => collect($peserta)->where('jurusan_id', 8)->first()->c ?? 0,
            'all' => collect($peserta)->sum('c') ?? 0,
        ];

        $du = [
            'tkj' => collect($pesertadu)->where('jurusan_id', 1)->first()->c ?? 0,
            'to' => collect($pesertadu)->where('jurusan_id', 2)->first()->c ?? 0,
            'atph' => collect($pesertadu)->where('jurusan_id', 3)->first()->c ?? 0,
            'bdp' => collect($pesertadu)->where('jurusan_id', 4)->first()->c ?? 0,
            'tsm' => collect($pesertadu)->where('jurusan_id', 6)->first()->c ?? 0,
            'tkr' => collect($pesertadu)->where('jurusan_id', 7)->first()->c ?? 0,
            'acp' => collect($pesertadu)->where('jurusan_id', 8)->first()->c ?? 0,
            'all' => collect($pesertadu)->sum('c') ?? 0,
        ];

        $compare = Jurusan::with('pesertaPpdb:id,jurusan_id')->withCount([
            'pesertaPpdb as l' => function ($query) use ($periode): void {
                $query->inPeriode($periode)->where('jenis_kelamin', 'l');
            },
            'pesertaPpdb as p' => function ($query) use ($periode): void {
                $query->inPeriode($periode)->where('jenis_kelamin', 'p');
            },
        ])->orderBy('id')->get();

        $compareDu = Jurusan::withCount([
            'pesertaPpdb as l' => function ($query) use ($periode): void {
                $query->has('kwitansi')->inPeriode($periode)->where('jenis_kelamin', 'l')->where('diterima', 1);
            },
            'pesertaPpdb as p' => function ($query) use ($periode): void {
                $query->has('kwitansi')->inPeriode($periode)->where('jenis_kelamin', 'p')->where('diterima', 1);
            },
        ])->orderBy('id')->get();

        $compareSx = [
            'p' => collect($compare)->pluck('p'),
            'l' => collect($compare)->pluck('l'),
        ];

        $compareDx = [
            'p' => collect($compareDu)->pluck('p'),
            'l' => collect($compareDu)->pluck('l'),
        ];

        $yearDiff = collect([
            $tahun => $this->aggregateMonthlyByPeriode($periode, false),
        ]);

        if ($lastYear !== '' && $previousPeriode !== null) {
            $yearDiff->put($lastYear, $this->aggregateMonthlyByPeriode($previousPeriode, false));
        }

        $yearDiffDaftarUlang = collect([
            $tahun => $this->aggregateMonthlyByPeriode($periode, true),
        ]);

        if ($lastYear !== '' && $previousPeriode !== null) {
            $yearDiffDaftarUlang->put($lastYear, $this->aggregateMonthlyByPeriode($previousPeriode, true));
        }

        $pesertaPeriode = PesertaPPDB::without('jurusan')
            ->select(['id', 'created_at', 'jenis_kelamin', 'tanggal_lahir', 'kecamatan', 'kabupaten_kota'])
            ->inPeriode($periode)
            ->get();

        $dailyTrends = $pesertaPeriode
            ->filter(fn (PesertaPPDB $item): bool => $item->created_at !== null)
            ->groupBy(fn (PesertaPPDB $item): string => $item->created_at->format('Y-m-d'))
            ->sortKeys()
            ->map(fn (Collection $items, string $tanggal): array => [
                'tanggal' => $tanggal,
                'jumlah' => $items->count(),
            ])
            ->values();

        // Acceptance rates by major
        $acceptanceByMajor = Jurusan::withCount([
            'pesertaPpdb as total' => function ($query) use ($periode): void {
                $query->inPeriode($periode);
            },
            'pesertaPpdb as diterima' => function ($query) use ($periode): void {
                $query->inPeriode($periode)->where('diterima', 1);
            },
            'pesertaPpdb as ditolak' => function ($query) use ($periode): void {
                $query->inPeriode($periode)->where('diterima', 2);
            },
        ])->orderBy('id')->get();

        $genderByMonth = $pesertaPeriode
            ->filter(fn (PesertaPPDB $item): bool => $item->created_at !== null)
            ->groupBy(fn (PesertaPPDB $item): string => $item->created_at->format('Y-m'));

        $genderOverTime = $monthsSequence !== []
            ? collect($monthsSequence)->map(function (array $month) use ($genderByMonth): array {
                $group = $genderByMonth->get($month['key'], collect());

                return [
                    'bulan' => $month['label'],
                    'laki' => $group->where('jenis_kelamin', 'l')->count(),
                    'perempuan' => $group->where('jenis_kelamin', 'p')->count(),
                ];
            })->values()
            : $genderByMonth->sortKeys()->map(function (Collection $group, string $ym): array {
                $monthNumber = (int) substr($ym, 5, 2);

                return [
                    'bulan' => self::MONTHS_ID[$monthNumber] ?? $ym,
                    'laki' => $group->where('jenis_kelamin', 'l')->count(),
                    'perempuan' => $group->where('jenis_kelamin', 'p')->count(),
                ];
            })->values();

        // perbandingan per jumlah sekolah pendaftar
        $pendaftarPerSekolah = PesertaPPDB::select(DB::raw('asal_sekolah, count(asal_sekolah) as as_count'))
            ->inPeriode($periode)
            ->groupBy('asal_sekolah')
            ->orderByDesc('as_count')
            ->limit(10) // Limit to top 10 schools for the chart
            ->get();

        $pendaftarPerSekolahCount = PesertaPPDB::select(DB::raw('asal_sekolah, count(asal_sekolah) as as_count'))
            ->inPeriode($periode)
            ->groupBy('asal_sekolah')
            ->orderByDesc('as_count')
            ->get();

        $daftarUlangPerSekolah = PesertaPPDB::select(DB::raw('asal_sekolah, count(asal_sekolah) as as_count'))
            ->has('kwitansi')
            ->inPeriode($periode)
            ->groupBy('asal_sekolah')
            ->orderByDesc('as_count')
            ->limit(10) // Limit to top 10 schools for the chart
            ->get();

        $daftarUlangPerSekolahCount = PesertaPPDB::select(DB::raw('asal_sekolah, count(asal_sekolah) as as_count'))
            ->has('kwitansi')
            ->inPeriode($periode)
            ->groupBy('asal_sekolah')
            ->orderByDesc('as_count')
            ->get();

        $pendaftarPerDaerah = $pesertaPeriode
            ->map(fn (PesertaPPDB $item): array => [
                'kecamatan' => $this->normalizeLocation($item->kecamatan),
                'kabupaten_kota' => $this->normalizeLocation($item->kabupaten_kota),
            ])
            ->groupBy(fn (array $item): string => $item['kecamatan'].'|'.$item['kabupaten_kota'])
            ->map(fn (Collection $items): array => [
                'kecamatan' => $items->first()['kecamatan'],
                'kabupaten_kota' => $items->first()['kabupaten_kota'],
                'as_count' => $items->count(),
            ])
            ->sortByDesc('as_count')
            ->take(10)
            ->values();

        $umurStatsRaw = $pesertaPeriode
            ->filter(fn (PesertaPPDB $item): bool => $item->tanggal_lahir !== null && $item->created_at !== null)
            ->map(fn (PesertaPPDB $item): int => (int) $item->tanggal_lahir->diffInYears($item->created_at))
            ->filter(fn (int $umur): bool => $umur >= 10 && $umur <= 30)
            ->values();

        $umurStats = [
            'rata_rata' => $umurStatsRaw->isNotEmpty() ? round($umurStatsRaw->avg(), 1) : 0,
            'minimum' => $umurStatsRaw->isNotEmpty() ? $umurStatsRaw->min() : 0,
            'maksimum' => $umurStatsRaw->isNotEmpty() ? $umurStatsRaw->max() : 0,
        ];

        $totalPendaftar = $pesertaPeriode->count();

        $umurDistribusi = $umurStatsRaw
            ->countBy()
            ->sortKeys()
            ->map(fn (int $jumlah, int|string $umur): array => [
                'umur' => (int) $umur,
                'jumlah' => $jumlah,
            ])
            ->values();

        // Get oldest year for the year filter dropdown
        $oldestYear = Cache::remember('oldest_year', 60 * 24 * 28, function () {
            $oldest = PesertaPPDB::oldest('created_at')->first();

            return $oldest ? $oldest->created_at->year : date('Y');
        });

        return inertia('Admin/Dashboard', compact(
            'count',
            'du',
            'compareSx',
            'compareDx',
            'pendaftarPerSekolah',
            'penerimaan',
            'yearDiff',
            'yearDiffDaftarUlang',
            'tahun',
            'lastYear',
            'years',
            'periodes',
            'monthsOrder',
            'dailyTrends',
            'acceptanceByMajor',
            'genderOverTime',
            'pendaftarPerSekolahCount',
            'daftarUlangPerSekolah',
            'daftarUlangPerSekolahCount',
            'pendaftarPerDaerah',
            'umurStats',
            'umurDistribusi',
            'totalPendaftar',
            'oldestYear'
        ));
    }

    public function pengaturanAkun(): Response
    {
        $user = request()->user();

        return inertia('Admin/Profile', compact('user'));
    }

    public function setAkun(UpdateProfileRequest $request): RedirectResponse
    {
        $request->validated();

        request()->user()->update([
            'name' => $request->input('name'),
            'password' => bcrypt($request->input('password')),
        ]);

        session()->flash('success', 'Data user dan password berhasil di ganti');

        return back();
    }

    /**
     * Agregasi jumlah pendaftar atau daftar ulang per bulan dalam suatu periode.
     *
     * @return Collection<int, array<string, int|string>>
     */
    private function aggregateMonthlyByPeriode(?TahunAjaranPeriode $periode, bool $onlyDaftarUlang): Collection
    {
        $countKey = $onlyDaftarUlang ? 'jumlah_daftar_ulang' : 'jumlah_pendaftar';

        return PesertaPPDB::without('jurusan')
            ->select(['id', 'created_at'])
            ->when($onlyDaftarUlang, fn ($query) => $query->has('kwitansi'))
            ->inPeriode($periode)
            ->get()
            ->filter(fn (PesertaPPDB $item): bool => $item->created_at !== null)
            ->groupBy(fn (PesertaPPDB $item): string => $item->created_at->format('Y-m'))
            ->sortKeys()
            ->map(function (Collection $items, string $ym) use ($countKey): array {
                $monthNumber = (int) substr($ym, 5, 2);

                return [
                    'bulan' => self::MONTHS_ID[$monthNumber] ?? $ym,
                    $countKey => $items->count(),
                ];
            })
            ->values();
    }

    private function normalizeLocation(?string $value): string
    {
        $value = trim($value ?? '');
        $value = preg_replace('/^(kec\.?|kecamatan)\s+/i', '', $value);
        $value = preg_replace('/^(kab\.?|kabupaten|kota)\s+/i', '', $value);

        if ($value === '') {
            return '(Tidak diisi)';
        }

        return ucfirst(strtolower($value));
    }
}
