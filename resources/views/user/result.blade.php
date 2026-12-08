@extends('layouts.public')

@section('title', 'Hasil Rekomendasi')

@section('content')
    @php
        $fmt        = fn ($v) => number_format($v, 4, ',', '.');
        $pct        = fn ($v) => number_format($v * 100, 2, ',', '.') . '%';
        $t          = $data['topsis'];
        $alts       = $t['alternatives'];
        $crit       = $t['criteria'];
        $bestIndex  = $t['order'][0];
        $best       = $alts[$bestIndex];
        $bestScores = $best->scores->keyBy('criterion_id');
    @endphp

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h4 class="mb-0">Hasil Rekomendasi</h4>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('recommendation.pdf', $log) }}" class="btn btn-danger btn-sm">
                <i class="bi bi-file-earmark-pdf me-1"></i> Unduh PDF
            </a>
            <a href="{{ route('recommendation.print', $log) }}" target="_blank" class="btn btn-outline-dark btn-sm">
                <i class="bi bi-printer me-1"></i> Cetak
            </a>
            <a href="{{ route('home') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Ubah budget / prioritas
            </a>
        </div>
    </div>

    {{-- Ringkasan input --}}
    <div class="alert alert-info">
        Budget: <strong>Rp {{ number_format($data['budget'], 0, ',', '.') }}</strong> &middot;
        iPhone yang dipertimbangkan: <strong>{{ $alts->count() }}</strong>
        dari {{ $alts->count() + $data['excluded'] }}
        @if ($data['excluded'] > 0)
            ({{ $data['excluded'] }} iPhone di atas budget tidak diikutkan)
        @endif
    </div>

    {{-- Rekomendasi utama --}}
    <div class="card border-success shadow-sm mb-4">
        <div class="card-header bg-success text-white fw-semibold">
            <i class="bi bi-trophy me-1"></i> Rekomendasi Terbaik
        </div>
        <div class="card-body">
            <h4 class="mb-1">{{ $best->name }}
                @if ($best->color)
                    <small class="text-muted fs-6">({{ $best->color }})</small>
                @endif
            </h4>
            <p class="mb-3">Nilai preferensi V = <strong>{{ $fmt($t['v'][$bestIndex]) }}</strong></p>

            <div class="row g-2">
                @foreach ($crit as $c)
                    <div class="col-6 col-md">
                        <div class="border rounded p-2 text-center h-100">
                            <div class="small text-muted">{{ $c->name }}</div>
                            <div class="fw-semibold">{{ $c->formatValue($bestScores[$c->id]->value ?? null) }}
                                @if ($c->unit && $c->unit !== 'Rp')
                                    <small class="text-muted fw-normal">{{ $c->unit }}</small>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            @if ($best->description)
                <p class="small text-muted mt-3 mb-0">Catatan: {{ $best->description }}</p>
            @endif
        </div>
    </div>

    {{-- Ranking semua iPhone --}}
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white fw-semibold">Ranking Semua iPhone</div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="text-center">Peringkat</th>
                        <th>iPhone</th>
                        @foreach ($crit as $c)
                            <th class="text-end">{{ $c->name }}</th>
                        @endforeach
                        <th class="text-end">Nilai V</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($t['order'] as $idx)
                        @php
                            $alt    = $alts[$idx];
                            $scores = $alt->scores->keyBy('criterion_id');
                        @endphp
                        <tr class="{{ $t['ranks'][$idx] === 1 ? 'table-success' : '' }}">
                            <td class="text-center fw-bold">{{ $t['ranks'][$idx] }}</td>
                            <td>{{ $alt->name }}</td>
                            @foreach ($crit as $c)
                                <td class="text-end">{{ $c->formatValue($scores[$c->id]->value ?? null) }}</td>
                            @endforeach
                            <td class="text-end fw-bold">{{ $fmt($t['v'][$idx]) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Bobot yang dipakai --}}
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white fw-semibold">Bobot yang Dipakai</div>
        <div class="card-body small text-muted pb-0">
            Bobot akhir = bobot AHP &times; prioritasmu, lalu dinormalkan sehingga totalnya 100%.
        </div>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Kriteria</th>
                        <th class="text-end">Bobot AHP</th>
                        <th class="text-center">Prioritasmu (1-5)</th>
                        <th class="text-end">Bobot akhir</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($data['weight_rows'] as $row)
                        <tr>
                            <td>{{ $row['criterion']->name }}</td>
                            <td class="text-end">{{ $pct($row['ahp']) }}</td>
                            <td class="text-center">{{ $row['priority'] }}</td>
                            <td class="text-end fw-semibold">{{ $pct($row['final']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Proses perhitungan (dilipat) --}}
    <button class="btn btn-outline-primary mb-3" type="button"
            data-bs-toggle="collapse" data-bs-target="#topsisSteps" aria-expanded="false" aria-controls="topsisSteps">
        <i class="bi bi-calculator me-1"></i> Lihat proses perhitungan langkah demi langkah
    </button>

    <div class="collapse" id="topsisSteps">
        @include('partials.topsis-steps', ['result' => $t])
    </div>
@endsection
