<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->string('place_id')->nullable();
            $table->string('place_name')->nullable();
            $table->string('place_address')->nullable();
            $table->decimal('place_lat', 10, 7)->nullable();
            $table->decimal('place_lng', 10, 7)->nullable();
            $table->string('place_maps_url', 2048)->nullable();
            $table->string('place_website', 2048)->nullable();
            $table->string('place_phone', 50)->nullable();
            $table->decimal('place_rating', 2, 1)->nullable();
            $table->unsignedInteger('place_rating_count')->nullable();
            $table->json('place_hours')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn([
                'place_id',
                'place_name',
                'place_address',
                'place_lat',
                'place_lng',
                'place_maps_url',
                'place_website',
                'place_phone',
                'place_rating',
                'place_rating_count',
                'place_hours',
            ]);
        });
    }
};
