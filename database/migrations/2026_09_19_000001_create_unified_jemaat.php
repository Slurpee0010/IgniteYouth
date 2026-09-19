<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->foreignId('wilayah_id')->nullable()->constrained('wilayahs')->restrictOnDelete());
        Schema::create('postal_imports', function (Blueprint $t) {
            $t->id();
            $t->string('filename');
            $t->string('checksum', 64)->unique();
            $t->unsignedInteger('row_count');
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });
        Schema::create('postal_locations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('postal_import_id')->constrained()->restrictOnDelete();
            $t->string('kode_pos', 5)->index();
            foreach (['kelurahan_desa', 'kecamatan', 'kota_kabupaten', 'provinsi'] as $field) {
                $t->string($field);
            }
            $t->string('identity_hash', 64)->unique();
            $t->timestamps();
        });
        Schema::create('postal_import_locations', function (Blueprint $t) {
            $t->foreignId('postal_import_id')->constrained('postal_imports')->restrictOnDelete();
            $t->foreignId('postal_location_id')->constrained('postal_locations')->restrictOnDelete();
            $t->primary(['postal_import_id', 'postal_location_id']);
        });
        Schema::create('jemaat', function (Blueprint $t) {
            $t->id();
            $t->string('nama')->index();
            $t->string('nama_panggilan')->nullable();
            $t->string('nama_normalized')->index();
            $t->string('email')->nullable();
            $t->string('nomor_wa', 50)->nullable();
            $t->string('phone_normalized', 50)->nullable()->index();
            $t->string('jenis_kelamin', 10)->nullable();
            $t->date('tanggal_lahir')->nullable();
            $t->foreignId('wilayah_id')->constrained('wilayahs')->restrictOnDelete();
            $t->string('kode_pos', 5)->nullable();
            $t->foreignId('postal_location_id')->nullable()->constrained('postal_locations')->restrictOnDelete();
            $t->text('alamat_lengkap')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->softDeletes();
        });
        foreach (['data_pembimbing', 'data_anak_pa'] as $name) {
            Schema::table($name, function (Blueprint $t) {
                $t->foreignId('jemaat_id')->nullable()->constrained('jemaat')->restrictOnDelete();
                $t->unsignedTinyInteger('active_identity')->nullable();
                $t->unique(['jemaat_id', 'active_identity']);
                $t->unsignedBigInteger('blesscomn_id')->nullable()->change();
            });
        }
        Schema::create('blesscomn_memberships', function (Blueprint $t) {
            $t->id();
            $t->foreignId('jemaat_id')->constrained('jemaat')->restrictOnDelete();
            $t->foreignId('blesscomn_id')->constrained('blesscomns')->restrictOnDelete();
            $t->string('peran', 20)->default('anggota');
            $t->unsignedTinyInteger('active')->nullable();
            $t->timestamp('started_at');
            $t->timestamp('ended_at')->nullable();
            $t->timestamps();
            $t->unique(['jemaat_id', 'active']);
        });
        Schema::create('pa_relationships', function (Blueprint $t) {
            $t->id();
            $t->foreignId('jemaat_id')->constrained('jemaat')->restrictOnDelete();
            $t->foreignId('mentor_id')->constrained('jemaat')->restrictOnDelete();
            $t->unsignedTinyInteger('active')->nullable();
            $t->timestamp('started_at');
            $t->timestamp('ended_at')->nullable();
            $t->timestamps();
            $t->unique(['jemaat_id', 'active']);
        });
        Schema::create('jemaat_legacy_links', function (Blueprint $t) {
            $t->id();
            $t->string('source');
            $t->unsignedBigInteger('source_id');
            $t->foreignId('jemaat_id')->constrained('jemaat')->restrictOnDelete();
            $t->json('snapshot');
            $t->timestamps();
            $t->unique(['source', 'source_id']);
        });
        Schema::create('pending_registrations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('wilayah_id')->constrained('wilayahs')->restrictOnDelete();
            $t->json('profile');
            $t->json('candidate_ids');
            $t->string('status')->default('pending')->index();
            $t->foreignId('resolved_jemaat_id')->nullable()->constrained('jemaat')->restrictOnDelete();
            $t->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $t->timestamps();
        });
        Schema::create('registration_requests', function (Blueprint $t) {
            $t->uuid('request_id')->primary();
            $t->foreignId('created_by')->constrained('users');
            $t->string('payload_hash', 64);
            $t->foreignId('jemaat_id')->nullable()->constrained('jemaat');
            $t->foreignId('pending_registration_id')->nullable()->constrained('pending_registrations');
        });
        Schema::create('ignite_sessions', function (Blueprint $t) {
            $t->id();
            $t->date('tanggal')->unique();
            $t->string('nama')->default('Ignite Service');
            $t->timestamps();
        });
        Schema::create('ignite_submissions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('ignite_session_id')->constrained('ignite_sessions')->restrictOnDelete();
            $t->foreignId('wilayah_id')->constrained('wilayahs')->restrictOnDelete();
            $t->timestamp('completed_at')->nullable();
            $t->unsignedInteger('revision')->default(0);
            $t->foreignId('completed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->unique(['ignite_session_id', 'wilayah_id']);
        });
        Schema::create('ignite_attendances', function (Blueprint $t) {
            $t->id();
            $t->foreignId('ignite_session_id')->constrained('ignite_sessions')->restrictOnDelete();
            $t->foreignId('jemaat_id')->constrained('jemaat')->restrictOnDelete();
            $t->foreignId('wilayah_id')->constrained('wilayahs')->restrictOnDelete();
            $t->foreignId('postal_location_id')->nullable()->constrained('postal_locations')->restrictOnDelete();
            $t->string('kode_pos', 5)->nullable();
            $t->boolean('hadir')->default(false);
            $t->unsignedInteger('version')->default(1);
            $t->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->unique(['ignite_session_id', 'jemaat_id']);
        });
        Schema::create('ignite_pending_attendances', function (Blueprint $t) {
            $t->id();
            $t->foreignId('ignite_session_id')->constrained('ignite_sessions')->restrictOnDelete();
            $t->foreignId('pending_registration_id')->constrained('pending_registrations')->restrictOnDelete();
            $t->boolean('hadir')->default(true);
            $t->unsignedInteger('version')->default(1);
            $t->timestamps();
            $t->unique(['ignite_session_id', 'pending_registration_id'], 'ignite_pending_unique');
        });
        Schema::create('jemaat_migration_runs', function (Blueprint $t) {
            $t->id();
            $t->string('checksum', 64)->unique();
            $t->foreignId('approved_by')->constrained('users');
            $t->string('backup_checksum', 64);
            $t->json('report');
            $t->timestamp('created_at');
        });
        Schema::create('identity_locks', function (Blueprint $t) {
            $t->id();
        });
        DB::table('identity_locks')->insert(['id' => 1]);
    }

    public function down(): void
    {
        foreach (['jemaat_migration_runs', 'identity_locks', 'ignite_pending_attendances', 'ignite_attendances', 'ignite_submissions', 'ignite_sessions', 'registration_requests', 'pending_registrations', 'jemaat_legacy_links', 'pa_relationships', 'blesscomn_memberships'] as $name) {
            Schema::dropIfExists($name);
        }
        foreach (['data_pembimbing', 'data_anak_pa'] as $name) {
            Schema::table($name, function (Blueprint $t) {
                $t->dropUnique(['jemaat_id', 'active_identity']);
                if (DB::getDriverName() !== 'sqlite') {
                    $t->dropForeign(['jemaat_id']);
                } $t->dropColumn(['jemaat_id', 'active_identity']);
            });
        }
        foreach (['jemaat', 'postal_import_locations', 'postal_locations', 'postal_imports'] as $name) {
            Schema::dropIfExists($name);
        }
        Schema::table('users', function (Blueprint $t) {
            if (DB::getDriverName() !== 'sqlite') {
                $t->dropForeign(['wilayah_id']);
            } $t->dropColumn('wilayah_id');
        });
    }
};
