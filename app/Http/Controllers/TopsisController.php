<?php

namespace App\Http\Controllers;

use App\Models\Alternative;
use App\Models\Criterion;
use App\Services\TopsisService;

class TopsisController extends Controller
{
    public function __construct(private TopsisService $topsis)
    {
    }

    public function index()
    {
        $criteria     = Criterion::orderBy('id')->get();
        $alternatives = Alternative::with('scores')->orderBy('id')->get();

        // syarat minimal data
        if ($criteria->count() < 2) {
            return redirect()->route('admin.criteria.index')
                ->with('error', 'TOPSIS membutuhkan minimal 2 kriteria.');
        }

        if ($alternatives->count() < 2) {
            return redirect()->route('admin.alternatives.index')
                ->with('error', 'TOPSIS membutuhkan minimal 2 iPhone untuk diranking.');
        }

        // bobot diambil dari hasil AHP yang tersimpan di tabel criteria
        $weights = $criteria->pluck('weight', 'id')->all();

        if (array_sum($weights) <= 0) {
            return redirect()->route('admin.ahp.index')
                ->with('warning', 'Bobot kriteria belum tersedia. Hitung dan simpan bobot AHP terlebih dahulu.');
        }

        // semua nilai harus lengkap
        $missing = $this->topsis->findMissingScores($alternatives, $criteria);

        if (! empty($missing)) {
            return view('admin.topsis.index', ['missing' => $missing, 'result' => null]);
        }

        $result = $this->topsis->calculate($alternatives, $criteria, $weights);

        return view('admin.topsis.index', ['missing' => [], 'result' => $result]);
    }
}
