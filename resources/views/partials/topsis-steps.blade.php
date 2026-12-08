@php
    $fmt  = fn ($v) => number_format($v, 4, ',', '.');
    $alts = $result['alternatives'];
    $crit = $result['criteria'];
    $m    = $alts->count();
    $n    = $crit->count();
@endphp

{{-- Langkah 1 --}}
<div class="card shadow-sm border-0 mb-3">
    <div class="card-header bg-white fw-semibold">Langkah 1. Matriks Keputusan (X)</div>
    <div class="table-responsive">
        <table class="table table-bordered table-sm text-end mb-0">
            <thead class="table-light">
                <tr>
                    <th class="text-start">iPhone</th>
                    @foreach ($crit as $c)
                        <th>{{ $c->code }}<br><small class="fw-normal">{{ $c->name }}</small></th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($alts as $i => $alt)
                    <tr>
                        <th class="text-start">{{ $alt->code }} - {{ $alt->name }}</th>
                        @foreach ($crit as $j => $c)
                            <td>{{ $c->formatValue($result['matrix'][$i][$j]) }}</td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
            <tfoot class="table-light">
                <tr>
                    <td class="text-start fw-semibold">Tipe</td>
                    @foreach ($crit as $c)
                        <td>
                            <span class="badge text-bg-{{ $c->isCost() ? 'danger' : 'success' }}">{{ $c->type }}</span>
                        </td>
                    @endforeach
                </tr>
                <tr>
                    <td class="text-start fw-semibold">Bobot (w)</td>
                    @foreach ($crit as $j => $c)
                        <td>{{ $fmt($result['weights'][$j]) }}</td>
                    @endforeach
                </tr>
            </tfoot>
        </table>
    </div>
</div>

{{-- Langkah 2 --}}
<div class="card shadow-sm border-0 mb-3">
    <div class="card-header bg-white fw-semibold">Langkah 2. Normalisasi Vektor (R)</div>
    <div class="card-body small text-muted pb-0">
        Rumus: r = x / &radic;(&Sigma; x&sup2;). Pembagi dihitung per kolom (kriteria).
    </div>
    <div class="table-responsive">
        <table class="table table-bordered table-sm text-end mb-0">
            <thead class="table-light">
                <tr>
                    <th class="text-start">iPhone</th>
                    @foreach ($crit as $c)
                        <th>{{ $c->code }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($alts as $i => $alt)
                    <tr>
                        <th class="text-start">{{ $alt->code }}</th>
                        @for ($j = 0; $j < $n; $j++)
                            <td>{{ $fmt($result['normalized'][$i][$j]) }}</td>
                        @endfor
                    </tr>
                @endforeach
            </tbody>
            <tfoot class="table-light">
                <tr>
                    <td class="text-start fw-semibold">Pembagi &radic;(&Sigma; x&sup2;)</td>
                    @for ($j = 0; $j < $n; $j++)
                        <td>{{ $fmt($result['denominators'][$j]) }}</td>
                    @endfor
                </tr>
            </tfoot>
        </table>
    </div>
</div>

{{-- Langkah 3 --}}
<div class="card shadow-sm border-0 mb-3">
    <div class="card-header bg-white fw-semibold">Langkah 3. Matriks Ternormalisasi Terbobot (Y)</div>
    <div class="card-body small text-muted pb-0">Rumus: y = w &times; r.</div>
    <div class="table-responsive">
        <table class="table table-bordered table-sm text-end mb-0">
            <thead class="table-light">
                <tr>
                    <th class="text-start">iPhone</th>
                    @foreach ($crit as $c)
                        <th>{{ $c->code }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($alts as $i => $alt)
                    <tr>
                        <th class="text-start">{{ $alt->code }}</th>
                        @for ($j = 0; $j < $n; $j++)
                            <td>{{ $fmt($result['weighted'][$i][$j]) }}</td>
                        @endfor
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

{{-- Langkah 4 --}}
<div class="card shadow-sm border-0 mb-3">
    <div class="card-header bg-white fw-semibold">Langkah 4. Solusi Ideal Positif (A+) dan Negatif (A&minus;)</div>
    <div class="card-body small text-muted pb-0">
        Kriteria <strong>benefit</strong>: A+ = nilai terbesar, A&minus; = nilai terkecil.
        Kriteria <strong>cost</strong>: A+ = nilai terkecil, A&minus; = nilai terbesar.
    </div>
    <div class="table-responsive">
        <table class="table table-bordered table-sm text-end mb-0">
            <thead class="table-light">
                <tr>
                    <th class="text-start">&nbsp;</th>
                    @foreach ($crit as $c)
                        <th>
                            {{ $c->code }}<br>
                            <span class="badge text-bg-{{ $c->isCost() ? 'danger' : 'success' }}">{{ $c->type }}</span>
                        </th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                <tr>
                    <th class="text-start">A+ (ideal positif)</th>
                    @for ($j = 0; $j < $n; $j++)
                        <td>{{ $fmt($result['ideal_positive'][$j]) }}</td>
                    @endfor
                </tr>
                <tr>
                    <th class="text-start">A&minus; (ideal negatif)</th>
                    @for ($j = 0; $j < $n; $j++)
                        <td>{{ $fmt($result['ideal_negative'][$j]) }}</td>
                    @endfor
                </tr>
            </tbody>
        </table>
    </div>
</div>

{{-- Langkah 5 --}}
<div class="card shadow-sm border-0 mb-3">
    <div class="card-header bg-white fw-semibold">Langkah 5. Jarak ke Solusi Ideal dan Nilai Preferensi (V)</div>
    <div class="card-body small text-muted pb-0">
        D+ = &radic;(&Sigma; (y &minus; A+)&sup2;), D&minus; = &radic;(&Sigma; (y &minus; A&minus;)&sup2;),
        V = D&minus; / (D+ + D&minus;).
    </div>
    <div class="table-responsive">
        <table class="table table-bordered table-sm text-end mb-0">
            <thead class="table-light">
                <tr>
                    <th class="text-start">iPhone</th>
                    <th>D+</th>
                    <th>D&minus;</th>
                    <th>D+ + D&minus;</th>
                    <th>V</th>
                    <th class="text-center">Peringkat</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($alts as $i => $alt)
                    <tr>
                        <th class="text-start">{{ $alt->code }} - {{ $alt->name }}</th>
                        <td>{{ $fmt($result['d_plus'][$i]) }}</td>
                        <td>{{ $fmt($result['d_minus'][$i]) }}</td>
                        <td>{{ $fmt($result['d_plus'][$i] + $result['d_minus'][$i]) }}</td>
                        <td class="fw-bold">{{ $fmt($result['v'][$i]) }}</td>
                        <td class="text-center">{{ $result['ranks'][$i] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
