<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AccountController extends Controller
{
    public function edit()
    {
        return view('account.edit', ['user' => auth()->user()]);
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'password' => ['nullable', 'string', 'min:6', 'confirmed'],
        ], [
            'password.min' => 'Kata sandi baru minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak sama.',
        ]);

        if (!empty($validated['password'])) {
            $request->user()->update([
                'password' => Hash::make($validated['password']),
            ]);

            return redirect()->route('account.edit')->with('success', 'Kata sandi akun berhasil diperbarui.');
        }

        return redirect()->route('account.edit')->with('success', 'Tidak ada perubahan kata sandi pada akun.');
    }
}
