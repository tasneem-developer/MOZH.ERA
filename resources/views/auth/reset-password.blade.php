@extends('layouts.guest')

@section('title', 'تعيين كلمة المرور')
@section('heading', 'تعيين كلمة مرور جديدة')
@section('subheading', 'أدخل رمز الاستعادة الذي وصل إلى بريدك، ثم اختر كلمة مرور جديدة.')

@section('content')
<div class="otp-email">
    <span>رمز الاستعادة أُرسل إلى</span>
    <strong dir="ltr">{{ $pendingEmail }}</strong>
</div>

<form action="{{ route('password.update') }}" method="POST" class="auth-form otp-form" id="reset-form">
    @csrf

    <div class="auth-field">
        <label>رمز الاستعادة</label>
        <div class="otp-group" dir="ltr">
            @for($i = 0; $i < 6; $i++)
                <input
                    type="text"
                    inputmode="numeric"
                    pattern="[0-9]*"
                    maxlength="1"
                    autocomplete="{{ $i === 0 ? 'one-time-code' : 'off' }}"
                    aria-label="الخانة {{ $i + 1 }} من رمز الاستعادة"
                    class="otp-digit"
                    data-reset-digit
                    required
                >
            @endfor
        </div>
        <input type="hidden" name="code" id="reset-code">
        @error('code')
            <span class="auth-field-error">{{ $message }}</span>
        @enderror
    </div>

    <div class="auth-field">
        <label for="password">كلمة المرور الجديدة</label>
        <div class="auth-input-wrap">
            <input
                id="password"
                name="password"
                type="password"
                placeholder="8 أحرف على الأقل"
                autocomplete="new-password"
                required
            >
            <button type="button" class="password-toggle" data-password-toggle="password" aria-label="إظهار كلمة المرور">
                <svg class="eye-open" viewBox="0 0 24 24"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                <svg class="eye-closed" viewBox="0 0 24 24"><path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8"/><path d="M9.9 5.2A10.8 10.8 0 0 1 12 5c6.4 0 10 7 10 7a16 16 0 0 1-3.1 3.8M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7c1.4 0 2.7-.4 3.8-1"/></svg>
            </button>
        </div>
        @error('password')
            <span class="auth-field-error">{{ $message }}</span>
        @enderror
    </div>

    <div class="auth-field">
        <label for="password_confirmation">تأكيد كلمة المرور الجديدة</label>
        <div class="auth-input-wrap">
            <input
                id="password_confirmation"
                name="password_confirmation"
                type="password"
                placeholder="أعد إدخال كلمة المرور"
                autocomplete="new-password"
                required
            >
            <button type="button" class="password-toggle" data-password-toggle="password_confirmation" aria-label="إظهار كلمة المرور">
                <svg class="eye-open" viewBox="0 0 24 24"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                <svg class="eye-closed" viewBox="0 0 24 24"><path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8"/><path d="M9.9 5.2A10.8 10.8 0 0 1 12 5c6.4 0 10 7 10 7a16 16 0 0 1-3.1 3.8M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7c1.4 0 2.7-.4 3.8-1"/></svg>
            </button>
        </div>
    </div>

    <button type="submit" class="auth-button">
        <span>حفظ كلمة المرور الجديدة</span>
        <span aria-hidden="true">←</span>
    </button>
</form>

<div class="auth-footer">
    <a href="{{ route('password.request') }}">العودة وطلب رمز جديد</a>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('reset-form');
    const digits = Array.from(document.querySelectorAll('[data-reset-digit]'));
    const hidden = document.getElementById('reset-code');

    function syncCode() {
        hidden.value = digits.map(input => input.value).join('');
    }

    digits.forEach((input, index) => {
        input.addEventListener('input', function () {
            this.value = this.value.replace(/[^0-9]/g, '').slice(-1);
            syncCode();
            if (this.value && digits[index + 1]) digits[index + 1].focus();
        });

        input.addEventListener('keydown', function (event) {
            if (event.key === 'Backspace' && !this.value && digits[index - 1]) {
                digits[index - 1].focus();
            }
        });

        input.addEventListener('paste', function (event) {
            event.preventDefault();
            const pasted = (event.clipboardData || window.clipboardData)
                .getData('text').replace(/[^0-9]/g, '').slice(0, 6);

            pasted.split('').forEach((number, position) => {
                if (digits[position]) digits[position].value = number;
            });

            syncCode();
            (digits.find(input => !input.value) || digits[5]).focus();
        });
    });

    form.addEventListener('submit', function (event) {
        syncCode();

        if (hidden.value.length !== 6) {
            event.preventDefault();
            (digits.find(input => !input.value) || digits[0]).focus();
        }
    });

    digits[0].focus();
});
</script>
@endsection
