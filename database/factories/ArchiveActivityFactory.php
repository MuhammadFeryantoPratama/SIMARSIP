<?php

namespace Database\Factories;

use App\Models\ArchiveActivity;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ArchiveActivity>
 */
class ArchiveActivityFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => fake()->numberBetween(1, 100),
            'actor_name' => fake()->name(),
            'username' => fake()->userName(),
            'archive_id' => fake()->numberBetween(1, 1000),
            'archive_name' => fake()->word().'.pdf',
            'action' => fake()->randomElement(['Tambah arsip', 'Edit arsip', 'Hapus arsip', 'Download arsip']),
            'created_at' => fake()->dateTimeBetween('-1 month'),
        ];
    }
}
