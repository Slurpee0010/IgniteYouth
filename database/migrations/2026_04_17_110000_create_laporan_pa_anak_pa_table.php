<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('laporan_pa_anak_pa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('laporan_pa_id')->constrained('laporan_pa')->cascadeOnDelete();
            $table->foreignId('anak_pa_id')->constrained('data_anak_pa')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['laporan_pa_id', 'anak_pa_id'], 'laporan_pa_anak_unique');
            $table->index(['anak_pa_id', 'laporan_pa_id'], 'anak_pa_laporan_pa_idx');
        });

        DB::table('laporan_pa')
            ->select(['id', 'anak_pa_id', 'created_at', 'updated_at'])
            ->whereNotNull('anak_pa_id')
            ->orderBy('id')
            ->get()
            ->each(function (object $item) {
                $exists = DB::table('laporan_pa_anak_pa')
                    ->where('laporan_pa_id', $item->id)
                    ->where('anak_pa_id', $item->anak_pa_id)
                    ->exists();

                if ($exists) {
                    return;
                }

                DB::table('laporan_pa_anak_pa')->insert([
                    'laporan_pa_id' => $item->id,
                    'anak_pa_id' => $item->anak_pa_id,
                    'created_at' => $item->created_at ?? now(),
                    'updated_at' => $item->updated_at ?? now(),
                ]);
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('laporan_pa_anak_pa');
    }
};
