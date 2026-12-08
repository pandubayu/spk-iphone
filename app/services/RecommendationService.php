<?php

namespace App\Services;

use App\Models\Alternative;
use App\Models\Criterion;
use DomainException;
use Illuminate\Support\Collection;

class RecommendationService
{
    public const MIN_PRIORITY     = 1;
    public const MAX_PRIORITY     = 5;
    public const DEFAULT_PRIORITY = 3;

    public function __construct(private TopsisService $topsis)
    {
    }

    // Kriteria harga dikenali dari satuannya: "Rp"
    public function priceCriterion(Collection $criteria): ?Criterion
    {
        return $criteria->firstWhere('unit', 'Rp');
    }

    // Mengembalikan pesan jika sistem belum siap dipakai pengguna, atau null jika siap
    public function readinessProblem(): ?string
    {
        $criteria = Criterion::all();

        if ($criteria->count() < 2) {
            return 'Kriteria belum lengkap.';
        }

        if ($criteria->sum('weight') <= 0) {
            return 'Bobot kriteria belum dihitung oleh admin (modul AHP).';
        }

        if (! $this->priceCriterion($criteria)) {
            return 'Kriteria harga (satuan Rp) belum tersedia.';
        }

        if (Alternative::count() < 2) {
            return 'Data iPhone belum cukup (minimal 2).';
        }

        return null;
    }

    /**
     * Proses utama: saring budget, gabungkan bobot AHP dengan prioritas, jalankan TOPSIS.
     *
     * @param int   $budget     budget maksimal (Rupiah)
     * @param array $priorities prioritas pengguna, kunci = id kriteria, nilai 1-5
     * @throws DomainException  bila data tidak memenuhi syarat (pesannya aman ditampilkan ke pengguna)
     */
    public function recommend(int $budget, array $priorities): array
    {
        if ($problem = $this->readinessProblem()) {
            throw new DomainException('Sistem belum siap: ' . $problem);
        }

        $criteria       = Criterion::orderBy('id')->get();
        $alternatives   = Alternative::with('scores')->orderBy('id')->get();
        $priceCriterion = $this->priceCriterion($criteria);

        // 1. Saring iPhone yang harganya <= budget
        $candidates = $alternatives->filter(function ($alternative) use ($priceCriterion, $budget) {
            $price = $this->priceOf($alternative, $priceCriterion);

            return $price !== null && $price <= $budget;
        })->values();

        if ($candidates->count() < 2) {
            $prices = $alternatives
                ->map(fn ($a) => $this->priceOf($a, $priceCriterion))
                ->filter(fn ($p) => $p !== null)
                ->sort()
                ->values();

            $message = "Hanya {$candidates->count()} iPhone dengan harga sampai Rp "
                . number_format($budget, 0, ',', '.') . '.';

            if ($prices->count() >= 2) {
                $message .= ' Naikkan budget minimal menjadi Rp '
                    . number_format($prices[1], 0, ',', '.') . ' agar ada dua pilihan untuk dibandingkan.';
            }

            throw new DomainException($message);
        }

        // 2. Pastikan nilai iPhone yang lolos lengkap
        $missing = $this->topsis->findMissingScores($candidates, $criteria);

        if (! empty($missing)) {
            throw new DomainException(
                'Data iPhone belum lengkap (' . implode('; ', array_slice($missing, 0, 3)) . '). Hubungi admin.'
            );
        }

        // 3. Bobot akhir = bobot AHP x prioritas, lalu dinormalkan agar jumlahnya 1
        $weightRows = [];
        $total      = 0.0;

        foreach ($criteria as $criterion) {
            $priority = (int) ($priorities[$criterion->id] ?? self::DEFAULT_PRIORITY);
            $priority = max(self::MIN_PRIORITY, min(self::MAX_PRIORITY, $priority));
            $raw      = $criterion->weight * $priority;
            $total   += $raw;

            $weightRows[] = [
                'criterion' => $criterion,
                'ahp'       => $criterion->weight,
                'priority'  => $priority,
                'raw'       => $raw,
            ];
        }

        $finalWeights = [];
        foreach ($weightRows as $index => $row) {
            $weightRows[$index]['final']               = $row['raw'] / $total;
            $finalWeights[$row['criterion']->id] = $row['raw'] / $total;
        }

        // 4. TOPSIS dengan bobot akhir
        $result = $this->topsis->calculate($candidates, $criteria, $finalWeights);

        return [
            'budget'      => $budget,
            'excluded'    => $alternatives->count() - $candidates->count(),
            'weight_rows' => $weightRows,
            'topsis'      => $result,
        ];
    }

    private function priceOf(Alternative $alternative, Criterion $priceCriterion): ?float
    {
        $score = $alternative->scores->firstWhere('criterion_id', $priceCriterion->id);

        return $score ? (float) $score->value : null;
    }
}
