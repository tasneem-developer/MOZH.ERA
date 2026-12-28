<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#5F1B27">

    <title>@yield('title', 'حسابي') | MOZH.ERA</title>

    @vite([
        'resources/css/app.css',
        'resources/css/auth.css',
        'resources/js/app.js'
    ])
</head>
<body class="account-body">

    <header class="account-header">
        <a href="{{ route('home') }}" class="account-brand">
            <img src="{{ asset('image/logoMozhra.png') }}" alt="مزهرة">
        </a>

        <nav class="account-nav">
            <a href="{{ route('home') }}">الرئيسية</a>
            <a href="{{ route('products.index') }}">تسوق المنتجات</a>
            <a href="{{ route('profile.edit') }}" class="active">حسابي</a>
        </nav>

        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button type="submit" class="account-logout">تسجيل الخروج</button>
        </form>
    </header>

    <main class="account-main">
        @yield('content')
    </main>

</body>
</html>
