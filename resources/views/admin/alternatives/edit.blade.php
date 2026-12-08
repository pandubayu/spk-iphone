@extends('layouts.admin')

@section('title', 'Edit iPhone')

@section('content')
    <h4 class="mb-3">Edit iPhone: {{ $alternative->name }}</h4>

    <div class="card shadow-sm border-0">
        <div class="card-body">
            @include('admin.alternatives._form', [
                'action' => route('admin.alternatives.update', $alternative),
                'method' => 'PUT',
            ])
        </div>
    </div>
@endsection
