<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'jumlah' => ['required', 'integer', 'min:1'],
            'bukti' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'jumlah.required' => 'Jumlah pembayaran wajib diisi.',
            'jumlah.integer' => 'Jumlah pembayaran harus berupa angka bulat.',
            'jumlah.min' => 'Jumlah pembayaran minimal Rp1.',
            'bukti.required' => 'Bukti transfer wajib diunggah.',
            'bukti.file' => 'Bukti transfer harus berupa file.',
            'bukti.mimes' => 'Bukti transfer harus berformat JPG, PNG, atau PDF.',
            'bukti.max' => 'Ukuran file bukti maksimal 2 MB.',
        ];
    }
}
