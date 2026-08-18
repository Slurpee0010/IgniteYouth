<?php

use App\Enums\BlesscomnCreationSource;
use App\Enums\BlesscomnStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('blesscomns', function (Blueprint $table) {
            $table->id();
            $table->string('id_blesscomn')->unique();
            $table->string('nama_blesscomn')->index();
            $table->string('wilayah_blesscomn')->index();
            $table->date('tanggal_blesscomn_terbentuk');
            $table->string('ketua_blesscomn');
            $table->string('assistent_blesscomn')->nullable();
            $table->foreignId('parent_blesscomn_id')->nullable()->constrained('blesscomns')->nullOnDelete();
            $table->string('status_blesscomn')->default(BlesscomnStatus::AKTIF->value)->index();
            $table->string('created_source')->default(BlesscomnCreationSource::MANUAL->value)->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status_blesscomn', 'wilayah_blesscomn']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blesscomns');
    }
};
