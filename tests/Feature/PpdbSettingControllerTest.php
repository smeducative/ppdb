<?php

namespace Tests\Feature;

use App\Models\PpdbSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PpdbSettingControllerTest extends TestCase
{
    use RefreshDatabase;

    private const VALID_PAYLOAD = [
        'batas_akhir_ppdb' => '30-06-2027',
        'no_surat' => '247/Pan.PPDB/2021',
        'hasil_seleksi' => '01-07-2027',
        'tahun_ajaran' => '2027/2028',
        'periode_pendaftaran_mulai' => '',
    ];

    public function test_guest_cannot_update_ppdb_setting(): void
    {
        $response = $this->put(route('ppdb.set.batas.akhir'), self::VALID_PAYLOAD);

        $response->assertRedirect(route('login'));
        $this->assertDatabaseCount('ppdb_settings', 0);
    }

    public function test_set_batas_akhir_merges_and_preserves_existing_body_keys(): void
    {
        $this->actingAs(User::factory()->create());

        PpdbSetting::factory()->create(['body' => [
            'batas_akhir_ppdb' => '30-06-2027',
            'no_surat' => '247/Pan.PPDB/2021',
            'hasil_seleksi' => '01-07-2027',
            'tahun_ajaran' => '2025/2026',
            'periode_pendaftaran_mulai' => '01-01-2027',
            'extra_key' => 'jangan dihapus',
        ]]);

        $response = $this->put(route('ppdb.set.batas.akhir'), self::VALID_PAYLOAD);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $body = PpdbSetting::latest()->first()->body;

        // Known keys preserved with values exactly as sent (unchanged).
        $this->assertSame('30-06-2027', $body['batas_akhir_ppdb']);
        $this->assertSame('247/Pan.PPDB/2021', $body['no_surat']);
        $this->assertSame('01-07-2027', $body['hasil_seleksi']);

        // tahun_ajaran from payload; not dropped.
        $this->assertSame('2027/2028', $body['tahun_ajaran']);

        // periode_pendaftaran_mulai nullable; not invented.
        $this->assertArrayHasKey('periode_pendaftaran_mulai', $body);
        $this->assertNull($body['periode_pendaftaran_mulai']);

        // Merge, not replace: unrelated existing keys are not dropped.
        $this->assertSame('jangan dihapus', $body['extra_key']);
    }

    public function test_periode_pendaftaran_mulai_is_nullable_when_missing(): void
    {
        $this->actingAs(User::factory()->create());

        PpdbSetting::factory()->create(['body' => []]);

        $payload = self::VALID_PAYLOAD;
        unset($payload['periode_pendaftaran_mulai']);

        $response = $this->put(route('ppdb.set.batas.akhir'), $payload);

        $response->assertSessionHasNoErrors();

        $body = PpdbSetting::latest()->first()->body;

        $this->assertNull($body['periode_pendaftaran_mulai'] ?? null);
    }

    public function test_periode_pendaftaran_mulai_empty_string_is_converted_to_null(): void
    {
        $this->actingAs(User::factory()->create());

        PpdbSetting::factory()->create(['body' => []]);

        $response = $this->put(route('ppdb.set.batas.akhir'), self::VALID_PAYLOAD);

        $response->assertSessionHasNoErrors();

        $this->assertNull(PpdbSetting::latest()->first()->body['periode_pendaftaran_mulai']);
    }

    public function test_periode_pendaftaran_mulai_rejects_non_d_m_y_format(): void
    {
        $this->actingAs(User::factory()->create());

        PpdbSetting::factory()->create(['body' => []]);

        $payload = self::VALID_PAYLOAD;
        $payload['periode_pendaftaran_mulai'] = '2027-01-01';

        $this->put(route('ppdb.set.batas.akhir'), $payload)->assertSessionHasErrors('periode_pendaftaran_mulai');
    }

    public function test_periode_pendaftaran_mulai_accepts_string_value(): void
    {
        $this->actingAs(User::factory()->create());

        PpdbSetting::factory()->create(['body' => []]);

        $payload = self::VALID_PAYLOAD;
        $payload['periode_pendaftaran_mulai'] = '01-01-2027';

        $response = $this->put(route('ppdb.set.batas.akhir'), $payload);

        $response->assertSessionHasNoErrors();

        $this->assertSame('01-01-2027', PpdbSetting::latest()->first()->body['periode_pendaftaran_mulai']);
    }

    public function test_creates_setting_when_table_is_empty_and_merges(): void
    {
        $this->actingAs(User::factory()->create());

        $this->assertDatabaseCount('ppdb_settings', 0);

        $response = $this->put(route('ppdb.set.batas.akhir'), self::VALID_PAYLOAD);

        $response->assertSessionHasNoErrors();

        $this->assertDatabaseCount('ppdb_settings', 1);

        $body = PpdbSetting::latest()->first()->body;

        $this->assertSame('30-06-2027', $body['batas_akhir_ppdb']);
        $this->assertSame('247/Pan.PPDB/2021', $body['no_surat']);
        $this->assertSame('01-07-2027', $body['hasil_seleksi']);
        $this->assertSame('2027/2028', $body['tahun_ajaran']);
    }

    public function test_tahun_ajaran_is_required(): void
    {
        $this->actingAs(User::factory()->create());

        PpdbSetting::factory()->create(['body' => ['tahun_ajaran' => '2027/2028']]);

        $payload = self::VALID_PAYLOAD;
        unset($payload['tahun_ajaran']);

        $response = $this->put(route('ppdb.set.batas.akhir'), $payload);

        $response->assertSessionHasErrors('tahun_ajaran');

        // Existing value not touched on failed validation.
        $this->assertSame('2027/2028', PpdbSetting::latest()->first()->body['tahun_ajaran']);
    }

    public function test_tahun_ajaran_must_be_a_string(): void
    {
        $this->actingAs(User::factory()->create());

        $payload = self::VALID_PAYLOAD;
        $payload['tahun_ajaran'] = ['2027/2028'];

        $response = $this->put(route('ppdb.set.batas.akhir'), $payload);

        $response->assertSessionHasErrors('tahun_ajaran');
    }

    public function test_batas_akhir_ppdb_is_required(): void
    {
        $this->actingAs(User::factory()->create());

        $payload = self::VALID_PAYLOAD;
        unset($payload['batas_akhir_ppdb']);

        $this->put(route('ppdb.set.batas.akhir'), $payload)->assertSessionHasErrors('batas_akhir_ppdb');
    }

    public function test_no_surat_is_required(): void
    {
        $this->actingAs(User::factory()->create());

        $payload = self::VALID_PAYLOAD;
        unset($payload['no_surat']);

        $this->put(route('ppdb.set.batas.akhir'), $payload)->assertSessionHasErrors('no_surat');
    }

    public function test_hasil_seleksi_is_required(): void
    {
        $this->actingAs(User::factory()->create());

        $payload = self::VALID_PAYLOAD;
        unset($payload['hasil_seleksi']);

        $this->put(route('ppdb.set.batas.akhir'), $payload)->assertSessionHasErrors('hasil_seleksi');
    }

    public function test_known_keys_are_not_mutated(): void
    {
        $this->actingAs(User::factory()->create());

        PpdbSetting::factory()->create(['body' => []]);

        $payload = [
            'batas_akhir_ppdb' => '15-08-2027',
            'no_surat' => '999/X/2027',
            'hasil_seleksi' => '20-08-2027',
            'tahun_ajaran' => '2027/2028',
            'periode_pendaftaran_mulai' => '',
        ];

        $this->put(route('ppdb.set.batas.akhir'), $payload)->assertSessionHasNoErrors();

        $body = PpdbSetting::latest()->first()->body;

        $this->assertSame('15-08-2027', $body['batas_akhir_ppdb']);
        $this->assertSame('999/X/2027', $body['no_surat']);
        $this->assertSame('20-08-2027', $body['hasil_seleksi']);
    }
}
