<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use App\Models\User;

class ForgotPasswordController extends Controller
{
    public function showCustomerForm()
    {
        return view('auth.forgot-password');
    }

    public function sendResetLinkEmail(Request $request)
    {
        $request->validate([
            'email' => ['required', 'email:rfc', 'max:255'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
        ]);

        // Universal: allow any role (customer, admin, keuangan)
        $user = User::where('email', strtolower(trim($request->email)))->first();

        if (!$user) {
            // Return generic success to prevent email enumeration
            return redirect()->route('password.request')
                ->with('status', 'Link reset kata sandi telah dikirim ke email Anda.');
        }

        $status = Password::broker()->sendResetLink(
            $request->only('email')
        );

        if ($status === Password::RESET_LINK_SENT) {
            return redirect()->route('password.request')
                ->with('status', 'Link reset kata sandi telah dikirim ke email Anda.');
        }

        return redirect()->route('password.request')
            ->withErrors(['email' => __($status)]);
    }
}