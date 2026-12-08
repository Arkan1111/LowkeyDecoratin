<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use App\Models\User;

class ResetPasswordController extends Controller
{
    public function showCustomerForm(Request $request, string $token)
    {
        return view('auth.reset-password', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function showAdminForm(Request $request, string $token)
    {
        return view('auth.admin.reset-password', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function reset(Request $request)
    {
        // Merge route token into request data
        $request->merge(['token' => $request->route('token')]);

        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email:rfc', 'max:255'],
            'password' => ['required', 'confirmed', 'min:8'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $isAdminRoute = $request->is('admin/*');
        $roles = $isAdminRoute ? ['admin', 'keuangan'] : ['customer'];

        $status = Password::broker()->reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) use ($roles) {
                // Verify user role matches route
                if (!in_array($user->role, $roles)) {
                    throw new \Exception('Role tidak cocok');
                }
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            $redirect = $isAdminRoute ? '/admin/login' : '/login';
            return redirect($redirect)->with('status', 'Kata sandi berhasil direset. Silakan login.');
        }

        return back()->withErrors(['email' => [__($status)]]);
    }
}