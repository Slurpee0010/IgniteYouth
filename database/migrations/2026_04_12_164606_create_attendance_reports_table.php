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
        Schema::create('attendance_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('blesscomn_id')->constrained('blesscomns')->cascadeOnDelete();
            $table->date('tanggal_blesscomn');
            $table->string('wilayah_blesscomn_snapshot');
            $table->unsignedInteger('jumlah_kehadiran_pria')->default(0);
            $table->unsignedInteger('jumlah_kehadiran_wanita')->default(0);
            $table->unsignedInteger('total_priadanwanita')->default(0);
            $table->unsignedInteger('jumlah_orangbaru_pria')->default(0);
            $table->unsignedInteger('jumlah_orangbaru_wanita')->default(0);
            $table->unsignedInteger('total_orangbaru_priadanwanita')->default(0);
            $table->unsignedInteger('grandtotal')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['blesscomn_id', 'tanggal_blesscomn']);
            $table->index(['tanggal_blesscomn', 'grandtotal']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('attendance_reports');
    }
};
