@extends('layouts.admin')

@section('title', 'Perbandingan AHP')

@section('content')
    @php $fmt = fn ($v) => number_format($v, 4, ',', '.'); @endphp

    <h4 class="mb-3">Perbandingan Berpasangan AHP</h4>

    {{-- Pesan gagal karena tidak konsisten --}}
    @if (session('ahp_failed'))
        @php $failed = session('ahp_failed'); @endphp
        <div class="alert alert-danger">
            <i class="bi bi-x-octagon me-1"></i>
            <strong>Matriks TIDAK konsisten, tidak disimpan.</strong><br>
            &lambda;max = {{ $fmt($failed['lambda']) }},
            CI = {{ $fmt($failed['ci']) }},
            <strong>CR = {{ $fmt($failed['cr']) }}</strong> (syarat: CR &le; 0,1).<br>
            Tinjau kembali pilihanmu. Biasanya ada perbandingan yang saling bertentangan
            (contoh: A &gt; B, B &gt; C, tetapi C &gt; A). Perkecil selisih nilai yang ekstrem, lalu coba lagi.
            Bobot yang tersimpan di database tetap yang lama.
        </div>
    @endif

    {{-- Panduan skala Saaty --}}
    <div class="card shadow-sm border-0 mb-3">
        <div class="card-header bg-white fw-semibold">Cara mengisi (skala Saaty)</div>
        <div class="card-body small">
            <p class="mb-2">
                Untuk setiap baris, tentukan: <strong>kriteria A dibanding kriteria B, mana yang lebih penting bagi pembeli iPhone bekas, dan seberapa besar?</strong>
            </p>
            <div class="table-responsive">
                <table class="table table-sm table-bordered mb-2">
                    <thead class="table-light">
                        <tr><th style="width:90px">Nilai</th><th>Arti</th></tr>
                    </thead>
                    <tbody>
                        <tr><td>1</td><td>Sama penting</td></tr>
                        <tr><td>3</td><td>A sedikit lebih penting dari B</td></tr>
                        <tr><td>5</td><td>A lebih penting dari B</td></tr>
                        <tr><td>7</td><td>A sangat lebih penting dari B</td></tr>
                        <tr><td>9</td><td>A mutlak lebih penting dari B</td></tr>
                        <tr><td>2, 4, 6, 8</td><td>Nilai tengah di antara dua nilai di atas</td></tr>
                        <tr><td>1/3, 1/5, 1/7, 1/9, ...</td><td>Kebalikannya: <strong>B</strong> yang lebih penting dari A</td></tr>
                    </tbody>
                </table>
            </div>
            <span class="text-muted">Isi 10 pasang saja. Sisi kebalikannya (B dibanding A) dihitung otomatis sistem.</span>
        </div>
    </div>

    {{-- Form perbandingan --}}
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white fw-semibold">Form Perbandingan ({{ count($pairs) }} pasang)</div>
        <div class="card-body">

            @unless ($isComplete)
                <div class="alert alert-info">
                    <i class="bi bi-info-circle me-1"></i>
                    Sebagian pasangan belum pernah disimpan (misalnya karena ada kriteria baru), jadi diisi
                    "1 - sama penting" sementara. Atur pilihan yang sesuai lalu simpan.
                </div>
            @endunless

            <form action="{{ route('admin.ahp.store') }}" method="POST" novalidate>
                @csrf

                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead class="table-light">
                            <tr>
                                <th style="width:40px">#</th>
                                <th>Kriteria A</th>
                                <th>Perbandingan A terhadap B</th>
                                <th>Kriteria B</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($pairs as $pair)
                                @php
                                    $field   = 'pairs.' . $pair['key'];
                                    $current = (string) old($field, $currentValues[$pair['key']]);
                                @endphp
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>
                                        <span class="badge text-bg-secondary">{{ $pair['a']->code }}</span>
                                        {{ $pair['a']->name }}
                                    </td>
                                    <td style="min-width:320px">
                                        <select name="pairs[{{ $pair['key'] }}]"
                                                class="form-select @error($field) is-invalid @enderror">
                                            @foreach ($scaleOptions as $option)
                                                <option value="{{ $option['value'] }}" @selected($current === $option['value'])>
                                                    {{ $option['label'] }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td>
                                        <span class="badge text-bg-secondary">{{ $pair['b']->code }}</span>
                                        {{ $pair['b']->name }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-calculator me-1"></i> Hitung &amp; Simpan Bobot
                </button>
            </form>
        </div>
    </div>

    {{-- Hasil perhitungan (dari data yang tersimpan di database) --}}
    @if ($result)
        @php
            $items = $result['criteria'];
            $n     = $result['n'];
        @endphp

        <h5 class="mb-3">Hasil Perhitungan AHP</h5>

        @if ($weightsSaved)
            <div class="alert alert-success">
                <i class="bi bi-check-circle me-1"></i> Bobot di bawah ini sudah tersimpan di data kriteria.
            </div>
        @else
            <div class="alert alert-warning">
                <i class="bi bi-exclamation-circle me-1"></i>
                Bobot di bawah ini baru hasil hitungan dari nilai tersimpan dan <strong>belum disimpan ke kriteria</strong>.
                Klik tombol <strong>Hitung &amp; Simpan Bobot</strong> di atas.
            </div>
        @endif

        {{-- Langkah 1 --}}
        <div class="card shadow-sm border-0 mb-3">
            <div class="card-header bg-white fw-semibold">Langkah 1. Matriks Perbandingan Berpasangan</div>
            <div class="table-responsive">
                <table class="table table-bordered table-sm text-end mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="text-start">Kriteria</th>
                            @foreach ($items as $c)
                                <th>{{ $c->code }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($items as $i => $row)
                            <tr>
                                <th class="text-start">{{ $row->code }} - {{ $row->name }}</th>
                                @for ($j = 0; $j < $n; $j++)
                                    <td>{{ $fmt($result['matrix'][$i][$j]) }}</td>
                                @endfor
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="table-light fw-semibold">
                        <tr>
                            <td class="text-start">Jumlah kolom</td>
                            @for ($j = 0; $j < $n; $j++)
                                <td>{{ $fmt($result['column_sums'][$j]) }}</td>
                            @endfor
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        {{-- Langkah 2 & 3 --}}
        <div class="card shadow-sm border-0 mb-3">
            <div class="card-header bg-white fw-semibold">Langkah 2-3. Matriks Normalisasi dan Bobot Kriteria</div>
            <div class="card-body small text-muted pb-0">
                Normalisasi: tiap elemen dibagi jumlah kolomnya. Bobot = rata-rata tiap baris.
            </div>
            <div class="table-responsive">
                <table class="table table-bordered table-sm text-end mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="text-start">Kriteria</th>
                            @foreach ($items as $c)
                                <th>{{ $c->code }}</th>
                            @endforeach
                            <th>Jumlah baris</th>
                            <th>Bobot (w)</th>
                            <th>Bobot (%)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($items as $i => $row)
                            <tr>
                                <th class="text-start">{{ $row->code }} - {{ $row->name }}</th>
                                @for ($j = 0; $j < $n; $j++)
                                    <td>{{ $fmt($result['normalized'][$i][$j]) }}</td>
                                @endfor
                                <td>{{ $fmt(array_sum($result['normalized'][$i])) }}</td>
                                <td class="fw-bold">{{ $fmt($result['weights'][$i]) }}</td>
                                <td>{{ number_format($result['weights'][$i] * 100, 2, ',', '.') }}%</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="table-light fw-semibold">
                        <tr>
                            <td class="text-start" colspan="{{ $n + 2 }}">Total bobot</td>
                            <td>{{ $fmt(array_sum($result['weights'])) }}</td>
                            <td>{{ number_format(array_sum($result['weights']) * 100, 2, ',', '.') }}%</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        {{-- Langkah 4 --}}
        <div class="card shadow-sm border-0 mb-3">
            <div class="card-header bg-white fw-semibold">Langkah 4. Uji Konsistensi</div>
            <div class="card-body small text-muted pb-0">
                Hitung A &times; w (matriks perbandingan dikali vektor bobot), lalu bagi tiap hasilnya dengan bobot kriteria yang bersangkutan.
            </div>
            <div class="table-responsive">
                <table class="table table-bordered table-sm text-end mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="text-start">Kriteria</th>
                            <th>Bobot (w)</th>
                            <th>A &times; w</th>
                            <th>(A &times; w) / w</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($items as $i => $row)
                            <tr>
                                <th class="text-start">{{ $row->code }} - {{ $row->name }}</th>
                                <td>{{ $fmt($result['weights'][$i]) }}</td>
                                <td>{{ $fmt($result['weighted_sum'][$i]) }}</td>
                                <td>{{ $fmt($result['ratios'][$i]) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="card-body">
                <table class="table table-sm table-bordered w-auto mb-3">
                    <tbody>
                        <tr><th class="table-light">n (jumlah kriteria)</th><td class="text-end">{{ $n }}</td></tr>
                        <tr><th class="table-light">&lambda;max (rata-rata kolom terakhir)</th><td class="text-end">{{ $fmt($result['lambda_max']) }}</td></tr>
                        <tr><th class="table-light">CI = (&lambda;max &minus; n) / (n &minus; 1)</th><td class="text-end">{{ $fmt($result['ci']) }}</td></tr>
                        <tr><th class="table-light">RI (tabel Saaty untuk n = {{ $n }})</th><td class="text-end">{{ number_format($result['ri'], 2, ',', '.') }}</td></tr>
                        <tr><th class="table-light">CR = CI / RI</th><td class="text-end fw-bold">{{ $fmt($result['cr']) }}</td></tr>
                    </tbody>
                </table>

                @if ($result['is_consistent'])
                    <div class="alert alert-success mb-0">
                        <i class="bi bi-check-circle me-1"></i>
                        <strong>KONSISTEN</strong>: CR = {{ $fmt($result['cr']) }} &le; 0,1. Bobot layak dipakai pada perhitungan TOPSIS.
                    </div>
                @else
                    <div class="alert alert-danger mb-0">
                        <i class="bi bi-x-octagon me-1"></i>
                        <strong>TIDAK KONSISTEN</strong>: CR = {{ $fmt($result['cr']) }} &gt; 0,1. Perbaiki perbandingan di atas.
                    </div>
                @endif
            </div>
        </div>
    @endif
@endsection
