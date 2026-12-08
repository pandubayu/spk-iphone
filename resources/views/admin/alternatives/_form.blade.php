<form action="{{ $action }}" method="POST" novalidate>
    @csrf
    @if ($method === 'PUT')
        @method('PUT')
    @endif

    <div class="row g-3">
        <div class="col-md-3">
            <label for="code" class="form-label">Kode <span class="text-danger">*</span></label>
            <input type="text" name="code" id="code"
                   class="form-control @error('code') is-invalid @enderror"
                   value="{{ old('code', $alternative?->code ?? $nextCode ?? '') }}">
            @error('code')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="col-md-5">
            <label for="name" class="form-label">Nama iPhone <span class="text-danger">*</span></label>
            <input type="text" name="name" id="name"
                   class="form-control @error('name') is-invalid @enderror"
                   value="{{ old('name', $alternative?->name) }}" placeholder="contoh: iPhone 12 128GB">
            @error('name')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="col-md-4">
            <label for="color" class="form-label">Warna</label>
            <input type="text" name="color" id="color"
                   class="form-control @error('color') is-invalid @enderror"
                   value="{{ old('color', $alternative?->color) }}">
            @error('color')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="col-12">
            <label for="description" class="form-label">Catatan</label>
            <textarea name="description" id="description" rows="2"
                      class="form-control @error('description') is-invalid @enderror"
                      placeholder="contoh: fullset, ada lecet halus di bodi">{{ old('description', $alternative?->description) }}</textarea>
            @error('description')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
    </div>

    <hr class="my-4">
    <h6 class="fw-semibold mb-3">Nilai Kriteria</h6>

    <div class="row g-3">
        @foreach ($criteria as $criterion)
            @php
                $field   = 'scores.' . $criterion->id;
                $current = old($field, $scoreValues[$criterion->id] ?? '');
            @endphp

            <div class="col-md-4">
                <label class="form-label">
                    {{ $criterion->code }} - {{ $criterion->name }}
                    <span class="badge text-bg-{{ $criterion->isCost() ? 'danger' : 'success' }}">{{ $criterion->type }}</span>
                </label>

                <div class="input-group has-validation">
                    <input type="number" step="any" name="scores[{{ $criterion->id }}]"
                           class="form-control @error($field) is-invalid @enderror"
                           value="{{ $current }}">
                    <span class="input-group-text">{{ $criterion->unit }}</span>
                    @error($field)
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                @if ($criterion->description)
                    <div class="form-text">{{ $criterion->description }}</div>
                @endif
            </div>
        @endforeach
    </div>

    <div class="mt-4">
        <button type="submit" class="btn btn-primary">
            <i class="bi bi-save me-1"></i> Simpan
        </button>
        <a href="{{ route('admin.alternatives.index') }}" class="btn btn-outline-secondary">Batal</a>
    </div>
</form>
