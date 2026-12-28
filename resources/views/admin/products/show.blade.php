
@extends('layouts.admin')

@section('title', 'تفاصيل المنتج')
@section('page-title', 'تفاصيل المنتج')
@section('breadcrumb', 'تفاصيل المنتج')
@section('page-description', 'عرض بيانات المنتج وصوره وخياراته ومكوناته.')

@section('content')

<div class="product-details-page">

    {{-- شريط الإجراءات --}}
    <div class="category-toolbar">
        <a href="{{ route('admin.products.index') }}" class="admin-cancel-btn">
            العودة إلى المنتجات
        </a>

        <a href="{{ route('admin.products.edit', $product) }}" class="admin-primary-btn">
            تعديل المنتج
        </a>
    </div>

    {{-- البيانات الأساسية --}}
    <div class="category-form-card product-form-card">

        <div class="product-section-heading">
            <h2>البيانات الأساسية</h2>
            <p>المعلومات الرئيسية للمنتج.</p>
        </div>

        <div class="product-details-grid">

            <div class="product-detail-item">
                <span>اسم المنتج</span>
                <strong>{{ $product->name }}</strong>
            </div>

            <div class="product-detail-item">
                <span>التصنيف</span>
                <strong>{{ $product->category->name ?? '—' }}</strong>
            </div>

            <div class="product-detail-item">
                <span>نوع المنتج</span>
                <strong>
                    {{ $product->product_type === 'single' ? 'وردة مفردة' : 'باقة جاهزة' }}
                </strong>
            </div>

            <div class="product-detail-item">
                <span>الحالة</span>
                <strong class="{{ $product->is_active ? 'detail-status-active' : 'detail-status-inactive' }}">
                    {{ $product->is_active ? 'نشط' : 'غير نشط' }}
                </strong>
            </div>

            @if($product->description)
                <div class="product-detail-item product-detail-full">
                    <span>الوصف</span>
                    <p>{{ $product->description }}</p>
                </div>
            @endif

            @if($product->product_type === 'bouquet')
                <div class="product-detail-item">
                    <span>سعر الباقة</span>
                    <strong>{{ number_format((float) $product->price, 2) }}</strong>
                </div>
            @endif

        </div>
    </div>

    {{-- تفاصيل الوردة المفردة --}}
    @if($product->product_type === 'single')

        <div class="category-form-card product-form-card">

            <div class="product-section-heading">
                <h2>الألوان والصور والأسعار</h2>
                <p>الألوان والمقاسات المتاحة لهذا المنتج.</p>
            </div>

            @forelse($product->productColors as $productColor)

                <div class="product-details-color">

                    <div class="product-details-color-heading">
                        <h3>
                            {{ $productColor->color->name ?? 'لون غير معروف' }}
                        </h3>
                    </div>

                    {{-- صور اللون --}}
                    @if($productColor->images->count())
                        <div class="product-details-images">

                            @foreach($productColor->images as $image)
                                <div class="product-details-image">

                                    <img
                                        src="{{ asset('storage/' . $image->image_path) }}"
                                        alt="{{ $product->name }}"
                                    >

                                    @if($image->is_primary)
                                        <span>الصورة الرئيسية</span>
                                    @endif

                                </div>
                            @endforeach

                        </div>
                    @endif

                    {{-- المقاسات والأسعار --}}
                    <div class="product-details-variants">

                        <h4>المقاسات والأسعار</h4>

                        <div class="admin-table-wrapper">
                            <table>
                                <thead>
                                    <tr>
                                        <th>المقاس</th>
                                        <th>السعر</th>
                                        <th>الحالة</th>
                                    </tr>
                                </thead>

                                <tbody>
                                    @forelse($productColor->variants as $variant)
                                        <tr>
                                            <td>
                                                {{ $variant->size === 'small' ? 'صغير' : 'كبير' }}
                                            </td>

                                            <td>
                                                {{ number_format((float) $variant->price, 2) }}
                                            </td>

                                            <td>
                                                <span class="category-status {{ $variant->is_available ? 'status-active' : 'status-inactive' }}">
                                                    {{ $variant->is_available ? 'متاح' : 'غير متاح' }}
                                                </span>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="3">لا توجد مقاسات مسجلة لهذا اللون.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                    </div>

                </div>

            @empty
                <p>لا توجد ألوان مسجلة لهذا المنتج.</p>
            @endforelse

        </div>

    @endif

    {{-- تفاصيل الباقة الجاهزة --}}
    @if($product->product_type === 'bouquet')

        <div class="category-form-card product-form-card">

            <div class="product-section-heading">
                <h2>صور الباقة</h2>
                <p>الصور المسجلة للباقة الجاهزة.</p>
            </div>

            @if($product->images->count())
                <div class="product-details-images">

                    @foreach($product->images as $image)
                        <div class="product-details-image">

                            <img
                                src="{{ asset('storage/' . $image->image_path) }}"
                                alt="{{ $product->name }}"
                            >

                            @if($image->is_primary)
                                <span>الصورة الرئيسية</span>
                            @endif

                        </div>
                    @endforeach

                </div>
            @else
                <p>لا توجد صور مسجلة لهذه الباقة.</p>
            @endif

        </div>

        <div class="category-form-card product-form-card">

            <div class="product-section-heading">
                <h2>مكونات الباقة</h2>
                <p>الورود والألوان والمقاسات والكميات المكونة للباقة.</p>
            </div>

            <div class="admin-table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>الوردة</th>
                            <th>اللون</th>
                            <th>المقاس</th>
                            <th>سعر الوردة</th>
                            <th>الكمية</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($product->bouquetItems as $item)

                            @php
                                $variant = $item->flowerVariant;
                                $productColor = $variant?->productColor;
                                $flower = $productColor?->product;
                            @endphp

                            <tr>
                                <td>{{ $flower->name ?? '—' }}</td>

                                <td>{{ $productColor?->color?->name ?? '—' }}</td>

                                <td>
                                    @if($variant)
                                        {{ $variant->size === 'small' ? 'صغير' : 'كبير' }}
                                    @else
                                        —
                                    @endif
                                </td>

                                <td>
                                    {{ $variant ? number_format((float) $variant->price, 2) : '—' }}
                                </td>

                                <td>{{ $item->quantity }}</td>
                            </tr>

                        @empty
                            <tr>
                                <td colspan="5">لا توجد مكونات مسجلة لهذه الباقة.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

        </div>

    @endif

    {{-- زر العودة --}}
    <div class="admin-form-actions">
        <a href="{{ route('admin.products.index') }}" class="admin-cancel-btn">
            العودة إلى المنتجات
        </a>

        <a href="{{ route('admin.products.edit', $product) }}" class="admin-primary-btn">
            تعديل المنتج
        </a>
    </div>

</div>

@endsection
