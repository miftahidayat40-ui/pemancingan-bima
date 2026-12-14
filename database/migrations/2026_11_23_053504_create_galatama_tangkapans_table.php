<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('galatama_tangkapans', function (Blueprint $table): void {
            $table->id();
            $table->unsignedTinyInteger('sesi');
            $table->string('nama_peserta', 100);
            $table->decimal('berat', 8, 2);
            $table->timestamps();

            $table->index(['sesi', 'berat']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('galatama_tangkapans');
    }
};
