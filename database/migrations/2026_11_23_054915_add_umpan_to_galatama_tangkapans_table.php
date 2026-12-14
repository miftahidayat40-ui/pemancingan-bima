<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('galatama_tangkapans', function (Blueprint $table): void {
            $table->string('umpan', 50)->default('kiki riri')->after('berat');
        });
    }

    public function down(): void
    {
        Schema::table('galatama_tangkapans', function (Blueprint $table): void {
            $table->dropColumn('umpan');
        });
    }
};
