<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lapaks', function (Blueprint $table): void {
            $table->id();
            $table->unsignedSmallInteger('nomor')->unique();
            $table->string('status', 20)->default('tersedia')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lapaks');
    }
};
