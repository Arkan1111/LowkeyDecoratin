# Forgot Password Feature - Design Doc

**Date:** 2026-12-08
**Status:** Approved

---

## Intent & Why
Menambahkan fitur "Lupa Kata Sandi" standar Laravel untuk Customer, Admin, dan Keuangan agar user bisa reset password mandiri via email.

## Goals
- User request reset link via email → terima link → set password baru
- Bekerja untuk ketiga role: `customer`, `admin`, `keuangan`
- Minimal code, pakai fitur bawaan Laravel (`Password::broker()`)
- Email template branded Lowkey Decoration

## Non-Goals
- Multi-factor authentication
- Reset via SMS/WhatsApp
- Password history/enforcement

## Constraints
- Mail driver saat ini `log` (dev), nanti ganti ke SMTP production
- User table pakai kolom `role` (enum: customer/admin/keuangan)
- `password_reset_tokens` table sudah ada di migration

## Approaches Considered

| Approach | Trade-off | Decision |
|----------|-----------|----------|
| Separate controllers per role | More code, better UX | ❌ |
| **Unified controller, role-aware** | **Less code, single flow** | ✅ |
| Custom token logic | Full control, more risk | ❌ |

## Parts / How

### 1. Controllers (2 baru)
- `ForgotPasswordController` — handle request reset link
- `ResetPasswordController` — handle form reset password

### 2. Views (4 baru)
- `auth.forgot-password` — form input email (customer)
- `auth.admin.forgot-password` — form input email (admin/keuangan)
- `auth.reset-password` — form password baru (customer)
- `auth.admin.reset-password` — form password baru (admin/keuangan)

### 3. Routes (4 baru)
- `GET/POST /forgot-password` (customer)
- `GET/POST /admin/forgot-password` (admin)
- `GET/POST /reset-password/{token}` (customer)
- `GET/POST /admin/reset-password/{token}` (admin)

### 4. Email Notification (1 baru)
- `ResetPasswordNotification` — custom template branded

### 5. Update Existing
- Link "Lupa Kata Sandi?" di `auth.login` & `auth.admin.login`

## Left to Builder
- Validasi email exists di database sebelum kirim (Laravel handle otomatis)
- Throttle 60 detik (sudah di config)
- Token expire 60 menit (sudah di config)