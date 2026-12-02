<?php

namespace Tests\Feature;

use App\Models\Jurusan;
use App\Models\PesertaPPDB;
use App\Models\PpdbSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PesertaPPDBTahunAjaranTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Jurusan::factory()->create([
            'id' => 1,
            'nama' => 'Teknik Jaringan Komputer',
            'abbreviation' => 'TJKT',
        ]);
    }

    public function test_semester_defaults_to_tahun_ajaran_2027_2028(): void
    {
        $peserta = PesertaPPDB::factory()->create(['jurusan_id' => 1]);

        $this->assertSame('2027/2028', $peserta->semester);
    }

    public function test_semester_uses_custom_tahun_ajaran_from_ppdb_setting(): void
    {
        PpdbSetting::factory()->create(['body' => ['tahun_ajaran' => '2028/2029']]);

        $peserta = PesertaPPDB::factory()->create(['jurusan_id' => 1]);

        $this->assertSame('2028/2029', $peserta->semester);
    }
}
