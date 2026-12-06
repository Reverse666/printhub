<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class StoreProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nama' => 'required|string|max:255',
            'jenis' => 'required|in:dokumen,fotokopi,banner,stiker,kartu_nama,undangan',
            'satuan' => 'required|in:lembar,pcs,meter',
            'deskripsi' => 'nullable|string',
            'aktif' => 'nullable|boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'nama.required' => 'Nama produk wajib diisi.',
            'jenis.required' => 'Jenis produk wajib diisi.',
            'jenis.in' => 'Jenis produk tidak valid.',
            'satuan.required' => 'Satuan produk wajib diisi.',
            'satuan.in' => 'Satuan produk tidak valid.',
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(response()->json([
            'success' => false,
            'message' => 'Validasi gagal',
            'errors' => $validator->errors(),
        ], 422));
    }
}
