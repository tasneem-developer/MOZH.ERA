
@extends('layouts.admin')

@section('title', 'التصنيفات')
@section('page-title', 'إدارة التصنيفات')
@section('breadcrumb', 'التصنيفات')
@section('page-description', 'عرض وإدارة تصنيفات منتجات المتجر.')

@section('content')

<div class="category-toolbar">

    <form action="{{ route('admin.categories.index') }}"
          method="GET"
          class="category-filter-form">

        {{-- البحث --}}
        <div class="category-search-box">
            <input
                type="search"
                name="search"
                value="{{ $search }}"
                placeholder="ابحث باسم التصنيف أو وصفه..."
                aria-label="البحث عن تصنيف"
            >

            <button type="submit" aria-label="بحث">
                <svg viewBox="0 0 24 24">
                    <circle cx="11" cy="11" r="7"></circle>
                    <path d="m16 16 4 4"></path>
                </svg>
            </button>
        </div>

        {{-- فلترة الحالة --}}
        <select name="status" aria-label="فلترة حسب الحالة">
            <option value="">جميع التصنيفات</option>
            <option value="active" @selected($status === 'active')>
                المفعّلة
            </option>
            <option value="inactive" @selected($status === 'inactive')>
                المعطّلة
            </option>
        </select>

        {{-- الترتيب --}}
        <select name="sort" aria-label="ترتيب التصنيفات">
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
            <option value="products_desc" @selected($sort === 'products_desc')>
                الأكثر منتجات
            </option>
            <option value="products_asc" @selected($sort === 'products_asc')>
                الأقل منتجات
            </option>
        </select>

        <button type="submit" class="category-filter-btn">
            تطبيق
        </button>

        @if($search || $status || $sort !== 'newest')
            <a href="{{ route('admin.categories.index') }}"
               class="category-reset-btn">
                إعادة ضبط
            </a>
        @endif

    </form>

    {{-- زر الإضافة --}}
    <a href="{{ route('admin.categories.create') }}"
       class="admin-primary-btn">

        <svg viewBox="0 0 24 24">
            <path d="M12 5v14M5 12h14"></path>
        </svg>

        إضافة تصنيف
    </a>

</div>


{{-- عرض الجدول إذا وجدت نتائج --}}
@if($categories->count())

    <div class="category-table-wrapper">

        <table class="category-table">

            <thead>
                <tr>
                    <th>التصنيف</th>
                    <th>الوصف</th>
                    <th>عدد المنتجات</th>
                    <th>الحالة</th>
                    <th>الإجراءات</th>
                </tr>
            </thead>

            <tbody>

                @foreach($categories as $category)

                    <tr>

                        <td>
                            <div class="category-name-cell">

                                @if($category->image)
                                    <img
                                        src="{{ asset('storage/' . $category->image) }}"
                                        alt="{{ $category->name }}"
                                        class="category-thumb"
                                    >
                                @endif

                                <strong>{{ $category->name }}</strong>

                            </div>
                        </td>

                        <td class="category-description">
                            {{ $category->description ?: '—' }}
                        </td>

                        <td class="category-count">
                            {{ $category->products_count }}
                        </td>

                        <td>
                            <span class="category-status {{ $category->is_active ? 'status-active' : 'status-inactive' }}">
                                {{ $category->is_active ? 'نشط' : 'غير نشط' }}
                            </span>
                        </td>

                        <td>
                            <div class="category-actions">

                                <a href="{{ route('admin.categories.edit', $category) }}"
                                   class="admin-edit-btn"
                                   title="تعديل التصنيف">

                                    <svg viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M12 20h9"/>
                                        <path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L8 18l-4 1 1-4Z"/>
                                    </svg>

                                    تعديل
                                </a>

                                <form
                                    action="{{ route('admin.categories.toggle-status', $category) }}"
                                    method="POST"
                                    data-confirm
                                    data-confirm-title="{{ $category->is_active ? 'تعطيل التصنيف' : 'تفعيل التصنيف' }}"
                                    data-confirm-message="{{ $category->is_active ? 'هل تريد تعطيل هذا التصنيف؟' : 'هل تريد إعادة تفعيل هذا التصنيف؟' }}"
                                    data-confirm-button="{{ $category->is_active ? 'تعطيل التصنيف' : 'تفعيل التصنيف' }}"
                                >

                                    @csrf
                                    @method('PATCH')

                                    <button
                                        type="submit"
                                        class="{{ $category->is_active ? 'admin-disable-btn' : 'admin-enable-btn' }}"
                                    >

                                        @if($category->is_active)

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

    @if($categories->hasPages())
        <div class="category-pagination">
            {{ $categories->links() }}
        </div>
    @endif


{{-- توجد تصنيفات في قاعدة البيانات، لكن لا توجد نتائج مطابقة --}}
@elseif($hasAnyCategories)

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
                لم نتمكن من العثور على تصنيف يطابق
                عبارة «{{ $search }}».
            @else
                لا توجد تصنيفات تطابق خيارات البحث والفلترة المحددة.
            @endif
        </p>

        <a href="{{ route('admin.categories.index') }}"
           class="category-reset-btn">
            عرض جميع التصنيفات
        </a>

    </div>


{{-- لا توجد تصنيفات أصلًا --}}
@else

    <div class="category-empty-state">

        <h2>لا توجد تصنيفات حتى الآن</h2>

        <p>ابدئي بإضافة أول تصنيف لتنظيم منتجات المتجر.</p>

        <a href="{{ route('admin.categories.create') }}"
           class="admin-primary-btn">
            إضافة أول تصنيف
        </a>

    </div>

@endif

@endsection
