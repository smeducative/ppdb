<?php

namespace Tests\Feature;

use App\Models\PpdbSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PpdbSettingTahunAjaranTest extends TestCase
{
    use RefreshDatabase;

    public function test_tahun_ajaran_defaults_to_2027_2028_when_missing(): void
    {
        $this->assertSame('2027/2028', PpdbSetting::tahunAjaran());
    }

    public function test_tahun_ajaran_defaults_to_2027_2028_when_key_missing(): void
    {
        PpdbSetting::factory()->create(['body' => ['no_surat' => '247/Pan.PPDB/2021']]);

        $this->assertSame('2027/2028', PpdbSetting::tahunAjaran());
    }

    public function test_tahun_ajaran_defaults_to_2027_2028_when_value_blank(): void
    {
        PpdbSetting::factory()->create(['body' => ['tahun_ajaran' => '   ']]);

        $this->assertSame('2027/2028', PpdbSetting::tahunAjaran());
    }

    public function test_tahun_ajaran_reads_body_value(): void
    {
        PpdbSetting::factory()->create(['body' => ['tahun_ajaran' => '2027/2028']]);

        $this->assertSame('2027/2028', PpdbSetting::tahunAjaran());
    }

    public function test_tahun_ajaran_reads_custom_value_from_body(): void
    {
        PpdbSetting::factory()->create(['body' => ['tahun_ajaran' => '2028/2029']]);

        $this->assertSame('2028/2029', PpdbSetting::tahunAjaran());
    }

    public function test_tahun_ajaran_trims_whitespace(): void
    {
        PpdbSetting::factory()->create(['body' => ['tahun_ajaran' => '  2027/2028  ']]);

        $this->assertSame('2027/2028', PpdbSetting::tahunAjaran());
    }

    public function test_tahun_ajaran_defaults_to_2027_2028_when_value_not_string(): void
    {
        PpdbSetting::factory()->create(['body' => ['tahun_ajaran' => ['2027/2028']]]);

        $this->assertSame('2027/2028', PpdbSetting::tahunAjaran());
    }

    public function test_periode_pendaftaran_mulai_defaults_to_empty_string_when_missing(): void
    {
        $this->assertSame('', PpdbSetting::periodePendaftaranMulai());
    }

    public function test_periode_pendaftaran_mulai_reads_body_value(): void
    {
        PpdbSetting::factory()->create(['body' => ['periode_pendaftaran_mulai' => '01-01-2027']]);

        $this->assertSame('01-01-2027', PpdbSetting::periodePendaftaranMulai());
    }

    public function test_periode_pendaftaran_mulai_trims_whitespace(): void
    {
        PpdbSetting::factory()->create(['body' => ['periode_pendaftaran_mulai' => '  01-01-2027  ']]);

        $this->assertSame('01-01-2027', PpdbSetting::periodePendaftaranMulai());
    }

    public function test_periode_pendaftaran_mulai_defaults_to_empty_string_when_value_not_string(): void
    {
        PpdbSetting::factory()->create(['body' => ['periode_pendaftaran_mulai' => ['01-01-2027']]]);

        $this->assertSame('', PpdbSetting::periodePendaftaranMulai());
    }

    public function test_periode_pendaftaran_label_empty_when_no_dates(): void
    {
        $this->assertNull(PpdbSetting::periodePendaftaranLabel());
    }

    public function test_periode_pendaftaran_label_empty_when_no_dates_with_row(): void
    {
        PpdbSetting::factory()->create(['body' => ['tahun_ajaran' => '2027/2028']]);

        $this->assertNull(PpdbSetting::periodePendaftaranLabel());
    }

    public function test_periode_pendaftaran_label_range(): void
    {
        PpdbSetting::factory()->create(['body' => [
            'periode_pendaftaran_mulai' => '01-01-2027',
            'batas_akhir_ppdb' => '30-06-2027',
        ]]);

        $label = PpdbSetting::periodePendaftaranLabel();

        $this->assertNotNull($label);
        $this->assertStringContainsString('1 Januari 2027', $label);
        $this->assertStringContainsString('30 Juni 2027', $label);
        $this->assertSame('1 Januari 2027 - 30 Juni 2027', $label);
    }

    public function test_periode_pendaftaran_label_ignores_invalid_dates_without_throwing(): void
    {
        PpdbSetting::factory()->create(['body' => [
            'periode_pendaftaran_mulai' => 'not-a-date',
            'batas_akhir_ppdb' => '30-06-2027',
        ]]);

        $this->assertSame('30 Juni 2027', PpdbSetting::periodePendaftaranLabel());
    }

    public function test_periode_pendaftaran_label_only_end_when_no_mulai(): void
    {
        PpdbSetting::factory()->create(['body' => [
            'periode_pendaftaran_mulai' => '',
            'batas_akhir_ppdb' => '30-06-2027',
        ]]);

        $this->assertSame('30 Juni 2027', PpdbSetting::periodePendaftaranLabel());
    }

    public function test_periode_pendaftaran_label_missing_end_is_not_parsed_as_today(): void
    {
        PpdbSetting::factory()->create(['body' => [
            'periode_pendaftaran_mulai' => '01-01-2027',
        ]]);

        $label = PpdbSetting::periodePendaftaranLabel();

        $this->assertNotNull($label);
        $this->assertStringContainsString('1 Januari 2027', $label);
        $this->assertStringNotContainsString(now()->format('Y'), $label);
    }
}
