<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('data_pembimbing', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->index();
            $table->string('email')->nullable()->index();
            $table->string('nomor_wa')->nullable()->index();
            $table->foreignId('wilayah_id')->constrained('wilayahs')->restrictOnDelete();
            $table->foreignId('blesscomn_id')->constrained('blesscomns')->restrictOnDelete();
            $table->foreignId('parent_pembimbing_id')->nullable()->constrained('data_pembimbing')->nullOnDelete();
            $table->foreignId('buku_id')->nullable()->constrained('data_buku')->nullOnDelete();
            $table->string('buku_lainnya')->nullable();
            $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['wilayah_id', 'blesscomn_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('data_pembimbing');
    }
};
