
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#5F1B27">

    <title>@yield('title', 'حسابك') | MOZH.ERA</title>

    @vite([
        'resources/css/app.css',
        'resources/css/auth.css',
        'resources/js/app.js'
    ])
</head>

<body class="auth-body">

    <main class="auth-layout">

        <!-- Brand Identity: Desktop Only -->
        <aside class="auth-visual">

            <div class="visual-inner">

                <a href="{{ route('home') }}"
                   class="auth-logo"
                   aria-label="العودة إلى الصفحة الرئيسية">

                    <img
                        src="{{ asset('image/logoMozhra.png') }}"
                        alt="شعار مزهرة"
                    >
                </a>

                <div class="visual-content">

                    <h1>
                        نصنعُ الوردَ
                        <span>لِيَبقى،</span>
                        لا لِيَمُرّ.
                    </h1>

                    <p>
                        تفاصيل تُصنع بحب، لترافق لحظاتك الجميلة.
                    </p>

                </div>

            </div>

            <span class="visual-orbit visual-orbit-one" aria-hidden="true"></span>
            <span class="visual-orbit visual-orbit-two" aria-hidden="true"></span>

        </aside>


        <!-- Authentication -->
        <section class="auth-panel">

            <div class="auth-panel-inner">

                <header class="auth-heading">
                    <h2>@yield('heading')</h2>
                    <p>@yield('subheading')</p>
                </header>

              @if(session('success') || session('status'))
    <div class="auth-alert" role="status">
        <span class="alert-mark">✓</span>
        <span>{{ session('success') ?? session('status') }}</span>
    </div>
@endif

@if(session('mail_error'))
    <div class="auth-alert auth-alert-error" role="alert">
        <span>{{ session('mail_error') }}</span>
    </div>
@endif

                @yield('content')

            </div>

        </section>

    </main>

</body>
</html>
