<?php

namespace App\Http\Requests\Wilayah;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateWilayahRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('manage-wilayahs');
    }

    public function rules(): array
    {
        $wilayah = $this->route('wilayah');
        $wilayahId = is_object($wilayah) ? $wilayah->id : $wilayah;

        return [
            'kode' => ['required', 'string', 'max:20', Rule::unique('wilayahs', 'kode')->ignore($wilayahId)],
            'nama' => ['required', 'string', 'max:255', Rule::unique('wilayahs', 'nama')->ignore($wilayahId)],
        ];
    }
}
