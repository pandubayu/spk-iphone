<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // urutan penting: kriteria harus ada dulu sebelum nilai & perbandingan
        $this->call([
            UserSeeder::class,
            CriterionSeeder::class,
            AlternativeSeeder::class,
            PairwiseComparisonSeeder::class,
        ]);
    }
}
