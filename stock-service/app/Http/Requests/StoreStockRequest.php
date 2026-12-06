<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreStockRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'bahan' => ['required', 'string', 'max:100', 'unique:stocks,bahan'],
            'nama' => ['required', 'string', 'max:255'],
            'satuan' => ['required', 'in:lembar,meter,pcs'],
            'jumlah' => ['required', 'numeric', 'min:0'],
            'batas_minimum' => ['required', 'numeric', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'bahan.required' => 'Kunci bahan wajib diisi.',
            'bahan.unique' => 'Kunci bahan sudah terdaftar.',
            'nama.required' => 'Nama bahan wajib diisi.',
            'satuan.required' => 'Satuan wajib diisi.',
            'satuan.in' => 'Satuan harus lembar, meter, atau pcs.',
            'jumlah.required' => 'Jumlah stok wajib diisi.',
            'jumlah.numeric' => 'Jumlah stok harus berupa angka.',
            'jumlah.min' => 'Jumlah stok tidak boleh negatif.',
            'batas_minimum.required' => 'Batas minimum wajib diisi.',
            'batas_minimum.numeric' => 'Batas minimum harus berupa angka.',
            'batas_minimum.min' => 'Batas minimum tidak boleh negatif.',
        ];
    }
}
