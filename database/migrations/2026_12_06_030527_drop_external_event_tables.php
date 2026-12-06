<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('external_rankings');
        Schema::dropIfExists('external_events');
    }

    public function down(): void
    {
        // The Padel API tables are gone. Restoring them is not part of this app.
    }
};
