@extends('layouts.admin')

@section('title', 'Edit Kriteria')

@section('content')
    <h4 class="mb-3">Edit Kriteria: {{ $criterion->name }}</h4>

    <div class="card shadow-sm border-0">
        <div class="card-body">
            @include('admin.criteria._form', [
                'action' => route('admin.criteria.update', $criterion),
                'method' => 'PUT',
            ])
        </div>
    </div>
@endsection
