<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recommendation_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('budget')->nullable(); // budget pengguna (Rupiah)
            $table->json('weights');  // bobot kriteria yang dipakai saat itu
            $table->json('results');  // hasil ranking (nama iPhone, nilai V, urutan)
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recommendation_logs');
    }
};
