
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'مزهرة | وردٌ يُحاك بحب')</title>

    <meta name="description"
          content="@yield('meta_description', 'مزهرة — ورود كروشيه تُصنع يدويًا لتبقى.')">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Alexandria:wght@300;400;500;600;700&display=swap"
          rel="stylesheet">

    @stack('styles')

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="mozh-customer">

    <header class="site-header" id="siteHeader">
        <div class="header-inner">

            <a href="{{ route('home') }}" class="brand" aria-label="مزهرة - الرئيسية">
                <img src="{{ asset('image/logoMozhra.png') }}"
                     alt="شعار مزهرة"
                     class="brand-logo">
            </a>

            <button class="mobile-menu-toggle"
                    type="button"
                    aria-label="فتح القائمة"
                    aria-expanded="false"
                    data-menu-toggle>
                <span></span>
                <span></span>
            </button>

            <nav class="main-navigation" id="mainNavigation">
                <a href="{{ route('home') }}"
                   class="{{ request()->routeIs('home') ? 'active' : '' }}">
                    الرئيسية
                </a>

                <a href="{{ route('products.index') }}"
                   class="{{ request()->routeIs('products.*') ? 'active' : '' }}">
                    المتجر
                </a>

                <a href="{{ route('custom-bouquet.create') }}">
                    صمّم باقتك
                </a>

                <a href="{{ route('contact.create') }}">
                    تواصل معنا
                </a>
            </nav>

            <div class="header-actions">

                <a href="{{ route('products.index') }}"
                   class="header-icon"
                   aria-label="تصفح المنتجات">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <circle cx="10.8" cy="10.8" r="6.8"></circle>
                        <path d="m16 16 5 5"></path>
                    </svg>
                </a>

                @auth
                    <a href="{{ route('profile.edit') }}"
                       class="header-icon"
                       aria-label="حسابي">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <circle cx="12" cy="8" r="3.5"></circle>
                            <path d="M4.5 21c.5-4.1 3.1-6.2 7.5-6.2s7 2.1 7.5 6.2"></path>
                        </svg>
                    </a>

                    <a href="{{ route('cart.index') }}"
                       class="header-icon"
                       aria-label="سلة التسوق">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M3 4h2l2.2 11.2a2 2 0 0 0 2 1.6h8.5a2 2 0 0 0 2-1.6L21 8H6"></path>
                            <circle cx="10" cy="20" r="1"></circle>
                            <circle cx="18" cy="20" r="1"></circle>
                        </svg>
                    </a>
                @else
                    <a href="{{ route('login') }}"
                       class="header-login">
                        تسجيل الدخول
                    </a>
                @endauth

            </div>
        </div>
    </header>

    <main>
        @yield('content')
    </main>

    <footer class="site-footer">
        <div class="footer-main">

            <div class="footer-brand">
                <img src="{{ asset('image/logoMozhra.png') }}"
                     alt="مزهرة"
                     class="footer-logo">

                <p>نصنعُ الوردَ لِيَبقى، لا لِيَمُرّ.</p>

                <span>ورود من الخيوط، تُحاك بعناية.</span>
            </div>

            <div class="footer-column">
                <h3>تصفّح مزهرة</h3>
                <a href="{{ route('home') }}">الرئيسية</a>
                <a href="{{ route('products.index') }}">جميع المنتجات</a>
                <a href="{{ route('custom-bouquet.create') }}">صمّم باقتك</a>
            </div>

            <div class="footer-column">
                <h3>خدمة العملاء</h3>
                <a href="{{ route('contact.create') }}">تواصل معنا</a>

                @auth
                    <a href="{{ route('orders.index') }}">طلباتي</a>
                    <a href="{{ route('profile.edit') }}">حسابي</a>
                @else
                    <a href="{{ route('login') }}">تسجيل الدخول</a>
                @endauth
            </div>

            <div class="footer-column">
                <h3>طريقة الاستلام</h3>
                <p>الاستلام من المتجر فقط.</p>
                <p>الدفع نقدًا عند الاستلام.</p>
            </div>

        </div>

        <div class="footer-bottom">
            <span>© {{ date('Y') }} MOZH.ERA</span>
            <span>صُنع بعناية، ليبقى أثره.</span>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>
