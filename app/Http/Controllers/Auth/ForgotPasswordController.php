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

    public function showAdminForm()
    {
        return view('auth.admin.forgot-password');
    }

    public function sendResetLinkEmail(Request $request)
    {
        $request->validate([
            'email' => ['required', 'email:rfc', 'max:255'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
        ]);

        $isAdminRoute = $request->is('admin/*');
        $roles = $isAdminRoute ? ['admin', 'keuangan'] : ['customer'];

        $user = User::where('email', strtolower(trim($request->email)))
            ->whereIn('role', $roles)
            ->first();

        if (!$user) {
            // Return generic success to prevent email enumeration
            $redirectRoute = $isAdminRoute ? 'admin.password.request' : 'password.request';
            return redirect()->route($redirectRoute)
                ->with('status', 'Link reset kata sandi telah dikirim ke email Anda.');
        }

        $status = Password::broker()->sendResetLink(
            $request->only('email')
        );

        if ($status === Password::RESET_LINK_SENT) {
            $redirectRoute = $isAdminRoute ? 'admin.password.request' : 'password.request';
            return redirect()->route($redirectRoute)
                ->with('status', 'Link reset kata sandi telah dikirim ke email Anda.');
        }

        $redirectRoute = $isAdminRoute ? 'admin.password.request' : 'password.request';
        return redirect()->route($redirectRoute)
            ->withErrors(['email' => __($status)]);
    }
}