
@extends('layouts.admin')

@section('title', 'تعديل المنتج')
@section('page-title', 'تعديل المنتج')
@section('breadcrumb', 'تعديل المنتج')
@section('page-description', 'تحديث بيانات المنتج وصوره وأسعاره ومكوناته.')

@section('content')

@php
    /*
    |--------------------------------------------------------------------------
    | تجهيز البيانات الحالية أو البيانات المسترجعة بعد خطأ التحقق
    |--------------------------------------------------------------------------
    */

    $currentProductColors = $product->productColors
        ->filter(function ($productColor) {
            return $productColor->variants->where('is_available', true)->isNotEmpty();
        })
        ->values()
        ->map(function ($productColor) {
            return [
                'color_id' => $productColor->color_id,
                'product_color_id' => $productColor->id,

                'images' => $productColor->images,

                'variants' => $productColor->variants
                    ->where('is_available', true)
                    ->values()
                    ->map(fn ($variant) => [
                        'size' => $variant->size,
                        'price' => $variant->price,
                    ])
                    ->all(),
            ];
        })
        ->all();

    $oldProductColors = old('product_colors', $currentProductColors);

    $oldBouquetItems = old(
        'bouquet_items',
        $product->bouquetItems->map(fn ($item) => [
            'flower_variant_id' => $item->flower_variant_id,
            'quantity' => $item->quantity,
        ])->all()
    );

    $flowerOptions = $flowers->map(function ($flower) {
        return [
            'id' => $flower->id,
            'name' => $flower->name,

            'variants' => $flower->variants->map(function ($variant) {
                return [
                    'id' => $variant->id,
                    'color_id' => $variant->productColor->color->id,
                    'color_name' => $variant->productColor->color->name,
                    'size' => $variant->size,
                    'size_name' => $variant->size === 'small' ? 'صغير' : 'كبير',
                ];
            })->values(),
        ];
    })->values();

    $isSingle = $product->product_type === 'single';
@endphp


<form action="{{ route('admin.products.update', $product) }}"
      method="POST"
      enctype="multipart/form-data"
      class="product-form"
      id="product-form">

    @csrf
    @method('PUT')

    {{-- =====================================================
         البيانات الأساسية
    ====================================================== --}}

    <div class="category-form-card product-form-card">

        <div class="product-section-heading">
            <h2>البيانات الأساسية</h2>
            <p>تعديل المعلومات الرئيسية للمنتج.</p>
        </div>

        <div class="product-form-grid">

            <div class="admin-form-group">
                <label for="name">اسم المنتج <span>*</span></label>

                <input type="text"
                       id="name"
                       name="name"
                       value="{{ old('name', $product->name) }}"
                       required>

                @error('name')
                    <small class="product-error">{{ $message }}</small>
                @enderror
            </div>


            <div class="admin-form-group">
                <label for="category_id">التصنيف <span>*</span></label>

                <select name="category_id" id="category_id" required>
                    <option value="">اختاري التصنيف</option>

                    @foreach($categories as $category)
                        <option value="{{ $category->id }}"
                            @selected(old('category_id', $product->category_id) == $category->id)>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>

                @error('category_id')
                    <small class="product-error">{{ $message }}</small>
                @enderror
            </div>


            <div class="admin-form-group product-full-width">
                <label for="description">وصف المنتج</label>

                <textarea name="description"
                          id="description"
                          rows="4"
                          placeholder="اكتبي وصفًا مختصرًا للمنتج...">{{ old('description', $product->description) }}</textarea>

                @error('description')
                    <small class="product-error">{{ $message }}</small>
                @enderror
            </div>


            <div class="admin-form-group">
                <label>نوع المنتج</label>

            <input type="text"
       value="{{ $isSingle ? 'وردة مفردة' : 'باقة جاهزة' }}"
       disabled>

<input type="hidden"
       name="product_type"
       value="{{ $product->product_type }}">
                <small class="product-hint">
                    لا يمكن تغيير نوع المنتج بعد إنشائه.
                </small>
            </div>

        </div>
    </div>


    {{-- =====================================================
         قسم الوردة المفردة
    ====================================================== --}}

    <div class="category-form-card product-form-card"
         id="single-section"
         style="{{ $isSingle ? '' : 'display:none' }}">

        <div class="product-section-heading">
            <h2>ألوان الوردة وصورها وأسعارها</h2>
            <p>
                يمكنك تعديل الألوان والمقاسات والأسعار،
                والاحتفاظ بالصور الحالية أو حذفها وإضافة صور جديدة.
            </p>
        </div>


        <div id="colors-container">

            @foreach($oldProductColors as $colorIndex => $colorData)

                @php
                    $currentColor = $product->productColors
                        ->firstWhere('id', $colorData['product_color_id'] ?? null);

                    $existingImages = $currentColor
                        ? $currentColor->images
                        : collect();

                    $keepImageIds = old(
                        "product_colors.$colorIndex.keep_images",
                        $existingImages->pluck('id')->all()
                    );

                    $primaryImage = old(
                        "product_colors.$colorIndex.primary_image",
                        ($existingImages->firstWhere('is_primary', true)
                            ? 'existing:' . $existingImages->firstWhere('is_primary', true)->id
                            : ($existingImages->first()
                                ? 'existing:' . $existingImages->first()->id
                                : ''))
                    );
                @endphp

                <div class="product-color-card">

                    <div class="product-color-header">
                        <h3>
                            اللون
                            <span class="color-number">{{ $loop->iteration }}</span>
                        </h3>

                        <button type="button"
                                class="product-remove-btn"
                                onclick="removeColorCard(this)">
                            حذف اللون
                        </button>
                    </div>


                    <div class="admin-form-group">

                        <label>اختيار اللون <span>*</span></label>

                        <select data-field="color_id"
                                name="product_colors[{{ $colorIndex }}][color_id]"
                                required>

                            <option value="">اختاري اللون</option>

                            @foreach($colors as $color)
                                <option value="{{ $color->id }}"
                                    @selected(($colorData['color_id'] ?? '') == $color->id)>
                                    {{ $color->name }}
                                </option>
                            @endforeach

                        </select>

                    </div>


                    {{-- الصور القديمة والجديدة --}}

                    <div class="product-images-section">

                        <label class="product-field-label">
                            صور هذا اللون
                        </label>

                        <p class="product-hint">
                            اختاري الصورة الرئيسية من الصور الحالية أو الصور الجديدة.
                        </p>


                        <div class="color-image-preview existing-images-preview">

                            @foreach($existingImages as $image)

                                <div class="color-image-item existing-image-item"
                                     data-image-id="{{ $image->id }}">

                                    <img src="{{ asset('storage/' . $image->image_path) }}"
                                         alt="صورة المنتج">

                                    <label>
                                        <input type="radio"
                                               class="existing-primary-radio"
                                               name="primary-radio-{{ $colorIndex }}"
                                               value="existing:{{ $image->id }}"
                                               @checked($primaryImage === 'existing:' . $image->id)>
                                        صورة رئيسية
                                    </label>

                                    <input type="hidden"
                                           name="product_colors[{{ $colorIndex }}][keep_images][]"
                                           value="{{ $image->id }}"
                                           class="keep-image-input"
                                           @disabled(!in_array($image->id, $keepImageIds))>

                                    <button type="button"
                                            class="remove-existing-image"
                                            onclick="removeExistingImage(this)">
                                        حذف الصورة
                                    </button>

                                </div>

                            @endforeach

                        </div>


                        <input type="file"
                               name="product_colors[{{ $colorIndex }}][images][]"
                               class="color-image-input"
                               accept="image/jpeg,image/png,image/webp"
                               multiple>

                        <div class="color-image-preview new-images-preview"></div>

                        <input type="hidden"
                               name="product_colors[{{ $colorIndex }}][primary_image]"
                               class="primary-image-value"
                               value="{{ $primaryImage }}">

                        @error("product_colors.$colorIndex.images.*")
                            <small class="product-error">{{ $message }}</small>
                        @enderror

                        @error("product_colors.$colorIndex.primary_image")
                            <small class="product-error">{{ $message }}</small>
                        @enderror

                    </div>


                    {{-- المقاسات والأسعار --}}

                    <div class="product-variants-section">

                        <div class="product-subheading">
                            <h4>المقاسات والأسعار</h4>
                            <p>حددي سعر كل مقاس من هذا اللون.</p>
                        </div>

                        <div class="color-variants-container">

                            @foreach(($colorData['variants'] ?? [['size' => '', 'price' => '']]) as $variantIndex => $variant)

                                <div class="product-option-row variant-row">

                                    <div class="admin-form-group">
                                        <label>المقاس <span>*</span></label>

                                        <select required
                                                data-field="variant_size">

                                            <option value="">اختاري المقاس</option>

                                            <option value="small"
                                                @selected(($variant['size'] ?? '') === 'small')>
                                                صغير
                                            </option>

                                            <option value="large"
                                                @selected(($variant['size'] ?? '') === 'large')>
                                                كبير
                                            </option>

                                        </select>
                                    </div>


                                    <div class="admin-form-group">
                                        <label>السعر <span>*</span></label>

                                        <input type="number"
                                               data-field="variant_price"
                                               value="{{ $variant['price'] ?? '' }}"
                                               min="0"
                                               step="0.01"
                                               required>
                                    </div>


                                    <button type="button"
                                            class="product-remove-btn"
                                            onclick="removeProductRow(this)">
                                        ×
                                    </button>

                                </div>

                            @endforeach

                        </div>

                        <button type="button"
                                class="product-add-btn add-variant-btn">
                            + إضافة مقاس وسعر
                        </button>

                    </div>

                </div>

            @endforeach

        </div>


        <button type="button"
                class="product-add-btn"
                id="add-color">
            + إضافة لون آخر
        </button>

        @error('product_colors')
            <small class="product-error">{{ $message }}</small>
        @enderror

    </div>


    {{-- =====================================================
         قسم الباقة الجاهزة
    ====================================================== --}}

    <div class="category-form-card product-form-card"
         id="bouquet-section"
         style="{{ !$isSingle ? '' : 'display:none' }}">

        <div class="product-section-heading">
            <h2>إعداد الباقة الجاهزة</h2>
            <p>تعديل سعر الباقة وصورها والورود التي تتكون منها.</p>
        </div>


        <div class="bouquet-main-details">

            <div class="admin-form-group">
                <label for="price">سعر الباقة <span>*</span></label>

                <input type="number"
                       name="price"
                       id="price"
                       value="{{ old('price', $product->price) }}"
                       min="0"
                       step="0.01"
                       required>

                @error('price')
                    <small class="product-error">{{ $message }}</small>
                @enderror
            </div>


            <div class="admin-form-group">
                <label>صور الباقة</label>

                <p class="product-hint">
                    يمكنك الاحتفاظ بالصور الحالية أو حذفها وإضافة صور جديدة.
                </p>

                <div class="product-image-preview existing-images-preview"
                     id="bouquet-existing-images">

                    @foreach($product->images as $image)

                        @php
                            $bouquetPrimary = old(
                                'primary_image',
                                $product->images->firstWhere('is_primary', true)
                                    ? 'existing:' . $product->images->firstWhere('is_primary', true)->id
                                    : 'existing:' . $product->images->first()->id
                            );
                        @endphp

                        <div class="color-image-item existing-image-item"
                             data-image-id="{{ $image->id }}">

                            <img src="{{ asset('storage/' . $image->image_path) }}"
                                 alt="صورة الباقة">

                            <label>
                                <input type="radio"
                                       name="bouquet-primary-radio"
                                       class="existing-primary-radio"
                                       value="existing:{{ $image->id }}"
                                       @checked($bouquetPrimary === 'existing:' . $image->id)>
                                صورة رئيسية
                            </label>

                            <input type="hidden"
                                   name="keep_images[]"
                                   value="{{ $image->id }}"
                                   class="keep-image-input">

                            <button type="button"
                                    class="remove-existing-image"
                                    onclick="removeExistingImage(this)">
                                حذف الصورة
                            </button>

                        </div>

                    @endforeach

                </div>


                <input type="file"
                       name="images[]"
                       id="bouquet-images"
                       accept="image/jpeg,image/png,image/webp"
                       multiple>

                <div id="bouquet-image-preview"
                     class="product-image-preview new-images-preview"></div>

                <input type="hidden"
                       name="primary_image"
                       id="bouquet-primary-image"
                       value="{{ $bouquetPrimary ?? '' }}">

                @error('images.*')
                    <small class="product-error">{{ $message }}</small>
                @enderror

            </div>

        </div>


        <div class="bouquet-components-heading">
            <div>
                <h3>مكونات الباقة</h3>
                <p>حددي الورود والألوان والمقاسات والكميات المطلوبة.</p>
            </div>
        </div>


        <div id="bouquet-items-container">

            @foreach($oldBouquetItems as $index => $item)

                <div class="bouquet-item-card bouquet-row"
                     data-old-variant="{{ $item['flower_variant_id'] ?? '' }}">

                    <div class="bouquet-item-header">

                        <div class="bouquet-item-title">
                            <span class="bouquet-item-number">{{ $loop->iteration }}</span>
                            <strong>مكوّن الباقة</strong>
                        </div>

                        <button type="button"
                                class="product-remove-btn"
                                onclick="removeProductRow(this)">
                            حذف المكوّن
                        </button>

                    </div>


                    <div class="bouquet-fields-grid">

                        <div class="admin-form-group">
                            <label>الوردة <span>*</span></label>

                            <select data-role="flower" required>
                                <option value="">اختاري الوردة</option>
                            </select>
                        </div>


                        <div class="admin-form-group">
                            <label>اللون المتاح <span>*</span></label>

                            <select data-role="color" required disabled>
                                <option value="">اختاري الوردة أولًا</option>
                            </select>
                        </div>


                        <div class="admin-form-group bouquet-size-field">
                            <label>المقاس <span>*</span></label>

                            <select data-role="size" required disabled>
                                <option value="">اختاري اللون أولًا</option>
                                <option value="small">صغير</option>
                                <option value="large">كبير</option>
                            </select>
                        </div>


                        <div class="admin-form-group bouquet-quantity-field">
                            <label>الكمية <span>*</span></label>

                            <input type="number"
                                   data-role="quantity"
                                   value="{{ $item['quantity'] ?? 1 }}"
                                   min="1"
                                   required>
                        </div>


                        <input type="hidden"
                               data-role="variant-id"
                               value="{{ $item['flower_variant_id'] ?? '' }}">

                    </div>

                </div>

            @endforeach

        </div>


        <button type="button"
                class="product-add-btn bouquet-add-component"
                id="add-bouquet-item">
            + إضافة مكوّن للباقة
        </button>

        @error('bouquet_items')
            <small class="product-error">{{ $message }}</small>
        @enderror

    </div>


    {{-- =====================================================
         أزرار الحفظ
    ====================================================== --}}

    <div class="admin-form-actions">

        <a href="{{ route('admin.products.index') }}"
           class="admin-cancel-btn">
            إلغاء
        </a>

        <button type="submit"
                class="admin-primary-btn">
            حفظ التعديلات
        </button>

    </div>

</form>


{{-- =====================================================
     قالب إضافة لون جديد
====================================================== --}}

<template id="color-template">

    <div class="product-color-card">

        <div class="product-color-header">
            <h3>اللون <span class="color-number"></span></h3>

            <button type="button"
                    class="product-remove-btn"
                    onclick="removeColorCard(this)">
                حذف اللون
            </button>
        </div>

        <div class="admin-form-group">
            <label>اختيار اللون <span>*</span></label>

            <select data-field="color_id" required>
                <option value="">اختاري اللون</option>

                @foreach($colors as $color)
                    <option value="{{ $color->id }}">{{ $color->name }}</option>
                @endforeach
            </select>
        </div>

        <div class="product-images-section">

            <label class="product-field-label">صور هذا اللون</label>

            <p class="product-hint">يمكنك رفع عدة صور واختيار صورة رئيسية.</p>

            <input type="file"
                   class="color-image-input"
                   data-field="images"
                   accept="image/jpeg,image/png,image/webp"
                   multiple
                   required>

            <div class="color-image-preview new-images-preview"></div>

            <input type="hidden"
                   class="primary-image-value"
                   data-field="primary_image"
                   value="new:0">

        </div>

        <div class="product-variants-section">

            <div class="product-subheading">
                <h4>المقاسات والأسعار</h4>
                <p>أضيفي سعر كل مقاس لهذا اللون.</p>
            </div>

            <div class="color-variants-container">

                <div class="product-option-row variant-row">

                    <div class="admin-form-group">
                        <label>المقاس <span>*</span></label>

                        <select data-field="variant_size" required>
                            <option value="">اختاري المقاس</option>
                            <option value="small">صغير</option>
                            <option value="large">كبير</option>
                        </select>
                    </div>

                    <div class="admin-form-group">
                        <label>السعر <span>*</span></label>

                        <input type="number"
                               data-field="variant_price"
                               min="0"
                               step="0.01"
                               required>
                    </div>

                    <button type="button"
                            class="product-remove-btn"
                            onclick="removeProductRow(this)">
                        ×
                    </button>

                </div>

            </div>

            <button type="button"
                    class="product-add-btn add-variant-btn">
                + إضافة مقاس وسعر
            </button>

        </div>

    </div>

</template>


{{-- قالب إضافة مقاس --}}

<template id="variant-template">

    <div class="product-option-row variant-row">

        <div class="admin-form-group">
            <label>المقاس <span>*</span></label>

            <select data-field="variant_size" required>
                <option value="">اختاري المقاس</option>
                <option value="small">صغير</option>
                <option value="large">كبير</option>
            </select>
        </div>

        <div class="admin-form-group">
            <label>السعر <span>*</span></label>

            <input type="number"
                   data-field="variant_price"
                   min="0"
                   step="0.01"
                   required>
        </div>

        <button type="button"
                class="product-remove-btn"
                onclick="removeProductRow(this)">
            ×
        </button>

    </div>

</template>


{{-- قالب مكون الباقة --}}

<template id="bouquet-template">

    <div class="bouquet-item-card bouquet-row" data-old-variant="">

        <div class="bouquet-item-header">

            <div class="bouquet-item-title">
                <span class="bouquet-item-number"></span>
                <strong>مكوّن الباقة</strong>
            </div>

            <button type="button"
                    class="product-remove-btn"
                    onclick="removeProductRow(this)">
                حذف المكوّن
            </button>

        </div>

        <div class="bouquet-fields-grid">

            <div class="admin-form-group">
                <label>الوردة <span>*</span></label>
                <select data-role="flower" required>
                    <option value="">اختاري الوردة</option>
                </select>
            </div>

            <div class="admin-form-group">
                <label>اللون المتاح <span>*</span></label>
                <select data-role="color" required disabled>
                    <option value="">اختاري الوردة أولًا</option>
                </select>
            </div>

            <div class="admin-form-group bouquet-size-field">
                <label>المقاس <span>*</span></label>
                <select data-role="size" required disabled>
                    <option value="">اختاري اللون أولًا</option>
                    <option value="small">صغير</option>
                    <option value="large">كبير</option>
                </select>
            </div>

            <div class="admin-form-group bouquet-quantity-field">
                <label>الكمية <span>*</span></label>
                <input type="number"
                       data-role="quantity"
                       value="1"
                       min="1"
                       required>
            </div>

            <input type="hidden" data-role="variant-id">

        </div>

    </div>

</template>


{{-- =====================================================
     JavaScript
====================================================== --}}

<script>
document.addEventListener('DOMContentLoaded', function () {

    const productType = @json($product->product_type);

    const colorsContainer = document.getElementById('colors-container');
    const bouquetContainer = document.getElementById('bouquet-items-container');

    const flowerOptions = @json($flowerOptions);

    let colorIndex = {{ count($oldProductColors) }};


    /*
    |--------------------------------------------------------------------------
    | إظهار قسم نوع المنتج
    |--------------------------------------------------------------------------
    */

    const singleSection = document.getElementById('single-section');
    const bouquetSection = document.getElementById('bouquet-section');

    singleSection.querySelectorAll('input, select, textarea').forEach(field => {
        field.disabled = productType !== 'single';
    });

    bouquetSection.querySelectorAll('input, select, textarea').forEach(field => {
        field.disabled = productType !== 'bouquet';
    });


    /*
    |--------------------------------------------------------------------------
    | إعادة ترتيب أسماء حقول ألوان الوردة
    |--------------------------------------------------------------------------
    */

    function updateColorNumbers() {

        colorsContainer.querySelectorAll('.product-color-card').forEach((card, index) => {
            const number = card.querySelector('.color-number');

            if (number) number.textContent = index + 1;
        });
    }


    function updateColorFieldNames() {

        colorsContainer.querySelectorAll('.product-color-card').forEach((card, colorPosition) => {

            const colorSelect = card.querySelector('[data-field="color_id"]');

            if (colorSelect) {
                colorSelect.name = `product_colors[${colorPosition}][color_id]`;
            }

            const imageInput = card.querySelector('.color-image-input');

            if (imageInput) {
                imageInput.name = `product_colors[${colorPosition}][images][]`;
            }

            const primaryInput = card.querySelector('.primary-image-value');

            if (primaryInput) {
                primaryInput.name = `product_colors[${colorPosition}][primary_image]`;
            }

            card.querySelectorAll('.keep-image-input').forEach(input => {
                input.name = `product_colors[${colorPosition}][keep_images][]`;
            });

            card.querySelectorAll('.variant-row').forEach((row, variantPosition) => {

                const size = row.querySelector('[data-field="variant_size"]');
                const price = row.querySelector('[data-field="variant_price"]');

                if (size) {
                    size.name = `product_colors[${colorPosition}][variants][${variantPosition}][size]`;
                }

                if (price) {
                    price.name = `product_colors[${colorPosition}][variants][${variantPosition}][price]`;
                }
            });

            card.querySelectorAll('.existing-primary-radio').forEach(radio => {
                radio.name = `primary-radio-${colorPosition}`;
            });
        });
    }


    /*
    |--------------------------------------------------------------------------
    | إضافة لون
    |--------------------------------------------------------------------------
    */

    document.getElementById('add-color').addEventListener('click', function () {

        const clone = document.getElementById('color-template')
            .content.cloneNode(true);

        const card = clone.querySelector('.product-color-card');

        card.querySelectorAll('[data-field]').forEach(field => {

            const fieldName = field.dataset.field;

            if (fieldName === 'color_id') {
                field.name = `product_colors[${colorIndex}][color_id]`;
            }

            if (fieldName === 'images') {
                field.name = `product_colors[${colorIndex}][images][]`;
            }

            if (fieldName === 'primary_image') {
                field.name = `product_colors[${colorIndex}][primary_image]`;
            }

            if (fieldName === 'variant_size') {
                field.name = `product_colors[${colorIndex}][variants][0][size]`;
            }

            if (fieldName === 'variant_price') {
                field.name = `product_colors[${colorIndex}][variants][0][price]`;
            }
        });

        colorsContainer.appendChild(clone);

        colorIndex++;

        updateColorNumbers();
        updateColorFieldNames();
    });


    /*
    |--------------------------------------------------------------------------
    | إضافة مقاس وسعر
    |--------------------------------------------------------------------------
    */

    colorsContainer.addEventListener('click', function (event) {

        const button = event.target.closest('.add-variant-btn');

        if (!button) return;

        const card = button.closest('.product-color-card');

        const container = card.querySelector('.color-variants-container');

        const clone = document.getElementById('variant-template')
            .content.cloneNode(true);

        container.appendChild(clone);

        updateColorFieldNames();
    });


    /*
    |--------------------------------------------------------------------------
    | حذف الصفوف والألوان
    |--------------------------------------------------------------------------
    */

    window.removeProductRow = function (button) {

        const row = button.closest('.product-option-row, .bouquet-row');

        if (!row) return;

        const container = row.parentElement;

        if (container.children.length <= 1) return;

        row.remove();

        updateColorFieldNames();
        updateBouquetFieldNames();
    };


    window.removeColorCard = function (button) {

        const card = button.closest('.product-color-card');

        if (!card || colorsContainer.children.length <= 1) return;

        card.remove();

        updateColorNumbers();
        updateColorFieldNames();
    };


    /*
    |--------------------------------------------------------------------------
    | الصور القديمة: الحذف وتغيير الصورة الرئيسية
    |--------------------------------------------------------------------------
    */

    window.removeExistingImage = function (button) {

        const item = button.closest('.existing-image-item');

        const card = item.closest('.product-color-card, #bouquet-existing-images');

        const hiddenInput = item.querySelector('.keep-image-input');

        if (hiddenInput) {
            hiddenInput.disabled = true;
        }

        item.remove();

        // إذا حُذفت الصورة الرئيسية، نختار أول صورة متبقية
        const primaryInput = card.classList.contains('product-color-card')
            ? card.querySelector('.primary-image-value')
            : document.getElementById('bouquet-primary-image');

        const selectedStillExists = card.querySelector(
            `.existing-image-item[data-image-id="${primaryInput.value.replace('existing:', '')}"]`
        );

        if (primaryInput.value.startsWith('existing:') && !selectedStillExists) {

            const nextImage = card.querySelector('.existing-image-item');

            if (nextImage) {
                const id = nextImage.dataset.imageId;
                primaryInput.value = `existing:${id}`;

                const radio = nextImage.querySelector('input[type="radio"]');

                if (radio) radio.checked = true;
            } else {
                primaryInput.value = '';
            }
        }
    };


    // اختيار صورة رئيسية قديمة للوردة
    colorsContainer.addEventListener('change', function (event) {

        if (!event.target.classList.contains('existing-primary-radio')) return;

        const card = event.target.closest('.product-color-card');

        card.querySelector('.primary-image-value').value = event.target.value;
    });


    // اختيار صورة رئيسية قديمة للباقة
    document.getElementById('bouquet-existing-images')
        .addEventListener('change', function (event) {

            if (!event.target.classList.contains('existing-primary-radio')) return;

            document.getElementById('bouquet-primary-image').value = event.target.value;
        });


    /*
    |--------------------------------------------------------------------------
    | معاينة الصور الجديدة للورود
    |--------------------------------------------------------------------------
    */

    colorsContainer.addEventListener('change', function (event) {

        if (!event.target.classList.contains('color-image-input')) return;

        const input = event.target;

        const card = input.closest('.product-color-card');

        const preview = card.querySelector('.new-images-preview');

        const primaryInput = card.querySelector('.primary-image-value');

        preview.innerHTML = '';

        if (input.files.length && !primaryInput.value.startsWith('existing:')) {
            primaryInput.value = 'new:0';
        }

        Array.from(input.files).forEach((file, index) => {

            if (!file.type.startsWith('image/')) return;

            const item = document.createElement('div');
            item.className = 'color-image-item';

            const image = document.createElement('img');
            image.src = URL.createObjectURL(file);
            image.alt = 'معاينة صورة اللون';

            const label = document.createElement('label');

            const radio = document.createElement('input');
            radio.type = 'radio';
            radio.name = `new-primary-${Array.from(colorsContainer.children).indexOf(card)}`;
            radio.value = `new:${index}`;
            radio.checked = primaryInput.value === radio.value;

            radio.addEventListener('change', function () {
                primaryInput.value = this.value;
            });

            label.appendChild(radio);
            label.append(' صورة رئيسية');

            const removeButton = document.createElement('button');
            removeButton.type = 'button';
            removeButton.textContent = 'حذف الصورة';

            removeButton.addEventListener('click', function () {

                const transfer = new DataTransfer();

                Array.from(input.files).forEach((currentFile, fileIndex) => {
                    if (fileIndex !== index) {
                        transfer.items.add(currentFile);
                    }
                });

                input.files = transfer.files;

                if (primaryInput.value === `new:${index}`) {
                    primaryInput.value = '';
                }

                input.dispatchEvent(new Event('change', { bubbles: true }));
            });

            item.appendChild(image);
            item.appendChild(label);
            item.appendChild(removeButton);

            preview.appendChild(item);
        });

        if (!input.files.length && !primaryInput.value.startsWith('existing:')) {
            const firstExisting = card.querySelector('.existing-image-item');

            primaryInput.value = firstExisting
                ? `existing:${firstExisting.dataset.imageId}`
                : '';
        }
    });


    /*
    |--------------------------------------------------------------------------
    | معاينة صور الباقة الجديدة
    |--------------------------------------------------------------------------
    */

    const bouquetImagesInput = document.getElementById('bouquet-images');

    const bouquetPreview = document.getElementById('bouquet-image-preview');

    const bouquetPrimaryInput = document.getElementById('bouquet-primary-image');


    bouquetImagesInput.addEventListener('change', function () {

        bouquetPreview.innerHTML = '';

        Array.from(this.files).forEach((file, index) => {

            if (!file.type.startsWith('image/')) return;

            const item = document.createElement('div');
            item.className = 'color-image-item';

            const image = document.createElement('img');
            image.src = URL.createObjectURL(file);
            image.alt = 'معاينة صورة الباقة';

            const label = document.createElement('label');

            const radio = document.createElement('input');
            radio.type = 'radio';
            radio.name = 'bouquet-new-primary';
            radio.value = `new:${index}`;

            radio.checked = bouquetPrimaryInput.value === radio.value;

            radio.addEventListener('change', function () {
                bouquetPrimaryInput.value = this.value;
            });

            label.appendChild(radio);
            label.append(' صورة رئيسية');

            const removeButton = document.createElement('button');
            removeButton.type = 'button';
            removeButton.textContent = 'حذف الصورة';

            removeButton.addEventListener('click', function () {

                const transfer = new DataTransfer();

                Array.from(bouquetImagesInput.files).forEach((currentFile, fileIndex) => {
                    if (fileIndex !== index) {
                        transfer.items.add(currentFile);
                    }
                });

                bouquetImagesInput.files = transfer.files;

                if (bouquetPrimaryInput.value === `new:${index}`) {
                    bouquetPrimaryInput.value = '';
                }

                bouquetImagesInput.dispatchEvent(new Event('change'));
            });

            item.appendChild(image);
            item.appendChild(label);
            item.appendChild(removeButton);

            bouquetPreview.appendChild(item);
        });

        if (
            !this.files.length &&
            !bouquetPrimaryInput.value.startsWith('existing:')
        ) {
            const firstExisting = document.querySelector(
                '#bouquet-existing-images .existing-image-item'
            );

            bouquetPrimaryInput.value = firstExisting
                ? `existing:${firstExisting.dataset.imageId}`
                : '';
        }
    });


    /*
    |--------------------------------------------------------------------------
    | مكونات الباقة
    |--------------------------------------------------------------------------
    */

    function resetSelect(select, placeholder) {

        select.innerHTML = '';

        const option = document.createElement('option');

        option.value = '';
        option.textContent = placeholder;

        select.appendChild(option);

        select.value = '';
        select.disabled = true;
    }


    function fillFlowerSelect(select) {

        flowerOptions.forEach(flower => {

            const option = document.createElement('option');

            option.value = flower.id;
            option.textContent = flower.name;

            select.appendChild(option);
        });
    }


    function updateAvailableSizes(row) {

        const flowerSelect = row.querySelector('[data-role="flower"]');

        const colorSelect = row.querySelector('[data-role="color"]');

        const sizeSelect = row.querySelector('[data-role="size"]');

        const variantInput = row.querySelector('[data-role="variant-id"]');

        const flower = flowerOptions.find(item =>
            String(item.id) === flowerSelect.value
        );

        const colorId = colorSelect.value;

        variantInput.value = '';

        sizeSelect.value = '';
        sizeSelect.disabled = true;

        if (!flower || !colorId) return;

        const availableVariants = flower.variants.filter(variant =>
            String(variant.color_id) === colorId
        );

        ['small', 'large'].forEach(size => {

            const option = sizeSelect.querySelector(`option[value="${size}"]`);

            option.disabled = !availableVariants.some(variant =>
                variant.size === size
            );
        });

        sizeSelect.disabled = false;
    }


    function initializeBouquetRow(row) {

        const flowerSelect = row.querySelector('[data-role="flower"]');

        const colorSelect = row.querySelector('[data-role="color"]');

        const sizeSelect = row.querySelector('[data-role="size"]');

        const variantInput = row.querySelector('[data-role="variant-id"]');

        fillFlowerSelect(flowerSelect);


        flowerSelect.addEventListener('change', function () {

            resetSelect(colorSelect, 'اختاري اللون المتاح');

            resetSelect(sizeSelect, 'اختاري اللون أولًا');

            variantInput.value = '';

            const flower = flowerOptions.find(item =>
                String(item.id) === this.value
            );

            if (!flower) return;

            const uniqueColors = new Map();

            flower.variants.forEach(variant => {

                if (!uniqueColors.has(String(variant.color_id))) {
                    uniqueColors.set(String(variant.color_id), {
                        id: variant.color_id,
                        name: variant.color_name
                    });
                }
            });

            uniqueColors.forEach(color => {

                const option = document.createElement('option');

                option.value = color.id;
                option.textContent = color.name;

                colorSelect.appendChild(option);
            });

            colorSelect.disabled = false;
        });


        colorSelect.addEventListener('change', function () {

            variantInput.value = '';

            updateAvailableSizes(row);
        });


        sizeSelect.addEventListener('change', function () {

            const flower = flowerOptions.find(item =>
                String(item.id) === flowerSelect.value
            );

            if (!flower) {
                variantInput.value = '';
                return;
            }

            const variant = flower.variants.find(item =>
                String(item.color_id) === colorSelect.value &&
                item.size === this.value
            );

            variantInput.value = variant ? variant.id : '';
        });


        // استعادة الوردة واللون والمقاس الحالي
        const oldVariantId = row.dataset.oldVariant;

        if (oldVariantId) {

            const oldVariant = flowerOptions
                .flatMap(flower =>
                    flower.variants.map(variant => ({
                        ...variant,
                        flower_id: flower.id
                    }))
                )
                .find(variant =>
                    String(variant.id) === String(oldVariantId)
                );

            if (oldVariant) {

                flowerSelect.value = oldVariant.flower_id;

                flowerSelect.dispatchEvent(new Event('change'));

                colorSelect.value = oldVariant.color_id;

                colorSelect.dispatchEvent(new Event('change'));

                sizeSelect.value = oldVariant.size;

                sizeSelect.dispatchEvent(new Event('change'));
            }
        }
    }


    function updateBouquetFieldNames() {

        bouquetContainer.querySelectorAll('.bouquet-row').forEach((row, index) => {

            const number = row.querySelector('.bouquet-item-number');

            const quantity = row.querySelector('[data-role="quantity"]');

            const variantId = row.querySelector('[data-role="variant-id"]');

            if (number) number.textContent = index + 1;

            quantity.name = `bouquet_items[${index}][quantity]`;

            variantId.name = `bouquet_items[${index}][flower_variant_id]`;
        });
    }


    // تهيئة المكونات الموجودة
    bouquetContainer.querySelectorAll('.bouquet-row').forEach(row => {
        initializeBouquetRow(row);
    });

    updateBouquetFieldNames();


    // إضافة مكون جديد
    document.getElementById('add-bouquet-item').addEventListener('click', function () {

        const clone = document.getElementById('bouquet-template')
            .content.cloneNode(true);

        const row = clone.querySelector('.bouquet-row');

        bouquetContainer.appendChild(clone);

        initializeBouquetRow(row);

        updateBouquetFieldNames();
    });


    /*
    |--------------------------------------------------------------------------
    | تحديث أسماء الحقول عند حذف صف
    |--------------------------------------------------------------------------
    */

    colorsContainer.addEventListener('click', function (event) {

        if (event.target.closest('.product-remove-btn')) {
            setTimeout(updateColorFieldNames, 0);
        }
    });


    bouquetContainer.addEventListener('click', function (event) {

        if (event.target.closest('.product-remove-btn')) {
            setTimeout(updateBouquetFieldNames, 0);
        }
    });


    updateColorNumbers();
    updateColorFieldNames();
    updateBouquetFieldNames();


    /*
    |--------------------------------------------------------------------------
    | التحقق من مكونات الباقة قبل الإرسال
    |--------------------------------------------------------------------------
    */

    document.getElementById('product-form').addEventListener('submit', function (event) {

        if (productType !== 'bouquet') return;

        let invalid = false;

        bouquetContainer.querySelectorAll('.bouquet-row').forEach(row => {

            const flower = row.querySelector('[data-role="flower"]');

            const color = row.querySelector('[data-role="color"]');

            const size = row.querySelector('[data-role="size"]');

            const variant = row.querySelector('[data-role="variant-id"]');

            if (!flower.value || !color.value || !size.value || !variant.value) {

                invalid = true;

                variant.setCustomValidity(
                    'اختاري الوردة واللون والمقاس بشكل صحيح.'
                );

            } else {
                variant.setCustomValidity('');
            }
        });

        if (invalid) {

            event.preventDefault();

            const firstInvalid = bouquetContainer.querySelector(
                '[data-role="variant-id"]:invalid'
            );

            if (firstInvalid) firstInvalid.reportValidity();
        }
    });

});
</script>

@endsection
