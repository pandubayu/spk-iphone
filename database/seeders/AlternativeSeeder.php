<?php

namespace Database\Seeders;

use App\Models\Alternative;
use App\Models\Criterion;
use App\Models\Score;
use Illuminate\Database\Seeder;

class AlternativeSeeder extends Seeder
{
    public function run(): void
    {
        // ambil id kriteria berdasarkan kode: ['C1' => 1, 'C2' => 2, ...]
        $criterionIds = Criterion::pluck('id', 'code');

        // DATA CONTOH (bukan harga pasar sebenarnya)
        // urutan nilai: harga (Rp), battery (%), kondisi (1-5), garansi (bulan), storage (GB)
        $data = [
            ['A1', 'iPhone XR 64GB',        'Hitam',         'Bekas pemakaian pribadi, fungsi normal', [3200000, 78, 3, 0, 64]],
            ['A2', 'iPhone 11 128GB',       'Putih',         'Ada lecet halus di bodi',                [4800000, 82, 3, 1, 128]],
            ['A3', 'iPhone 12 64GB',        'Biru',          'Layar mulus, bodi sedikit baret',        [6200000, 85, 4, 3, 64]],
            ['A4', 'iPhone 12 128GB',       'Hitam',         'Fullset, garansi toko',                  [7000000, 88, 4, 3, 128]],
            ['A5', 'iPhone 13 128GB',       'Midnight',      'Mulus seperti baru',                     [8900000, 90, 5, 6, 128]],
            ['A6', 'iPhone 14 128GB',       'Starlight',     'Mulus, garansi toko panjang',            [10800000, 92, 5, 12, 128]],
            ['A7', 'iPhone 13 Pro 256GB',   'Sierra Blue',   'Bodi ada lecet pemakaian, storage besar', [11500000, 87, 4, 6, 256]],
        ];

        $codes = ['C1', 'C2', 'C3', 'C4', 'C5'];

        foreach ($data as [$code, $name, $color, $description, $values]) {
            $alternative = Alternative::create([
                'code'        => $code,
                'name'        => $name,
                'color'       => $color,
                'description' => $description,
            ]);

            foreach ($codes as $index => $criterionCode) {
                Score::create([
                    'alternative_id' => $alternative->id,
                    'criterion_id'   => $criterionIds[$criterionCode],
                    'value'          => $values[$index],
                ]);
            }
        }
    }
}
