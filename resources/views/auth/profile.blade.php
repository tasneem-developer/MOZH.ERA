@extends('layouts.account')

@section('title', 'إعدادات الحساب')

@section('content')
<div class="account-page-heading">
    <span class="account-eyebrow">إدارة الحساب</span>
    <h1>إعدادات حسابك</h1>
    <p>يمكنك تحديث بياناتك الشخصية وإدارة كلمة المرور من هنا.</p>
</div>

@if(session('status'))
    <div class="account-alert account-alert-success" role="status">
        {{ session('status') }}
    </div>
@endif

@if($errors->any())
    <div class="account-alert account-alert-error" role="alert">
        <ul>
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="account-grid">
    <section class="account-card">
        <div class="account-card-heading">
            <div>
                <h2>البيانات الشخصية</h2>
                <p>المعلومات الأساسية المرتبطة بحسابك.</p>
            </div>
            <span class="account-card-number">01</span>
        </div>

        <form action="{{ route('profile.update') }}" method="POST" class="account-form">
            @csrf
            @method('PATCH')

            <div class="account-field">
                <label for="name">الاسم الكامل</label>
                <input
                    id="name"
                    name="name"
                    type="text"
                    value="{{ old('name', auth()->user()->name) }}"
                    autocomplete="name"
                    required
                >
            </div>

            <div class="account-field">
                <label for="email">البريد الإلكتروني</label>
                <input
                    id="email"
                    name="email"
                    type="email"
                    value="{{ old('email', auth()->user()->email) }}"
                    autocomplete="email"
                    dir="ltr"
                    required
                >
                <small>عند تغيير البريد، سنرسل رمز تحقق إلى البريد الجديد.</small>
            </div>

            <button type="submit" class="account-submit">حفظ البيانات</button>
        </form>
    </section>

    <section class="account-card">
        <div class="account-card-heading">
            <div>
                <h2>الأمان وكلمة المرور</h2>
                <p>استخدم كلمة مرور قوية لحماية حسابك.</p>
            </div>
            <span class="account-card-number">02</span>
        </div>

        <form action="{{ route('password.change') }}" method="POST" class="account-form">
            @csrf
            @method('PUT')

            <div class="account-field">
                <label for="current_password">كلمة المرور الحالية</label>
                <input
                    id="current_password"
                    name="current_password"
                    type="password"
                    autocomplete="current-password"
                    required
                >
            </div>

            <div class="account-field">
                <label for="new_password">كلمة المرور الجديدة</label>
                <input
                    id="new_password"
                    name="password"
                    type="password"
                    autocomplete="new-password"
                    required
                >
            </div>

            <div class="account-field">
                <label for="password_confirmation">تأكيد كلمة المرور الجديدة</label>
                <input
                    id="password_confirmation"
                    name="password_confirmation"
                    type="password"
                    autocomplete="new-password"
                    required
                >
            </div>

            <button type="submit" class="account-submit">تحديث كلمة المرور</button>
        </form>
    </section>
</div>
@endsection
