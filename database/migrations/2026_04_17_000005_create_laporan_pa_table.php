<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('laporan_pa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wilayah_id')->constrained('wilayahs')->restrictOnDelete();
            $table->foreignId('pembimbing_id')->constrained('data_pembimbing')->restrictOnDelete();
            $table->foreignId('anak_pa_id')->constrained('data_anak_pa')->restrictOnDelete();
            $table->foreignId('buku_id')->constrained('data_buku')->restrictOnDelete();
            $table->unsignedInteger('bab');
            $table->date('tanggal_pa')->index();
            $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['wilayah_id', 'tanggal_pa']);
            $table->index(['pembimbing_id', 'tanggal_pa']);
            $table->index(['anak_pa_id', 'tanggal_pa']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('laporan_pa');
    }
};
