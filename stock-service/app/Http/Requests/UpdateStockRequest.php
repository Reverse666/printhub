<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStockRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $stockId = $this->route('id');

        return [
            'bahan' => ['sometimes', 'required', 'string', 'max:100', Rule::unique('stocks', 'bahan')->ignore($stockId)],
            'nama' => ['sometimes', 'required', 'string', 'max:255'],
            'satuan' => ['sometimes', 'required', 'in:lembar,meter,pcs'],
            'batas_minimum' => ['sometimes', 'required', 'numeric', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'bahan.unique' => 'Kunci bahan sudah digunakan.',
            'satuan.in' => 'Satuan harus lembar, meter, atau pcs.',
            'batas_minimum.numeric' => 'Batas minimum harus berupa angka.',
            'batas_minimum.min' => 'Batas minimum tidak boleh negatif.',
        ];
    }
}
