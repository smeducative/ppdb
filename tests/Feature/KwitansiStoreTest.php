<?php

namespace Tests\Feature;

use App\Models\Jurusan;
use App\Models\PesertaPPDB;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KwitansiStoreTest extends TestCase
{
    use RefreshDatabase;

    protected PesertaPPDB $peserta;

    protected function setUp(): void
    {
        parent::setUp();

        Jurusan::factory()->create([
            'id' => 1,
            'nama' => 'Teknik Jaringan Komputer',
            'abbreviation' => 'TJKT',
        ]);

        $this->peserta = PesertaPPDB::factory()->create(['jurusan_id' => 1]);
    }

    public function test_guest_cannot_store_kwitansi(): void
    {
        $response = $this->post($this->storeUrl(), $this->validPayload());

        $response->assertRedirect(route('login'));
        $this->assertDatabaseCount('kwitansi', 0);
    }

    public function test_jenis_pembayaran_accepts_seragam(): void
    {
        $this->actingAs(User::factory()->create());

        $response = $this->post($this->storeUrl(), $this->validPayload([
            'jenis_pembayaran' => 'Seragam',
        ]));

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('kwitansi', [
            'peserta_ppdb_id' => $this->peserta->id,
            'jenis_pembayaran' => 'Seragam',
        ]);
    }

    public function test_jenis_pembayaran_accepts_daftar_ulang(): void
    {
        $this->actingAs(User::factory()->create());

        $response = $this->post($this->storeUrl(), $this->validPayload([
            'jenis_pembayaran' => 'Daftar Ulang',
        ]));

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('kwitansi', [
            'peserta_ppdb_id' => $this->peserta->id,
            'jenis_pembayaran' => 'Daftar Ulang',
        ]);
    }

    public function test_jenis_pembayaran_rejects_value_outside_dropdown_options(): void
    {
        $this->actingAs(User::factory()->create());

        $response = $this->post($this->storeUrl(), $this->validPayload([
            'jenis_pembayaran' => 'SPP',
        ]));

        $response->assertSessionHasErrors('jenis_pembayaran');
        $this->assertDatabaseCount('kwitansi', 0);
    }

    public function test_jenis_pembayaran_is_required(): void
    {
        $this->actingAs(User::factory()->create());

        $response = $this->post($this->storeUrl(), $this->validPayload([
            'jenis_pembayaran' => '',
        ]));

        $response->assertSessionHasErrors('jenis_pembayaran');
        $this->assertDatabaseCount('kwitansi', 0);
    }

    protected function storeUrl(): string
    {
        return route('ppdb.kwitansi.tambah', ['uuid' => $this->peserta->id]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function validPayload(array $overrides = []): array
    {
        return array_merge([
            'jenis_pembayaran' => 'Seragam',
            'nominal' => 50000,
        ], $overrides);
    }
}
