<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ProfileController extends Controller
{
    public function index(Request $request)
    {
        return view('profile.index', ['user' => $request->user()]);
    }

    public function updatePassword(Request $request)
    {
        $validated = $request->validate([
            'current_password' => ['bail', 'required', 'string', 'current_password'],
            'password' => ['bail', 'required', 'string', 'min:8', 'different:current_password',
                function (string $attribute, mixed $value, \Closure $fail) {
                    if (strlen($value) > 72) {
                        $fail('Password baru maksimal 72 byte.');
                    }
                },
            ],
            'password_confirmation' => ['bail', 'required', 'string', 'same:password'],
        ], [
            'current_password.required' => 'Password lama wajib diisi.',
            'current_password.string' => 'Password lama harus berupa teks.',
            'current_password.current_password' => 'Password lama tidak sesuai.',
            'password.required' => 'Password baru wajib diisi.',
            'password.string' => 'Password baru harus berupa teks.',
            'password.min' => 'Password baru minimal 8 karakter.',
            'password.different' => 'Password baru harus berbeda dari password lama.',
            'password_confirmation.required' => 'Konfirmasi password baru wajib diisi.',
            'password_confirmation.string' => 'Konfirmasi password harus berupa teks.',
            'password_confirmation.same' => 'Konfirmasi password tidak sama dengan password baru.',
        ]);

        // Hanya akun yang sedang login, bukan ID yang dikirim melalui form.
        $user = $request->user();

        if (Hash::check($validated['password'], $user->password)) {
            throw ValidationException::withMessages([
                'password' => 'Password baru harus berbeda dari password lama.',
            ]);
        }

        $user->password = Hash::make($validated['password']);
        $user->setRememberToken(Str::random(60));
        $user->save();

        $request->session()->regenerate(true);

        return redirect()->route('profile.index')
            ->with('success', 'Password berhasil diubah.');
    }
}
