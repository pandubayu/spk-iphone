<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RecommendationLog extends Model
{
    protected $fillable = ['budget', 'weights', 'results'];

    // kolom JSON otomatis diubah menjadi array PHP
    protected $casts = [
        'weights' => 'array',
        'results' => 'array',
    ];
}
