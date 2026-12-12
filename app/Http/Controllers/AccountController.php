<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Hash;

class AccountController extends Controller
{
    public function edit()
    {
        return view('account.edit', ['user' => auth()->user()]);
    }

    public function updateWhatsapp(Request $request)
    {
        $user = $request->user();
        abort_unless($user->isOperator(), 403);

        $validated = $request->validateWithBag('whatsapp', [
            'enabled' => 'required|boolean',
            'phone' => 'nullable|string|max:32',
        ]);

        $enabled = $request->boolean('enabled');
        $phone = User::normalizeWhatsappPhone($validated['phone'] ?? null);
        if ($enabled && !$phone) {
            throw ValidationException::withMessages([
                'phone' => 'Masukkan nomor WhatsApp Indonesia berawalan 08 atau +62.',
            ])->errorBag('whatsapp');
        }

        $user->whatsapp_notifications_enabled = $enabled;
        $user->whatsapp_opt_in_at = $enabled ? now() : null;
        if ($enabled) {
            $user->phone = $phone;
        }
        $user->save();

        return redirect()->route('account.edit')->with('success', $enabled
            ? 'Pengingat WhatsApp diaktifkan untuk akun Anda.'
            : 'Pengingat WhatsApp dinonaktifkan untuk akun Anda.');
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
