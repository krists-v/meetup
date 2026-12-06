<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_badges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('badge');
            $table->string('period')->nullable()->default('');
            $table->timestamp('awarded_at');
            $table->unique(['user_id', 'badge', 'period']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_badges');
    }
};
