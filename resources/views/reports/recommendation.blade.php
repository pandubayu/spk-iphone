@php
    $fmt        = fn ($v) => number_format($v, 4, ',', '.');
    $pct        = fn ($v) => number_format($v * 100, 2, ',', '.') . '%';
    $t          = $data['topsis'];
    $alts       = $t['alternatives'];
    $crit       = $t['criteria'];
    $n          = $crit->count();
    $bestIndex  = $t['order'][0];
    $best       = $alts[$bestIndex];
    $bestScores = $best->scores->keyBy('criterion_id');

    // Langkah 2 dan 3 memakai bentuk tabel yang sama
    $matrixSteps = [
        ['Langkah 2. Normalisasi Vektor (R)', 'normalized', 'Rumus: r = x / akar(jumlah kuadrat kolom)'],
        ['Langkah 3. Matriks Terbobot (Y)', 'weighted', 'Rumus: y = w x r'],
    ];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rekomendasi iPhone Bekas #{{ $log->id }}</title>
    <style>
        @page { margin: 28px 32px; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 10.5px; color: #1f2937; }
        h1 { font-size: 17px; margin: 0 0 2px; }
        h2 { font-size: 13px; margin: 18px 0 6px; border-bottom: 1px solid #cbd5e1; padding-bottom: 3px; }
        h3 { font-size: 11.5px; margin: 14px 0 3px; }
        p { margin: 3px 0; }
        .muted { color: #6b7280; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 6px; }
        th, td { border: 1px solid #cbd5e1; padding: 4px 5px; }
        th { background: #eef2f7; text-align: left; }
        .r { text-align: right; }
        .c { text-align: center; }
        .best td { background: #dcfce7; font-weight: bold; }
        .box { border: 1px solid #16a34a; background: #f0fdf4; padding: 8px 10px; margin: 8px 0; }
        .pb { page-break-before: always; }
        .toolbar { margin-bottom: 14px; }
        .toolbar button { padding: 6px 14px; font-size: 13px; cursor: pointer; }
        @media print { .toolbar { display: none; } }
    </style>
</head>
<body>

    @if ($mode === 'print')
        <div class="toolbar">
            <button type="button" onclick="window.print()">Cetak / Simpan sebagai PDF</button>
            <a href="{{ route('recommendation.show', $log) }}">Kembali</a>
        </div>
    @endif

    <h1>Laporan Rekomendasi iPhone Bekas</h1>
    <p class="muted">
        Metode AHP-TOPSIS &middot; No. #{{ $log->id }} &middot; dibuat {{ $log->created_at->format('d/m/Y H:i') }} WIB
    </p>

    <h2>1. Ringkasan Input</h2>
    <table>
        <tr>
            <th style="width:35%">Budget maksimal</th>
            <td>Rp {{ number_format($data['budget'], 0, ',', '.') }}</td>
        </tr>
        <tr>
            <th>iPhone yang dipertimbangkan</th>
            <td>
                {{ $alts->count() }} dari {{ $alts->count() + $data['excluded'] }}
                @if ($data['excluded'] > 0)
                    ({{ $data['excluded'] }} iPhone di atas budget tidak diikutkan)
                @endif
            </td>
        </tr>
    </table>

    <h2>2. Rekomendasi Terbaik</h2>
    <div class="box">
        <strong style="font-size:13px;">{{ $best->name }}</strong>
        @if ($best->color) ({{ $best->color }}) @endif
        <br>Nilai preferensi V = <strong>{{ $fmt($t['v'][$bestIndex]) }}</strong>
        <br>
        @foreach ($crit as $c)
            {{ $c->name }}: <strong>{{ $c->formatValue($bestScores[$c->id]->value ?? null) }}</strong>
            @if ($c->unit && $c->unit !== 'Rp') {{ $c->unit }} @endif
            @if (! $loop->last) &middot; @endif
        @endforeach
        @if ($best->description)
            <br><span class="muted">Catatan: {{ $best->description }}</span>
        @endif
    </div>

    <h2>3. Ranking Semua iPhone</h2>
    <table>
        <thead>
            <tr>
                <th class="c">Peringkat</th>
                <th>iPhone</th>
                @foreach ($crit as $c)
                    <th class="r">{{ $c->name }}</th>
                @endforeach
                <th class="r">Nilai V</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($t['order'] as $idx)
                @php
                    $alt    = $alts[$idx];
                    $scores = $alt->scores->keyBy('criterion_id');
                @endphp
                <tr class="{{ $t['ranks'][$idx] === 1 ? 'best' : '' }}">
                    <td class="c">{{ $t['ranks'][$idx] }}</td>
                    <td>{{ $alt->name }}</td>
                    @foreach ($crit as $c)
                        <td class="r">{{ $c->formatValue($scores[$c->id]->value ?? null) }}</td>
                    @endforeach
                    <td class="r">{{ $fmt($t['v'][$idx]) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <h2>4. Bobot yang Dipakai</h2>
    <p class="muted">Bobot akhir = bobot AHP x prioritas pengguna (1-5), lalu dinormalkan sehingga totalnya 100%.</p>
    <table>
        <thead>
            <tr>
                <th>Kriteria</th>
                <th class="c">Tipe</th>
                <th class="r">Bobot AHP</th>
                <th class="c">Prioritas</th>
                <th class="r">Bobot akhir</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($data['weight_rows'] as $row)
                <tr>
                    <td>{{ $row['criterion']->name }}</td>
                    <td class="c">{{ $row['criterion']->type }}</td>
                    <td class="r">{{ $pct($row['ahp']) }}</td>
                    <td class="c">{{ $row['priority'] }}</td>
                    <td class="r">{{ $pct($row['final']) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    {{-- ===== Proses perhitungan ===== --}}
    <div class="pb"></div>
    <h2>5. Proses Perhitungan TOPSIS</h2>

    <h3>Langkah 1. Matriks Keputusan (X)</h3>
    <table>
        <thead>
            <tr>
                <th>iPhone</th>
                @foreach ($crit as $c)
                    <th class="r">{{ $c->code }} {{ $c->name }}<br>({{ $c->type }})</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach ($alts as $i => $alt)
                <tr>
                    <td>{{ $alt->code }}</td>
                    @foreach ($crit as $j => $c)
                        <td class="r">{{ $c->formatValue($t['matrix'][$i][$j]) }}</td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>

    @foreach ($matrixSteps as [$title, $key, $note])
        <h3>{{ $title }}</h3>
        <p class="muted">{{ $note }}</p>
        <table>
            <thead>
                <tr>
                    <th>iPhone</th>
                    @foreach ($crit as $c)
                        <th class="r">{{ $c->code }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($alts as $i => $alt)
                    <tr>
                        <td>{{ $alt->code }}</td>
                        @for ($j = 0; $j < $n; $j++)
                            <td class="r">{{ $fmt($t[$key][$i][$j]) }}</td>
                        @endfor
                    </tr>
                @endforeach
                @if ($key === 'normalized')
                    <tr>
                        <th>Pembagi</th>
                        @for ($j = 0; $j < $n; $j++)
                            <th class="r">{{ $fmt($t['denominators'][$j]) }}</th>
                        @endfor
                    </tr>
                @endif
            </tbody>
        </table>
    @endforeach

    <h3>Langkah 4. Solusi Ideal Positif (A+) dan Negatif (A-)</h3>
    <p class="muted">Benefit: A+ = terbesar, A- = terkecil. Cost: A+ = terkecil, A- = terbesar.</p>
    <table>
        <thead>
            <tr>
                <th>&nbsp;</th>
                @foreach ($crit as $c)
                    <th class="r">{{ $c->code }} ({{ $c->type }})</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>A+</td>
                @for ($j = 0; $j < $n; $j++)
                    <td class="r">{{ $fmt($t['ideal_positive'][$j]) }}</td>
                @endfor
            </tr>
            <tr>
                <td>A-</td>
                @for ($j = 0; $j < $n; $j++)
                    <td class="r">{{ $fmt($t['ideal_negative'][$j]) }}</td>
                @endfor
            </tr>
        </tbody>
    </table>

    <h3>Langkah 5. Jarak dan Nilai Preferensi (V)</h3>
    <p class="muted">V = D- / (D+ + D-). Semakin mendekati 1, semakin dekat ke solusi ideal.</p>
    <table>
        <thead>
            <tr>
                <th>iPhone</th>
                <th class="r">D+</th>
                <th class="r">D-</th>
                <th class="r">V</th>
                <th class="c">Peringkat</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($alts as $i => $alt)
                <tr>
                    <td>{{ $alt->code }} - {{ $alt->name }}</td>
                    <td class="r">{{ $fmt($t['d_plus'][$i]) }}</td>
                    <td class="r">{{ $fmt($t['d_minus'][$i]) }}</td>
                    <td class="r">{{ $fmt($t['v'][$i]) }}</td>
                    <td class="c">{{ $t['ranks'][$i] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <p class="muted" style="margin-top:14px;">
        Dokumen ini dibuat otomatis oleh SPK Pemilihan iPhone Bekas (AHP-TOPSIS). Data iPhone pada project ini
        adalah data contoh untuk keperluan perkuliahan.
    </p>
</body>
</html>
