
@extends('layouts.admin')

@section('title', 'إضافة منتج')
@section('page-title', 'إضافة منتج جديد')
@section('breadcrumb', 'إضافة منتج')
@section('page-description', 'إضافة وردة مفردة أو باقة جاهزة إلى منتجات متجر مزهرة.')

@section('content')

@php
    $oldProductColors = old('product_colors', [
        [
            'color_id' => '',
            'variants' => [
                ['size' => '', 'price' => '']
            ]
        ]
    ]);

    $oldBouquetItems = old('bouquet_items', [
        ['flower_variant_id' => '', 'quantity' => 1]
    ]);

    /*
    |--------------------------------------------------------------------------
    | بيانات الورود المتاحة لمكونات الباقة
    |--------------------------------------------------------------------------
    */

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
@endphp


<form action="{{ route('admin.products.store') }}"
      method="POST"
      enctype="multipart/form-data"
      class="product-form"
      id="product-form">

    @csrf

    {{-- =====================================================
         القسم الأول: البيانات الأساسية
    ====================================================== --}}

    <div class="category-form-card product-form-card">

        <div class="product-section-heading">
            <h2>البيانات الأساسية</h2>
            <p>أدخلي المعلومات الرئيسية للمنتج قبل تحديد تفاصيله.</p>
        </div>

        <div class="product-form-grid">

            <div class="admin-form-group">
                <label for="name">اسم المنتج <span>*</span></label>

                <input type="text"
                       id="name"
                       name="name"
                       value="{{ old('name') }}"
                       placeholder="مثال: وردة التوليب"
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
                            @selected(old('category_id') == $category->id)>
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
                          placeholder="اكتبي وصفًا مختصرًا للمنتج...">{{ old('description') }}</textarea>

                @error('description')
                    <small class="product-error">{{ $message }}</small>
                @enderror
            </div>


            <div class="admin-form-group">
                <label for="product_type">نوع المنتج <span>*</span></label>

                <select name="product_type"
                        id="product_type"
                        required>

                    <option value="single"
                        @selected(old('product_type', 'single') === 'single')>
                        وردة مفردة
                    </option>

                    <option value="bouquet"
                        @selected(old('product_type') === 'bouquet')>
                        باقة جاهزة
                    </option>

                </select>

                @error('product_type')
                    <small class="product-error">{{ $message }}</small>
                @enderror
            </div>

        </div>
    </div>



    {{-- =====================================================
         القسم الثاني: الوردة المفردة
    ====================================================== --}}

    <div class="category-form-card product-form-card"
         id="single-section">

        <div class="product-section-heading">
            <h2>ألوان الوردة وصورها وأسعارها</h2>
            <p>
                أضيفي الألوان المتاحة لهذه الوردة، وصور كل لون،
                ثم حددي أسعار المقاسات.
            </p>
        </div>


        <div id="colors-container">

            @foreach($oldProductColors as $colorIndex => $colorData)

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


                    {{-- اختيار اللون --}}

                    <div class="admin-form-group">

                        <label>
                            اختيار اللون <span>*</span>
                        </label>

                        <select name="product_colors[{{ $colorIndex }}][color_id]"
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


                    {{-- صور اللون --}}

                    <div class="product-images-section">

                        <label class="product-field-label">
                            صور هذا اللون <span>*</span>
                        </label>

                        <p class="product-hint">
                            يمكنك رفع عدة صور واختيار صورة رئيسية واحدة.
                        </p>

                        <input type="file"
                               name="product_colors[{{ $colorIndex }}][images][]"
                               class="color-image-input"
                               accept="image/jpeg,image/png,image/webp"
                               multiple
                               required>

                        <div class="color-image-preview"></div>

                        <input type="hidden"
                               name="product_colors[{{ $colorIndex }}][primary_image]"
                               class="primary-image-value"
                               value="0">

                        @error("product_colors.$colorIndex.images")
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

                                        <select name="product_colors[{{ $colorIndex }}][variants][{{ $variantIndex }}][size]"
                                                required>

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
                                               name="product_colors[{{ $colorIndex }}][variants][{{ $variantIndex }}][price]"
                                               value="{{ $variant['price'] ?? '' }}"
                                               min="0"
                                               step="0.01"
                                               placeholder="0.00"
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
     الباقة الجاهزة
====================================================== --}}

<div class="category-form-card product-form-card"
     id="bouquet-section">

    <div class="product-section-heading">
        <h2>إعداد الباقة الجاهزة</h2>
        <p>حددي سعر الباقة وصورها، ثم أضيفي الورود التي تتكون منها.</p>
    </div>

    {{-- بيانات الباقة --}}

    <div class="bouquet-main-details">

        <div class="admin-form-group">
            <label for="price">سعر الباقة <span>*</span></label>

            <input type="number"
                   name="price"
                   id="price"
                   value="{{ old('price') }}"
                   min="0"
                   step="0.01"
                   placeholder="أدخلي سعر الباقة">

            @error('price')
                <small class="product-error">{{ $message }}</small>
            @enderror
        </div>

        <div class="admin-form-group">
            <label for="bouquet-images">صور الباقة <span>*</span></label>

            <input type="file"
                   name="images[]"
                   id="bouquet-images"
                   accept="image/jpeg,image/png,image/webp"
                   multiple>

            <small class="product-hint">
                يمكنك إضافة أكثر من صورة للباقة.
            </small>

            <div id="bouquet-image-preview"
                 class="product-image-preview"></div>

            @error('images')
                <small class="product-error">{{ $message }}</small>
            @enderror

            @error('images.*')
                <small class="product-error">{{ $message }}</small>
            @enderror
        </div>

    </div>

    <div class="bouquet-components-heading">
        <div>
            <h3>مكونات الباقة</h3>
            <p>أضيفي أنواع الورود والألوان والمقاسات والكميات المطلوبة.</p>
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
                               name="bouquet_items[{{ $index }}][quantity]"
                               value="{{ $item['quantity'] ?? 1 }}"
                               min="1"
                               required>
                    </div>

                    <input type="hidden"
                           data-role="variant-id"
                           name="bouquet_items[{{ $index }}][flower_variant_id]"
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

    @error('bouquet_items.*.flower_variant_id')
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
            حفظ المنتج
        </button>

    </div>

</form>



{{-- =====================================================
     قالب إضافة لون
====================================================== --}}

<template id="color-template">

    <div class="product-color-card">

        <div class="product-color-header">

            <h3>
                اللون
                <span class="color-number"></span>
            </h3>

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
                    <option value="{{ $color->id }}">
                        {{ $color->name }}
                    </option>
                @endforeach

            </select>

        </div>


        <div class="product-images-section">

            <label class="product-field-label">
                صور هذا اللون <span>*</span>
            </label>

            <p class="product-hint">
                ارفعي صورًا متعددة وحددي الصورة الرئيسية.
            </p>

            <input type="file"
                   data-field="images"
                   class="color-image-input"
                   accept="image/jpeg,image/png,image/webp"
                   multiple
                   required>

            <div class="color-image-preview"></div>

            <input type="hidden"
                   data-field="primary_image"
                   class="primary-image-value"
                   value="0">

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
                               placeholder="0.00"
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



{{-- =====================================================
     قالب إضافة مقاس وسعر
====================================================== --}}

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
                   placeholder="0.00"
                   required>

        </div>


        <button type="button"
                class="product-remove-btn"
                onclick="removeProductRow(this)">
            ×
        </button>

    </div>

</template>



{{-- =====================================================
     قالب إضافة مكون للباقة
====================================================== --}}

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

    /* =====================================================
       العناصر الرئيسية
    ====================================================== */

    const productType = document.getElementById('product_type');
    const singleSection = document.getElementById('single-section');
    const bouquetSection = document.getElementById('bouquet-section');

    const colorsContainer = document.getElementById('colors-container');
    const bouquetContainer = document.getElementById('bouquet-items-container');

    const flowerOptions = @json($flowerOptions);

    let colorIndex = {{ count($oldProductColors) }};


    /* =====================================================
       إظهار القسم المناسب حسب نوع المنتج
    ====================================================== */

    function toggleProductSections() {

        const isSingle = productType.value === 'single';

        singleSection.style.display = isSingle ? 'block' : 'none';
        bouquetSection.style.display = isSingle ? 'none' : 'block';

        singleSection.querySelectorAll('input, select, textarea').forEach(field => {
            field.disabled = !isSingle;
        });

        bouquetSection.querySelectorAll('input, select, textarea').forEach(field => {
            field.disabled = isSingle;
        });
    }

    productType.addEventListener('change', toggleProductSections);

    toggleProductSections();


    /* =====================================================
       إدارة ألوان الوردة المفردة
    ====================================================== */

    function updateColorNumbers() {

        colorsContainer.querySelectorAll('.product-color-card').forEach((card, index) => {

            const number = card.querySelector('.color-number');

            if (number) {
                number.textContent = index + 1;
            }
        });
    }


    function updateColorFieldNames() {

        colorsContainer.querySelectorAll('.product-color-card').forEach((card, colorPosition) => {

            const colorSelect = card.querySelector(
                'select[data-field="color_id"], select[name*="[color_id]"]'
            );

            const imageInput = card.querySelector('.color-image-input');
            const primaryInput = card.querySelector('.primary-image-value');

            if (colorSelect) {
                colorSelect.name = `product_colors[${colorPosition}][color_id]`;
            }

            if (imageInput) {
                imageInput.name = `product_colors[${colorPosition}][images][]`;
            }

            if (primaryInput) {
                primaryInput.name = `product_colors[${colorPosition}][primary_image]`;
            }

            card.querySelectorAll('.variant-row').forEach((row, variantPosition) => {

                const sizeInput = row.querySelector('select');
                const priceInput = row.querySelector('input[type="number"]');

                if (sizeInput) {
                    sizeInput.name =
                        `product_colors[${colorPosition}][variants][${variantPosition}][size]`;
                }

                if (priceInput) {
                    priceInput.name =
                        `product_colors[${colorPosition}][variants][${variantPosition}][price]`;
                }
            });

        });
    }


    // إضافة لون جديد

    document.getElementById('add-color').addEventListener('click', function () {

        const template = document.getElementById('color-template');
        const clone = template.content.cloneNode(true);

        const card = clone.querySelector('.product-color-card');

        card.querySelectorAll('[data-field]').forEach(field => {

            const fieldName = field.dataset.field;

            if (fieldName === 'variant_size') {

                field.name =
                    `product_colors[${colorIndex}][variants][0][size]`;

            } else if (fieldName === 'variant_price') {

                field.name =
                    `product_colors[${colorIndex}][variants][0][price]`;

            } else {

                field.name =
                    `product_colors[${colorIndex}][${fieldName}]`;

            }
        });

        colorsContainer.appendChild(clone);

        colorIndex++;

        updateColorNumbers();
        updateColorFieldNames();

    });


    // إضافة مقاس وسعر للون

    colorsContainer.addEventListener('click', function (event) {

        const button = event.target.closest('.add-variant-btn');

        if (!button) return;

        const card = button.closest('.product-color-card');
        const variantsContainer = card.querySelector('.color-variants-container');

        const template = document.getElementById('variant-template');
        const clone = template.content.cloneNode(true);

        variantsContainer.appendChild(clone);

        updateColorFieldNames();

    });


    /* =====================================================
       مكونات الباقة الجاهزة
    ====================================================== */

    // إعادة ضبط القائمة

    function resetSelect(select, placeholder) {

        select.innerHTML = '';

        const option = document.createElement('option');

        option.value = '';
        option.textContent = placeholder;

        select.appendChild(option);

        select.value = '';
        select.disabled = true;
    }


    // تعبئة الورود المتاحة

    function fillFlowerSelect(select) {

        flowerOptions.forEach(flower => {

            const option = document.createElement('option');

            option.value = flower.id;
            option.textContent = flower.name;

            select.appendChild(option);

        });
    }


    // تحديث المقاسات حسب اللون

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

        if (!flower || !colorId) {
            return;
        }

        const availableVariants = flower.variants.filter(variant =>
            String(variant.color_id) === colorId
        );

        // المقاسان ثابتان، ونحدد المتاح منهما فقط

        ['small', 'large'].forEach(size => {

            const option = sizeSelect.querySelector(
                `option[value="${size}"]`
            );

            const exists = availableVariants.some(variant =>
                variant.size === size
            );

            option.disabled = !exists;

        });

        sizeSelect.disabled = false;
    }


    // تجهيز صف مكون الباقة

    function initializeBouquetRow(row, index) {

        const flowerSelect = row.querySelector('[data-role="flower"]');
        const colorSelect = row.querySelector('[data-role="color"]');
        const sizeSelect = row.querySelector('[data-role="size"]');

        const quantityInput = row.querySelector('[data-role="quantity"]');
        const variantInput = row.querySelector('[data-role="variant-id"]');


        quantityInput.name = `bouquet_items[${index}][quantity]`;

        variantInput.name = `bouquet_items[${index}][flower_variant_id]`;

        fillFlowerSelect(flowerSelect);


        // عند اختيار الوردة

        flowerSelect.addEventListener('change', function () {

            resetSelect(colorSelect, 'اختاري اللون المتاح');

            resetSelect(sizeSelect, 'اختاري اللون أولًا');

            variantInput.value = '';

            const flower = flowerOptions.find(item =>
                String(item.id) === this.value
            );

            if (!flower) return;


            // جلب ألوان الوردة المختارة فقط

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


        // عند اختيار اللون

        colorSelect.addEventListener('change', function () {

            variantInput.value = '';

            updateAvailableSizes(row);

        });


        // عند اختيار المقاس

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


        // استعادة الاختيار السابق عند حدوث خطأ تحقق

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


    // تحديث أسماء الحقول وأرقام المكونات

    function updateBouquetFieldNames() {

        bouquetContainer.querySelectorAll('.bouquet-row').forEach((row, index) => {

            const number = row.querySelector('.bouquet-item-number');

            const quantity = row.querySelector('[data-role="quantity"]');

            const variantId = row.querySelector('[data-role="variant-id"]');

            if (number) {
                number.textContent = index + 1;
            }

            quantity.name = `bouquet_items[${index}][quantity]`;

            variantId.name = `bouquet_items[${index}][flower_variant_id]`;

        });
    }


    // تهيئة المكونات الموجودة

    bouquetContainer.querySelectorAll('.bouquet-row').forEach((row, index) => {

        initializeBouquetRow(row, index);

    });

    updateBouquetFieldNames();


    // إضافة مكون جديد

    document.getElementById('add-bouquet-item').addEventListener('click', function () {

        const template = document.getElementById('bouquet-template');

        const clone = template.content.cloneNode(true);

        const row = clone.querySelector('.bouquet-row');

        bouquetContainer.appendChild(clone);

        initializeBouquetRow(row, bouquetContainer.children.length - 1);

        updateBouquetFieldNames();

    });


    /* =====================================================
       حذف الصفوف والألوان
    ====================================================== */

    window.removeProductRow = function (button) {

        const row = button.closest('.product-option-row, .bouquet-row');

        if (!row) return;

        const container = row.parentElement;

        if (container.children.length <= 1) return;

        row.remove();

        if (container.classList.contains('color-variants-container')) {
            updateColorFieldNames();
        }

        if (container.id === 'bouquet-items-container') {
            updateBouquetFieldNames();
        }
    };


    window.removeColorCard = function (button) {

        const card = button.closest('.product-color-card');

        if (!card) return;

        if (colorsContainer.children.length <= 1) return;

        card.remove();

        updateColorNumbers();
        updateColorFieldNames();
    };


    /* =====================================================
       معاينة صور ألوان الوردة
    ====================================================== */

    colorsContainer.addEventListener('change', function (event) {

        if (!event.target.classList.contains('color-image-input')) {
            return;
        }

        const input = event.target;

        const card = input.closest('.product-color-card');

        const preview = card.querySelector('.color-image-preview');

        const primaryInput = card.querySelector('.primary-image-value');

        preview.innerHTML = '';

        primaryInput.value = input.files.length ? 0 : '';

        Array.from(input.files).forEach((file, index) => {

            if (!file.type.startsWith('image/')) return;

            const url = URL.createObjectURL(file);

            const item = document.createElement('div');

            item.className = 'color-image-item';

            const image = document.createElement('img');

            image.src = url;
            image.alt = 'معاينة صورة اللون';

            const label = document.createElement('label');

            const radio = document.createElement('input');

            radio.type = 'radio';

            radio.name =
                `primary-preview-${Array.from(colorsContainer.children).indexOf(card)}`;

            radio.value = index;
            radio.checked = index === 0;

            radio.addEventListener('change', function () {
                primaryInput.value = index;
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

                input.dispatchEvent(new Event('change', { bubbles: true }));

            });

            item.appendChild(image);
            item.appendChild(label);
            item.appendChild(removeButton);

            preview.appendChild(item);

        });

    });


    /* =====================================================
       معاينة صور الباقة
    ====================================================== */

    const bouquetImagesInput = document.getElementById('bouquet-images');

    const bouquetPreview = document.getElementById('bouquet-image-preview');


    bouquetImagesInput.addEventListener('change', function () {

        bouquetPreview.innerHTML = '';

        Array.from(this.files).forEach((file, index) => {

            if (!file.type.startsWith('image/')) return;

            const item = document.createElement('div');

            item.className = 'color-image-item';

            const image = document.createElement('img');

            image.src = URL.createObjectURL(file);
            image.alt = 'معاينة صورة الباقة';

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

                bouquetImagesInput.dispatchEvent(new Event('change'));

            });

            item.appendChild(image);
            item.appendChild(removeButton);

            bouquetPreview.appendChild(item);

        });

    });


    /* =====================================================
       التحقق قبل إرسال الباقة
    ====================================================== */

    document.getElementById('product-form').addEventListener('submit', function (event) {

        if (productType.value !== 'bouquet') {
            return;
        }

        const rows = bouquetContainer.querySelectorAll('.bouquet-row');

        let hasInvalidVariant = false;

        rows.forEach(row => {

            const flower = row.querySelector('[data-role="flower"]');

            const color = row.querySelector('[data-role="color"]');

            const size = row.querySelector('[data-role="size"]');

            const variantId = row.querySelector('[data-role="variant-id"]');

            if (
                !flower.value ||
                !color.value ||
                !size.value ||
                !variantId.value
            ) {

                hasInvalidVariant = true;

                variantId.setCustomValidity(
                    'اختاري الوردة واللون والمقاس بشكل صحيح.'
                );

            } else {

                variantId.setCustomValidity('');

            }

        });

        if (hasInvalidVariant) {

            event.preventDefault();

            const firstInvalid = bouquetContainer.querySelector(
                '[data-role="variant-id"]:invalid'
            );

            if (firstInvalid) {
                firstInvalid.reportValidity();
            }

        }

    });

});

</script>

@endsection
