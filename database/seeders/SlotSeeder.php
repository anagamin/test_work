<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SlotSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('slots')->insert([
            [
                'id' => 1,
                'capacity' => 10,
                'remaining' => 6,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 2,
                'capacity' => 5,
                'remaining' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }
}
