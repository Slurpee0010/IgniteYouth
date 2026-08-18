<?php

namespace App\Http\Requests\Blesscomn;

use App\Enums\BlesscomnStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBlesscomnRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('manage-blesscomns');
    }

    public function rules(): array
    {
        $blesscomn = $this->route('blesscomn');
        $blesscomnId = is_object($blesscomn) ? $blesscomn->id : $blesscomn;

        return [
            'nama_blesscomn' => [
                'required',
                'string',
                'max:255',
                Rule::unique('blesscomns', 'nama_blesscomn')
                    ->ignore($blesscomnId)
                    ->where(fn ($query) => $query->whereNull('deleted_at')),
            ],
            'wilayah_id' => ['required', 'integer', Rule::exists('wilayahs', 'id')],
            'tanggal_blesscomn_terbentuk' => ['required', 'date'],
            'ketua_blesscomn' => ['required', 'string', 'max:255'],
            'assistent_blesscomn' => ['nullable', 'string', 'max:255'],
            'parent_blesscomn_id' => [
                'nullable',
                Rule::exists('blesscomns', 'id')->whereNull('deleted_at'),
            ],
            'status_blesscomn' => ['nullable', Rule::in(BlesscomnStatus::selectableValues())],
        ];
    }
}
