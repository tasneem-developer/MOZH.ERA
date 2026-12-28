@extends('layouts.guest')

@section('title', 'تأكيد البريد الإلكتروني')
@section('heading', 'تأكيد بريدك الإلكتروني')
@section('subheading', 'أدخل رمز التحقق المكوّن من ستة أرقام الذي أرسلناه إلى بريدك.')

@section('content')

<div class="otp-email">
    <span>تم إرسال الرمز إلى</span>
    <strong dir="ltr">{{ $pendingEmail }}</strong>
</div>

<form action="{{ route('verification.code') }}" method="POST"
      class="auth-form otp-form" id="verify-form">
    @csrf

    <div class="auth-field">
        <label class="otp-label">
            <span class="auth-input-icon otp-label-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24">
                    <rect x="3" y="5" width="18" height="14" rx="3"/>
                    <path d="M7 12h.01M12 12h.01M17 12h.01"/>
                </svg>
            </span>
            رمز التحقق
        </label>

        <div class="otp-group" dir="ltr" data-otp-group>
            @for ($i = 0; $i < 6; $i++)
                <input
                    type="text"
                    inputmode="numeric"
                    pattern="[0-9]*"
                    maxlength="1"
                    autocomplete="{{ $i === 0 ? 'one-time-code' : 'off' }}"
                    aria-label="الخانة {{ $i + 1 }} من رمز التحقق"
                    class="otp-digit"
                    data-otp-digit
                    required
                >
            @endfor
        </div>
    </div>

    <input type="hidden" name="code" id="otp-code">

    @error('code')
        <span class="auth-field-error otp-error">{{ $message }}</span>
    @enderror

    <button type="submit" class="auth-button">
        <span>تأكيد البريد الإلكتروني</span>
        <span aria-hidden="true">←</span>
    </button>
</form>

<div class="otp-resend">
    <p>لم يصلك الرمز؟ يمكنك طلب إرساله مرة أخرى.</p>

    <form action="{{ route('verification.resend') }}" method="POST">
        @csrf
        <button type="submit" class="auth-text-button">
            إعادة إرسال الرمز
        </button>
    </form>
</div>

<div class="auth-footer">
    <a href="{{ route('register') }}">العودة إلى إنشاء الحساب</a>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('verify-form');
    const digits = Array.from(document.querySelectorAll('[data-otp-digit]'));
    const hidden = document.getElementById('otp-code');

    function syncCode() {
        hidden.value = digits.map(input => input.value).join('');
    }

    digits.forEach((input, index) => {
        input.addEventListener('input', function () {
            this.value = this.value.replace(/[^0-9]/g, '').slice(-1);
            syncCode();

            if (this.value && digits[index + 1]) {
                digits[index + 1].focus();
            }
        });

        input.addEventListener('keydown', function (event) {
            if (event.key === 'Backspace' && !this.value && digits[index - 1]) {
                digits[index - 1].focus();
            }

            if (event.key === 'ArrowLeft' && digits[index + 1]) {
                digits[index + 1].focus();
            }

            if (event.key === 'ArrowRight' && digits[index - 1]) {
                digits[index - 1].focus();
            }
        });

        input.addEventListener('paste', function (event) {
            event.preventDefault();

            const pasted = (event.clipboardData || window.clipboardData)
                .getData('text')
                .replace(/[^0-9]/g, '')
                .slice(0, 6);

            digits.forEach((digit, position) => {
                digit.value = pasted[position] || '';
            });

            syncCode();

            const nextEmpty = digits.find(input => !input.value);
            (nextEmpty || digits[5]).focus();
        });
    });

    form.addEventListener('submit', function (event) {
        syncCode();

        if (hidden.value.length !== 6) {
            event.preventDefault();

            const firstEmpty = digits.find(input => !input.value);
            (firstEmpty || digits[0]).focus();
        }
    });
});
</script>

@endsection
