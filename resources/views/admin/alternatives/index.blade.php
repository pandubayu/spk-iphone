@extends('layouts.admin')

@section('title', 'Data iPhone')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="mb-0">Data iPhone (Alternatif)</h4>
        <a href="{{ route('admin.alternatives.create') }}" class="btn btn-primary">
            <i class="bi bi-plus-lg me-1"></i> Tambah iPhone
        </a>
    </div>

    <div class="card shadow-sm border-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Kode</th>
                        <th>Nama</th>
                        <th>Warna</th>
                        @foreach ($criteria as $criterion)
                            <th class="text-end">
                                {{ $criterion->name }}<br>
                                <small class="text-muted fw-normal">{{ $criterion->unit }} &middot; {{ $criterion->type }}</small>
                            </th>
                        @endforeach
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($alternatives as $alternative)
                        @php $scoreMap = $alternative->scores->keyBy('criterion_id'); @endphp
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td><span class="badge text-bg-secondary">{{ $alternative->code }}</span></td>
                            <td class="fw-semibold">{{ $alternative->name }}</td>
                            <td>{{ $alternative->color ?? '-' }}</td>

                            @foreach ($criteria as $criterion)
                                <td class="text-end">
                                    {{ $criterion->formatValue($scoreMap[$criterion->id]->value ?? null) }}
                                </td>
                            @endforeach

                            <td class="text-center text-nowrap">
                                <a href="{{ route('admin.alternatives.edit', $alternative) }}"
                                   class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-pencil-square"></i> Edit
                                </a>

                                <form action="{{ route('admin.alternatives.destroy', $alternative) }}"
                                      method="POST" class="d-inline"
                                      onsubmit="return confirm('Hapus {{ $alternative->name }}? Data tidak bisa dikembalikan.')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                        <i class="bi bi-trash"></i> Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ 5 + $criteria->count() }}" class="text-center text-muted py-4">
                                Belum ada data iPhone. Klik "Tambah iPhone" untuk memulai.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
