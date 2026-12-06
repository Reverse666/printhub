<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RestockRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'jumlah' => ['required', 'numeric', 'gt:0'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'jumlah.required' => 'Jumlah penambahan stok wajib diisi.',
            'jumlah.numeric' => 'Jumlah penambahan stok harus berupa angka.',
            'jumlah.gt' => 'Jumlah penambahan stok harus lebih dari 0.',
            'keterangan.max' => 'Keterangan maksimal 255 karakter.',
        ];
    }
}
