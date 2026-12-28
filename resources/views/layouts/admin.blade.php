
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#F4EEE7">

    <title>@yield('title', 'لوحة الإدارة') | متجر مزهرة</title>

    @vite([
        'resources/css/app.css',
        'resources/css/admin.css',
        'resources/js/app.js'
    ])

    @stack('styles')
</head>

<body class="admin-body">

    <aside class="admin-sidebar">

        <a href="{{ route('admin.dashboard') }}" class="brand">
            <div class="brand-logo-box">
                <img
                    src="{{ asset('image/logoMozhra.png') }}"
                    alt="شعار مزهرة"
                    class="brand-logo"
                >
            </div>

            <h2 class="brand-title">متجر مزهرة</h2>
        </a>

        <p class="sidebar-heading">القائمة الرئيسية</p>

        <nav class="sidebar-nav">

            {{-- لوحة التحكم --}}
            <a href="{{ route('admin.dashboard') }}"
               class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">

                <span class="nav-icon">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <rect x="3" y="3" width="8" height="8" rx="1.5"/>
                        <rect x="13" y="3" width="8" height="5" rx="1.5"/>
                        <rect x="13" y="10" width="8" height="11" rx="1.5"/>
                        <rect x="3" y="13" width="8" height="8" rx="1.5"/>
                    </svg>
                </span>

                <span class="nav-text">لوحة التحكم</span>
            </a>

            {{-- المنتجات والورود --}}
            <a href="{{ route('admin.products.index') }}"
               class="nav-link {{ request()->routeIs('admin.products.*') ? 'active' : '' }}">

                <span class="nav-icon">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M4 8h16l-1 13H5L4 8Z"/>
                        <path d="M9 8V6a3 3 0 0 1 6 0v2"/>
                        <path d="M9 13h.01M15 13h.01"/>
                    </svg>
                </span>

                <span class="nav-text">المنتجات والورود</span>
            </a>

            {{-- التصنيفات --}}
            <a href="{{ route('admin.categories.index') }}"
               class="nav-link {{ request()->routeIs('admin.categories.*') ? 'active' : '' }}">

                <span class="nav-icon">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <rect x="3" y="3" width="8" height="8" rx="1.5"/>
                        <rect x="13" y="3" width="8" height="8" rx="1.5"/>
                        <rect x="3" y="13" width="8" height="8" rx="1.5"/>
                        <rect x="13" y="13" width="8" height="8" rx="1.5"/>
                    </svg>
                </span>

                <span class="nav-text">التصنيفات</span>
            </a>
           {{-- الألوان --}}
<a href="{{ route('admin.colors.index') }}"
   class="nav-link {{ request()->routeIs('admin.colors.*') ? 'active' : '' }}">

    <span class="nav-icon">
        <svg viewBox="0 0 24 24" aria-hidden="true">
            <circle cx="12" cy="12" r="9"/>
            <path d="M12 3v18"/>
            <path d="M3 12h18"/>
            <path d="m5.6 5.6 12.8 12.8"/>
            <path d="m18.4 5.6-12.8 12.8"/>
        </svg>
    </span>

    <span class="nav-text">الألوان</span>
</a>
            {{-- التغليف --}}
            <a href="{{ route('admin.wrapping.index') }}"
               class="nav-link {{ request()->routeIs('admin.wrapping.*') ? 'active' : '' }}">

                <span class="nav-icon">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M3 10h18v11H3z"/>
                        <path d="M2 6h20v4H2z"/>
                        <path d="M12 6v15"/>
                        <path d="M12 6c-4 0-6-1-6-3 0-1 1-2 2-2 2 0 4 5 4 5Z"/>
                        <path d="M12 6c4 0 6-1 6-3 0-1-1-2-2-2-2 0-4 5-4 5Z"/>
                    </svg>
                </span>

                <span class="nav-text">التغليف</span>
            </a>

            {{-- الطلبات --}}
            <a href="{{ route('admin.orders.index') }}"
               class="nav-link {{ request()->routeIs('admin.orders.*') ? 'active' : '' }}">

                <span class="nav-icon">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M6 3h12v18H6z"/>
                        <path d="M9 8h6M9 12h6M9 16h4"/>
                    </svg>
                </span>

                <span class="nav-text">الطلبات</span>
            </a>

        </nav>

    </aside>


    <main class="admin-main">

        <header class="topbar">

            <div class="admin-profile">

                <div class="profile-avatar">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <circle cx="12" cy="8" r="3.5"/>
                        <path d="M5 20a7 7 0 0 1 14 0"/>
                    </svg>
                </div>

                <div class="profile-info">
                    <span class="profile-name">
                        {{ auth()->user()->name }}
                    </span>

                    <span class="profile-role">مدير المتجر</span>
                </div>

            </div>

            <form action="{{ route('logout') }}"
                  method="POST"
                  data-confirm
                  data-confirm-title="تسجيل الخروج"
                  data-confirm-message="هل أنت متأكد من رغبتك في تسجيل الخروج؟"
                  data-confirm-button="تسجيل الخروج">

                @csrf

                <button type="submit" class="logout-button">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M10 17l5-5-5-5"/>
                        <path d="M15 12H3"/>
                        <path d="M12 3h7a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-7"/>
                    </svg>

                    <span>تسجيل الخروج</span>
                </button>

            </form>

        </header>


        <section class="page-container">

            {{-- مسار الصفحة --}}
            <nav class="admin-breadcrumb" aria-label="مسار الصفحة">
                <span>إدارة المتجر</span>
                <span class="breadcrumb-separator">/</span>
               <span class="breadcrumb-current">
    @hasSection('breadcrumb')
        @yield('breadcrumb')
    @else
        @yield('page-title', 'لوحة الإدارة')
    @endif
</span>
            </nav>


            <div class="page-heading">
                <h1>@yield('page-title', 'لوحة الإدارة')</h1>

                @hasSection('page-description')
                    <p>@yield('page-description')</p>
                @endif
            </div>



{{-- منطقة الإشعارات --}}
<div class="admin-toast-container" id="adminToastContainer">

    @if(session('success'))
        <div class="admin-toast toast-success" role="alert">

            <span class="toast-icon">
                <svg viewBox="0 0 24 24">
                    <path d="m5 12 4 4L19 6"/>
                </svg>
            </span>

            <div class="toast-content">
                <strong>تمت العملية بنجاح</strong>
                <p>{{ session('success') }}</p>
            </div>

            <button type="button" class="toast-close" aria-label="إغلاق">
                &times;
            </button>

            <span class="toast-progress"></span>
        </div>
    @endif

    @if($errors->any())
        <div class="admin-toast toast-error" role="alert">

            <span class="toast-icon">
                <svg viewBox="0 0 24 24">
                    <path d="M12 9v4"/>
                    <path d="M12 17h.01"/>
                    <circle cx="12" cy="12" r="9"/>
                </svg>
            </span>

            <div class="toast-content">
                <strong>تعذر إكمال العملية</strong>

                @foreach($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>

            <button type="button" class="toast-close" aria-label="إغلاق">
                &times;
            </button>


        </div>
    @endif

</div>


            @yield('content')

        </section>

    </main>


    {{-- نافذة التأكيد المخصصة --}}
    <div class="admin-modal-overlay" id="confirmModal" aria-hidden="true">

        <div class="admin-confirm-modal"
             role="dialog"
             aria-modal="true"
             aria-labelledby="confirmModalTitle">

            <div class="confirm-modal-icon">
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M12 3 2.8 20h18.4L12 3Z"/>
                    <path d="M12 9v5M12 17h.01"/>
                </svg>
            </div>

            <h2 id="confirmModalTitle">تأكيد العملية</h2>

            <p id="confirmModalMessage">
                هل أنت متأكد من تنفيذ هذه العملية؟
            </p>

            <div class="confirm-modal-actions">

                <button type="button"
                        class="confirm-cancel-button"
                        id="cancelConfirm">
                    إلغاء
                </button>

                <button type="button"
                        class="confirm-accept-button"
                        id="acceptConfirm">
                    تأكيد
                </button>

            </div>

        </div>

    </div>


    <script>
        document.addEventListener('DOMContentLoaded', function () {

            const modal = document.getElementById('confirmModal');
            const modalTitle = document.getElementById('confirmModalTitle');
            const modalMessage = document.getElementById('confirmModalMessage');
            const acceptButton = document.getElementById('acceptConfirm');
            const cancelButton = document.getElementById('cancelConfirm');

            let pendingForm = null;

            document.querySelectorAll('form[data-confirm]').forEach(function (form) {

                form.addEventListener('submit', function (event) {

                    event.preventDefault();

                    pendingForm = form;

                    modalTitle.textContent =
                        form.dataset.confirmTitle || 'تأكيد العملية';

                    modalMessage.textContent =
                        form.dataset.confirmMessage || 'هل أنت متأكد من تنفيذ هذه العملية؟';

                    acceptButton.textContent =
                        form.dataset.confirmButton || 'تأكيد';

                    modal.classList.add('show');
                    modal.setAttribute('aria-hidden', 'false');

                });

            });

            acceptButton.addEventListener('click', function () {

                if (pendingForm) {
                    const form = pendingForm;
                    pendingForm = null;
                    form.submit();
                }

            });

            function closeModal() {
                modal.classList.remove('show');
                modal.setAttribute('aria-hidden', 'true');
                pendingForm = null;
            }

            cancelButton.addEventListener('click', closeModal);

            modal.addEventListener('click', function (event) {
                if (event.target === modal) {
                    closeModal();
                }
            });

            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape' && modal.classList.contains('show')) {
                    closeModal();
                }
            });

        });
    </script>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const toasts = document.querySelectorAll('.admin-toast');

    toasts.forEach(function (toast) {

        let hideTimer;

        function closeToast() {

            clearTimeout(hideTimer);

            toast.classList.add('toast-hiding');

            setTimeout(function () {
                toast.remove();
            }, 300);

        }

        // إغلاق تلقائي بعد 3.5 ثانية
        hideTimer = setTimeout(closeToast, 5000);

        // الإغلاق اليدوي
        const closeButton = toast.querySelector('.toast-close');

        closeButton.addEventListener('click', closeToast);

    });

});
</script>

    @stack('scripts')

</body>
</html>
