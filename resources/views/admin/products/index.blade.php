@extends('layouts.admin')

@section('title', 'المنتجات والورود')
@section('page-title', 'إدارة المنتجات والورود')
@section('breadcrumb', 'المنتجات والورود')
@section('page-description', 'عرض وإدارة الورود المفردة والباقات الجاهزة في المتجر.')

@section('content')

<div class="category-toolbar">

    {{-- البحث والفلترة --}}
    <form action="{{ route('admin.products.index') }}"
          method="GET"
          class="category-filter-form">

        <div class="category-search-box">
            <input
                type="search"
                name="search"
                value="{{ $search }}"
                placeholder="ابحث باسم المنتج أو وصفه..."
                aria-label="البحث عن منتج"
            >

            <button type="submit" aria-label="بحث">
                <svg viewBox="0 0 24 24">
                    <circle cx="11" cy="11" r="7"></circle>
                    <path d="m16 16 4 4"></path>
                </svg>
            </button>
        </div>

        {{-- فلترة نوع المنتج --}}
        <select name="type" aria-label="نوع المنتج">
            <option value="">جميع المنتجات</option>

            <option value="single" @selected($type === 'single')>
                ورود مفردة
            </option>

            <option value="bouquet" @selected($type === 'bouquet')>
                باقات جاهزة
            </option>
        </select>

        {{-- فلترة التصنيف --}}
        <select name="category_id" aria-label="التصنيف">
            <option value="">جميع التصنيفات</option>

            @foreach($categories as $category)
                <option
                    value="{{ $category->id }}"
                   @selected((string) request('category_id') === (string) $category->id)
                          >
                    {{ $category->name }}
                </option>
            @endforeach
        </select>

        {{-- فلترة الحالة --}}
        <select name="status" aria-label="حالة المنتج">
            <option value="">جميع الحالات</option>

            <option value="active" @selected($status === 'active')>
                المفعّلة
            </option>

            <option value="inactive" @selected($status === 'inactive')>
                المعطّلة
            </option>
        </select>

        {{-- الترتيب --}}
        <select name="sort" aria-label="ترتيب المنتجات">
            <option value="newest" @selected($sort === 'newest')>
                الأحدث أولاً
            </option>

            <option value="oldest" @selected($sort === 'oldest')>
                الأقدم أولاً
            </option>

            <option value="name_asc" @selected($sort === 'name_asc')>
                الاسم: أ إلى ي
            </option>

            <option value="name_desc" @selected($sort === 'name_desc')>
                الاسم: ي إلى أ
            </option>

            <option value="price_asc" @selected($sort === 'price_asc')>
                السعر: الأقل أولاً
            </option>

            <option value="price_desc" @selected($sort === 'price_desc')>
                السعر: الأعلى أولاً
            </option>
        </select>

        <button type="submit" class="category-filter-btn">
            تطبيق
        </button>

@if($search || $status || $type || request('category_id') || $sort !== 'newest')
            <a href="{{ route('admin.products.index') }}"
               class="category-reset-btn">
                إعادة ضبط
            </a>
        @endif

    </form>

    {{-- إضافة منتج --}}
    <a href="{{ route('admin.products.create') }}"
       class="admin-primary-btn">

        <svg viewBox="0 0 24 24">
            <path d="M12 5v14M5 12h14"></path>
        </svg>

        إضافة منتج
    </a>

</div>


{{-- جدول المنتجات --}}
@if($products->count())

    <div class="admin-table-wrapper">

        <table>

            <thead>
                <tr>
                    <th>المنتج</th>
                    <th>التصنيف</th>
                    <th>النوع</th>
                    <th>السعر</th>
                    <th>الخيارات</th>
                    <th>الحالة</th>
                    <th>الإجراءات</th>
                </tr>
            </thead>

            <tbody>

                @foreach($products as $product)

                    @php
                        $mainImage = $product->images->firstWhere('is_primary', true)
                            ?? $product->images->first();
                    @endphp

                    <tr>

                        {{-- اسم المنتج وصورته --}}
                        <td>
                            <div class="category-name-cell">

                                @if($mainImage)
                                    <img
                                        src="{{ asset('storage/' . $mainImage->image_path) }}"
                                        alt="{{ $product->name }}"
                                        class="category-thumb"
                                    >
                                @endif

                                <strong>{{ $product->name }}</strong>

                            </div>
                        </td>

                        {{-- التصنيف --}}
                        <td>
                            {{ $product->category->name ?? '—' }}
                        </td>

                        {{-- نوع المنتج --}}
                        <td>
                            @if($product->product_type === 'single')
                                وردة مفردة
                            @else
                                باقة جاهزة
                            @endif
                        </td>

                        {{-- السعر --}}
                        <td>
                            @if($product->product_type === 'bouquet' && $product->price !== null)
                                <span class="product-price">
                                    {{ number_format((float) $product->price, 2) }}
                                </span>
                            @else
                                <span class="product-price-hint">
                                    حسب اللون والمقاس
                                </span>
                            @endif
                        </td>

                        {{-- عدد خيارات الوردة --}}
                        <td class="category-count">
                            {{ $product->variants_count }}
                        </td>

                        {{-- الحالة --}}
                        <td>
                            <span class="category-status {{ $product->is_active ? 'status-active' : 'status-inactive' }}">
                                {{ $product->is_active ? 'نشط' : 'غير نشط' }}
                            </span>
                        </td>

                        {{-- الإجراءات --}}
                        <td>
                            <div class="category-actions">

                                {{-- التفاصيل --}}
                                <a href="{{ route('admin.products.show', $product) }}"
                                   class="admin-edit-btn"
                                   title="عرض تفاصيل المنتج">

                                    <svg viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/>
                                        <circle cx="12" cy="12" r="3"/>
                                    </svg>

                                    التفاصيل
                                </a>

                                {{-- التعديل --}}
                                <a href="{{ route('admin.products.edit', $product) }}"
                                   class="admin-edit-btn"
                                   title="تعديل المنتج">

                                    <svg viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M12 20h9"/>
                                        <path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L8 18l-4 1 1-4Z"/>
                                    </svg>

                                    تعديل
                                </a>

                                {{-- التفعيل والتعطيل --}}
                                <form
                                    action="{{ route('admin.products.toggle-status', $product) }}"
                                    method="POST"
                                    data-confirm
                                    data-confirm-title="{{ $product->is_active ? 'تعطيل المنتج' : 'تفعيل المنتج' }}"
                                    data-confirm-message="{{ $product->is_active ? 'هل تريد تعطيل هذا المنتج؟ لن يظهر للعملاء في المتجر.' : 'هل تريد إعادة تفعيل هذا المنتج؟' }}"
                                    data-confirm-button="{{ $product->is_active ? 'تعطيل المنتج' : 'تفعيل المنتج' }}"
                                >

                                    @csrf
                                    @method('PATCH')

                                    <button
                                        type="submit"
                                        class="{{ $product->is_active ? 'admin-disable-btn' : 'admin-enable-btn' }}"
                                    >

                                        @if($product->is_active)

                                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                                <circle cx="12" cy="12" r="9"/>
                                                <path d="m6 6 12 12"/>
                                            </svg>

                                            تعطيل

                                        @else

                                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                                <path d="M5 12.5 10 17l9-10"/>
                                            </svg>

                                            تفعيل

                                        @endif

                                    </button>

                                </form>

                            </div>
                        </td>

                    </tr>

                @endforeach

            </tbody>

        </table>

    </div>

    {{-- التنقل بين الصفحات --}}
    @if($products->hasPages())
        <div class="category-pagination">
            {{ $products->links() }}
        </div>
    @endif


{{-- لا توجد نتائج مطابقة --}}
@elseif($hasAnyProducts)

    <div class="category-empty-state">

        <div class="category-empty-icon">
            <svg viewBox="0 0 24 24">
                <circle cx="11" cy="11" r="7"></circle>
                <path d="m16 16 4 4"></path>
                <path d="M8 11h6"></path>
            </svg>
        </div>

        <h2>لم نعثر على نتائج مطابقة</h2>

        <p>
            @if($search)
                لم نتمكن من العثور على منتج يطابق
                عبارة «{{ $search }}».
            @else
                لا توجد منتجات تطابق خيارات البحث والفلترة المحددة.
            @endif
        </p>

        <a href="{{ route('admin.products.index') }}"
           class="category-reset-btn">
            عرض جميع المنتجات
        </a>

    </div>


{{-- لا توجد منتجات --}}
@else

    <div class="category-empty-state">

        <div class="category-empty-icon">
            <svg viewBox="0 0 24 24">
                <path d="M4 8h16l-1 13H5L4 8Z"/>
                <path d="M9 8V6a3 3 0 0 1 6 0v2"/>
            </svg>
        </div>

        <h2>لا توجد منتجات حتى الآن</h2>

        <p>
            ابدئي بإضافة أول وردة أو باقة جاهزة إلى منتجات متجر مزهرة.
        </p>

        <a href="{{ route('admin.products.create') }}"
           class="admin-primary-btn">
            إضافة أول منتج
        </a>

    </div>

@endif

@endsection
