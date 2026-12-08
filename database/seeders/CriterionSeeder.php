<?php

namespace Database\Seeders;

use App\Models\Criterion;
use Illuminate\Database\Seeder;

class CriterionSeeder extends Seeder
{
    public function run(): void
    {
        $criteria = [
            [
                'code' => 'C1', 'name' => 'Harga', 'type' => 'cost', 'unit' => 'Rp',
                'description' => 'Harga jual iPhone bekas. Semakin murah semakin baik (cost).',
            ],
            [
                'code' => 'C2', 'name' => 'Battery Health', 'type' => 'benefit', 'unit' => '%',
                'description' => 'Kesehatan baterai dari menu Settings. Semakin tinggi semakin baik.',
            ],
            [
                'code' => 'C3', 'name' => 'Kondisi Fisik', 'type' => 'benefit', 'unit' => 'skala 1-5',
                'description' => 'Penilaian fisik (lecet, retak, bekas jatuh). 1 = buruk, 5 = sangat mulus.',
            ],
            [
                'code' => 'C4', 'name' => 'Garansi', 'type' => 'benefit', 'unit' => 'bulan',
                'description' => 'Sisa garansi (toko/resmi) dalam bulan. Semakin lama semakin baik.',
            ],
            [
                'code' => 'C5', 'name' => 'Penyimpanan', 'type' => 'benefit', 'unit' => 'GB',
                'description' => 'Kapasitas penyimpanan internal. Semakin besar semakin baik.',
            ],
        ];

        foreach ($criteria as $item) {
            // bobot dibiarkan 0, akan dihitung oleh modul AHP di Tahap 9
            Criterion::create($item + ['weight' => 0]);
        }
    }
}
