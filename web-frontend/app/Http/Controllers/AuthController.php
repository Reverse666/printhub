<?php

namespace App\Http\Controllers;

use App\Services\ApiClient;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function showLoginForm()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $response = ApiClient::post('auth', '/api/login', [
            'email' => $request->email,
            'password' => $request->password,
        ]);

        if ($response->successful()) {
            $data = $response->json('data');
            session([
                'jwt_token' => $data['token'],
                'user' => $data['user'],
            ]);

            if (($data['user']['role'] ?? '') === 'admin') {
                return redirect()->route('admin.dashboard')->with('success', 'Selamat datang kembali, ' . $data['user']['name'] . '!');
            }

            return redirect()->route('catalog.index')->with('success', 'Selamat datang kembali, ' . $data['user']['name'] . '!');
        }

        $message = $response->json('message') ?? 'Email atau password salah.';
        return back()->withInput()->with('error', $message);
    }

    public function showRegisterForm()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email',
            'no_hp' => 'nullable|string|max:20',
            'password' => 'required|string|min:6|confirmed',
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        $response = ApiClient::post('auth', '/api/register', [
            'name' => $request->name,
            'email' => $request->email,
            'no_hp' => $request->no_hp,
            'password' => $request->password,
            'password_confirmation' => $request->password_confirmation,
        ]);

        if ($response->successful()) {
            $data = $response->json('data');
            session([
                'jwt_token' => $data['token'],
                'user' => $data['user'],
            ]);

            return redirect()->route('catalog.index')->with('success', 'Pendaftaran berhasil! Selamat datang di PrintHub.');
        }

        $message = $response->json('message') ?? 'Pendaftaran gagal.';
        $errors = $response->json('errors') ?? [];

        return back()->withInput()->with('error', $message)->withErrors($errors);
    }

    public function logout()
    {
        session()->forget(['jwt_token', 'user']);
        return redirect()->route('login')->with('success', 'Anda telah berhasil logout.');
    }
}
