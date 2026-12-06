<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class CreateOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|integer',
            'items.*.ukuran' => 'required|string',
            'items.*.warna' => 'required|string',
            'items.*.bolak_balik' => 'nullable|boolean',
            'items.*.jumlah' => 'required|integer|min:1',
            'items.*.salinan' => 'nullable|integer|min:1',
            'catatan' => 'nullable|string',
        ];
    }

    public function messages(): array
    {
        return [
            'items.required' => 'Item pesanan wajib diisi.',
            'items.array' => 'Item pesanan harus berupa array.',
            'items.min' => 'Pesanan minimal harus memiliki 1 item.',
            'items.*.product_id.required' => 'Product ID wajib diisi pada setiap item.',
            'items.*.ukuran.required' => 'Ukuran wajib diisi pada setiap item.',
            'items.*.warna.required' => 'Warna wajib diisi pada setiap item.',
            'items.*.jumlah.required' => 'Jumlah wajib diisi pada setiap item.',
            'items.*.jumlah.min' => 'Jumlah item minimal 1.',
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
