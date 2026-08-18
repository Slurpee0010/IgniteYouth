<?php

use App\Enums\BlesscomnCreationSource;
use App\Enums\BlesscomnStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Reserved to preserve migration history after the table was moved earlier
        // in the sequence so foreign key dependencies can be created safely.
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
