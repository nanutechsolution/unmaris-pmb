<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    public function edit()
    {
        return view('profile', [
            'user' => auth()->user(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'nomor_hp' => ['nullable', 'string', 'regex:/^0[0-9]{9,14}$/'],
        ], [
            'nomor_hp.regex' => 'Nomor HP tidak valid. Gunakan format 08xxxxxxxxxx.',
        ]);

        $phone = $validated['nomor_hp'] ?? null;
        $phoneChanged = $user->nomor_hp !== $phone;
        $emailChanged = $user->email !== $validated['email'];

        $user->fill([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'nomor_hp' => $phone,
        ]);

        if ($emailChanged) {
            $user->forceFill(['email_verified_at' => null]);
        }

        if ($phoneChanged) {
            $user->forceFill(['nomor_hp_verified_at' => null]);
        }

        $user->save();

        if ($emailChanged) {
            try {
                $user->sendEmailVerificationNotification();
            } catch (\Throwable $e) {
                report($e);

                return redirect()->route('verification.notice')
                    ->with('status', 'Email diperbarui, tetapi tautan verifikasi gagal dikirim. Tekan Kirim Ulang Email beberapa saat lagi.')
                    ->with('verification_mail_failed', true);
            }

            return redirect()->route('verification.notice')
                ->with('status', 'Email diperbarui. Silakan verifikasi alamat email baru Anda.');
        }

        return back()->with('status', 'Profil berhasil diperbarui.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'confirmed', Password::min(8)->letters()->numbers()],
        ], [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        if (! Hash::check($validated['current_password'], $request->user()->password)) {
            return back()->withErrors(['current_password' => 'Kata sandi saat ini tidak sesuai.']);
        }

        $request->user()->forceFill([
            'password' => Hash::make($validated['password']),
        ])->save();

        return back()->with('status', 'Kata sandi berhasil diperbarui.');
    }
}
