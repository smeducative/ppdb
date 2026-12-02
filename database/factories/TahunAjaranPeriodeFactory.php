<?php

namespace Database\Factories;

use App\Models\TahunAjaranPeriode;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TahunAjaranPeriode>
 */
class TahunAjaranPeriodeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startYear = $this->faker->unique()->numberBetween(2030, 2099);

        return [
            'nama' => $startYear.'/'.($startYear + 1),
            'tanggal_mulai' => sprintf('%d-12-01', $startYear - 1),
            'tanggal_selesai' => sprintf('%d-11-30', $startYear),
            'is_active' => false,
        ];
    }
}
