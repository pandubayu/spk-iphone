@extends('layouts.admin')

@section('title', 'Analisis Sensitivitas')

@section('content')
    @php
        $pct = fn ($v) => number_format($v * 100, 1, ',', '.') . '%';
    @endphp

    <h4 class="mb-3">Analisis Sensitivitas Bobot</h4>

    <div class="alert alert-info">
        <i class="bi bi-info-circle me-1"></i>
        Bobot satu kriteria diubah <strong>&minus;50%, &minus;20%, +20%, dan +50%</strong>, sedangkan bobot kriteria lain
        disesuaikan proporsional agar total tetap 100%. Setiap skenario dihitung ulang dengan TOPSIS.
        Jika peringkat 1 jarang berubah, rekomendasi dianggap <strong>stabil</strong>.
    </div>

    @if (! empty($missing))
        <div class="alert alert-danger">
            <i class="bi bi-x-octagon me-1"></i>
            <strong>Analisis belum bisa dijalankan karena ada nilai yang kosong:</strong>
            <ul class="mb-1 mt-2">
                @foreach ($missing as $item)
                    <li>{{ $item }}</li>
                @endforeach
            </ul>
            Lengkapi lewat menu <strong>Data iPhone &gt; Edit</strong>.
        </div>
    @else
        @php
            $alts      = $analysis['alternatives'];
            $crit      = $analysis['criteria'];
            $scenarios = $analysis['scenarios'];
            $base      = $scenarios[0];
            $critById  = $crit->keyBy('id');
            $baseTop   = $alts[$analysis['base_top']];
        @endphp

        {{-- Ringkasan --}}
        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-body">
                        <div class="text-muted">Peringkat 1 pada bobot dasar (AHP)</div>
                        <div class="fs-5 fw-bold">{{ $baseTop->code }} - {{ $baseTop->name }}</div>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-body">
                        <div class="text-muted">Stabilitas peringkat 1</div>
                        <div class="fs-5 fw-bold">
                            Tetap {{ $baseTop->code }} pada {{ $analysis['top_stable'] }} dari {{ $analysis['total'] }} skenario
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Tabel skenario --}}
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-white fw-semibold">Peringkat tiap iPhone pada setiap skenario</div>
            <div class="card-body small text-muted pb-0">
                Sel <span class="badge text-bg-success">hijau</span> = naik peringkat dibanding bobot dasar,
                <span class="badge text-bg-danger">merah</span> = turun peringkat.
                Kolom bobot menampilkan bobot yang dipakai pada skenario tersebut.
            </div>
            <div class="table-responsive">
                <table class="table table-bordered table-sm align-middle text-center mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th class="text-start">Skenario</th>
                            @foreach ($crit as $c)
                                <th>Bobot {{ $c->code }}</th>
                            @endforeach
                            @foreach ($alts as $alt)
                                <th title="{{ $alt->name }}">{{ $alt->code }}</th>
                            @endforeach
                            <th>Peringkat 1</th>
                            <th>iPhone berubah</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($scenarios as $index => $s)
                            <tr class="{{ $index === 0 ? 'table-primary fw-semibold' : '' }}">
                                <td class="text-start text-nowrap">
                                    @if ($index === 0)
                                        Dasar (bobot AHP)
                                    @else
                                        @php $changedCriterion = $critById[$s['criterion_id']]; @endphp
                                        {{ $changedCriterion->code }} {{ $changedCriterion->name }}
                                        <span class="badge text-bg-{{ $s['delta'] > 0 ? 'primary' : 'secondary' }}">
                                            {{ $s['delta'] > 0 ? '+' : '&minus;' }}{!! '' !!}{{ number_format(abs($s['delta']) * 100, 0) }}%
                                        </span>
                                    @endif
                                </td>

                                @foreach ($crit as $c)
                                    <td class="{{ $index > 0 && $c->id === $s['criterion_id'] ? 'fw-bold' : '' }}">
                                        {{ $pct($s['weights'][$c->id]) }}
                                    </td>
                                @endforeach

                                @foreach ($alts as $i => $alt)
                                    @php
                                        $rank  = $s['ranks'][$i];
                                        $was   = $base['ranks'][$i];
                                        $class = $rank < $was ? 'table-success' : ($rank > $was ? 'table-danger' : '');
                                    @endphp
                                    <td class="{{ $class }}">
                                        {{ $rank }}
                                        @if ($rank < $was) <span>&uarr;</span> @elseif ($rank > $was) <span>&darr;</span> @endif
                                    </td>
                                @endforeach

                                <td>
                                    <span class="badge text-bg-{{ $s['top_same'] ? 'success' : 'warning' }}">
                                        {{ $alts[$s['top_index']]->code }}
                                    </span>
                                </td>
                                <td>{{ $index === 0 ? '-' : $s['changed'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Rentang peringkat --}}
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white fw-semibold">Rentang peringkat tiap iPhone (seluruh skenario)</div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>iPhone</th>
                            <th class="text-center">Peringkat dasar</th>
                            <th class="text-center">Terbaik</th>
                            <th class="text-center">Terburuk</th>
                            <th class="text-center">Selisih</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($alts as $i => $alt)
                            @php $range = $analysis['rank_range'][$i]; @endphp
                            <tr>
                                <td>{{ $alt->code }} - {{ $alt->name }}</td>
                                <td class="text-center fw-semibold">{{ $base['ranks'][$i] }}</td>
                                <td class="text-center">{{ $range['min'] }}</td>
                                <td class="text-center">{{ $range['max'] }}</td>
                                <td class="text-center">{{ $range['max'] - $range['min'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endsection
