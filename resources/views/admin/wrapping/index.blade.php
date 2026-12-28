@extends('layouts.admin')

@section('title', 'أنواع التغليف')
@section('page-title', 'أنواع التغليف')
@section('breadcrumb', 'أنواع التغليف')

@section('content')

<div class="wrapping-page">

    {{-- شريط البحث والفلترة والإضافة --}}
    <div class="category-toolbar">

        <form action="{{ route('admin.wrapping.index') }}"
              method="GET"
              class="category-filter-form">

            {{-- البحث --}}
            <div class="category-search-box">
                <input
                    type="search"
                    name="search"
                    value="{{ request('search') }}"
                    placeholder="ابحث باسم التغليف أو وصفه..."
                    aria-label="البحث عن نوع تغليف"
                >

                <button type="submit" aria-label="بحث">
                    <svg viewBox="0 0 24 24">
                        <circle cx="11" cy="11" r="7"></circle>
                        <path d="m16 16 4 4"></path>
                    </svg>
                </button>
            </div>

            {{-- فلترة الحالة --}}
            <select name="status" aria-label="حالة التغليف">
                <option value="">جميع الحالات</option>

                <option value="active" @selected(request('status') === 'active')>
                    المفعّلة
                </option>

                <option value="inactive" @selected(request('status') === 'inactive')>
                    المعطّلة
                </option>
            </select>

            {{-- فلترة السعر --}}
            <select name="price" aria-label="السعر الإضافي">
                <option value="">جميع الأسعار</option>

                <option value="free" @selected(request('price') === 'free')>
                    بدون سعر إضافي
                </option>

                <option value="paid" @selected(request('price') === 'paid')>
                    بسعر إضافي
                </option>
            </select>

            <button type="submit" class="category-filter-btn">
                تطبيق
            </button>

            @if(request()->hasAny(['search', 'status', 'price']))
                <a href="{{ route('admin.wrapping.index') }}"
                   class="category-reset-btn">
                    إعادة ضبط
                </a>
            @endif

        </form>

        {{-- إضافة نوع تغليف --}}
        <a href="{{ route('admin.wrapping.create') }}"
           class="admin-primary-btn">
            <svg viewBox="0 0 24 24">
                <path d="M12 5v14M5 12h14"></path>
            </svg>
            إضافة نوع تغليف
        </a>

    </div>


    {{-- جدول أنواع التغليف --}}
    <div class="wrapping-table-card">

        @if($wrappingTypes->count())

            <div class="wrapping-table-scroll">

                <table class="wrapping-table">

                    <thead>
                        <tr>
                            <th>نوع التغليف</th>
                            <th>السعر الإضافي</th>
                            <th>الألوان المتاحة</th>
                            <th>التصاميم المرتبطة</th>
                            <th>الحالة</th>
                            <th>الإجراءات</th>
                        </tr>
                    </thead>

                    <tbody>

                        @foreach($wrappingTypes as $type)

                            <tr>

                                {{-- نوع التغليف --}}
                                <td>
                                    <div class="wrapping-product-cell">

                                        <div class="wrapping-product-image">
                                            @if($type->image)
                                                <img
                                                    src="{{ asset('storage/' . $type->image) }}"
                                                    alt="{{ $type->name }}"
                                                >
                                            @else
                                                <i class="fa-solid fa-box-open"></i>
                                            @endif
                                        </div>

                                        <div class="wrapping-product-text">
                                            <strong>{{ $type->name }}</strong>

                                            <span>
                                                {{ $type->description ?: 'لا يوجد وصف' }}
                                            </span>
                                        </div>

                                    </div>
                                </td>

                                {{-- السعر --}}
                                <td>
                                    <span class="wrapping-price">
                                        {{ number_format((float) $type->additional_price, 2) }}
                                        <small>ر.ي</small>
                                    </span>
                                </td>

                                {{-- الألوان --}}
                                <td>
                                    <div class="wrapping-color-list">

                                        @forelse($type->colors as $color)

                                            <span
                                                class="wrapping-color-chip"
                                                title="{{ $color->name }}"
                                                style="--color-value: {{ $color->hex_code }}"
                                            >
                                                <span></span>
                                                {{ $color->name }}
                                            </span>

                                        @empty

                                            <span class="wrapping-muted">
                                                لا توجد ألوان
                                            </span>

                                        @endforelse

                                    </div>
                                </td>

                                {{-- التصاميم المرتبطة --}}
                                <td>
                                    <span class="wrapping-number">
                                        {{ $type->custom_bouquet_designs_count }}
                                    </span>
                                </td>

                                {{-- الحالة --}}
                                <td>
                                    @if($type->is_active)
                                        <span class="wrapping-status active">
                                            مفعّل
                                        </span>
                                    @else
                                        <span class="wrapping-status inactive">
                                            معطّل
                                        </span>
                                    @endif
                                </td>

                                {{-- الإجراءات --}}
                                <td>
                                    <div class="wrapping-row-actions">

                                        <a
                                            href="{{ route('admin.wrapping.edit', $type) }}"
                                            class="wrapping-action-btn edit"
                                        >
                                            <i class="fa-solid fa-pen"></i>
                                            <span>تعديل</span>
                                        </a>

                                        @if($type->is_active)

                                           <form
    action="{{ route('admin.wrapping.destroy', $type) }}"
    method="POST"
    data-confirm
    data-confirm-title="تعطيل نوع التغليف"
    data-confirm-message="هل تريد تعطيل نوع التغليف؟ لن يظهر للعملاء ضمن خيارات التغليف."
    data-confirm-button="تعطيل التغليف"
>
    @csrf
    @method('DELETE')

    <button type="submit" class="wrapping-action-btn deactivate">
        <i class="fa-solid fa-ban"></i>
        <span>تعطيل</span>
    </button>
</form>

                                        @else

                                          <form
    action="{{ route('admin.wrapping.activate', $type) }}"
    method="POST"
    data-confirm
    data-confirm-title="تفعيل نوع التغليف"
    data-confirm-message="هل تريد إعادة تفعيل نوع التغليف وإتاحته للعملاء؟"
    data-confirm-button="تفعيل التغليف"
>
    @csrf
    @method('PATCH')

    <button type="submit" class="wrapping-action-btn activate">
        <i class="fa-solid fa-check"></i>
        <span>تفعيل</span>
    </button>
</form>

                                        @endif

                                    </div>
                                </td>

                            </tr>

                        @endforeach

                    </tbody>

                </table>

            </div>

            {{-- التنقل بين الصفحات --}}
            @if($wrappingTypes->hasPages())
                <div class="wrapping-pagination">
                    {{ $wrappingTypes->links() }}
                </div>
            @endif

        @else

            {{-- حالة عدم وجود نتائج --}}
            <div class="wrapping-empty">

                @if(request()->hasAny(['search', 'status', 'price']))

                    <strong>لم نعثر على نتائج مطابقة</strong>

                    <p>
                        لا توجد أنواع تغليف تطابق خيارات البحث والفلترة المحددة.
                    </p>

                    <a href="{{ route('admin.wrapping.index') }}"
                       class="category-reset-btn">
                        عرض جميع أنواع التغليف
                    </a>

                @else

                    <strong>لا توجد أنواع تغليف حتى الآن</strong>

                    <p>
                        يمكنك إضافة أنواع التغليف المتاحة في المتجر.
                    </p>

                    <a href="{{ route('admin.wrapping.create') }}"
                       class="wrapping-btn-primary">
                        <i class="fa-solid fa-plus"></i>
                        إضافة نوع تغليف
                    </a>

                @endif

            </div>

        @endif

    </div>

</div>

@endsection
