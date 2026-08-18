<?php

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
        Schema::create('blesscomn_splits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('blesscomn_asal_id')->constrained('blesscomns')->cascadeOnDelete();
            $table->foreignId('blesscomn_baru_id')->nullable()->constrained('blesscomns')->nullOnDelete();
            $table->string('nama_blesscomn_baru');
            $table->string('wilayah_blesscomn_baru');
            $table->date('tanggal_blesscomn_terbentuk');
            $table->string('ketua_blesscomn_baru');
            $table->string('assistent_blesscomn_baru')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['blesscomn_asal_id', 'tanggal_blesscomn_terbentuk'], 'split_parent_formed_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('blesscomn_splits');
    }
};
