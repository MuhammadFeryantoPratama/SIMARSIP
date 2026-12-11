<?php

namespace Database\Seeders;

use App\Models\ArchiveActivity;
use Illuminate\Database\Seeder;

class ArchiveActivitySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (app()->environment('local', 'testing')) {
            ArchiveActivity::factory()->count(20)->create();
        }
    }
}
