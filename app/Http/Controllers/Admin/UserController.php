<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $users = User::query()
            ->when($request->filled('q'), fn ($q) =>
                $q->where('nama_lengkap', 'like', "%{$request->q}%")
                  ->orWhere('email', 'like', "%{$request->q}%"))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return response()->json([
            'users' => $users
        ]);
    }

    public function show($id)
    {
        return response()->json(User::findOrFail($id));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'no_telp' => ['nullable', 'string', 'max:20'],
            'alamat' => ['nullable', 'string', 'max:255'],
            'role' => ['required', Rule::in(['admin', 'anggota'])],
            'status_keanggotaan' => ['required', Rule::in(['aktif', 'nonaktif'])],
            'password' => ['required', Password::min(6)],
        ]);
        $user = User::create($data);
        return response()->json([
            'status' => 'success',
            'user' => $user,
            'message' => 'Anggota ditambahkan.'
        ]);
    }

    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);
        $data = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($user->id)],
            'no_telp' => ['nullable', 'string', 'max:20'],
            'alamat' => ['nullable', 'string', 'max:255'],
            'role' => ['required', Rule::in(['admin', 'anggota'])],
            'status_keanggotaan' => ['required', Rule::in(['aktif', 'nonaktif'])],
        ]);

        $user->update($data);
        return response()->json([
            'status' => 'success',
            'user' => $user,
            'message' => 'Data anggota diperbarui.'
        ]);
    }

    public function destroy($id)
    {
        $user = User::findOrFail($id);
        $user->delete();
        return response()->json([
            'status' => 'success',
            'message' => 'Anggota dihapus.'
        ]);
    }
}
