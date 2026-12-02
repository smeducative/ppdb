<?php

namespace App\Console\Commands;

use App\Models\PesertaPPDB;
use App\Models\TahunAjaranPeriode;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ResequencePeriodeCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'ppdb:resequence-periode
        {nama : Nama periode tahun ajaran, mis. 2027/2028}
        {--dry-run : Simulasikan perubahan tanpa menyimpan ke database}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Mengurutkan ulang no_urut dan no_pendaftaran peserta pada periode tahun ajaran tertentu mulai dari 001 per jurusan';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $nama = (string) $this->argument('nama');
        $dryRun = (bool) $this->option('dry-run');

        $periode = TahunAjaranPeriode::query()->where('nama', $nama)->first();

        if (! $periode) {
            $this->error("Periode {$nama} tidak ditemukan.");

            return self::FAILURE;
        }

        $pesertas = PesertaPPDB::withTrashed()
            ->with('jurusan')
            ->inPeriode($periode)
            ->orderBy('jurusan_id')
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        if ($pesertas->isEmpty()) {
            $this->info("Tidak ada peserta pada periode {$nama}.");

            return self::SUCCESS;
        }

        $counters = [];
        $changes = [];

        foreach ($pesertas as $peserta) {
            $jurusanId = $peserta->jurusan_id;
            $counters[$jurusanId] = ($counters[$jurusanId] ?? 0) + 1;
            $newNoUrut = $counters[$jurusanId];
            $abbr = $peserta->jurusan?->abbreviation ?? 'UMUM';
            $dateSuffix = $peserta->created_at?->format('m-y') ?? now()->format('m-y');
            $newNoPendaftaran = $abbr.'-'.Str::padLeft((string) $newNoUrut, 3, '0').'-'.$dateSuffix;

            if ($peserta->no_urut !== $newNoUrut || $peserta->no_pendaftaran !== $newNoPendaftaran || $peserta->semester !== $periode->nama) {
                $changes[] = [
                    'peserta' => $peserta,
                    'old_no' => $peserta->no_pendaftaran,
                    'new_no' => $newNoPendaftaran,
                    'new_urut' => $newNoUrut,
                ];
            }
        }

        $this->table(
            ['ID', 'Nama', 'Lama', 'Baru'],
            array_map(fn (array $item): array => [
                $item['peserta']->id,
                $item['peserta']->nama_lengkap,
                $item['old_no'],
                $item['new_no'],
            ], $changes)
        );

        if ($dryRun) {
            $this->info(sprintf('[DRY RUN] %d data akan diperbarui untuk periode %s.', count($changes), $nama));

            return self::SUCCESS;
        }

        DB::transaction(function () use ($changes, $periode): void {
            foreach ($changes as $item) {
                $item['peserta']->update([
                    'no_urut' => $item['new_urut'],
                    'no_pendaftaran' => $item['new_no'],
                    'semester' => $periode->nama,
                ]);
            }
        });

        $this->info(sprintf('Berhasil memperbarui %d data pada periode %s.', count($changes), $nama));

        return self::SUCCESS;
    }
}
