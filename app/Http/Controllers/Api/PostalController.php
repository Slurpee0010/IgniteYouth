<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PostalLocation;
use App\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PostalController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate(['kode_pos' => ['required', 'regex:/^[0-9]{5}$/']]);

        return response()->json(['data' => PostalLocation::whereIn('id', DB::table('postal_import_locations')->where('postal_import_id', DB::table('postal_imports')->max('id'))->select('postal_location_id'))->where('kode_pos', $data['kode_pos'])->orderBy('kelurahan_desa')->get()]);
    }

    public function imports(Request $request)
    {
        abort_unless($request->user()->can('manage-postal'), 403);

        return response()->json(['data' => DB::table('postal_imports')->orderByDesc('id')->limit(30)->get()]);
    }

    public function store(Request $request)
    {
        abort_unless($request->user()->can('manage-postal'), 403);
        $request->validate(['file' => 'required|file|max:20480']);
        $file = $request->file('file');
        $checksum = hash_file('sha256', $file->getRealPath());
        if ($existing = DB::table('postal_imports')->where('checksum', $checksum)->first()) {
            return response()->json(['data' => $existing]);
        }
        $handle = fopen($file->getRealPath(), 'r');
        try {
            $headers = fgetcsv($handle, 0, ',', '"', '');
            if ($headers) {
                $headers[0] = ltrim($headers[0], "\xEF\xBB\xBF");
            }
            $required = ['kode_pos', 'kelurahan_desa', 'kecamatan', 'kota_kabupaten', 'provinsi'];
            if (! $headers || array_diff($required, $headers) || count(array_unique($headers)) !== count($headers)) {
                throw ValidationException::withMessages(['file' => ['Header CSV harus memuat: '.implode(', ', $required)]]);
            }
            $rows = [];
            $line = 1;
            while (($values = fgetcsv($handle, 0, ',', '"', '')) !== false) {
                $line++;
                if ($values === [null]) {
                    continue;
                }
                if (count($values) !== count($headers)) {
                    throw ValidationException::withMessages(['file' => ["Jumlah kolom tidak sesuai pada baris {$line}."]]);
                }
                $row = array_intersect_key(array_map('trim', array_combine($headers, $values)), array_flip($required));
                if (! preg_match('/^[0-9]{5}$/', $row['kode_pos']) || count(array_filter($row, fn ($v) => $v !== '' && mb_strlen($v) <= 255)) !== 5) {
                    throw ValidationException::withMessages(['file' => ["Data lokasi tidak valid pada baris {$line}."]]);
                }
                ksort($row);
                $rows[hash('sha256', json_encode(array_map('mb_strtolower', $row)))] = $row;
            }
            if (! $rows) {
                throw ValidationException::withMessages(['file' => ['CSV tidak berisi data.']]);
            }
        } finally {
            fclose($handle);
        }
        $id = DB::transaction(function () use ($rows, $checksum, $file, $request) {
            app(\App\Services\MinistryService::class)->lock();
            if ($id = DB::table('postal_imports')->where('checksum', $checksum)->value('id')) {
                return $id;
            }
            $id = DB::table('postal_imports')->insertGetId(['filename' => basename($file->getClientOriginalName()), 'checksum' => $checksum, 'row_count' => count($rows), 'created_by' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()]);
            foreach ($rows as $hash => $row) {
                $location = PostalLocation::firstOrCreate(['identity_hash' => $hash], $row + ['postal_import_id' => $id]);
                DB::table('postal_import_locations')->insert(['postal_import_id' => $id, 'postal_location_id' => $location->id]);
            }
            app(AuditLogService::class)->record($request->user(), 'postal', 'imported', null, [], ['import_id' => $id, 'rows' => count($rows)]);

            return $id;
        });

        return response()->json(['data' => DB::table('postal_imports')->find($id)], 201);
    }
}
