@extends('layouts.admin')

@section('title', 'Perhitungan TOPSIS')

@section('content')
    @php $fmt = fn ($v) => number_format($v, 4, ',', '.'); @endphp

    <h4 class="mb-3">Perhitungan TOPSIS</h4>

    {{-- Data belum lengkap --}}
    @if (! empty($missing))
        <div class="alert alert-danger">
            <i class="bi bi-x-octagon me-1"></i>
            <strong>Perhitungan belum bisa dijalankan karena ada nilai yang kosong:</strong>
            <ul class="mb-1 mt-2">
                @foreach ($missing as $item)
                    <li>{{ $item }}</li>
                @endforeach
            </ul>
            Lengkapi lewat menu <strong>Data iPhone &gt; Edit</strong>, lalu buka halaman ini lagi.
        </div>
    @else
        @php
            $alts = $result['alternatives'];
            $best = $alts[$result['order'][0]];
        @endphp

        {{-- Hasil akhir --}}
        <div class="alert alert-success d-flex align-items-center">
            <i class="bi bi-trophy fs-3 me-3"></i>
            <div>
                Rekomendasi terbaik: <strong>{{ $best->code }} - {{ $best->name }}</strong>
                dengan nilai preferensi V = <strong>{{ $fmt($result['v'][$result['order'][0]]) }}</strong>
                <div class="small text-muted">
                    Bobot kriteria berasal dari hasil AHP yang tersimpan. V mendekati 1 berarti mendekati solusi ideal.
                </div>
            </div>
        </div>

        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-white fw-semibold">Hasil Akhir: Ranking iPhone</div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="text-center" style="width:100px">Peringkat</th>
                            <th>Kode</th>
                            <th>iPhone</th>
                            <th class="text-end">D+</th>
                            <th class="text-end">D&minus;</th>
                            <th class="text-end">Nilai V</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($result['order'] as $idx)
                            @php $alt = $alts[$idx]; @endphp
                            <tr class="{{ $result['ranks'][$idx] === 1 ? 'table-success' : '' }}">
                                <td class="text-center fw-bold">{{ $result['ranks'][$idx] }}</td>
                                <td><span class="badge text-bg-secondary">{{ $alt->code }}</span></td>
                                <td>{{ $alt->name }}</td>
                                <td class="text-end">{{ $fmt($result['d_plus'][$idx]) }}</td>
                                <td class="text-end">{{ $fmt($result['d_minus'][$idx]) }}</td>
                                <td class="text-end fw-bold">{{ $fmt($result['v'][$idx]) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <h5 class="mb-3">Proses Perhitungan Langkah demi Langkah</h5>

        @include('partials.topsis-steps', ['result' => $result])
    @endif
@endsection
