<?php

namespace App\Http\Requests\AnakPa;

use App\Models\Buku;
use App\Models\Pembimbing;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateAnakPaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('manage-anak-pa');
    }

    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'nomor_wa' => ['nullable', 'string', 'max:50'],
            'wilayah_id' => ['required', 'integer', Rule::exists('wilayahs', 'id')],
            'blesscomn_id' => ['required', 'integer', Rule::exists('blesscomns', 'id')->whereNull('deleted_at')],
            'pembimbing_id' => ['nullable', 'integer', Rule::exists('data_pembimbing', 'id')->whereNull('deleted_at')],
            'buku_id' => [
                'nullable',
                function (string $attribute, mixed $value, \Closure $fail) {
                    if ($value === null || $value === 'lainnya') {
                        return;
                    }

                    if (! is_numeric($value) || ! Buku::query()->whereKey((int) $value)->whereNull('deleted_at')->exists()) {
                        $fail('Pilihan buku tidak valid.');
                    }
                },
            ],
            'buku_lainnya' => [Rule::requiredIf($this->input('buku_id') === 'lainnya'), 'nullable', 'string', 'max:255'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if (! $this->filled('pembimbing_id') || ! $this->filled('wilayah_id')) {
                return;
            }

            $pembimbing = Pembimbing::query()->find((int) $this->input('pembimbing_id'));

            if ($pembimbing && $pembimbing->wilayah_id !== (int) $this->input('wilayah_id')) {
                $validator->errors()->add('pembimbing_id', 'Pembimbing harus berasal dari wilayah yang sama.');
            }
        });
    }
}
