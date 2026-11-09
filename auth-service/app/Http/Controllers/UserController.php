<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;

class UserController extends Controller
{
    /**
     * GET /api/users - Daftar pengguna (admin only)
     */
    public function index()
    {
        $users = User::select('id', 'name', 'email', 'no_hp', 'role', 'created_at')->get();

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => $users,
        ]);
    }

    /**
     * GET /internal/users/{id} - Data user untuk layanan lain
     */
    public function show($id)
    {
        $user = User::select('id', 'name', 'no_hp', 'role')->find($id);

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Pengguna tidak ditemukan',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => $user,
        ]);
    }
}
