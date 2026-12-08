<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Criterion extends Model
{
    // nama tabel ditulis eksplisit agar tidak salah tebak oleh Laravel
    protected $table = 'criteria';

    protected $fillable = ['code', 'name', 'type', 'unit', 'description', 'weight'];

    protected $casts = [
        'weight' => 'float',
    ];

    // satu kriteria punya banyak nilai (satu nilai per iPhone)
    public function scores(): HasMany
    {
        return $this->hasMany(Score::class);
    }

    // perbandingan AHP di mana kriteria ini berada di posisi "A"
    public function comparisonsAsA(): HasMany
    {
        return $this->hasMany(PairwiseComparison::class, 'criterion_a_id');
    }

    // perbandingan AHP di mana kriteria ini berada di posisi "B"
    public function comparisonsAsB(): HasMany
    {
        return $this->hasMany(PairwiseComparison::class, 'criterion_b_id');
    }

    // dipakai TOPSIS untuk menentukan solusi ideal
    public function isCost(): bool
    {
        return $this->type === 'cost';
    }

    // merapikan angka untuk tampilan, contoh: 4800000 -> "Rp 4.800.000", 85 -> "85"
    public function formatValue(?float $value): string
    {
        if ($value === null) {
            return '-';
        }

        if ($this->unit === 'Rp') {
            return 'Rp ' . number_format($value, 0, ',', '.');
        }

        // buang nol di belakang koma: 85,00 -> 85
        return rtrim(rtrim(number_format($value, 2, ',', '.'), '0'), ',');
    }
}
