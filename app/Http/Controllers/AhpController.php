<?php

namespace App\Http\Controllers;

use App\Models\Criterion;
use App\Services\AhpService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AhpController extends Controller
{
    public function __construct(private AhpService $ahp)
    {
    }

    // Tampilkan form + hasil perhitungan dari data yang tersimpan
    public function index()
    {
        $criteria = Criterion::orderBy('id')->get();

        if ($criteria->count() < 2) {
            return redirect()->route('admin.criteria.index')
                ->with('error', 'AHP membutuhkan minimal 2 kriteria.');
        }

        $pairs  = $this->ahp->pairList($criteria);
        $stored = $this->ahp->storedPairValues();

        // nilai awal tiap dropdown: dari database, atau "1" (sama penting) kalau belum ada
        $currentValues = [];
        foreach ($pairs as $pair) {
            $currentValues[$pair['key']] = isset($stored[$pair['key']])
                ? $this->ahp->valueToOption($stored[$pair['key']])
                : '1';
        }

        $isComplete   = $this->ahp->isComplete($criteria, $stored);
        $result       = $isComplete ? $this->ahp->calculate($criteria, $stored) : null;
        $weightsSaved = $result
            ? $this->ahp->weightsMatchSaved($criteria, $result['weights'])
            : false;

        return view('admin.ahp.index', [
            'pairs'         => $pairs,
            'currentValues' => $currentValues,
            'scaleOptions'  => AhpService::scaleOptions(),
            'isComplete'    => $isComplete,
            'result'        => $result,
            'weightsSaved'  => $weightsSaved,
        ]);
    }

    // Terima isian form, hitung, simpan HANYA jika konsisten
    public function store(Request $request)
    {
        $criteria = Criterion::orderBy('id')->get();

        if ($criteria->count() < 2) {
            return redirect()->route('admin.criteria.index')
                ->with('error', 'AHP membutuhkan minimal 2 kriteria.');
        }

        $pairs   = $this->ahp->pairList($criteria);
        $allowed = array_column(AhpService::scaleOptions(), 'value');

        // validasi: setiap pasangan wajib dipilih dan harus nilai skala Saaty yang sah
        $rules      = ['pairs' => ['required', 'array']];
        $attributes = [];

        foreach ($pairs as $pair) {
            $rules["pairs.{$pair['key']}"]      = ['required', Rule::in($allowed)];
            $attributes["pairs.{$pair['key']}"] = "Perbandingan {$pair['a']->name} dan {$pair['b']->name}";
        }

        $validated = $request->validate($rules, [
            'required' => ':attribute wajib dipilih.',
            'in'       => ':attribute tidak valid.',
        ], $attributes);

        // ubah pilihan teks ('1/3') menjadi angka (0.3333)
        $submitted = [];
        foreach ($pairs as $pair) {
            $submitted[$pair['key']] = $this->ahp->optionToValue($validated['pairs'][$pair['key']]);
        }

        $result = $this->ahp->calculate($criteria, $submitted);

        // tidak konsisten: JANGAN simpan, kembalikan ke form dengan isian tetap utuh
        if (! $result['is_consistent']) {
            return back()->withInput()->with('ahp_failed', [
                'cr'     => $result['cr'],
                'ci'     => $result['ci'],
                'lambda' => $result['lambda_max'],
            ]);
        }

        $this->ahp->saveResult($criteria, $submitted, $result['weights']);

        return redirect()->route('admin.ahp.index')
            ->with('success', 'Perbandingan disimpan. Matriks konsisten (CR = '
                . number_format($result['cr'], 4, ',', '.') . ') dan bobot kriteria sudah diperbarui.');
    }
}
