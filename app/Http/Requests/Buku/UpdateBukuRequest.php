<?php

namespace App\Http\Requests\Buku;

use App\Enums\JenisBuku;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBukuRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('manage-books');
    }

    public function rules(): array
    {
        $buku = $this->route('buku');
        $bukuId = is_object($buku) ? $buku->id : $buku;

        return [
            'id_buku' => ['required', 'string', 'max:100', Rule::unique('data_buku', 'id_buku')->ignore($bukuId)],
            'nama_buku' => ['required', 'string', 'max:255'],
            'jenis_buku' => ['required', Rule::in(JenisBuku::values())],
            'jumlah_bab' => ['required', 'integer', 'min:1'],
        ];
    }
}
