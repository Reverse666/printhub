<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class UpdatePriceOptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'ukuran' => 'sometimes|required|string',
            'warna' => 'sometimes|required|in:bw,warna,-',
            'harga_per_satuan' => 'sometimes|required|integer|min:0',
            'bahan' => 'sometimes|required|string',
            'pemakaian_per_satuan' => 'nullable|numeric|min:0',
        ];
    }

    public function messages(): array
    {
        return [
            'warna.in' => 'Warna tidak valid.',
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
