<?php

namespace Database\Factories;

use App\Models\Standard;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Standard>
 */
class StandardFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $code = 'ISO_'.fake()->unique()->numerify('#####');

        return [
            'code' => $code,
            'name' => $code,
            'title' => fake()->sentence(3),
            'description' => fake()->sentence(),
        ];
    }
}
