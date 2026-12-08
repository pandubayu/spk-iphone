@extends('layouts.public')

@section('title', 'Cari iPhone Bekas')

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-9">

            <div class="text-center mb-4">
                <h3 class="fw-bold">Cari iPhone Bekas yang Paling Cocok</h3>
                <p class="text-muted mb-0">
                    Isi budget dan prioritasmu. Sistem meranking iPhone memakai metode AHP-TOPSIS.
                </p>
            </div>

            @if ($problem)
                <div class="alert alert-warning">
                    <i class="bi bi-exclamation-circle me-1"></i>
                    Sistem belum siap dipakai: {{ $problem }}
                </div>
            @else
                <form action="{{ route('recommendation.store') }}" method="POST" novalidate>
                    @csrf

                    {{-- 1. Budget --}}
                    <div class="card shadow-sm border-0 mb-3">
                        <div class="card-body">
                            <h5 class="mb-3">1. Budget</h5>

                            <label for="budget" class="form-label">Budget maksimal kamu</label>
                            <div class="input-group" style="max-width: 420px;">
                                <span class="input-group-text">Rp</span>
                                <input type="number" name="budget" id="budget" min="1" step="1"
                                       class="form-control @error('budget') is-invalid @enderror"
                                       value="{{ old('budget') }}" placeholder="contoh: 9000000">
                            </div>

                            @if ($priceRange && $priceRange['min'] !== null)
                                <div class="form-text">
                                    Harga iPhone di sistem berkisar Rp {{ number_format($priceRange['min'], 0, ',', '.') }}
                                    sampai Rp {{ number_format($priceRange['max'], 0, ',', '.') }}.
                                    iPhone di atas budget tidak diikutkan.
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- 2. Prioritas --}}
                    <div class="card shadow-sm border-0 mb-4">
                        <div class="card-body">
                            <h5 class="mb-1">2. Prioritas</h5>
                            <p class="text-muted small mb-3">
                                Seberapa penting tiap hal bagimu?
                                <strong>1</strong> = tidak penting, <strong>3</strong> = standar, <strong>5</strong> = sangat penting.
                            </p>

                            <div class="list-group list-group-flush">
                                @foreach ($criteria as $criterion)
                                    <div class="list-group-item px-0 d-flex flex-wrap justify-content-between align-items-center gap-2">
                                        <div>
                                            <div class="fw-semibold">
                                                {{ $criterion->name }}
                                                <span class="badge text-bg-{{ $criterion->isCost() ? 'danger' : 'success' }}">{{ $criterion->type }}</span>
                                            </div>
                                            @if ($criterion->description)
                                                <div class="small text-muted">{{ $criterion->description }}</div>
                                            @endif
                                        </div>

                                        <div class="btn-group" role="group" aria-label="Prioritas {{ $criterion->name }}">
                                            @foreach ([1, 2, 3, 4, 5] as $level)
                                                <input type="radio" class="btn-check"
                                                       name="priorities[{{ $criterion->id }}]"
                                                       id="p{{ $criterion->id }}_{{ $level }}"
                                                       value="{{ $level }}"
                                                       @checked((int) old('priorities.' . $criterion->id, 3) === $level)>
                                                <label class="btn btn-outline-primary" for="p{{ $criterion->id }}_{{ $level }}">{{ $level }}</label>
                                            @endforeach
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary btn-lg w-100">
                        <i class="bi bi-search me-1"></i> Tampilkan Rekomendasi
                    </button>
                </form>
            @endif

        </div>
    </div>
@endsection
