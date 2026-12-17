<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class AkunController extends Controller
{
    public function edit()
    {
        return view('akun.edit', ['user' => Auth::user()]);
    }

    public function update(Request $request)
    {
        $user = Auth::user();

        $data = $request->validate([
            'name'          => ['required', 'string', 'max:255'],
            'username'      => [
                'required', 'string', 'max:50', 'regex:/^[A-Za-z0-9_.\-]+$/',
                Rule::unique('users', 'username')->ignore($user->id),
            ],
            'password_lama' => ['required', 'current_password'],
            'password'      => ['nullable', 'string', 'min:6', 'confirmed'],
        ], [
            'username.regex'                  => 'Username hanya boleh berisi huruf, angka, titik, tanda hubung, dan garis bawah, tanpa spasi.',
            'username.unique'                 => 'Username tersebut sudah dipakai.',
            'password_lama.current_password'  => 'Password saat ini tidak sesuai.',
            'password.min'                    => 'Password baru minimal 6 karakter.',
            'password.confirmed'              => 'Konfirmasi password baru tidak sama.',
        ]);

        $user->name     = $data['name'];
        $user->username = $data['username'];

        // Password diubah hanya jika kolom password baru diisi
        if (filled($data['password'] ?? null)) {
            $user->password = $data['password']; // otomatis di-hash oleh model
        }

        $user->save();

        return redirect()->route('akun.edit')->with('success', 'Akun berhasil diperbarui.');
    }
}