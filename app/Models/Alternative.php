<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Alternative extends Model
{
    // kolom yang boleh diisi lewat create() / update()
    protected $fillable = ['code', 'name', 'color', 'description'];

    // satu iPhone punya banyak nilai (satu nilai per kriteria)
    public function scores(): HasMany
    {
        return $this->hasMany(Score::class);
    }
}
