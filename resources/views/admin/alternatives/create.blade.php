@extends('layouts.admin')

@section('title', 'Tambah iPhone')

@section('content')
    <h4 class="mb-3">Tambah iPhone</h4>

    <div class="card shadow-sm border-0">
        <div class="card-body">
            @include('admin.alternatives._form', [
                'action'      => route('admin.alternatives.store'),
                'method'      => 'POST',
                'alternative' => null,
                'scoreValues' => [],
            ])
        </div>
    </div>
@endsection
