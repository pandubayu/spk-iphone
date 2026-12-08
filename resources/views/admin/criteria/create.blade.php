@extends('layouts.admin')

@section('title', 'Tambah Kriteria')

@section('content')
    <h4 class="mb-3">Tambah Kriteria</h4>

    <div class="alert alert-warning">
        <i class="bi bi-exclamation-circle me-1"></i>
        Menambah kriteria akan me-reset bobot AHP. Setelah ini, isi ulang perbandingan AHP dan lengkapi nilai kriteria baru untuk setiap iPhone.
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-body">
            @include('admin.criteria._form', [
                'action'    => route('admin.criteria.store'),
                'method'    => 'POST',
                'criterion' => null,
            ])
        </div>
    </div>
@endsection
