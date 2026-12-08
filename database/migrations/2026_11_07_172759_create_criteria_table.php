<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('criteria', function (Blueprint $table) {
            $table->id();
            $table->string('code', 10)->unique();            // contoh: C1, C2
            $table->string('name', 100);                     // contoh: Harga
            $table->enum('type', ['benefit', 'cost']);       // arah penilaian
            $table->string('unit', 20)->nullable();          // contoh: Rp, %, bulan, GB
            $table->text('description')->nullable();         // keterangan kriteria
            $table->double('weight')->default(0);            // bobot hasil AHP (0 s/d 1)
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('criteria');
    }
};
