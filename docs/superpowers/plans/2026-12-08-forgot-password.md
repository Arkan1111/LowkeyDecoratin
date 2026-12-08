# Forgot Password Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Implement Laravel built-in password reset for Customer, Admin, and Keuangan roles with unified controllers and role-aware views.

**Architecture:** Two unified controllers (`ForgotPasswordController`, `ResetPasswordController`) handle all roles. Routes split by role prefix (`/` for customer, `/admin` for admin/keuangan). Views separated per role for UX. Custom `ResetPasswordNotification` for branded email.

**Tech Stack:** Laravel 11, Blade, Password Broker, Mailable/Notification

**Spec:** docs/superpowers/specs/2026-12-08-forgot-password-design.md

## Global Constraints
- Mail driver: `log` (dev) → SMTP (prod via .env)
- User model: `App\Models\User` with `role` column (customer|admin|keuangan)
- Password reset tokens table: `password_reset_tokens` (exists)
- Throttle: 60 seconds, Token expire: 60 minutes (config/auth.php)
- Indonesian language for all UI copy
- Follow existing code style in Controllers/Auth namespace

## Review Focus
1. **Email not sent in production** — Verify MAIL_MAILER=log in dev, SMTP in prod; notification uses correct `to()` address
2. **Role mismatch on reset** — Admin reset token must not work for customer login (password broker uses email only, but redirect must respect role)
3. **Token reuse/replay** — Laravel invalidates token after use; verify reset form rejects used/expired tokens
4. **Throttle bypass** — Verify 60s throttle enforced on `POST /forgot-password` and `POST /admin/forgot-password`
5. **XSS in email template** — User-controlled `name` rendered in email; escape with `{{ }}` not `{!! !!}`

---

### Task 1: Create ResetPasswordNotification (Custom Email)

**Files:**
- Create: `app/Notifications/ResetPasswordNotification.php`
- Test: `tests/Feature/Auth/ResetPasswordNotificationTest.php`

**Interfaces:**
- Produces: `ResetPasswordNotification::toMail($notifiable)` returns `Illuminate\Notifications\Messages\MailMessage` with branded template

- [ ] **Step 1: Write the failing test**

```php
// tests/Feature/Auth/ResetPasswordNotificationTest.php
public function test_notification_contains_reset_link_and_branding()
{
    $user = User::factory()->create(['name' => 'Test User']);
    $notification = new ResetPasswordNotification('fake-token-123');
    $mail = $notification->toMail($user);
    
    $this->assertStringContainsString('Reset Kata Sandi', $mail->subject);
    $this->assertStringContainsString('Lowkey Decoration', $mail->render());
    $this->assertStringContainsString('fake-token-123', $mail->render());
    $this->assertStringContainsString('Test User', $mail->render());
}
```

- [ ] **Step 2: Run test to verify it fails**
Run: `php artisan test tests/Feature/Auth/ResetPasswordNotificationTest.php --filter=test_notification_contains_reset_link_and_branding`
Expected: FAIL — class not found

- [ ] **Step 3: Implement `ResetPasswordNotification` in `app/Notifications/ResetPasswordNotification.php`**

```php
namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;

class ResetPasswordNotification extends Notification
{
    use Queueable;

    public function __construct(public string $token) {}

    public function via($notifiable): array { return ['mail']; }

    public function toMail($notifiable): MailMessage
    {
        $url = url('/reset-password/' . $this->token);
        
        return (new MailMessage)
            ->subject('Reset Kata Sandi - Lowkey Decoration')
            ->greeting('Halo ' . $notifiable->name . ',')
            ->line('Kami menerima permintaan reset kata sandi untuk akun Anda.')
            ->action('Reset Kata Sandi', $url)
            ->line('Link ini berlaku selama 60 menit.')
            ->line('Jika Anda tidak meminta ini, abaikan email ini.')
            ->salutation('Salam, Tim Lowkey Decoration');
    }
}
```

- [ ] **Step 4: Run test to verify it passes**
Run: `php artisan test tests/Feature/Auth/ResetPasswordNotificationTest.php --filter=test_notification_contains_reset_link_and_branding`
Expected: PASS

- [ ] **Step 5: Commit**
```bash
git add app/Notifications/ResetPasswordNotification.php tests/Feature/Auth/ResetPasswordNotificationTest.php
git commit -m "feat(auth): add branded ResetPasswordNotification"
```

---

### Task 2: Create ForgotPasswordController (Request Reset Link)

**Files:**
- Create: `app/Http/Controllers/Auth/ForgotPasswordController.php`
- Modify: `routes/web.php` (add routes)
- Test: `tests/Feature/Auth/ForgotPasswordControllerTest.php`

**Interfaces:**
- Consumes: `ResetPasswordNotification` from Task 1
- Produces: `ForgotPasswordController::sendResetLinkEmail(Request)` handles POST for both customer & admin

- [ ] **Step 1: Write the failing test**

```php
// tests/Feature/Auth/ForgotPasswordControllerTest.php
public function test_customer_forgot_password_sends_email()
{
    $user = User::factory()->create(['role' => 'customer', 'email' => 'customer@test.com']);
    
    $response = $this->post('/forgot-password', ['email' => 'customer@test.com']);
    
    $response->assertRedirect('/forgot-password')
             ->assertSessionHas('status', 'Link reset kata sandi telah dikirim ke email Anda.');
    
    // Verify notification queued
    Notification::assertSentTo($user, ResetPasswordNotification::class);
}

public function test_admin_forgot_password_sends_email()
{
    $user = User::factory()->create(['role' => 'admin', 'email' => 'admin@test.com']);
    
    $response = $this->post('/admin/forgot-password', ['email' => 'admin@test.com']);
    
    $response->assertRedirect('/admin/forgot-password')
             ->assertSessionHas('status', 'Link reset kata sandi telah dikirim ke email Anda.');
    
    Notification::assertSentTo($user, ResetPasswordNotification::class);
}

public function test_forgot_password_throttles_requests()
{
    $user = User::factory()->create(['email' => 'throttle@test.com']);
    
    $this->post('/forgot-password', ['email' => 'throttle@test.com']);
    $response = $this->post('/forgot-password', ['email' => 'throttle@test.com']);
    
    $response->assertSessionHasErrors('email');
}
```

- [ ] **Step 2: Run test to verify it fails**
Run: `php artisan test tests/Feature/Auth/ForgotPasswordControllerTest.php`
Expected: FAIL — controller/routes not found

- [ ] **Step 3: Implement `ForgotPasswordController` in `app/Http/Controllers/Auth/ForgotPasswordController.php`**

```php
namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Notification;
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
            return back()->with('status', 'Link reset kata sandi telah dikirim ke email Anda.');
        }

        $status = Password::broker()->sendResetLink(
            $request->only('email')
        );

        if ($status === Password::RESET_LINK_SENT) {
            // Use custom notification instead of default
            $user->notify(new ResetPasswordNotification(
                $user->getResetPasswordToken()
            ));
            
            return back()->with('status', 'Link reset kata sandi telah dikirim ke email Anda.');
        }

        return back()->withErrors(['email' => __($status)]);
    }
}
```

- [ ] **Step 4: Add routes in `routes/web.php`** (inside guest middleware group)

```php
// FORGOT PASSWORD - CUSTOMER
Route::get('/forgot-password', [ForgotPasswordController::class, 'showCustomerForm'])
    ->name('password.request');

Route::post('/forgot-password', [ForgotPasswordController::class, 'sendResetLinkEmail'])
    ->middleware('throttle:1,1') // 1 request per minute
    ->name('password.email');

// FORGOT PASSWORD - ADMIN
Route::get('/admin/forgot-password', [ForgotPasswordController::class, 'showAdminForm'])
    ->name('admin.password.request');

Route::post('/admin/forgot-password', [ForgotPasswordController::class, 'sendResetLinkEmail'])
    ->middleware('throttle:1,1')
    ->name('admin.password.email');
```

- [ ] **Step 5: Run test to verify it passes**
Run: `php artisan test tests/Feature/Auth/ForgotPasswordControllerTest.php`
Expected: PASS

- [ ] **Step 6: Commit**
```bash
git add app/Http/Controllers/Auth/ForgotPasswordController.php routes/web.php tests/Feature/Auth/ForgotPasswordControllerTest.php
git commit -m "feat(auth): add ForgotPasswordController with customer & admin routes"
```

---

### Task 3: Create ResetPasswordController (Reset Form & Handle)

**Files:**
- Create: `app/Http/Controllers/Auth/ResetPasswordController.php`
- Modify: `routes/web.php` (add routes)
- Test: `tests/Feature/Auth/ResetPasswordControllerTest.php`

**Interfaces:**
- Consumes: Password broker, User model
- Produces: `ResetPasswordController::reset(Request)` handles password update for both roles

- [ ] **Step 1: Write the failing test**

```php
// tests/Feature/Auth/ResetPasswordControllerTest.php
public function test_customer_can_reset_password()
{
    $user = User::factory()->create(['role' => 'customer', 'password' => bcrypt('oldpass')]);
    $token = $user->getResetPasswordToken();
    
    $response = $this->post('/reset-password/' . $token, [
        'email' => $user->email,
        'password' => 'newpassword123',
        'password_confirmation' => 'newpassword123',
    ]);
    
    $response->assertRedirect('/login')
             ->assertSessionHas('status', 'Kata sandi berhasil direset. Silakan login.');
    
    $this->assertTrue(Hash::check('newpassword123', $user->fresh()->password));
}

public function test_admin_can_reset_password()
{
    $user = User::factory()->create(['role' => 'admin', 'password' => bcrypt('oldpass')]);
    $token = $user->getResetPasswordToken();
    
    $response = $this->post('/admin/reset-password/' . $token, [
        'email' => $user->email,
        'password' => 'newpassword123',
        'password_confirmation' => 'newpassword123',
    ]);
    
    $response->assertRedirect('/admin/login')
             ->assertSessionHas('status', 'Kata sandi berhasil direset. Silakan login.');
}

public function test_reset_rejects_mismatched_passwords()
{
    $user = User::factory()->create();
    $token = $user->getResetPasswordToken();
    
    $response = $this->post('/reset-password/' . $token, [
        'email' => $user->email,
        'password' => 'newpassword123',
        'password_confirmation' => 'different',
    ]);
    
    $response->assertSessionHasErrors('password');
}

public function test_reset_rejects_expired_token()
{
    $user = User::factory()->create();
    // Manually expire token in DB
    DB::table('password_reset_tokens')->where('email', $user->email)->update(['created_at' => now()->subHours(2)]);
    $token = $user->getResetPasswordToken();
    
    $response = $this->post('/reset-password/' . $token, [
        'email' => $user->email,
        'password' => 'newpassword123',
        'password_confirmation' => 'newpassword123',
    ]);
    
    $response->assertSessionHasErrors('email');
}
```

- [ ] **Step 2: Run test to verify it fails**
Run: `php artisan test tests/Feature/Auth/ResetPasswordControllerTest.php`
Expected: FAIL — controller/routes not found

- [ ] **Step 3: Implement `ResetPasswordController` in `app/Http/Controllers/Auth/ResetPasswordController.php`**

```php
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
```

- [ ] **Step 4: Add routes in `routes/web.php`** (inside guest middleware group)

```php
// RESET PASSWORD - CUSTOMER
Route::get('/reset-password/{token}', [ResetPasswordController::class, 'showCustomerForm'])
    ->name('password.reset');

Route::post('/reset-password/{token}', [ResetPasswordController::class, 'reset'])
    ->name('password.update');

// RESET PASSWORD - ADMIN
Route::get('/admin/reset-password/{token}', [ResetPasswordController::class, 'showAdminForm'])
    ->name('admin.password.reset');

Route::post('/admin/reset-password/{token}', [ResetPasswordController::class, 'reset'])
    ->name('admin.password.update');
```

- [ ] **Step 5: Run test to verify it passes**
Run: `php artisan test tests/Feature/Auth/ResetPasswordControllerTest.php`
Expected: PASS

- [ ] **Step 6: Commit**
```bash
git add app/Http/Controllers/Auth/ResetPasswordController.php routes/web.php tests/Feature/Auth/ResetPasswordControllerTest.php
git commit -m "feat(auth): add ResetPasswordController with customer & admin routes"
```

---

### Task 4: Create Customer Views (Forgot & Reset Password)

**Files:**
- Create: `resources/views/auth/forgot-password.blade.php`
- Create: `resources/views/auth/reset-password.blade.php`
- Test: Browser visual check (no automated test)

**Interfaces:**
- Consumes: Routes `password.request`, `password.email`, `password.reset`, `password.update`
- Produces: Two Blade forms matching existing auth UI style

- [ ] **Step 1: Create `resources/views/auth/forgot-password.blade.php`**

```blade
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lupa Kata Sandi - Lowkey Decoration</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="auth-body">
    <div class="auth-shell">
        {{-- PANEL KIRI: BRAND --}}
        <aside class="auth-story-panel">
            <div class="auth-story-overlay">
                <div class="auth-brand">
                    <div class="auth-brand-logo">
                        <img src="{{ Vite::asset('resources/images/lowkey-removebg-preview.png') }}" alt="Lowkey Decoration">
                    </div>
                    <div class="auth-brand-info">
                        <strong>LOWKEY DECORATION</strong>
                        <span>WEDDING ORGANIZER</span>
                    </div>
                </div>
                <div class="auth-story-content">
                    <h1>"Mewujudkan Momen Sakral &amp; Abadi Bersama Sentuhan Kemewahan Estetika."</h1>
                    <p>Koleksi tata panggung, kurasi flora botani, serta instalasi ruang intim yang dirancang eksklusif untuk setiap kisah cinta Anda.</p>
                </div>
            </div>
        </aside>

        {{-- PANEL KANAN: FORM --}}
        <main class="auth-form-panel">
            <div class="auth-form-container">
                <div class="auth-heading">
                    <div>
                        <h2>Lupa Kata Sandi</h2>
                        <span>Masukkan email untuk reset kata sandi</span>
                    </div>
                </div>

                <nav class="auth-tabs" aria-label="Pilihan portal login">
                    <a href="{{ route('password.request') }}" class="auth-tab active" aria-current="page">
                        Klien
                    </a>
                    <a href="{{ route('admin.password.request') }}" class="auth-tab">
                        Admin / Tim
                    </a>
                </nav>

                <div class="auth-notice">
                    <span class="auth-notice-icon" aria-hidden="true">♡</span>
                    <p>Link reset akan dikirim ke email terdaftar. Berlaku 60 menit.</p>
                </div>

                <form action="{{ route('password.email') }}" method="POST" class="auth-form">
                    @csrf

                    <div class="auth-field">
                        <label for="email">Alamat Email</label>
                        <div class="auth-input-wrapper">
                            <img src="{{ Vite::asset('resources/images/emaill.png') }}" alt="" style="width: 15px !important; height: 15px !important; object-fit: contain;">
                            <input type="email" name="email" id="email" value="{{ old('email') }}" placeholder="Masukkan email terdaftar" autocomplete="username" maxlength="255" required autofocus>
                        </div>
                        @error('email')
                        <small class="auth-error">{{ $message }}</small>
                        @enderror
                    </div>

                    @if (session('status'))
                    <div class="auth-alert auth-success" role="alert">
                        {{ session('status') }}
                    </div>
                    @endif

                    <button type="submit" class="auth-submit">
                        KIRIM LINK RESET
                        <span aria-hidden="true"></span>
                    </button>
                </form>

                <div class="auth-register">
                    <a href="{{ route('login') }}" style="color: #c5a880; font-weight: 600; text-decoration: none;">Kembali ke Login</a>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
```

- [ ] **Step 2: Create `resources/views/auth/reset-password.blade.php`**

```blade
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Kata Sandi - Lowkey Decoration</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="auth-body">
    <div class="auth-shell">
        <aside class="auth-story-panel">
            <div class="auth-story-overlay">
                <div class="auth-brand">
                    <div class="auth-brand-logo">
                        <img src="{{ Vite::asset('resources/images/lowkey-removebg-preview.png') }}" alt="Lowkey Decoration">
                    </div>
                    <div class="auth-brand-info">
                        <strong>LOWKEY DECORATION</strong>
                        <span>WEDDING ORGANIZER</span>
                    </div>
                </div>
                <div class="auth-story-content">
                    <h1>"Mewujudkan Momen Sakral &amp; Abadi Bersama Sentuhan Kemewahan Estetika."</h1>
                    <p>Koleksi tata panggung, kurasi flora botani, serta instalasi ruang intim yang dirancang eksklusif untuk setiap kisah cinta Anda.</p>
                </div>
            </div>
        </aside>

        <main class="auth-form-panel">
            <div class="auth-form-container">
                <div class="auth-heading">
                    <div>
                        <h2>Atur Ulang Kata Sandi</h2>
                        <span>Masukkan kata sandi baru Anda</span>
                    </div>
                </div>

                <nav class="auth-tabs" aria-label="Pilihan portal login">
                    <a href="{{ route('password.request') }}" class="auth-tab active" aria-current="page">
                        Klien
                    </a>
                    <a href="{{ route('admin.password.request') }}" class="auth-tab">
                        Admin / Tim
                    </a>
                </nav>

                <form action="{{ route('password.update', ['token' => $token]) }}" method="POST" class="auth-form">
                    @csrf
                    <input type="hidden" name="email" value="{{ $email ?? old('email') }}">

                    <div class="auth-field">
                        <div class="auth-label-row">
                            <label for="password">Kata Sandi Baru</label>
                        </div>
                        <div class="auth-input-wrapper">
                            <img src="{{ Vite::asset('resources/images/lockk.png') }}" alt="" style="width: 18px !important; height: 18px !important; object-fit: contain;">
                            <input type="password" name="password" id="password" placeholder="Masukkan kata sandi baru (min. 8 karakter)" autocomplete="new-password" required>
                            <button type="button" class="auth-password-toggle" aria-label="Tampilkan kata sandi">
                                <svg xmlns="http://www.w3.org/2000/svg" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z" />
                                    <circle cx="12" cy="12" r="3" />
                                </svg>
                            </button>
                        </div>
                        @error('password')
                        <small class="auth-error">{{ $message }}</small>
                        @enderror
                    </div>

                    <div class="auth-field">
                        <div class="auth-label-row">
                            <label for="password_confirmation">Konfirmasi Kata Sandi</label>
                        </div>
                        <div class="auth-input-wrapper">
                            <img src="{{ Vite::asset('resources/images/lockk.png') }}" alt="" style="width: 18px !important; height: 18px !important; object-fit: contain;">
                            <input type="password" name="password_confirmation" id="password_confirmation" placeholder="Ulangi kata sandi baru" autocomplete="new-password" required>
                        </div>
                        @error('password_confirmation')
                        <small class="auth-error">{{ $message }}</small>
                        @enderror
                    </div>

                    @error('email')
                    <div class="auth-alert" role="alert">{{ $message }}</div>
                    @enderror

                    <button type="submit" class="auth-submit">
                        RESET KATA SANDI
                        <span aria-hidden="true"></span>
                    </button>
                </form>

                <div class="auth-register">
                    <a href="{{ route('login') }}" style="color: #c5a880; font-weight: 600; text-decoration: none;">Kembali ke Login</a>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
```

- [ ] **Step 3: Visual verification**
Start dev server: `php artisan serve` → visit `/forgot-password` and `/reset-password/test-token`
Verify: Form renders, matches auth UI style, tabs work, validation shows errors

- [ ] **Step 4: Commit**
```bash
git add resources/views/auth/forgot-password.blade.php resources/views/auth/reset-password.blade.php
git commit -m "feat(auth): add customer forgot/reset password views"
```

---

### Task 5: Create Admin Views (Forgot & Reset Password)

**Files:**
- Create: `resources/views/auth/admin/forgot-password.blade.php`
- Create: `resources/views/auth/admin/reset-password.blade.php`
- Test: Browser visual check

**Interfaces:**
- Consumes: Routes `admin.password.request`, `admin.password.email`, `admin.password.reset`, `admin.password.update`
- Produces: Two Blade forms matching admin auth UI style

- [ ] **Step 1: Create `resources/views/auth/admin/forgot-password.blade.php`**

```blade
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lupa Kata Sandi Admin - Lowkey Decoration</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="auth-body">
    <div class="auth-shell">
        <aside class="auth-story-panel">
            <div class="auth-story-overlay">
                <div class="auth-brand">
                    <div class="auth-brand-logo">
                        <img src="{{ Vite::asset('resources/images/lowkey-removebg-preview.png') }}" alt="Lowkey Decoration">
                    </div>
                    <div class="auth-brand-info">
                        <strong>LOWKEY DECORATION</strong>
                        <span>WEDDING ORGANIZER</span>
                    </div>
                </div>
                <div class="auth-story-content">
                    <h1>"Mewujudkan Momen Sakral &amp; Abadi Bersama Sentuhan Kemewahan Estetika."</h1>
                    <p>Koleksi tata panggung, kurasi flora botani, serta instalasi ruang intim yang dirancang eksklusif untuk setiap kisah cinta Anda.</p>
                </div>
            </div>
        </aside>

        <main class="auth-form-panel">
            <div class="auth-form-container">
                <div class="auth-heading">
                    <div>
                        <h2>Lupa Kata Sandi</h2>
                        <span>PORTAL ADMIN / TIM</span>
                    </div>
                </div>

                <nav class="auth-tabs" aria-label="Pilihan portal login">
                    <a href="{{ route('password.request') }}" class="auth-tab">
                        Klien
                    </a>
                    <a href="{{ route('admin.password.request') }}" class="auth-tab active" aria-current="page">
                        Admin / Tim
                    </a>
                </nav>

                <form action="{{ route('admin.password.email') }}" method="POST" class="auth-form">
                    @csrf

                    <div class="auth-field">
                        <label for="email">Alamat Email</label>
                        <div class="auth-input-wrapper">
                            <img src="{{ Vite::asset('resources/images/emaill.png') }}" alt="" style="width: 15px !important; height: 15px !important; object-fit: contain;">
                            <input type="email" name="email" id="email" value="{{ old('email') }}" placeholder="Masukkan email admin/tim terdaftar" autocomplete="username" maxlength="255" required autofocus>
                        </div>
                        @error('email')
                        <small class="auth-error">{{ $message }}</small>
                        @enderror
                    </div>

                    @if (session('status'))
                    <div class="auth-alert auth-success" role="alert">
                        {{ session('status') }}
                    </div>
                    @endif

                    <button type="submit" class="auth-submit">
                        KIRIM LINK RESET
                        <span aria-hidden="true"></span>
                    </button>
                </form>

                <div class="auth-register">
                    <a href="{{ route('admin.login') }}" style="color: #c5a880; font-weight: 600; text-decoration: none;">Kembali ke Login Admin</a>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
```

- [ ] **Step 2: Create `resources/views/auth/admin/reset-password.blade.php`**

```blade
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Kata Sandi Admin - Lowkey Decoration</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="auth-body">
    <div class="auth-shell">
        <aside class="auth-story-panel">
            <div class="auth-story-overlay">
                <div class="auth-brand">
                    <div class="auth-brand-logo">
                        <img src="{{ Vite::asset('resources/images/lowkey-removebg-preview.png') }}" alt="Lowkey Decoration">
                    </div>
                    <div class="auth-brand-info">
                        <strong>LOWKEY DECORATION</strong>
                        <span>WEDDING ORGANIZER</span>
                    </div>
                </div>
                <div class="auth-story-content">
                    <h1>"Mewujudkan Momen Sakral &amp; Abadi Bersama Sentuhan Kemewahan Estetika."</h1>
                    <p>Koleksi tata panggung, kurasi flora botani, serta instalasi ruang intim yang dirancang eksklusif untuk setiap kisah cinta Anda.</p>
                </div>
            </div>
        </aside>

        <main class="auth-form-panel">
            <div class="auth-form-container">
                <div class="auth-heading">
                    <div>
                        <h2>Atur Ulang Kata Sandi</h2>
                        <span>PORTAL ADMIN / TIM</span>
                    </div>
                </div>

                <nav class="auth-tabs" aria-label="Pilihan portal login">
                    <a href="{{ route('password.request') }}" class="auth-tab">
                        Klien
                    </a>
                    <a href="{{ route('admin.password.request') }}" class="auth-tab active" aria-current="page">
                        Admin / Tim
                    </a>
                </nav>

                <form action="{{ route('admin.password.update', ['token' => $token]) }}" method="POST" class="auth-form">
                    @csrf
                    <input type="hidden" name="email" value="{{ $email ?? old('email') }}">

                    <div class="auth-field">
                        <div class="auth-label-row">
                            <label for="password">Kata Sandi Baru</label>
                        </div>
                        <div class="auth-input-wrapper">
                            <img src="{{ Vite::asset('resources/images/lockk.png') }}" alt="" style="width: 18px !important; height: 18px !important; object-fit: contain;">
                            <input type="password" name="password" id="password" placeholder="Masukkan kata sandi baru (min. 8 karakter)" autocomplete="new-password" required>
                            <button type="button" class="auth-password-toggle" aria-label="Tampilkan kata sandi">
                                <svg xmlns="http://www.w3.org/2000/svg" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z" />
                                    <circle cx="12" cy="12" r="3" />
                                </svg>
                            </button>
                        </div>
                        @error('password')
                        <small class="auth-error">{{ $message }}</small>
                        @enderror
                    </div>

                    <div class="auth-field">
                        <div class="auth-label-row">
                            <label for="password_confirmation">Konfirmasi Kata Sandi</label>
                        </div>
                        <div class="auth-input-wrapper">
                            <img src="{{ Vite::asset('resources/images/lockk.png') }}" alt="" style="width: 18px !important; height: 18px !important; object-fit: contain;">
                            <input type="password" name="password_confirmation" id="password_confirmation" placeholder="Ulangi kata sandi baru" autocomplete="new-password" required>
                        </div>
                        @error('password_confirmation')
                        <small class="auth-error">{{ $message }}</small>
                        @enderror
                    </div>

                    @error('email')
                    <div class="auth-alert" role="alert">{{ $message }}</div>
                    @enderror

                    <button type="submit" class="auth-submit">
                        RESET KATA SANDI
                        <span aria-hidden="true"></span>
                    </button>
                </form>

                <div class="auth-register">
                    <a href="{{ route('admin.login') }}" style="color: #c5a880; font-weight: 600; text-decoration: none;">Kembali ke Login Admin</a>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
```

- [ ] **Step 3: Visual verification**
Visit `/admin/forgot-password` and `/admin/reset-password/test-token`
Verify: Forms render, match admin auth UI style, tabs switch correctly

- [ ] **Step 4: Commit**
```bash
git add resources/views/auth/admin/forgot-password.blade.php resources/views/auth/admin/reset-password.blade.php
git commit -m "feat(auth): add admin forgot/reset password views"
```

---

### Task 6: Update Login Links (Wire "Lupa Kata Sandi?" Links)

**Files:**
- Modify: `resources/views/auth/login.blade.php:187`
- Modify: `resources/views/auth/admin/login.blade.php:167-173`
- Test: Browser click verification

**Interfaces:**
- Consumes: Routes `password.request`, `admin.password.request`
- Produces: Functional forgot password links on both login pages

- [ ] **Step 1: Update `resources/views/auth/login.blade.php` line 187**

```blade
<!-- OLD: -->
<a href="#" class="auth-forgot" onclick="return false;">Lupa Kata Sandi?</a>

<!-- NEW: -->
<a href="{{ route('password.request') }}" class="auth-forgot">Lupa Kata Sandi?</a>
```

- [ ] **Step 2: Update `resources/views/auth/admin/login.blade.php` lines 167-173**

```blade
<!-- OLD: -->
<a href="#" class="auth-forgot" aria-disabled="true" onclick="return false;">
    Lupa Kata Sandi?
</a>

<!-- NEW: -->
<a href="{{ route('admin.password.request') }}" class="auth-forgot">
    Lupa Kata Sandi?
</a>
```

- [ ] **Step 3: Browser verification**
Visit `/login` → click "Lupa Kata Sandi?" → should go to `/forgot-password`
Visit `/admin/login` → click "Lupa Kata Sandi?" → should go to `/admin/forgot-password`

- [ ] **Step 4: Commit**
```bash
git add resources/views/auth/login.blade.php resources/views/auth/admin/login.blade.php
git commit -m "fix(auth): wire forgot password links on login pages"
```

---

### Task 7: Integration Test & Manual Verification

**Files:**
- Test: `tests/Feature/Auth/PasswordResetIntegrationTest.php`

**Interfaces:**
- Consumes: All previous tasks
- Produces: End-to-end test covering full flow

- [ ] **Step 1: Write integration test**

```php
// tests/Feature/Auth/PasswordResetIntegrationTest.php
public function test_full_customer_password_reset_flow()
{
    $user = User::factory()->create(['role' => 'customer', 'email' => 'customer@test.com', 'password' => bcrypt('oldpass')]);
    
    // 1. Request reset link
    $this->post('/forgot-password', ['email' => 'customer@test.com'])
         ->assertRedirect('/forgot-password')
         ->assertSessionHas('status');
    
    // 2. Get token from notification (since mail logs to log driver)
    $token = $user->fresh()->getResetPasswordToken();
    
    // 3. Visit reset form
    $this->get('/reset-password/' . $token . '?email=' . urlencode($user->email))
         ->assertOk()
         ->assertViewIs('auth.reset-password');
    
    // 4. Submit new password
    $this->post('/reset-password/' . $token, [
        'email' => $user->email,
        'password' => 'newpassword123',
        'password_confirmation' => 'newpassword123',
    ])->assertRedirect('/login')
      ->assertSessionHas('status', 'Kata sandi berhasil direset. Silakan login.');
    
    // 5. Verify login works with new password
    $this->post('/login', [
        'email' => $user->email,
        'password' => 'newpassword123',
    ])->assertRedirect('/');
}

public function test_full_admin_password_reset_flow()
{
    $user = User::factory()->create(['role' => 'admin', 'email' => 'admin@test.com', 'password' => bcrypt('oldpass')]);
    $token = $user->getResetPasswordToken();
    
    $this->post('/admin/forgot-password', ['email' => 'admin@test.com'])
         ->assertRedirect('/admin/forgot-password');
    
    $this->post('/admin/reset-password/' . $token, [
        'email' => $user->email,
        'password' => 'newpassword123',
        'password_confirmation' => 'newpassword123',
    ])->assertRedirect('/admin/login');
    
    $this->post('/admin/login', [
        'email' => $user->email,
        'password' => 'newpassword123',
    ])->assertRedirect('/admin/dashboard');
}
```

- [ ] **Step 2: Run integration test**
Run: `php artisan test tests/Feature/Auth/PasswordResetIntegrationTest.php`
Expected: PASS

- [ ] **Step 3: Manual browser test**
1. `php artisan serve`
2. Visit `/login` → click "Lupa Kata Sandi?" → fill email → submit
3. Check storage/logs/laravel.log for reset link
4. Copy token from log → visit `/reset-password/{token}`
5. Set new password → verify redirect to login
6. Login with new password → verify success
7. Repeat for `/admin/login` flow

- [ ] **Step 4: Commit**
```bash
git add tests/Feature/Auth/PasswordResetIntegrationTest.php
git commit -m "test(auth): add password reset integration tests"
```

---

## Execution Order Summary

| Task | Description | Depends On |
|------|-------------|------------|
| 1 | ResetPasswordNotification | — |
| 2 | ForgotPasswordController + routes | Task 1 |
| 3 | ResetPasswordController + routes | Task 1 |
| 4 | Customer views | Task 2, 3 |
| 5 | Admin views | Task 2, 3 |
| 6 | Update login links | Task 4, 5 |
| 7 | Integration test | Task 1-6 |

**Total: 7 tasks** — Each independently testable, commits after each.