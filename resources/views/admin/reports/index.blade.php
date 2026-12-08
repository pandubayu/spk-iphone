@extends('layouts.admin')

@section('title', 'Laporan')

@section('content')
    @php $fmt = fn ($v) => number_format($v, 4, ',', '.'); @endphp

    <h4 class="mb-3">Laporan Rekomendasi</h4>

    {{-- Ringkasan --}}
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <div class="text-muted">Total rekomendasi dibuat</div>
                    <div class="fs-3 fw-bold">{{ $total }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <div class="text-muted">Rata-rata budget pengguna</div>
                    <div class="fs-3 fw-bold">
                        {{ $total > 0 ? 'Rp ' . number_format($averageBudget, 0, ',', '.') : '-' }}
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <div class="text-muted">iPhone paling sering peringkat 1</div>
                    <div class="fs-5 fw-bold">{{ $topPick['name'] ?? '-' }}</div>
                    @if ($topPick)
                        <div class="small text-muted">{{ $topPick['count'] }} kali</div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Riwayat --}}
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white fw-semibold">Riwayat Rekomendasi</div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Waktu</th>
                        <th class="text-end">Budget</th>
                        <th class="text-center">Prioritas (C1-C5)</th>
                        <th class="text-center">iPhone dinilai</th>
                        <th>Peringkat 1</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($logs as $log)
                        @php
                            $top        = $log->results[0] ?? null;
                            $priorities = $log->weights['priorities'] ?? [];
                        @endphp
                        <tr>
                            <td>{{ $log->id }}</td>
                            <td>{{ $log->created_at->format('d/m/Y H:i') }}</td>
                            <td class="text-end">Rp {{ number_format($log->budget, 0, ',', '.') }}</td>
                            <td class="text-center">{{ implode(' - ', array_values($priorities)) }}</td>
                            <td class="text-center">{{ count($log->results ?? []) }}</td>
                            <td>
                                @if ($top)
                                    {{ $top['name'] }}
                                    <span class="text-muted small">(V {{ $fmt($top['v']) }})</span>
                                @else
                                    -
                                @endif
                            </td>
                            <td class="text-center text-nowrap">
                                <a href="{{ route('recommendation.show', $log) }}" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-eye"></i> Lihat
                                </a>
                                <a href="{{ route('recommendation.pdf', $log) }}" class="btn btn-sm btn-outline-danger">
                                    <i class="bi bi-file-earmark-pdf"></i> PDF
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">
                                Belum ada rekomendasi. Riwayat muncul setelah pengguna memakai halaman utama.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">
        {{ $logs->links() }}
    </div>
@endsection
