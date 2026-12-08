<?php

namespace App\Http\Controllers;

use App\Models\RecommendationLog;
use App\Services\RecommendationService;
use Barryvdh\DomPDF\Facade\Pdf;
use DomainException;

class ReportController extends Controller
{
    public function __construct(private RecommendationService $service)
    {
    }

    // ADMIN: daftar riwayat rekomendasi + ringkasan
    public function index()
    {
        $logs          = RecommendationLog::latest()->paginate(10);
        $total         = RecommendationLog::count();
        $averageBudget = (float) RecommendationLog::avg('budget');

        // iPhone yang paling sering menjadi peringkat 1
        $counts = RecommendationLog::all(['results'])
            ->map(fn ($log) => $log->results[0]['name'] ?? null)
            ->filter()
            ->countBy()
            ->sortDesc();

        $topPick = $counts->isEmpty()
            ? null
            : ['name' => $counts->keys()->first(), 'count' => $counts->first()];

        return view('admin.reports.index', compact('logs', 'total', 'averageBudget', 'topPick'));
    }

    // PUBLIK: unduh PDF
    public function pdf(RecommendationLog $log)
    {
        try {
            $data = $this->service->recommend((int) $log->budget, $log->weights['priorities'] ?? []);
        } catch (DomainException $e) {
            return redirect()->route('home')
                ->with('error', 'PDF tidak bisa dibuat. ' . $e->getMessage());
        }

        $pdf = Pdf::loadView('reports.recommendation', [
            'data' => $data,
            'log'  => $log,
            'mode' => 'pdf',
        ])
            ->setPaper('a4', 'portrait')
            ->setOption(['defaultFont' => 'DejaVu Sans']);

        return $pdf->download('rekomendasi-iphone-' . $log->id . '.pdf');
    }

    // PUBLIK: halaman cetak (dibuka di browser, lalu Ctrl+P atau Save as PDF)
    public function print(RecommendationLog $log)
    {
        try {
            $data = $this->service->recommend((int) $log->budget, $log->weights['priorities'] ?? []);
        } catch (DomainException $e) {
            return redirect()->route('home')
                ->with('error', 'Halaman cetak tidak bisa dibuat. ' . $e->getMessage());
        }

        return view('reports.recommendation', [
            'data' => $data,
            'log'  => $log,
            'mode' => 'print',
        ]);
    }
}
