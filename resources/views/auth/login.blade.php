@extends('layouts.guest')

@section('title', 'تسجيل الدخول')
@section('heading', 'مرحبًا بعودتك')
@section('subheading', 'سجّل الدخول لمتابعة طلباتك وتجربتك في مزهرة.')

@section('content')

<form action="{{ route('login.store') }}" method="POST" class="auth-form">
    @csrf

    {{-- البريد الإلكتروني --}}
    <div class="auth-field">
        <label for="email">البريد الإلكتروني</label>

        <div class="auth-input-wrap">
            <span class="auth-input-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24">
                    <rect x="3" y="5" width="18" height="14" rx="2"/>
                    <path d="m3 7 9 6 9-6"/>
                </svg>
            </span>

            <input
                id="email"
                name="email"
                type="email"
                value="{{ old('email') }}"
                placeholder="name@example.com"
                autocomplete="email"
                dir="ltr"
                required
                class="@error('email') is-invalid @enderror"
            >
        </div>

        @error('email')
            <span class="auth-field-error">{{ $message }}</span>
        @enderror
    </div>

    {{-- كلمة المرور --}}
    <div class="auth-field">
        <label for="password">كلمة المرور</label>

        <div class="auth-input-wrap">
            <span class="auth-input-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24">
                    <rect x="4" y="10" width="16" height="11" rx="2"/>
                    <path d="M8 10V7a4 4 0 0 1 8 0v3"/>
                    <path d="M12 14v3"/>
                </svg>
            </span>

            <input
                id="password"
                name="password"
                type="password"
                placeholder="أدخل كلمة المرور"
                autocomplete="current-password"
                required
                class="@error('password') is-invalid @enderror"
            >

            <button type="button"
                    class="password-toggle"
                    data-password-toggle="password"
                    aria-label="إظهار كلمة المرور">
                <svg class="eye-open" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/>
                    <circle cx="12" cy="12" r="3"/>
                </svg>

                <svg class="eye-closed" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8"/>
                    <path d="M9.9 5.2A10.8 10.8 0 0 1 12 5c6.4 0 10 7 10 7a16 16 0 0 1-3.1 3.8M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7c1.4 0 2.7-.4 3.8-1"/>
                </svg>
            </button>
        </div>

        @error('password')
            <span class="auth-field-error">{{ $message }}</span>
        @enderror
    </div>

    <div class="auth-form-options auth-login-options">
        <label class="auth-checkbox">
            <input
                type="checkbox"
                name="remember"
                value="1"
                {{ old('remember') ? 'checked' : '' }}
            >
            <span>تذكرني</span>
        </label>

        <a class="auth-inline-link" href="{{ route('password.request') }}">
            نسيت كلمة المرور؟
        </a>
    </div>

    <button type="submit" class="auth-button">
        <span>تسجيل الدخول</span>
        <span aria-hidden="true">←</span>
    </button>
</form>

<div class="auth-footer">
    ليس لديك حساب؟
    <a href="{{ route('register') }}">إنشاء حساب جديد</a>
</div>

@endsection
