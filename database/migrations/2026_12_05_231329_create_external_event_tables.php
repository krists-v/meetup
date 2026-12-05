<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('external_events', function (Blueprint $table) {
            $table->id();
            $table->string('source', 32);
            $table->string('source_id');
            $table->string('title');
            $table->string('sport', 32)->default('padel');
            $table->string('category', 40)->nullable();
            $table->timestamp('starts_at');
            $table->timestamp('ends_at')->nullable();
            $table->string('city')->nullable();
            $table->string('country', 8)->nullable();
            $table->string('venue')->nullable();
            $table->string('url', 500)->nullable();
            $table->string('status', 16)->default('published');
            $table->boolean('is_live')->default(false);
            $table->json('raw')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamp('imported_at')->nullable();
            $table->timestamps();

            $table->unique(['source', 'source_id']);
            $table->index(['status', 'starts_at']);
        });

        Schema::create('external_rankings', function (Blueprint $table) {
            $table->id();
            $table->string('source', 32);
            $table->string('gender', 16);
            $table->unsignedSmallInteger('rank');
            $table->string('player_name');
            $table->string('country', 8)->nullable();
            $table->unsignedInteger('points')->nullable();
            $table->smallInteger('movement')->nullable();
            $table->timestamp('fetched_at');
            $table->timestamps();

            $table->index(['source', 'gender', 'rank']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('external_rankings');
        Schema::dropIfExists('external_events');
    }
};
