@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="mb-0">Dashboard</h4>
    </div>

    <div class="alert alert-success">
        Halo, <strong>{{ Auth::user()->name }}</strong>! Selamat datang di panel admin SPK iPhone Bekas.
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="card shadow-sm border-0">
                <div class="card-body d-flex align-items-center">
                    <i class="bi bi-phone fs-1 text-primary me-3"></i>
                    <div>
                        <div class="text-muted">Jumlah iPhone (Alternatif)</div>
                        <div class="fs-3 fw-bold">{{ $alternativeCount }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card shadow-sm border-0">
                <div class="card-body d-flex align-items-center">
                    <i class="bi bi-list-check fs-1 text-success me-3"></i>
                    <div>
                        <div class="text-muted">Jumlah Kriteria</div>
                        <div class="fs-3 fw-bold">{{ $criterionCount }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-header bg-white fw-semibold">Alur Penggunaan Sistem</div>
        <div class="card-body">
            <ol class="mb-0">
                <li>Kelola data iPhone (alternatif) dan kriteria.</li>
                <li>Isi perbandingan berpasangan AHP untuk mendapatkan bobot kriteria.</li>
                <li>Pastikan nilai CR &le; 0,1 (konsisten).</li>
                <li>Jalankan perhitungan TOPSIS untuk mendapatkan ranking iPhone.</li>
            </ol>
        </div>
    </div>
@endsection
