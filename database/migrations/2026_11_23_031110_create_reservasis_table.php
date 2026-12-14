<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservasis', function (Blueprint $table): void {
            $table->id();
            $table->string('nama');
            $table->string('whatsapp', 20);
            $table->string('kolam');
            $table->date('tanggal');
            $table->unsignedTinyInteger('jumlah');
            $table->string('status', 20)->default('pending')->index();
            $table->timestamps();

            $table->index('tanggal');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservasis');
    }
};
