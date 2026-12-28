@extends('layouts.guest')

@section('title', 'استعادة كلمة المرور')
@section('heading', 'استعادة كلمة المرور')
@section('subheading', 'أدخل بريدك الإلكتروني وسنرسل إليك رمزًا لإعادة تعيين كلمة المرور.')

@section('content')
<form action="{{ route('password.email') }}" method="POST" class="auth-form">
    @csrf

    <div class="auth-field">
        <label for="email">البريد الإلكتروني</label>
        <div class="auth-input-wrap">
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

    <button type="submit" class="auth-button">
        <span>إرسال رمز الاستعادة</span>
        <span aria-hidden="true">←</span>
    </button>
</form>

<div class="auth-footer">
    <a href="{{ route('login') }}">العودة إلى تسجيل الدخول</a>
</div>
@endsection
