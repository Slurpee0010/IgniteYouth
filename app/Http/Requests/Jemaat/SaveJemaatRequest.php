<?php

namespace App\Http\Requests\Jemaat;

use App\Models\PostalLocation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveJemaatRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage-jemaat');
    }

    public function rules(): array
    {
        return [
            'request_id' => ['sometimes', 'uuid'],
            'nama' => ['required', 'string', 'max:255'], 'nama_panggilan' => ['nullable', 'string', 'max:255'],
            'wilayah_id' => ['required', 'integer', Rule::exists('wilayahs', 'id')],
            'email' => ['nullable', 'email', 'max:255'], 'nomor_wa' => ['nullable', 'string', 'max:50'],
            'jenis_kelamin' => ['nullable', Rule::in(['pria', 'wanita'])],
            'tanggal_lahir' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:'.now('Asia/Jakarta')->toDateString()],
            'kode_pos' => ['nullable', 'regex:/^[0-9]{5}$/'],
            'postal_location_id' => ['nullable', 'integer', Rule::exists('postal_locations', 'id')],
            'alamat_lengkap' => ['nullable', 'string', 'max:2000'], 'confirm_distinct' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return ['required' => ':attribute wajib diisi.', 'email' => 'Alamat email tidak valid.', 'date_format' => 'Gunakan tanggal dengan format YYYY-MM-DD.', 'before_or_equal' => 'Tanggal lahir tidak boleh melebihi hari ini.', 'kode_pos.regex' => 'Kode pos harus berisi 5 angka.', 'exists' => 'Pilihan :attribute tidak tersedia.', 'max' => ':attribute melebihi panjang maksimum.'];
    }

    public function attributes(): array
    {
        return ['nama' => 'Nama', 'wilayah_id' => 'Wilayah pelayanan', 'nomor_wa' => 'Nomor WhatsApp', 'postal_location_id' => 'Lokasi'];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $location = $this->filled('postal_location_id') ? PostalLocation::find($this->input('postal_location_id')) : null;
            if ($location && $location->kode_pos !== $this->input('kode_pos', $this->route('jemaat')?->kode_pos)) {
                $validator->errors()->add('kode_pos', 'Kode pos tidak sesuai dengan lokasi yang dipilih.');
            }
        });
    }
}
