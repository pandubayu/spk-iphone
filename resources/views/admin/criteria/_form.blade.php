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
                   value="{{ old('code', $criterion?->code ?? $nextCode ?? '') }}">
            @error('code')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="col-md-5">
            <label for="name" class="form-label">Nama Kriteria <span class="text-danger">*</span></label>
            <input type="text" name="name" id="name"
                   class="form-control @error('name') is-invalid @enderror"
                   value="{{ old('name', $criterion?->name) }}" placeholder="contoh: Harga">
            @error('name')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="col-md-4">
            <label for="type" class="form-label">Tipe <span class="text-danger">*</span></label>
            @php $currentType = old('type', $criterion?->type); @endphp
            <select name="type" id="type" class="form-select @error('type') is-invalid @enderror">
                <option value="">-- pilih tipe --</option>
                <option value="benefit" @selected($currentType === 'benefit')>Benefit (semakin besar semakin baik)</option>
                <option value="cost" @selected($currentType === 'cost')>Cost (semakin kecil semakin baik)</option>
            </select>
            @error('type')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="col-md-4">
            <label for="unit" class="form-label">Satuan</label>
            <input type="text" name="unit" id="unit" list="unit-options"
                   class="form-control @error('unit') is-invalid @enderror"
                   value="{{ old('unit', $criterion?->unit) }}" placeholder="contoh: Rp, %, bulan, GB">
            <datalist id="unit-options">
                <option value="Rp">
                <option value="%">
                <option value="skala 1-5">
                <option value="bulan">
                <option value="GB">
            </datalist>
            @error('unit')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
            <div class="form-text">
                Satuan <code>%</code> membatasi input nilai 0-100, dan <code>skala 1-5</code> membatasi nilai 1-5 (dipakai di form Data iPhone).
            </div>
        </div>

        <div class="col-md-8">
            <label for="description" class="form-label">Keterangan</label>
            <textarea name="description" id="description" rows="3"
                      class="form-control @error('description') is-invalid @enderror"
                      placeholder="contoh: Harga jual iPhone bekas. Semakin murah semakin baik.">{{ old('description', $criterion?->description) }}</textarea>
            @error('description')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
    </div>

    <div class="mt-4">
        <button type="submit" class="btn btn-primary">
            <i class="bi bi-save me-1"></i> Simpan
        </button>
        <a href="{{ route('admin.criteria.index') }}" class="btn btn-outline-secondary">Batal</a>
    </div>
</form>
