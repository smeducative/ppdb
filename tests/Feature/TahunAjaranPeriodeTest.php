<?php

namespace Tests\Feature;

use App\Models\Jurusan;
use App\Models\PesertaPPDB;
use App\Models\PpdbSetting;
use App\Models\TahunAjaranPeriode;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TahunAjaranPeriodeTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_migration_seeds_two_non_overlapping_initial_periods(): void
    {
        $this->assertSame(2, TahunAjaranPeriode::count());

        $old = TahunAjaranPeriode::query()->where('nama', '2026/2027')->firstOrFail();
        $new = TahunAjaranPeriode::query()->where('nama', '2027/2028')->firstOrFail();

        $this->assertSame('2026-01-01', $old->tanggal_mulai->toDateString());
        $this->assertSame('2026-11-30', $old->tanggal_selesai->toDateString());
        $this->assertFalse($old->is_active);

        $this->assertSame('2026-12-01', $new->tanggal_mulai->toDateString());
        $this->assertSame('2027-11-30', $new->tanggal_selesai->toDateString());
        $this->assertTrue($new->is_active);

        $this->assertFalse(TahunAjaranPeriode::hasOverlap(
            Carbon::parse('2027-12-01'),
            Carbon::parse('2028-11-30')
        ));
    }

    public function test_resolve_for_date_returns_period_containing_the_date(): void
    {
        $this->assertSame('2027/2028', TahunAjaranPeriode::resolveForDate(Carbon::parse('2026-12-01'))->nama);
        $this->assertSame('2027/2028', TahunAjaranPeriode::resolveForDate(Carbon::parse('2026-12-15'))->nama);
        $this->assertSame('2026/2027', TahunAjaranPeriode::resolveForDate(Carbon::parse('2026-11-30'))->nama);
        $this->assertNull(TahunAjaranPeriode::resolveForDate(Carbon::parse('2028-01-01')));
    }

    public function test_active_falls_back_to_flag_then_latest_period(): void
    {
        Carbon::setTestNow('2026-12-15');

        $this->assertSame('2027/2028', TahunAjaranPeriode::active()->nama);

        Carbon::setTestNow('2028-01-01');

        $this->assertSame('2027/2028', TahunAjaranPeriode::active()->nama);

        TahunAjaranPeriode::query()->update(['is_active' => false]);

        $this->assertSame('2027/2028', TahunAjaranPeriode::active()->nama);
    }

    public function test_has_overlap_detects_collision_and_can_ignore_itself(): void
    {
        $this->assertTrue(TahunAjaranPeriode::hasOverlap(
            Carbon::parse('2026-06-01'),
            Carbon::parse('2027-01-01')
        ));

        $old = TahunAjaranPeriode::query()->where('nama', '2026/2027')->firstOrFail();

        $this->assertFalse(TahunAjaranPeriode::hasOverlap(
            Carbon::parse('2026-01-01'),
            Carbon::parse('2026-11-30'),
            $old->id
        ));
    }

    public function test_normalize_filter_input_accepts_years_and_period_strings(): void
    {
        $this->assertNull(TahunAjaranPeriode::normalizeFilterInput(null));
        $this->assertSame('2026/2027', TahunAjaranPeriode::normalizeFilterInput(2026));
        $this->assertSame('2027/2028', TahunAjaranPeriode::normalizeFilterInput('2027'));
        $this->assertSame('2027/2028', TahunAjaranPeriode::normalizeFilterInput('2027/2028'));
        $this->assertSame('2028/2029', TahunAjaranPeriode::normalizeFilterInput(' 2028/2029 '));
        $this->assertNull(TahunAjaranPeriode::normalizeFilterInput(''));
        $this->assertNull(TahunAjaranPeriode::normalizeFilterInput(1.5));
        $this->assertNull(TahunAjaranPeriode::normalizeFilterInput([]));
    }

    public function test_resolve_filter_matches_by_name_and_falls_back_to_active(): void
    {
        Carbon::setTestNow('2026-12-15');

        $this->assertSame('2026/2027', TahunAjaranPeriode::resolveFilter('2026/2027')->nama);
        $this->assertSame('2026/2027', TahunAjaranPeriode::resolveFilter(2026)->nama);
        $this->assertSame('2027/2028', TahunAjaranPeriode::resolveFilter('tidak-ada')->nama);
        $this->assertSame('2027/2028', TahunAjaranPeriode::resolveFilter()->nama);
    }

    public function test_months_sequence_follows_chronological_december_to_november_order(): void
    {
        $periode = TahunAjaranPeriode::query()->where('nama', '2027/2028')->firstOrFail();
        $sequence = $periode->monthsSequence();

        $this->assertCount(12, $sequence);
        $this->assertSame('2026-12', $sequence[0]['key']);
        $this->assertSame('2027-11', $sequence[11]['key']);
        $this->assertSame(
            ['Des', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov'],
            array_column($sequence, 'label')
        );
    }

    public function test_previous_periode_and_date_range(): void
    {
        $new = TahunAjaranPeriode::query()->where('nama', '2027/2028')->firstOrFail();
        $old = TahunAjaranPeriode::query()->where('nama', '2026/2027')->firstOrFail();

        $this->assertSame('2026/2027', $new->previousPeriode()->nama);
        $this->assertNull($old->previousPeriode());
        $this->assertSame(2027, TahunAjaranPeriode::parseStartYear($new->nama));

        [$start, $end] = $new->dateRange();

        $this->assertSame('2026-12-01 00:00:00', $start->toDateTimeString());
        $this->assertSame('2027-11-30 23:59:59', $end->toDateTimeString());
    }

    public function test_options_and_list_for_ui_are_ordered_newest_first(): void
    {
        $this->assertSame(['2027/2028', '2026/2027'], TahunAjaranPeriode::options());

        $ui = TahunAjaranPeriode::listForUi();

        $this->assertSame('2027/2028', $ui->first()['nama']);
        $this->assertTrue($ui->first()['is_active']);
        $this->assertSame('2026-12-01', $ui->first()['tanggal_mulai']);
        $this->assertSame('2027-11-30', $ui->first()['tanggal_selesai']);
    }

    public function test_in_periode_scope_filters_students_by_registration_date(): void
    {
        $jurusan = Jurusan::factory()->create([
            'id' => 1,
            'nama' => 'Teknik Jaringan Komputer',
            'abbreviation' => 'TJKT',
        ]);

        $inOldPeriod = PesertaPPDB::factory()->create([
            'jurusan_id' => $jurusan->id,
            'created_at' => '2026-06-15 10:00:00',
        ]);
        $inNewPeriod = PesertaPPDB::factory()->create([
            'jurusan_id' => $jurusan->id,
            'created_at' => '2026-12-15 10:00:00',
        ]);

        $old = TahunAjaranPeriode::query()->where('nama', '2026/2027')->firstOrFail();
        $new = TahunAjaranPeriode::query()->where('nama', '2027/2028')->firstOrFail();

        $this->assertEqualsCanonicalizing(
            [$inOldPeriod->id],
            PesertaPPDB::query()->inPeriode($old)->pluck('id')->all()
        );
        $this->assertEqualsCanonicalizing(
            [$inNewPeriod->id],
            PesertaPPDB::query()->inPeriode($new)->pluck('id')->all()
        );
    }

    public function test_in_periode_scope_falls_back_to_semester_when_period_is_null(): void
    {
        Jurusan::factory()->create([
            'id' => 1,
            'nama' => 'Teknik Jaringan Komputer',
            'abbreviation' => 'TJKT',
        ]);
        PpdbSetting::factory()->create(['body' => ['tahun_ajaran' => '2027/2028']]);

        $current = PesertaPPDB::factory()->create([
            'jurusan_id' => 1,
            'created_at' => '2020-01-01 10:00:00',
        ]);
        $previous = PesertaPPDB::factory()->create([
            'jurusan_id' => 1,
            'created_at' => '2020-01-01 10:00:00',
        ]);
        $previous->update(['semester' => '2026/2027']);

        $ids = array_map('strval', PesertaPPDB::query()->inPeriode(null)->pluck('id')->all());

        $this->assertContains((string) $current->id, $ids);
        $this->assertNotContains((string) $previous->id, $ids);
    }

    public function test_tahun_ajaran_uses_time_based_period_when_setting_is_stale(): void
    {
        Carbon::setTestNow('2026-12-15');
        PpdbSetting::factory()->create(['body' => ['tahun_ajaran' => '2026/2027']]);

        $this->assertSame('2027/2028', PpdbSetting::tahunAjaran());
    }

    public function test_tahun_ajaran_keeps_a_still_valid_configured_period(): void
    {
        Carbon::setTestNow('2026-12-15');
        PpdbSetting::factory()->create(['body' => ['tahun_ajaran' => '2027/2028']]);

        $this->assertSame('2027/2028', PpdbSetting::tahunAjaran());
    }

    public function test_guest_cannot_manage_periodes(): void
    {
        $this->post(route('ppdb.periode.store'), [
            'nama' => '2028/2029',
            'tanggal_mulai' => '2027-12-01',
            'tanggal_selesai' => '2028-11-30',
        ])->assertRedirect(route('login'));

        $this->assertDatabaseMissing('tahun_ajaran_periodes', ['nama' => '2028/2029']);
    }

    public function test_store_periode_rejects_overlapping_dates(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post(route('ppdb.periode.store'), [
            'nama' => '2028/2029',
            'tanggal_mulai' => '2027-11-01',
            'tanggal_selesai' => '2028-11-30',
        ])->assertSessionHasErrors('tanggal_mulai');

        $this->assertDatabaseMissing('tahun_ajaran_periodes', ['nama' => '2028/2029']);
    }

    public function test_store_periode_activates_new_period_and_syncs_setting(): void
    {
        $this->actingAs(User::factory()->create());
        PpdbSetting::factory()->create(['body' => []]);

        $this->post(route('ppdb.periode.store'), [
            'nama' => '2028/2029',
            'tanggal_mulai' => '2027-12-01',
            'tanggal_selesai' => '2028-11-30',
            'is_active' => true,
        ])->assertSessionHasNoErrors();

        $created = TahunAjaranPeriode::query()->where('nama', '2028/2029')->firstOrFail();

        $this->assertSame('2027-12-01', $created->tanggal_mulai->toDateString());
        $this->assertSame('2028-11-30', $created->tanggal_selesai->toDateString());
        $this->assertTrue($created->is_active);
        $this->assertFalse(TahunAjaranPeriode::query()->where('nama', '2027/2028')->firstOrFail()->is_active);
        $this->assertSame('2028/2029', PpdbSetting::query()->latest()->firstOrFail()->body['tahun_ajaran']);
    }

    public function test_update_periode_can_shorten_a_running_period(): void
    {
        $this->actingAs(User::factory()->create());
        $periode = TahunAjaranPeriode::query()->where('nama', '2026/2027')->firstOrFail();

        $this->put(route('ppdb.periode.update', ['periode' => $periode->id]), [
            'nama' => '2026/2027',
            'tanggal_mulai' => '2026-01-01',
            'tanggal_selesai' => '2026-11-15',
        ])->assertSessionHasNoErrors();

        $this->assertSame('2026-11-15', $periode->fresh()->tanggal_selesai->toDateString());
    }

    public function test_update_periode_rejects_overlapping_dates(): void
    {
        $this->actingAs(User::factory()->create());
        $periode = TahunAjaranPeriode::query()->where('nama', '2026/2027')->firstOrFail();

        $this->put(route('ppdb.periode.update', ['periode' => $periode->id]), [
            'nama' => '2026/2027',
            'tanggal_mulai' => '2026-01-01',
            'tanggal_selesai' => '2026-12-15',
        ])->assertSessionHasErrors('tanggal_mulai');
    }

    public function test_destroy_periode_blocks_active_period_and_period_with_students(): void
    {
        $this->actingAs(User::factory()->create());

        $active = TahunAjaranPeriode::query()->where('nama', '2027/2028')->firstOrFail();
        $this->delete(route('ppdb.periode.destroy', ['periode' => $active->id]))->assertSessionHas('error');
        $this->assertDatabaseHas('tahun_ajaran_periodes', ['id' => $active->id]);

        Jurusan::factory()->create([
            'id' => 1,
            'nama' => 'Teknik Jaringan Komputer',
            'abbreviation' => 'TJKT',
        ]);
        $old = TahunAjaranPeriode::query()->where('nama', '2026/2027')->firstOrFail();
        PesertaPPDB::factory()->create([
            'jurusan_id' => 1,
            'created_at' => '2026-06-15 10:00:00',
        ]);

        $this->delete(route('ppdb.periode.destroy', ['periode' => $old->id]))->assertSessionHas('error');
        $this->assertDatabaseHas('tahun_ajaran_periodes', ['id' => $old->id]);
    }

    public function test_destroy_periode_removes_unused_inactive_period(): void
    {
        $this->actingAs(User::factory()->create());

        $periode = TahunAjaranPeriode::query()->create([
            'nama' => '2028/2029',
            'tanggal_mulai' => '2027-12-01',
            'tanggal_selesai' => '2028-11-30',
            'is_active' => false,
        ]);

        $this->delete(route('ppdb.periode.destroy', ['periode' => $periode->id]))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('tahun_ajaran_periodes', ['id' => $periode->id]);
    }
}
