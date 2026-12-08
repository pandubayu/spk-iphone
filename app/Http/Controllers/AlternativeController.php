<?php

namespace App\Http\Controllers;

use App\Models\Alternative;
use App\Models\Criterion;
use App\Models\Score;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AlternativeController extends Controller
{
    // READ: daftar semua iPhone beserta nilainya
    public function index()
    {
        $criteria     = Criterion::orderBy('id')->get();
        $alternatives = Alternative::with('scores')->orderBy('id')->get();

        return view('admin.alternatives.index', compact('criteria', 'alternatives'));
    }

    // CREATE: tampilkan form tambah
    public function create()
    {
        $criteria = Criterion::orderBy('id')->get();

        if ($criteria->isEmpty()) {
            return redirect()->route('admin.alternatives.index')
                ->with('error', 'Buat data kriteria terlebih dahulu sebelum menambah iPhone.');
        }

        // saran kode otomatis, misalnya A8
        $nextCode = 'A' . ((int) Alternative::max('id') + 1);

        return view('admin.alternatives.create', compact('criteria', 'nextCode'));
    }

    // CREATE: simpan data baru
    public function store(Request $request)
    {
        $criteria = Criterion::orderBy('id')->get();
        $data     = $this->validateRequest($request, $criteria);

        // transaksi: semua tersimpan, atau tidak sama sekali
        DB::transaction(function () use ($data, $criteria) {
            $alternative = Alternative::create([
                'code'        => strtoupper($data['code']),
                'name'        => $data['name'],
                'color'       => $data['color'] ?? null,
                'description' => $data['description'] ?? null,
            ]);

            foreach ($criteria as $criterion) {
                Score::create([
                    'alternative_id' => $alternative->id,
                    'criterion_id'   => $criterion->id,
                    'value'          => $data['scores'][$criterion->id],
                ]);
            }
        });

        return redirect()->route('admin.alternatives.index')
            ->with('success', 'Data iPhone berhasil ditambahkan.');
    }

    // UPDATE: tampilkan form edit
    public function edit(Alternative $alternative)
    {
        $criteria    = Criterion::orderBy('id')->get();
        $scoreValues = $alternative->scores->pluck('value', 'criterion_id')->all();

        return view('admin.alternatives.edit', compact('alternative', 'criteria', 'scoreValues'));
    }

    // UPDATE: simpan perubahan
    public function update(Request $request, Alternative $alternative)
    {
        $criteria = Criterion::orderBy('id')->get();
        $data     = $this->validateRequest($request, $criteria, $alternative);

        DB::transaction(function () use ($data, $criteria, $alternative) {
            $alternative->update([
                'code'        => strtoupper($data['code']),
                'name'        => $data['name'],
                'color'       => $data['color'] ?? null,
                'description' => $data['description'] ?? null,
            ]);

            foreach ($criteria as $criterion) {
                // updateOrCreate: kalau nilai sudah ada diubah, kalau belum ada dibuat
                Score::updateOrCreate(
                    ['alternative_id' => $alternative->id, 'criterion_id' => $criterion->id],
                    ['value' => $data['scores'][$criterion->id]]
                );
            }
        });

        return redirect()->route('admin.alternatives.index')
            ->with('success', 'Data iPhone berhasil diperbarui.');
    }

    // DELETE: hapus data (nilai di tabel scores ikut terhapus karena cascade)
    public function destroy(Alternative $alternative)
    {
        $alternative->delete();

        return redirect()->route('admin.alternatives.index')
            ->with('success', 'Data iPhone berhasil dihapus.');
    }

    // ---------- fungsi bantu ----------

    private function validateRequest(Request $request, $criteria, ?Alternative $alternative = null): array
    {
        $rules = [
            'code'        => ['required', 'string', 'max:10',
                              Rule::unique('alternatives', 'code')->ignore($alternative?->id)],
            'name'        => ['required', 'string', 'max:100'],
            'color'       => ['nullable', 'string', 'max:50'],
            'description' => ['nullable', 'string', 'max:1000'],
            'scores'      => ['required', 'array'],
        ];

        $attributes = [
            'code'        => 'Kode',
            'name'        => 'Nama iPhone',
            'color'       => 'Warna',
            'description' => 'Catatan',
        ];

        // aturan dibuat per kriteria
        foreach ($criteria as $criterion) {
            $rules["scores.{$criterion->id}"]      = $this->scoreRules($criterion);
            $attributes["scores.{$criterion->id}"] = $criterion->name;
        }

        $messages = [
            'required'       => ':attribute wajib diisi.',
            'numeric'        => ':attribute harus berupa angka.',
            'unique'         => ':attribute sudah dipakai, gunakan yang lain.',
            'min.numeric'    => ':attribute minimal :min.',
            'between.numeric' => ':attribute harus antara :min sampai :max.',
            'max.string'     => ':attribute maksimal :max karakter.',
        ];

        return $request->validate($rules, $messages, $attributes);
    }

    // batas nilai ditentukan dari satuan kriteria
    private function scoreRules(Criterion $criterion): array
    {
        $rules = ['required', 'numeric'];

        if ($criterion->unit === '%') {
            $rules[] = 'between:0,100';
        } elseif ($criterion->unit === 'skala 1-5') {
            $rules[] = 'between:1,5';
        } else {
            $rules[] = 'min:0';
        }

        return $rules;
    }
}
