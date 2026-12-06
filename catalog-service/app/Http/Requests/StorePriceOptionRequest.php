<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class StorePriceOptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'ukuran' => 'required|string',
            'warna' => 'required|in:bw,warna,-',
            'harga_per_satuan' => 'required|integer|min:0',
            'bahan' => 'required|string',
            'pemakaian_per_satuan' => 'nullable|numeric|min:0',
        ];
    }

    public function messages(): array
    {
        return [
            'ukuran.required' => 'Ukuran wajib diisi.',
            'warna.required' => 'Warna wajib diisi.',
            'warna.in' => 'Warna tidak valid.',
            'harga_per_satuan.required' => 'Harga per satuan wajib diisi.',
            'bahan.required' => 'Bahan wajib diisi.',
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
