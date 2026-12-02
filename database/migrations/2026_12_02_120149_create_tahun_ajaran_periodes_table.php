<?php

use App\Models\PesertaPPDB;
use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('tahun_ajaran_periodes', function (Blueprint $table): void {
            $table->id();
            $table->string('nama')->unique();
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->boolean('is_active')->default(false);
            $table->timestamps();

            $table->index(['tanggal_mulai', 'tanggal_selesai']);
        });

        $this->seedInitialPeriods();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tahun_ajaran_periodes');
    }

    private function seedInitialPeriods(): void
    {
        $now = now();
        $earliestCreatedAt = DB::table('peserta_ppdb')->min('created_at');
        $startYear = $earliestCreatedAt
            ? min((int) Carbon::parse($earliestCreatedAt)->year, 2026)
            : 2026;

        $rows = [];

        for ($year = $startYear; $year <= 2025; $year++) {
            $rows[] = [
                'nama' => $year.'/'.($year + 1),
                'tanggal_mulai' => sprintf('%d-01-01', $year),
                'tanggal_selesai' => sprintf('%d-12-31', $year),
                'is_active' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        $rows[] = [
            'nama' => '2026/2027',
            'tanggal_mulai' => '2026-01-01',
            'tanggal_selesai' => '2026-11-30',
            'is_active' => false,
            'created_at' => $now,
            'updated_at' => $now,
        ];

        $rows[] = [
            'nama' => '2027/2028',
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => '2027-11-30',
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ];

        DB::table('tahun_ajaran_periodes')->insert($rows);

        PesertaPPDB::withTrashed()
            ->whereBetween('created_at', ['2026-12-01 00:00:00', '2027-11-30 23:59:59'])
            ->update(['semester' => '2027/2028']);

        Cache::forget('oldest_year');
    }
};
