
@extends('layouts.admin')

@section('title', 'إضافة نوع تغليف')
@section('page-title', 'إضافة نوع تغليف')
@section('breadcrumb', 'إضافة نوع تغليف')

@section('content')

<div class="wrapping-form-page">

    <form action="{{ route('admin.wrapping.store') }}"
          method="POST"
          enctype="multipart/form-data">

        @csrf

        <div class="wrapping-form-card">

            <div class="wrapping-form-heading">
                <h3>بيانات التغليف</h3>
                <p>أدخلي المعلومات الأساسية لنوع التغليف الجديد.</p>
            </div>

            <div class="wrapping-fields-grid">

                <div class="wrapping-field">
                    <label for="name">اسم التغليف <span>*</span></label>
                    <input type="text" id="name" name="name"
                           value="{{ old('name') }}"
                           placeholder="مثال: تغليف ورقي"
                           maxlength="100" required>
                    @error('name')
                        <small class="wrapping-error">{{ $message }}</small>
                    @enderror
                </div>

                <div class="wrapping-field">
                    <label for="additional_price">السعر الإضافي <span>*</span></label>

                    <div class="wrapping-price-field">
                        <input type="number" id="additional_price"
                               name="additional_price"
                               value="{{ old('additional_price', '0') }}"
                               min="0" step="0.01" required>
                        <span>ر.ي</span>
                    </div>

                    @error('additional_price')
                        <small class="wrapping-error">{{ $message }}</small>
                    @enderror
                </div>

                <div class="wrapping-field full">
                    <label for="description">وصف التغليف</label>
                    <textarea id="description" name="description"
                              rows="4"
                              placeholder="اكتبي وصفًا مختصرًا لنوع التغليف...">{{ old('description') }}</textarea>

                    @error('description')
                        <small class="wrapping-error">{{ $message }}</small>
                    @enderror
                </div>

             <div class="wrapping-field full">
    <label>صورة التغليف</label>

    <div class="wrapping-upload-area" id="uploadArea">

        <input type="file"
               id="image"
               name="image"
               accept="image/jpeg,image/png,image/webp"
               hidden>

        <label for="image" class="wrapping-upload-content">
            <span class="wrapping-upload-icon">
                <i class="fa-solid fa-cloud-arrow-up"></i>
            </span>

            <strong>اختاري صورة التغليف</strong>

            <span>اضغطي هنا لاختيار صورة من جهازك</span>

            <small>JPG أو PNG أو WEBP — بحد أقصى 5 ميجابايت</small>
        </label>

    </div>

    <div class="wrapping-image-preview" id="imagePreview" hidden>
        <img src="" alt="معاينة صورة التغليف" id="previewImage">

        <div class="wrapping-preview-details">
            <strong id="previewName"></strong>
            <span>تم اختيار الصورة بنجاح</span>
        </div>

        <button type="button" id="removePreview">
            <i class="fa-solid fa-trash"></i>
            إزالة الصورة
        </button>
    </div>

    @error('image')
        <small class="wrapping-error">{{ $message }}</small>
    @enderror
</div>

            </div>

        </div>


        <div class="wrapping-form-card">

            <div class="wrapping-form-heading">
                <h3>الألوان المتاحة</h3>
                <p>اختاري الألوان التي يمكن للعميل استخدامها مع هذا التغليف.</p>
            </div>

            @if($colors->isNotEmpty())

                <div class="wrapping-color-options">

                    @foreach($colors as $color)
                        <label class="wrapping-select-color"
                               style="--color-value: {{ $color->hex_code }}">

                            <input type="checkbox"
                                   name="colors[]"
                                   value="{{ $color->id }}"
                                   @checked(in_array($color->id, old('colors', [])))>

                            <span class="wrapping-select-color-content">
                                <span class="wrapping-color-swatch"></span>
                                <span class="wrapping-color-name">{{ $color->name }}</span>
                                <span class="wrapping-color-code">{{ $color->hex_code }}</span>
                                <i class="fa-solid fa-check wrapping-color-check"></i>
                            </span>

                        </label>
                    @endforeach

                </div>

                @error('colors')
                    <small class="wrapping-error">{{ $message }}</small>
                @enderror

                @error('colors.*')
                    <small class="wrapping-error">{{ $message }}</small>
                @enderror

            @else

                <div class="wrapping-no-colors">
                    لا توجد ألوان مفعّلة في النظام حاليًا.
                    أضيفي الألوان من إدارة ألوان المنتجات أولًا.
                </div>

            @endif

        </div>


        <div class="wrapping-form-actions">
            <a href="{{ route('admin.wrapping.index') }}"
               class="wrapping-btn-secondary">
                إلغاء
            </a>

            <button type="submit" class="wrapping-btn-primary"
                    @disabled($colors->isEmpty())>
                حفظ نوع التغليف
            </button>
        </div>

    </form>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const input = document.getElementById('image');
    const preview = document.getElementById('imagePreview');
    const previewImage = document.getElementById('previewImage');
    const previewName = document.getElementById('previewName');
    const removeButton = document.getElementById('removePreview');

    let currentImageUrl = null;

    input.addEventListener('change', function () {

        const file = this.files[0];

        if (!file) {
            return;
        }

        if (currentImageUrl) {
            URL.revokeObjectURL(currentImageUrl);
        }

        currentImageUrl = URL.createObjectURL(file);

        previewImage.src = currentImageUrl;
        previewName.textContent = file.name;

        preview.hidden = false;
    });

    removeButton.addEventListener('click', function () {

        input.value = '';

        previewImage.src = '';
        previewName.textContent = '';

        preview.hidden = true;

        if (currentImageUrl) {
            URL.revokeObjectURL(currentImageUrl);
            currentImageUrl = null;
        }
    });

});
</script>

@endsection
