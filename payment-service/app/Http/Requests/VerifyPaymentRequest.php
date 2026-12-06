<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class VerifyPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', 'in:diterima,ditolak'],
            'catatan_admin' => ['required_if:status,ditolak', 'nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'status.required' => 'Status verifikasi wajib diisi.',
            'status.in' => 'Status verifikasi harus diterima atau ditolak.',
            'catatan_admin.required_if' => 'Catatan admin wajib diisi jika pembayaran ditolak.',
            'catatan_admin.max' => 'Catatan admin maksimal 500 karakter.',
        ];
    }
}
