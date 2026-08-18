<?php

namespace App\Http\Requests\Pembimbing;

use App\Models\AnakPa;
use App\Models\Buku;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdatePembimbingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('manage-pembimbing');
    }

    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'nomor_wa' => ['nullable', 'string', 'max:50'],
            'wilayah_id' => ['required', 'integer', Rule::exists('wilayahs', 'id')],
            'blesscomn_id' => ['required', 'integer', Rule::exists('blesscomns', 'id')->whereNull('deleted_at')],
            'parent_pembimbing_id' => ['nullable', 'integer', Rule::exists('data_pembimbing', 'id')->whereNull('deleted_at')],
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
            'anak_pa_ids' => ['nullable', 'array'],
            'anak_pa_ids.*' => ['integer', Rule::exists('data_anak_pa', 'id')->whereNull('deleted_at')],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($this->filled('parent_pembimbing_id') && $this->currentPembimbingId() !== null) {
                if ((int) $this->input('parent_pembimbing_id') === $this->currentPembimbingId()) {
                    $validator->errors()->add('parent_pembimbing_id', 'Pembimbing tidak boleh menjadi parent bagi dirinya sendiri.');
                }
            }

            $anakPaIds = array_filter((array) $this->input('anak_pa_ids', []));
            $wilayahId = $this->input('wilayah_id');

            if ($wilayahId && $anakPaIds !== []) {
                $invalidNames = AnakPa::query()
                    ->whereIn('id', $anakPaIds)
                    ->where('wilayah_id', '!=', (int) $wilayahId)
                    ->pluck('nama')
                    ->all();

                if ($invalidNames !== []) {
                    $validator->errors()->add(
                        'anak_pa_ids',
                        'Semua Anak PA yang dipilih harus berada di wilayah yang sama dengan pembimbing.',
                    );
                }
            }
        });
    }

    protected function currentPembimbingId(): ?int
    {
        $pembimbing = $this->route('pembimbing');

        if (is_object($pembimbing)) {
            return $pembimbing->id;
        }

        return is_numeric($pembimbing) ? (int) $pembimbing : null;
    }
}
