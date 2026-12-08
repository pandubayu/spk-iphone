<?php

namespace App\Services;

use Illuminate\Support\Collection;

class SensitivityService
{
    // perubahan bobot yang diuji: -50%, -20%, +20%, +50%
    public const DELTAS = [-0.5, -0.2, 0.2, 0.5];

    public function __construct(private TopsisService $topsis)
    {
    }

    /**
     * Jalankan analisis: 1 skenario dasar + (jumlah kriteria x 4) skenario.
     *
     * @param array $baseWeights bobot dasar, kunci = id kriteria (jumlah = 1)
     */
    public function analyze(Collection $alternatives, Collection $criteria, array $baseWeights): array
    {
        $alts = $alternatives->values();
        $crit = $criteria->values();

        // skenario dasar
        $baseResult = $this->topsis->calculate($alts, $crit, $baseWeights);
        $baseRanks  = $baseResult['ranks'];
        $baseTop    = $baseResult['order'][0];

        $scenarios = [
            $this->summarize(null, null, $baseWeights, $baseResult, $baseRanks, $baseTop),
        ];

        // skenario: ubah satu kriteria sekali waktu
        foreach ($crit as $criterion) {
            foreach (self::DELTAS as $delta) {
                $weights = $this->shiftWeights($baseWeights, $criterion->id, $delta);
                $result  = $this->topsis->calculate($alts, $crit, $weights);

                $scenarios[] = $this->summarize($criterion->id, $delta, $weights, $result, $baseRanks, $baseTop);
            }
        }

        // rentang peringkat tiap iPhone di seluruh skenario (termasuk dasar)
        $rankRange = [];
        foreach ($alts as $i => $alternative) {
            $all          = array_map(fn ($s) => $s['ranks'][$i], $scenarios);
            $rankRange[$i] = ['min' => min($all), 'max' => max($all)];
        }

        // stabilitas peringkat 1 (tanpa menghitung skenario dasar)
        $others    = array_slice($scenarios, 1);
        $topStable = count(array_filter($others, fn ($s) => $s['top_same']));

        return [
            'alternatives' => $alts,
            'criteria'     => $crit,
            'scenarios'    => $scenarios,   // indeks 0 = skenario dasar
            'base_top'     => $baseTop,
            'top_stable'   => $topStable,
            'total'        => count($others),
            'rank_range'   => $rankRange,
        ];
    }

    /**
     * Ubah bobot satu kriteria, lalu skalakan bobot lain secara proporsional
     * sehingga jumlah bobot tetap 1.
     */
    public function shiftWeights(array $base, int $criterionId, float $delta): array
    {
        $old = (float) $base[$criterionId];

        if ($old >= 1.0) {
            return $base; // hanya ada satu kriteria berbobot, tidak ada yang bisa diskalakan
        }

        $new   = min(0.99, $old * (1 + $delta));
        $scale = (1 - $new) / (1 - $old);

        $result = [];
        foreach ($base as $id => $weight) {
            $result[$id] = ((int) $id === $criterionId) ? $new : $weight * $scale;
        }

        return $result;
    }

    // ringkasan satu skenario
    private function summarize(?int $criterionId, ?float $delta, array $weights, array $result, array $baseRanks, int $baseTop): array
    {
        $changed = 0;
        foreach ($result['ranks'] as $index => $rank) {
            if ($rank !== $baseRanks[$index]) {
                $changed++;
            }
        }

        $topIndex = $result['order'][0];

        return [
            'criterion_id' => $criterionId,
            'delta'        => $delta,
            'weights'      => $weights,
            'ranks'        => $result['ranks'],
            'top_index'    => $topIndex,
            'top_same'     => $topIndex === $baseTop,
            'changed'      => $changed,
        ];
    }
}
