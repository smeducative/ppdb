<?php

namespace Database\Factories;

use App\Models\PpdbSetting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PpdbSetting>
 */
class PpdbSettingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'body' => [],
        ];
    }
}
