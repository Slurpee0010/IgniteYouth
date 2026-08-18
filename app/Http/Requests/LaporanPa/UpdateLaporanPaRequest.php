<?php

namespace App\Http\Requests\LaporanPa;

use App\Models\AnakPa;
use App\Models\Buku;
use App\Models\Pembimbing;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateLaporanPaRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->filled('anak_pa_ids')) {
            return;
        }

        if ($this->filled('anak_pa_id')) {
            $this->merge([
                'anak_pa_ids' => [(int) $this->input('anak_pa_id')],
            ]);
        }
    }

    public function authorize(): bool
    {
        return (bool) $this->user()?->can('manage-laporan-pa');
    }

    public function rules(): array
    {
        return [
            'wilayah_id' => ['required', 'integer', Rule::exists('wilayahs', 'id')],
            'pembimbing_id' => ['required', 'integer', Rule::exists('data_pembimbing', 'id')->whereNull('deleted_at')],
            'anak_pa_id' => ['nullable', 'integer', Rule::exists('data_anak_pa', 'id')->whereNull('deleted_at')],
            'anak_pa_ids' => ['required', 'array', 'min:1'],
            'anak_pa_ids.*' => ['required', 'integer', 'distinct', Rule::exists('data_anak_pa', 'id')->whereNull('deleted_at')],
            'buku_id' => ['required', 'integer', Rule::exists('data_buku', 'id')->whereNull('deleted_at')],
            'bab' => ['required', 'integer', 'min:1'],
            'tanggal_pa' => ['required', 'date'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $buku = $this->filled('buku_id') ? Buku::query()->find((int) $this->input('buku_id')) : null;

            if ($buku && $this->filled('bab') && (int) $this->input('bab') > $buku->jumlah_bab) {
                $validator->errors()->add('bab', 'Bab tidak boleh melebihi jumlah bab buku yang dipilih.');
            }

            $pembimbing = $this->filled('pembimbing_id') ? Pembimbing::query()->find((int) $this->input('pembimbing_id')) : null;
            $wilayahId = $this->filled('wilayah_id') ? (int) $this->input('wilayah_id') : null;
            $anakPaIds = collect($this->input('anak_pa_ids', []))
                ->filter(fn (mixed $value) => is_numeric($value))
                ->map(fn (mixed $value) => (int) $value)
                ->unique()
                ->values();

            if ($wilayahId && $pembimbing && $pembimbing->wilayah_id !== $wilayahId) {
                $validator->errors()->add('pembimbing_id', 'Pembimbing harus berada pada wilayah yang dipilih.');
            }

            $anakPaIds->each(function (int $anakPaId) use ($pembimbing, $validator, $wilayahId) {
                $anakPa = AnakPa::query()->find($anakPaId);

                if (! $anakPa) {
                    return;
                }

                if ($wilayahId && $anakPa->wilayah_id !== $wilayahId) {
                    $validator->errors()->add('anak_pa_ids', 'Semua Anak PA harus berada pada wilayah yang dipilih.');
                }

                if ($anakPa->pembimbing_id && $pembimbing && $anakPa->pembimbing_id !== $pembimbing->id) {
                    $validator->errors()->add('anak_pa_ids', 'Semua Anak PA harus sesuai dengan pembimbing utamanya.');
                }
            });
        });
    }
}
