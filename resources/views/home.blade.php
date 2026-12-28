
@extends('layouts.app')

@section('title', 'مزهرة | وردٌ يُحاك بحبّ، ويبقى بجماله')

@section('meta_description', 'اكتشف ورود الكروشيه المصنوعة يدويًا من مزهرة، واختر وردتك أو صمّم باقتك الخاصة.')

@section('content')

@php
    $getImageUrl = function ($path) {
        if (!$path) {
            return null;
        }

        if (str_starts_with($path, 'http://') ||
            str_starts_with($path, 'https://')) {
            return $path;
        }

        if (str_starts_with($path, 'storage/')) {
            return asset($path);
        }

        return asset('storage/' . ltrim($path, '/'));
    };
@endphp

{{-- HERO --}}
<section class="hero-section">

    <div class="hero-grain"></div>

    <div class="hero-top-note">
        <span class="hero-note-line"></span>
        <span>MOZH.ERA · HANDMADE FLOWERS</span>
        <span class="hero-note-line"></span>
    </div>

    <div class="hero-copy">
        <span class="hero-eyebrow">حكاية تُحاك بخيط</span>

        <h1>
            وردٌ يُحاكُ
            <span>بحبّ،</span>
            <br>
            ويبقى
            <span class="hero-outline">بجماله.</span>
        </h1>

        <p>
            زهور من الخيوط، تُصنع يدويًا لترافق لحظاتك الجميلة
            وتبقى ذكرى لا تذبل.
        </p>

        <a href="{{ route('products.index') }}" class="hero-cta">
            اكتشف مجموعة مزهرة
            <span aria-hidden="true">←</span>
        </a>
    </div>

    <div class="hero-flower-wrap" aria-hidden="true">
        <div class="hero-flower-shadow"></div>

        <img
            src="{{ asset('images/hero/crochet-flower.jpeg') }}"
            alt=""
            class="hero-flower"
            data-parallax-flower
        >
    </div>

    <div class="hero-bottom-caption">
        <span>HANDMADE</span>
        <span class="caption-separator"></span>
        <span>MADE TO LAST</span>
    </div>

    <svg class="hero-wave"
         viewBox="0 0 1440 150"
         preserveAspectRatio="none"
         aria-hidden="true">
        <path d="M0,75
                 C110,5 190,8 300,65
                 C410,120 490,115 590,58
                 C690,0 790,2 900,60
                 C1010,118 1090,120 1200,60
                 C1300,5 1370,12 1440,65
                 L1440,150 L0,150 Z">
        </path>
    </svg>

</section>


{{-- CATEGORIES --}}
<section class="categories-section section-shell">

    <div class="categories-heading" data-reveal>
        <span class="section-kicker">اكتشف ما تحب</span>
        <h2>عالم مزهرة</h2>
        <p>اختر ما يشبه ذوقك، ودع التفاصيل تقودك.</p>
    </div>

    <div class="category-circles">

        @forelse($categories as $category)

            <a href="{{ route('products.index', ['category' => $category->id]) }}"
               class="category-item"
               data-reveal>

                <div class="category-image-wrap">

                    @if($category->image)
                        <img
                            src="{{ $getImageUrl($category->image) }}"
                            alt="{{ $category->name }}"
                            loading="lazy"
                        >
                    @else
                        <div class="category-image-placeholder">
                            <span>✿</span>
                        </div>
                    @endif

                    <span class="category-arrow" aria-hidden="true">↗</span>
                </div>

                <h3>{{ $category->name }}</h3>

            </a>

        @empty

            <div class="empty-categories">
                <p>ستظهر التصنيفات هنا عند إضافتها من لوحة الإدارة.</p>
            </div>

        @endforelse

    </div>

</section>


{{-- CURATED PRODUCTS --}}
<section class="curated-section section-shell">

    <div class="section-heading" data-reveal>
        <div>
            <span class="section-kicker">اختيرت بعناية</span>
            <h2>مختارات مزهرة</h2>
        </div>

        <a href="{{ route('products.index') }}" class="text-link">
            جميع المنتجات
            <span aria-hidden="true">←</span>
        </a>
    </div>

    @if($products->isNotEmpty())

        <div class="products-editorial-grid">

            @foreach($products as $index => $product)

                @php
                    $mainImage = $product->images->firstWhere('is_primary', true)
                        ?? $product->images->sortBy('sort_order')->first();
                @endphp

                <a href="{{ route('products.show', $product) }}"
                   class="editorial-product {{ $index === 0 ? 'editorial-product-featured' : '' }}"
                   data-reveal>

                    <div class="editorial-product-image">

                        @if($mainImage)
                            <img
                                src="{{ $getImageUrl($mainImage->image_path) }}"
                                alt="{{ $product->name }}"
                                loading="lazy"
                            >
                        @else
                            <div class="product-image-placeholder">
                                <span>مزهرة</span>
                            </div>
                        @endif

                        <span class="product-view-link">اكتشف المنتج ↗</span>

                    </div>

                    <div class="editorial-product-info">
                        <div>
                            <h3>{{ $product->name }}</h3>

                            @if($product->category)
                                <span>{{ $product->category->name }}</span>
                            @endif
                        </div>

                        <strong>
                            {{ number_format((float) $product->price, 0) }}
                            <small>ر.ي</small>
                        </strong>
                    </div>

                </a>

            @endforeach

        </div>

    @else

        <div class="empty-products">
            <span class="empty-mark">✳</span>
            <h3>مساحة لورود مزهرة القادمة</h3>
            <p>ستظهر المنتجات النشطة هنا بعد إضافتها من لوحة الإدارة.</p>
        </div>

    @endif

    <div class="products-bottom-link">
        <a href="{{ route('products.index') }}" class="outline-link">
            استكشف جميع المنتجات
            <span aria-hidden="true">←</span>
        </a>
    </div>

</section>


{{-- CUSTOM BOUQUET --}}
<section class="custom-section">

    <div class="custom-decoration" aria-hidden="true">M.</div>

    <div class="custom-content" data-reveal>

        <span class="section-kicker">YOUR FLOWERS, YOUR WAY</span>

        <h2>
            ليست كل باقة
            <br>
            <span>تشبه الأخرى.</span>
        </h2>

        <p>
            اختر ورودك، اجمع ألوانك المفضلة،
            وحدد تفاصيل باقتك لتكون كما تخيلتها تمامًا.
        </p>

        <a href="{{ route('custom-bouquet.create') }}" class="custom-cta">
            ابدأ تصميم باقتك
            <span aria-hidden="true">←</span>
        </a>

    </div>

    <div class="custom-visual" aria-hidden="true">
        <div class="custom-ring custom-ring-one"></div>
        <div class="custom-ring custom-ring-two"></div>

        <img
            src="{{ asset('images/hero/crochet-flower.png') }}"
            alt=""
            loading="lazy"
        >
    </div>

</section>


{{-- CRAFTSMANSHIP --}}
<section class="craft-section section-shell">

    <div class="craft-heading" data-reveal>
        <span class="section-kicker">THE ART OF HANDMADE</span>

        <h2>
            الجمال في
            <span>التفاصيل.</span>
        </h2>

        <p>
            ليست مجرد زهرة، بل وقتٌ وخيطٌ وتفاصيل
            صغيرة اجتمعت لتصنع قطعة مختلفة.
        </p>
    </div>

    <div class="craft-details">

        <div class="craft-detail" data-reveal>
            <span class="craft-number">01</span>
            <h3>خيطٌ يُشكّل زهرة</h3>
            <p>تُحاك كل بتلة بعناية لتأخذ شكلها وتفاصيلها.</p>
        </div>

        <div class="craft-detail" data-reveal>
            <span class="craft-number">02</span>
            <h3>تفاصيل لا تتكرر</h3>
            <p>اختلافات بسيطة في التكوين تمنح كل قطعة طابعها.</p>
        </div>

        <div class="craft-detail" data-reveal>
            <span class="craft-number">03</span>
            <h3>تُصنع بعد الطلب</h3>
            <p>تبدأ رحلة تجهيز الورود بعد اختيارك وإتمام طلبك.</p>
        </div>

    </div>

</section>


{{-- FINAL MESSAGE --}}
<section class="closing-section">

    <div class="closing-inner" data-reveal>

        <span class="closing-mark">MOZH.ERA</span>

        <h2>
            نصنعُ الوردَ
            <br>
            لِيَبقى، لا لِيَمُرّ.
        </h2>

        <a href="{{ route('products.index') }}" class="closing-link">
            ابدأ رحلتك مع مزهرة
            <span aria-hidden="true">←</span>
        </a>

    </div>

</section>

@endsection
