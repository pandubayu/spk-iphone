<?php

namespace App\Http\Controllers;

use App\Models\Alternative;
use App\Models\Criterion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CriterionController extends Controller
{
    // READ: daftar kriteria
    public function index()
    {
        $criteria = Criterion::orderBy('id')->get();

        return view('admin.criteria.index', compact('criteria'));
    }

    // CREATE: tampilkan form tambah
    public function create()
    {
        // saran kode otomatis, misalnya C6
        $nextCode = 'C' . ((int) Criterion::max('id') + 1);

        return view('admin.criteria.create', compact('nextCode'));
    }

    // CREATE: simpan kriteria baru
    public function store(Request $request)
    {
        $data = $this->validateRequest($request);

        DB::transaction(function () use ($data) {
            Criterion::create([
                'code'        => strtoupper($data['code']),
                'name'        => $data['name'],
                'type'        => $data['type'],
                'unit'        => $data['unit'] ?? null,
                'description' => $data['description'] ?? null,
                'weight'      => 0,
            ]);

            // jumlah kriteria berubah -> semua bobot lama tidak valid lagi
            Criterion::query()->update(['weight' => 0]);
        });

        $redirect = redirect()->route('admin.criteria.index')
            ->with('success', 'Kriteria berhasil ditambahkan.');

        $warning = 'Bobot AHP di-reset. Hitung ulang bobot di menu Perbandingan AHP.';

        if (Alternative::count() > 0) {
            $warning .= ' Lengkapi juga nilai kriteria baru ini untuk setiap iPhone lewat menu Data iPhone > Edit.';
        }

        return $redirect->with('warning', $warning);
    }

    // UPDATE: tampilkan form edit
    public function edit(Criterion $criterion)
    {
        return view('admin.criteria.edit', compact('criterion'));
    }

    // UPDATE: simpan perubahan
    public function update(Request $request, Criterion $criterion)
    {
        $data = $this->validateRequest($request, $criterion);

        // bobot sengaja tidak diubah di sini (hanya AHP yang boleh mengubahnya)
        $criterion->update([
            'code'        => strtoupper($data['code']),
            'name'        => $data['name'],
            'type'        => $data['type'],
            'unit'        => $data['unit'] ?? null,
            'description' => $data['description'] ?? null,
        ]);

        return redirect()->route('admin.criteria.index')
            ->with('success', 'Kriteria berhasil diperbarui.');
    }

    // DELETE: hapus kriteria
    public function destroy(Criterion $criterion)
    {
        // AHP butuh minimal 2 kriteria
        if (Criterion::count() <= 2) {
            return redirect()->route('admin.criteria.index')
                ->with('error', 'Kriteria tidak bisa dihapus. Sistem membutuhkan minimal 2 kriteria.');
        }

        DB::transaction(function () use ($criterion) {
            // nilai iPhone & perbandingan AHP milik kriteria ini ikut terhapus (cascade)
            $criterion->delete();

            // jumlah kriteria berubah -> bobot lama tidak valid lagi
            Criterion::query()->update(['weight' => 0]);
        });

        return redirect()->route('admin.criteria.index')
            ->with('success', 'Kriteria berhasil dihapus.')
            ->with('warning', 'Bobot AHP di-reset. Hitung ulang bobot di menu Perbandingan AHP.');
    }

    // ---------- fungsi bantu ----------

    private function validateRequest(Request $request, ?Criterion $criterion = null): array
    {
        return $request->validate([
            'code'        => ['required', 'string', 'max:10',
                              Rule::unique('criteria', 'code')->ignore($criterion?->id)],
            'name'        => ['required', 'string', 'max:100'],
            'type'        => ['required', Rule::in(['benefit', 'cost'])],
            'unit'        => ['nullable', 'string', 'max:20'],
            'description' => ['nullable', 'string', 'max:1000'],
        ], [
            'required' => ':attribute wajib diisi.',
            'unique'   => ':attribute sudah dipakai, gunakan yang lain.',
            'in'       => ':attribute harus benefit atau cost.',
            'max'      => ':attribute maksimal :max karakter.',
        ], [
            'code'        => 'Kode',
            'name'        => 'Nama kriteria',
            'type'        => 'Tipe',
            'unit'        => 'Satuan',
            'description' => 'Keterangan',
        ]);
    }
}
