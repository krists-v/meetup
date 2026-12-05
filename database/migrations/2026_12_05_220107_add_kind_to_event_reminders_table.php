<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('event_reminders', function (Blueprint $table) {
            $table->dropUnique(['event_id', 'user_id']);
            $table->string('kind', 8)->default('3h');
            $table->unique(['event_id', 'user_id', 'kind']);
        });
    }

    public function down(): void
    {
        Schema::table('event_reminders', function (Blueprint $table) {
            $table->dropUnique(['event_id', 'user_id', 'kind']);
            $table->dropColumn('kind');
            $table->unique(['event_id', 'user_id']);
        });
    }
};
