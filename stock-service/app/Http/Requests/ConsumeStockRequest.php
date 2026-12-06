<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ConsumeStockRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'order_id' => ['required', 'integer', 'min:1'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.bahan' => ['required', 'string'],
            'items.*.jumlah' => ['required', 'numeric', 'gt:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'order_id.required' => 'ID pesanan wajib diisi.',
            'items.required' => 'Daftar bahan wajib diisi.',
            'items.min' => 'Minimal 1 bahan harus disertakan.',
            'items.*.bahan.required' => 'Kunci bahan wajib diisi.',
            'items.*.jumlah.required' => 'Jumlah pemakaian bahan wajib diisi.',
            'items.*.jumlah.gt' => 'Jumlah pemakaian bahan harus lebih dari 0.',
        ];
    }
}
