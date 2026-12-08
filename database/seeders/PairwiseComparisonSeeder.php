<?php

namespace Database\Seeders;

use App\Models\Criterion;
use App\Models\PairwiseComparison;
use Illuminate\Database\Seeder;

class PairwiseComparisonSeeder extends Seeder
{
    public function run(): void
    {
        $ids = Criterion::pluck('id', 'code');

        // DATA CONTOH skala Saaty. Dibaca: "kriteria A dibanding B bernilai X"
        // contoh: ['C1', 'C2', 2] artinya Harga sedikit lebih penting dari Battery
        $pairs = [
            ['C1', 'C2', 2],
            ['C1', 'C3', 3],
            ['C1', 'C4', 4],
            ['C1', 'C5', 3],
            ['C2', 'C3', 2],
            ['C2', 'C4', 3],
            ['C2', 'C5', 2],
            ['C3', 'C4', 2],
            ['C3', 'C5', 1],
            ['C4', 'C5', 0.5], // 0.5 = 1/2, Garansi sedikit KURANG penting dari Penyimpanan
        ];

        foreach ($pairs as [$a, $b, $value]) {
            PairwiseComparison::create([
                'criterion_a_id' => $ids[$a],
                'criterion_b_id' => $ids[$b],
                'value'          => $value,
            ]);
        }
    }
}
