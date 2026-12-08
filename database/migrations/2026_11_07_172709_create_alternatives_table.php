<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alternatives', function (Blueprint $table) {
            $table->id();
            $table->string('code', 10)->unique();   // contoh: A1, A2
            $table->string('name', 100);            // contoh: iPhone 12 Pro
            $table->string('color', 50)->nullable(); // contoh: Pacific Blue
            $table->text('description')->nullable(); // catatan penjual / kondisi
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alternatives');
    }
};
