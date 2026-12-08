<?php

namespace App\Http\Controllers;

use App\Models\Alternative;
use App\Models\Criterion;
use App\Services\SensitivityService;
use App\Services\TopsisService;

class SensitivityController extends Controller
{
    public function __construct(
        private SensitivityService $sensitivity,
        private TopsisService $topsis
    ) {
    }

    public function index()
    {
        $criteria     = Criterion::orderBy('id')->get();
        $alternatives = Alternative::with('scores')->orderBy('id')->get();

        // syarat minimal data (sama seperti halaman TOPSIS)
        if ($criteria->count() < 2) {
            return redirect()->route('admin.criteria.index')
                ->with('error', 'Analisis sensitivitas membutuhkan minimal 2 kriteria.');
        }

        if ($alternatives->count() < 2) {
            return redirect()->route('admin.alternatives.index')
                ->with('error', 'Analisis sensitivitas membutuhkan minimal 2 iPhone.');
        }

        $weights = $criteria->pluck('weight', 'id')->all();

        if (array_sum($weights) <= 0) {
            return redirect()->route('admin.ahp.index')
                ->with('warning', 'Bobot kriteria belum tersedia. Hitung dan simpan bobot AHP terlebih dahulu.');
        }

        $missing = $this->topsis->findMissingScores($alternatives, $criteria);

        if (! empty($missing)) {
            return view('admin.sensitivity.index', ['missing' => $missing, 'analysis' => null]);
        }

        $analysis = $this->sensitivity->analyze($alternatives, $criteria, $weights);

        return view('admin.sensitivity.index', ['missing' => [], 'analysis' => $analysis]);
    }
}
