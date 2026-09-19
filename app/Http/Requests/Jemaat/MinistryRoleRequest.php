<?php

namespace App\Http\Requests\Jemaat;

use App\Models\Buku;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MinistryRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can(str_contains($this->path(), 'anak-pa') ? 'manage-anak-pa' : 'manage-pembimbing');
    }

    public function rules(): array
    {
        return [
            'jemaat_id' => ['required', 'integer', Rule::exists('jemaat', 'id')->whereNull('deleted_at')],
            'mentor_id' => ['sometimes', 'nullable', 'integer', Rule::exists('jemaat', 'id')->whereNull('deleted_at')],
            'blesscomn_id' => ['sometimes', 'nullable', 'integer', Rule::exists('blesscomns', 'id')->whereNull('deleted_at')],
            'buku_id' => ['nullable', function ($attribute, $value, $fail) {
                if ($value !== 'lainnya' && (! is_numeric($value) || ! Buku::find($value))) {
                    $fail('Pilihan buku tidak valid.');
                }
            }],
            'buku_lainnya' => [Rule::requiredIf($this->input('buku_id') === 'lainnya'), 'nullable', 'string', 'max:255'],
        ];
    }
}
