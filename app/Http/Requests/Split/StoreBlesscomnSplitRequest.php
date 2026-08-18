<?php

namespace App\Http\Requests\Split;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBlesscomnSplitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('manage-splits');
    }

    public function rules(): array
    {
        return [
            'blesscomn_asal_id' => [
                'required',
                'integer',
                Rule::exists('blesscomns', 'id')->whereNull('deleted_at'),
            ],
            'nama_blesscomn_baru' => [
                'required',
                'string',
                'max:255',
                Rule::unique('blesscomns', 'nama_blesscomn')->whereNull('deleted_at'),
            ],
            'wilayah_id' => ['required', 'integer', Rule::exists('wilayahs', 'id')],
            'tanggal_blesscomn_terbentuk' => ['required', 'date'],
            'ketua_blesscomn_baru' => ['required', 'string', 'max:255'],
            'assistent_blesscomn_baru' => ['required', 'string', 'max:255'],
        ];
    }
}
