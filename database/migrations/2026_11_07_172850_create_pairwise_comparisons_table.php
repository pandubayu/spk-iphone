<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pairwise_comparisons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('criterion_a_id')->constrained('criteria')->cascadeOnDelete();
            $table->foreignId('criterion_b_id')->constrained('criteria')->cascadeOnDelete();
            $table->double('value'); // skala Saaty: 1-9 atau pecahan 1/2 s/d 1/9 (A dibanding B)
            $table->timestamps();

            // satu pasangan kriteria hanya boleh punya satu nilai
            $table->unique(['criterion_a_id', 'criterion_b_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pairwise_comparisons');
    }
};
