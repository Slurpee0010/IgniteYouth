<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('blesscomns', function (Blueprint $table) {
            $table->foreignId('wilayah_id')
                ->nullable()
                ->after('nama_blesscomn')
                ->constrained('wilayahs')
                ->nullOnDelete();

            $table->index(['wilayah_id', 'status_blesscomn'], 'blesscomn_wilayah_status_idx');
        });

        Schema::table('attendance_reports', function (Blueprint $table) {
            $table->foreignId('wilayah_id')
                ->nullable()
                ->after('blesscomn_id')
                ->constrained('wilayahs')
                ->nullOnDelete();

            $table->index(['wilayah_id', 'tanggal_blesscomn'], 'attendance_wilayah_date_idx');
        });

        Schema::table('blesscomn_splits', function (Blueprint $table) {
            $table->foreignId('wilayah_id')
                ->nullable()
                ->after('nama_blesscomn_baru')
                ->constrained('wilayahs')
                ->nullOnDelete();

            $table->index(['wilayah_id', 'tanggal_blesscomn_terbentuk'], 'split_wilayah_formed_idx');
        });

        $wilayahMap = [];
        $usedCodes = [];

        $resolveWilayahId = function (?string $nama) use (&$wilayahMap, &$usedCodes): ?int {
            $normalizedName = trim((string) $nama);

            if ($normalizedName === '') {
                return null;
            }

            if (array_key_exists($normalizedName, $wilayahMap)) {
                return $wilayahMap[$normalizedName];
            }

            $existing = DB::table('wilayahs')
                ->where('nama', $normalizedName)
                ->first(['id', 'kode']);

            if ($existing) {
                $wilayahMap[$normalizedName] = (int) $existing->id;
                $usedCodes[] = $existing->kode;

                return (int) $existing->id;
            }

            $baseCode = Str::upper(Str::substr(Str::slug($normalizedName, ''), 0, 3));
            $baseCode = $baseCode !== '' ? $baseCode : 'WIL';
            $code = $baseCode;
            $counter = 1;

            while (
                in_array($code, $usedCodes, true)
                || DB::table('wilayahs')->where('kode', $code)->exists()
            ) {
                $suffix = str_pad((string) $counter, 2, '0', STR_PAD_LEFT);
                $code = Str::substr($baseCode, 0, 1) . $suffix;
                $counter++;
            }

            $id = DB::table('wilayahs')->insertGetId([
                'kode' => $code,
                'nama' => $normalizedName,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $usedCodes[] = $code;
            $wilayahMap[$normalizedName] = (int) $id;

            return (int) $id;
        };

        DB::table('blesscomns')
            ->select(['id', 'wilayah_blesscomn'])
            ->orderBy('id')
            ->get()
            ->each(function (object $item) use ($resolveWilayahId) {
                $wilayahId = $resolveWilayahId($item->wilayah_blesscomn);

                if ($wilayahId) {
                    DB::table('blesscomns')
                        ->where('id', $item->id)
                        ->update(['wilayah_id' => $wilayahId]);
                }
            });

        DB::table('attendance_reports')
            ->join('blesscomns', 'blesscomns.id', '=', 'attendance_reports.blesscomn_id')
            ->select([
                'attendance_reports.id',
                'attendance_reports.wilayah_blesscomn_snapshot',
                'blesscomns.wilayah_id as blesscomn_wilayah_id',
            ])
            ->orderBy('attendance_reports.id')
            ->get()
            ->each(function (object $item) use ($resolveWilayahId) {
                $wilayahId = $item->blesscomn_wilayah_id
                    ? (int) $item->blesscomn_wilayah_id
                    : $resolveWilayahId($item->wilayah_blesscomn_snapshot);

                if ($wilayahId) {
                    DB::table('attendance_reports')
                        ->where('id', $item->id)
                        ->update(['wilayah_id' => $wilayahId]);
                }
            });

        DB::table('blesscomn_splits')
            ->select(['id', 'wilayah_blesscomn_baru'])
            ->orderBy('id')
            ->get()
            ->each(function (object $item) use ($resolveWilayahId) {
                $wilayahId = $resolveWilayahId($item->wilayah_blesscomn_baru);

                if ($wilayahId) {
                    DB::table('blesscomn_splits')
                        ->where('id', $item->id)
                        ->update(['wilayah_id' => $wilayahId]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('blesscomn_splits', function (Blueprint $table) {
            $table->dropIndex('split_wilayah_formed_idx');
            $table->dropConstrainedForeignId('wilayah_id');
        });

        Schema::table('attendance_reports', function (Blueprint $table) {
            $table->dropIndex('attendance_wilayah_date_idx');
            $table->dropConstrainedForeignId('wilayah_id');
        });

        Schema::table('blesscomns', function (Blueprint $table) {
            $table->dropIndex('blesscomn_wilayah_status_idx');
            $table->dropConstrainedForeignId('wilayah_id');
        });
    }
};
