<?php

namespace App\Http\Controllers;

use App\Models\Criterion;
use App\Models\RecommendationLog;
use App\Models\Score;
use App\Services\RecommendationService;
use DomainException;
use Illuminate\Http\Request;

class RecommendationController extends Controller
{
    public function __construct(private RecommendationService $service)
    {
    }

    // Halaman form: budget + prioritas
    public function index()
    {
        $problem  = $this->service->readinessProblem();
        $criteria = Criterion::orderBy('id')->get();

        // rentang harga iPhone di sistem (sebagai petunjuk mengisi budget)
        $priceRange = null;
        if (! $problem) {
            $priceCriterion = $this->service->priceCriterion($criteria);
            $prices         = Score::where('criterion_id', $priceCriterion->id)->pluck('value');
            $priceRange     = ['min' => $prices->min(), 'max' => $prices->max()];
        }

        return view('user.index', compact('problem', 'criteria', 'priceRange'));
    }

    // Terima form, hitung, simpan riwayat, lalu arahkan ke halaman hasil
    public function store(Request $request)
    {
        $criteria = Criterion::orderBy('id')->get();

        $rules      = [
            'budget'     => ['required', 'integer', 'min:1', 'max:1000000000'],
            'priorities' => ['required', 'array'],
        ];
        $attributes = ['budget' => 'Budget'];

        foreach ($criteria as $criterion) {
            $rules["priorities.{$criterion->id}"]      = ['required', 'integer', 'between:1,5'];
            $attributes["priorities.{$criterion->id}"] = "Prioritas {$criterion->name}";
        }

        $validated = $request->validate($rules, [
            'required'        => ':attribute wajib diisi.',
            'integer'         => ':attribute harus berupa bilangan bulat.',
            'min.numeric'     => ':attribute minimal :min.',
            'max.numeric'     => ':attribute maksimal :max.',
            'between.numeric' => ':attribute harus antara :min sampai :max.',
        ], $attributes);

        try {
            $data = $this->service->recommend((int) $validated['budget'], $validated['priorities']);
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        // ringkasan hasil untuk riwayat (dipakai laporan admin di Tahap 12)
        $topsis  = $data['topsis'];
        $results = [];
        foreach ($topsis['order'] as $index) {
            $alternative = $topsis['alternatives'][$index];
            $results[]   = [
                'rank' => $topsis['ranks'][$index],
                'code' => $alternative->code,
                'name' => $alternative->name,
                'v'    => $topsis['v'][$index],
            ];
        }

        $weightRows = array_map(fn ($row) => [
            'code'     => $row['criterion']->code,
            'name'     => $row['criterion']->name,
            'ahp'      => $row['ahp'],
            'priority' => $row['priority'],
            'final'    => $row['final'],
        ], $data['weight_rows']);

        $log = RecommendationLog::create([
            'budget'  => $validated['budget'],
            'weights' => [
                'priorities' => $validated['priorities'], // dipakai untuk menghitung ulang halaman hasil
                'rows'       => $weightRows,
            ],
            'results' => $results,
        ]);

        // redirect agar refresh halaman tidak mengirim ulang form
        return redirect()->route('recommendation.show', $log);
    }

    // Halaman hasil: dihitung ulang dari budget + prioritas yang tersimpan
    public function show(RecommendationLog $log)
    {
        try {
            $data = $this->service->recommend((int) $log->budget, $log->weights['priorities'] ?? []);
        } catch (DomainException $e) {
            return redirect()->route('home')
                ->with('error', 'Rekomendasi ini tidak bisa ditampilkan. ' . $e->getMessage());
        }

        return view('user.result', ['data' => $data, 'log' => $log]);
    }
}
