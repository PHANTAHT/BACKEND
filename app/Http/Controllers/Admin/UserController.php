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

        return view('admin.users.index', compact('users'));
    }

    public function create()
    {
        return view('admin.users.form', ['user' => new User()]);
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
        User::create($data);
        return redirect()->route('admin.users.index')->with('status', 'Anggota ditambahkan.');
    }

    public function edit(User $user)
    {
        return view('admin.users.form', compact('user'));
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($user->id)],
            'no_telp' => ['nullable', 'string', 'max:20'],
            'alamat' => ['nullable', 'string', 'max:255'],
            'role' => ['required', Rule::in(['admin', 'anggota'])],
            'status_keanggotaan' => ['required', Rule::in(['aktif', 'nonaktif'])],
            'password' => ['nullable', Password::min(6)],
        ]);

        if (empty($data['password'])) unset($data['password']);

        $user->update($data);
        return redirect()->route('admin.users.index')->with('status', 'Data anggota diperbarui.');
    }

    public function destroy(User $user)
    {
        $user->delete();
        return back()->with('status', 'Anggota dihapus.');
    }
}
