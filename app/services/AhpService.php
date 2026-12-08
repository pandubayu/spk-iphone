<?php

namespace App\Services;

use App\Models\PairwiseComparison;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AhpService
{
    // batas CR agar matriks dianggap konsisten
    public const MAX_CR = 0.1;

    // Random Index (RI) menurut Saaty. Kunci = ukuran matriks (n).
    // Untuk n lebih dari 15 dipakai nilai n = 15.
    private const RANDOM_INDEX = [
        1 => 0.00, 2 => 0.00, 3 => 0.58, 4 => 0.90, 5 => 1.12,
        6 => 1.24, 7 => 1.32, 8 => 1.41, 9 => 1.45, 10 => 1.49,
        11 => 1.51, 12 => 1.48, 13 => 1.56, 14 => 1.57, 15 => 1.59,
    ];

    /**
     * Pilihan skala Saaty untuk dropdown.
     * value: '9', '8', ..., '1', '1/2', ..., '1/9' (teks, supaya pecahan tepat)
     */
    public static function scaleOptions(): array
    {
        $names = [
            9 => 'mutlak lebih penting dari',
            8 => 'mendekati mutlak lebih penting dari',
            7 => 'sangat lebih penting dari',
            6 => 'mendekati sangat lebih penting dari',
            5 => 'lebih penting dari',
            4 => 'mendekati lebih penting dari',
            3 => 'sedikit lebih penting dari',
            2 => 'mendekati sedikit lebih penting dari',
        ];

        $options = [];

        // A lebih penting dari B: 9 s/d 2
        foreach ($names as $level => $text) {
            $options[] = ['value' => (string) $level, 'label' => "{$level} - A {$text} B"];
        }

        // sama penting
        $options[] = ['value' => '1', 'label' => '1 - A sama penting dengan B'];

        // B lebih penting dari A: 1/2 s/d 1/9 (kebalikan)
        foreach (array_reverse(array_keys($names)) as $level) {
            $options[] = ['value' => "1/{$level}", 'label' => "1/{$level} - B {$names[$level]} A"];
        }

        return $options;
    }

    // '1/3' -> 0.3333..., '5' -> 5.0
    public function optionToValue(string $option): float
    {
        if (str_contains($option, '/')) {
            [$numerator, $denominator] = explode('/', $option);

            return (float) $numerator / (float) $denominator;
        }

        return (float) $option;
    }

    // 0.3333... -> '1/3', 5.0 -> '5' (kebalikan dari optionToValue)
    public function valueToOption(float $value): string
    {
        if ($value >= 1) {
            return (string) (int) round($value);
        }

        return '1/' . (int) round(1 / $value);
    }

    /**
     * Daftar pasangan kriteria yang harus diisi (setengah segitiga atas matriks).
     * Untuk 5 kriteria = 10 pasang. Kunci pasangan: "idA-idB".
     */
    public function pairList(Collection $criteria): array
    {
        $items = $criteria->values();
        $list  = [];

        for ($i = 0; $i < $items->count(); $i++) {
            for ($j = $i + 1; $j < $items->count(); $j++) {
                $a = $items[$i];
                $b = $items[$j];

                $list[] = ['key' => "{$a->id}-{$b->id}", 'a' => $a, 'b' => $b];
            }
        }

        return $list;
    }

    // nilai perbandingan yang tersimpan di database: ["1-2" => 2.0, ...]
    public function storedPairValues(): array
    {
        return PairwiseComparison::all()
            ->mapWithKeys(fn ($p) => ["{$p->criterion_a_id}-{$p->criterion_b_id}" => (float) $p->value])
            ->all();
    }

    // apakah semua pasangan sudah punya nilai?
    public function isComplete(Collection $criteria, array $pairValues): bool
    {
        foreach ($this->pairList($criteria) as $pair) {
            if (! isset($pairValues[$pair['key']])) {
                return false;
            }
        }

        return true;
    }

    /**
     * INTI PERHITUNGAN AHP.
     * Mengembalikan semua langkah supaya bisa ditampilkan satu per satu di halaman.
     */
    public function calculate(Collection $criteria, array $pairValues): array
    {
        $items = $criteria->values();
        $n     = $items->count();

        // 1. Matriks perbandingan berpasangan (diagonal = 1, sisi seberang = kebalikan)
        $matrix = array_fill(0, $n, array_fill(0, $n, 1.0));

        for ($i = 0; $i < $n; $i++) {
            for ($j = $i + 1; $j < $n; $j++) {
                $value = (float) $pairValues["{$items[$i]->id}-{$items[$j]->id}"];

                $matrix[$i][$j] = $value;
                $matrix[$j][$i] = 1 / $value;
            }
        }

        // 2. Jumlah tiap kolom
        $columnSums = array_fill(0, $n, 0.0);
        for ($j = 0; $j < $n; $j++) {
            for ($i = 0; $i < $n; $i++) {
                $columnSums[$j] += $matrix[$i][$j];
            }
        }

        // 3. Matriks normalisasi: elemen dibagi jumlah kolomnya
        $normalized = [];
        for ($i = 0; $i < $n; $i++) {
            for ($j = 0; $j < $n; $j++) {
                $normalized[$i][$j] = $matrix[$i][$j] / $columnSums[$j];
            }
        }

        // 4. Bobot = rata-rata tiap baris matriks normalisasi
        $weights = [];
        for ($i = 0; $i < $n; $i++) {
            $weights[$i] = array_sum($normalized[$i]) / $n;
        }

        // 5. Uji konsistensi
        // 5a. vektor (A x w)
        $weightedSum = [];
        $ratios      = [];
        for ($i = 0; $i < $n; $i++) {
            $sum = 0.0;
            for ($j = 0; $j < $n; $j++) {
                $sum += $matrix[$i][$j] * $weights[$j];
            }
            $weightedSum[$i] = $sum;
            $ratios[$i]      = $sum / $weights[$i];
        }

        // 5b. lambda max, CI, RI, CR
        $lambdaMax = array_sum($ratios) / $n;
        $ci        = $n > 1 ? max(0.0, ($lambdaMax - $n) / ($n - 1)) : 0.0;
        $ri        = self::RANDOM_INDEX[min($n, 15)];
        $cr        = $ri > 0 ? $ci / $ri : 0.0;

        return [
            'criteria'      => $items,
            'n'             => $n,
            'matrix'        => $matrix,
            'column_sums'   => $columnSums,
            'normalized'    => $normalized,
            'weights'       => $weights,
            'weighted_sum'  => $weightedSum,
            'ratios'        => $ratios,
            'lambda_max'    => $lambdaMax,
            'ci'            => $ci,
            'ri'            => $ri,
            'cr'            => $cr,
            'is_consistent' => $cr <= self::MAX_CR,
        ];
    }

    // simpan nilai perbandingan + bobot ke database (satu transaksi)
    public function saveResult(Collection $criteria, array $pairValues, array $weights): void
    {
        DB::transaction(function () use ($criteria, $pairValues, $weights) {
            foreach ($this->pairList($criteria) as $pair) {
                PairwiseComparison::updateOrCreate(
                    ['criterion_a_id' => $pair['a']->id, 'criterion_b_id' => $pair['b']->id],
                    ['value' => $pairValues[$pair['key']]]
                );
            }

            foreach ($criteria->values() as $index => $criterion) {
                $criterion->update(['weight' => $weights[$index]]);
            }
        });
    }

    // apakah bobot hasil hitungan sama dengan bobot yang tersimpan di kriteria?
    public function weightsMatchSaved(Collection $criteria, array $weights): bool
    {
        foreach ($criteria->values() as $index => $criterion) {
            if (abs($criterion->weight - $weights[$index]) > 1e-9) {
                return false;
            }
        }

        return true;
    }
}
