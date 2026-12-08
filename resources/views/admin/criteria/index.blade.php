@extends('layouts.admin')

@section('title', 'Kriteria')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="mb-0">Kriteria</h4>
        <a href="{{ route('admin.criteria.create') }}" class="btn btn-primary">
            <i class="bi bi-plus-lg me-1"></i> Tambah Kriteria
        </a>
    </div>

    <div class="alert alert-info">
        <i class="bi bi-info-circle me-1"></i>
        <strong>Benefit</strong> = semakin besar semakin baik. <strong>Cost</strong> = semakin kecil semakin baik.
        Kolom <strong>Bobot</strong> diisi otomatis oleh perhitungan AHP, tidak bisa diedit manual.
    </div>

    <div class="card shadow-sm border-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Kode</th>
                        <th>Nama</th>
                        <th>Tipe</th>
                        <th>Satuan</th>
                        <th class="text-end">Bobot (AHP)</th>
                        <th>Keterangan</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($criteria as $criterion)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td><span class="badge text-bg-secondary">{{ $criterion->code }}</span></td>
                            <td class="fw-semibold">{{ $criterion->name }}</td>
                            <td>
                                <span class="badge text-bg-{{ $criterion->isCost() ? 'danger' : 'success' }}">
                                    {{ $criterion->type }}
                                </span>
                            </td>
                            <td>{{ $criterion->unit ?? '-' }}</td>
                            <td class="text-end">
                                @if ($criterion->weight > 0)
                                    {{ number_format($criterion->weight, 4, ',', '.') }}
                                    <small class="text-muted">({{ number_format($criterion->weight * 100, 2, ',', '.') }}%)</small>
                                @else
                                    <span class="text-muted">belum dihitung</span>
                                @endif
                            </td>
                            <td class="small text-muted">{{ $criterion->description ?? '-' }}</td>
                            <td class="text-center text-nowrap">
                                <a href="{{ route('admin.criteria.edit', $criterion) }}"
                                   class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-pencil-square"></i> Edit
                                </a>

                                <form action="{{ route('admin.criteria.destroy', $criterion) }}"
                                      method="POST" class="d-inline"
                                      onsubmit="return confirm('Hapus kriteria {{ $criterion->name }}? Semua nilai iPhone untuk kriteria ini dan perbandingan AHP terkait ikut terhapus, dan bobot akan di-reset.')">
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
                            <td colspan="8" class="text-center text-muted py-4">
                                Belum ada kriteria. Klik "Tambah Kriteria" untuk memulai.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
