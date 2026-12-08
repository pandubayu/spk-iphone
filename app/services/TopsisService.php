<?php

namespace App\Services;

use Illuminate\Support\Collection;

class TopsisService
{
    /**
     * Cari nilai yang belum diisi (iPhone x kriteria).
     * Mengembalikan daftar teks, kosong jika semua lengkap.
     * $alternatives harus sudah memuat relasi 'scores'.
     */
    public function findMissingScores(Collection $alternatives, Collection $criteria): array
    {
        $missing = [];

        foreach ($alternatives as $alternative) {
            $owned = $alternative->scores->pluck('value', 'criterion_id');

            foreach ($criteria as $criterion) {
                if (! $owned->has($criterion->id)) {
                    $missing[] = "{$alternative->code} ({$alternative->name}) belum punya nilai {$criterion->name}";
                }
            }
        }

        return $missing;
    }

    /**
     * INTI PERHITUNGAN TOPSIS.
     *
     * @param Collection $alternatives iPhone (relasi 'scores' sudah dimuat)
     * @param Collection $criteria     kriteria (punya kolom type: benefit/cost)
     * @param array      $weights      bobot, kunci = id kriteria, contoh [1 => 0.40, 2 => 0.24, ...]
     */
    public function calculate(Collection $alternatives, Collection $criteria, array $weights): array
    {
        $alts = $alternatives->values();
        $crit = $criteria->values();
        $m    = $alts->count();
        $n    = $crit->count();

        // 1. Matriks keputusan X dan vektor bobot w
        $matrix = [];
        foreach ($alts as $i => $alternative) {
            $owned = $alternative->scores->pluck('value', 'criterion_id');

            foreach ($crit as $j => $criterion) {
                $matrix[$i][$j] = (float) $owned[$criterion->id];
            }
        }

        $w = [];
        foreach ($crit as $j => $criterion) {
            $w[$j] = (float) $weights[$criterion->id];
        }

        // 2. Normalisasi vektor: r = x / akar(jumlah kuadrat satu kolom)
        $denominators = [];
        for ($j = 0; $j < $n; $j++) {
            $sumSquares = 0.0;
            for ($i = 0; $i < $m; $i++) {
                $sumSquares += $matrix[$i][$j] ** 2;
            }
            $denominators[$j] = sqrt($sumSquares);
        }

        $normalized = [];
        for ($i = 0; $i < $m; $i++) {
            for ($j = 0; $j < $n; $j++) {
                $normalized[$i][$j] = $denominators[$j] > 0
                    ? $matrix[$i][$j] / $denominators[$j]
                    : 0.0;
            }
        }

        // 3. Matriks terbobot: y = w x r
        $weighted = [];
        for ($i = 0; $i < $m; $i++) {
            for ($j = 0; $j < $n; $j++) {
                $weighted[$i][$j] = $w[$j] * $normalized[$i][$j];
            }
        }

        // 4. Solusi ideal positif (A+) dan negatif (A-)
        //    benefit: A+ = maks, A- = min | cost: A+ = min, A- = maks
        $idealPositive = [];
        $idealNegative = [];
        for ($j = 0; $j < $n; $j++) {
            $column = array_column($weighted, $j);
            $max    = max($column);
            $min    = min($column);

            if ($crit[$j]->isCost()) {
                $idealPositive[$j] = $min;
                $idealNegative[$j] = $max;
            } else {
                $idealPositive[$j] = $max;
                $idealNegative[$j] = $min;
            }
        }

        // 5. Jarak ke A+ (D+) dan ke A- (D-)
        $dPlus  = [];
        $dMinus = [];
        for ($i = 0; $i < $m; $i++) {
            $sumPlus  = 0.0;
            $sumMinus = 0.0;

            for ($j = 0; $j < $n; $j++) {
                $sumPlus  += ($weighted[$i][$j] - $idealPositive[$j]) ** 2;
                $sumMinus += ($weighted[$i][$j] - $idealNegative[$j]) ** 2;
            }

            $dPlus[$i]  = sqrt($sumPlus);
            $dMinus[$i] = sqrt($sumMinus);
        }

        // 6. Nilai preferensi V = D- / (D+ + D-)
        $v = [];
        for ($i = 0; $i < $m; $i++) {
            $total = $dPlus[$i] + $dMinus[$i];
            $v[$i] = $total > 0 ? $dMinus[$i] / $total : 0.0;
        }

        // 7. Ranking: V terbesar = peringkat 1. V yang sama persis berbagi peringkat.
        $order = range(0, $m - 1);
        usort($order, fn ($a, $b) => ($v[$b] <=> $v[$a]) ?: ($a <=> $b));

        $ranks = [];
        $rank  = 0;
        $prevV = null;
        foreach ($order as $position => $index) {
            if ($prevV === null || abs($v[$index] - $prevV) > 1e-12) {
                $rank = $position + 1;
            }
            $ranks[$index] = $rank;
            $prevV         = $v[$index];
        }

        return [
            'alternatives'   => $alts,
            'criteria'       => $crit,
            'weights'        => $w,
            'matrix'         => $matrix,
            'denominators'   => $denominators,
            'normalized'     => $normalized,
            'weighted'       => $weighted,
            'ideal_positive' => $idealPositive,
            'ideal_negative' => $idealNegative,
            'd_plus'         => $dPlus,
            'd_minus'        => $dMinus,
            'v'              => $v,
            'order'          => $order,  // urutan indeks iPhone dari peringkat 1 ke bawah
            'ranks'          => $ranks,  // peringkat tiap iPhone
        ];
    }
}
