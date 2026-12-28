
@extends('layouts.admin')

@section('title', 'إدارة الألوان')
@section('page-title', 'إدارة الألوان')
@section('breadcrumb', 'الألوان')
@section('page-description', 'إدارة درجات الألوان المستخدمة في منتجات مزهرة.')

@section('content')

<div class="color-management">



    {{-- إضافة لون --}}
    <section class="color-panel color-create-panel">

        <div class="color-panel-heading">
            <div>
                <span class="color-section-label">إدارة الدرجات</span>
                <h2>إضافة لون جديد</h2>
                <p>أدخلي اسم اللون وحددي درجته باستخدام منتقي الألوان أو كود HEX.</p>
            </div>

            <div class="color-count">
                <strong>{{ $colors->count() }}</strong>
                <span>لون</span>
            </div>
        </div>

        <form action="{{ route('admin.colors.store') }}"
              method="POST"
              class="color-create-form">
            @csrf

            <div class="color-create-fields">

                <div class="color-field">
                    <label for="color-name">اسم اللون</label>
                    <input
                        type="text"
                        id="color-name"
                        name="name"
                        value="{{ old('name') }}"
                        placeholder="مثال: خمري"
                        required
                    >
                    @error('name')
                        <small class="color-field-error">{{ $message }}</small>
                    @enderror
                </div>

                <div class="color-field">
                    <label for="color-hex">كود اللون HEX</label>
                    <input
                        type="text"
                        id="color-hex"
                        name="hex_code"
                        value="{{ old('hex_code', '#5F1B27') }}"
                        placeholder="#5F1B27"
                        maxlength="7"
                        required
                        dir="ltr"
                    >
                    @error('hex_code')
                        <small class="color-field-error">{{ $message }}</small>
                    @enderror
                </div>

                <div class="color-field color-picker-field">
                    <label for="color-picker">اختيار الدرجة</label>
                    <div class="color-picker-box">
                        <input
                            type="color"
                            id="color-picker"
                            value="{{ old('hex_code', '#5F1B27') }}"
                            title="اختيار درجة اللون"
                        >
                        <span>اضغطي على المربع لاختيار اللون</span>
                    </div>
                </div>

            </div>

            <div class="color-create-footer">

                <div class="color-live-preview">
                    <span id="color-preview-circle"
                          style="background-color: {{ old('hex_code', '#5F1B27') }}">
                    </span>

                    <div>
                        <strong id="color-preview-name">
                            {{ old('name') ?: 'معاينة اللون' }}
                        </strong>
                        <small id="color-preview-hex">
                            {{ old('hex_code', '#5F1B27') }}
                        </small>
                    </div>
                </div>

                <button type="submit" class="color-save-btn">
                    <span>+</span>
                    إضافة اللون
                </button>

            </div>

        </form>
    </section>


    {{-- قائمة الألوان --}}
    <section class="color-panel color-list-panel">

        <div class="color-panel-heading">
            <div>
                <span class="color-section-label">الألوان المسجلة</span>
                <h2>الألوان المضافة</h2>
                <p>يمكنك تعديل بيانات أي لون أو تعطيله وإعادة تفعيله عند الحاجة.</p>
            </div>
        </div>

        @if($colors->isEmpty())

            <div class="color-empty-state">
                <span class="color-empty-symbol">✳</span>
                <h3>لا توجد ألوان مضافة حتى الآن</h3>
                <p>أضيفي أول لون ليكون متاحًا عند إنشاء الورود.</p>
            </div>

        @else

            <div class="color-list">

                @foreach($colors as $color)

                    <article class="color-item">

                        {{-- معلومات اللون --}}
                        <div class="color-item-main">

                            <div class="color-item-preview">
                                <span style="background-color: {{ $color->hex_code }}"></span>
                            </div>

                            <div class="color-item-info">
                                <h3>{{ $color->name }}</h3>
                                <span>{{ strtoupper($color->hex_code) }}</span>
                            </div>

                            <div class="color-item-status">
                                <span class="{{ $color->is_active ? 'color-status-active' : 'color-status-inactive' }}">
                                    <i></i>
                                    {{ $color->is_active ? 'نشط' : 'معطّل' }}
                                </span>
                            </div>

                            {{-- الإجراءات --}}
                            <div class="color-item-actions">

                                <button
                                    type="button"
                                    class="color-action-edit"
                                    data-edit-toggle
                                >
                                    تعديل
                                </button>

                                <form
                                    action="{{ route('admin.colors.toggle-status', $color) }}"
                                    method="POST"
                                >
                                    @csrf
                                    @method('PATCH')

                                    <button
                                        type="submit"
                                        class="{{ $color->is_active ? 'color-action-disable' : 'color-action-enable' }}"
                                    >
                                        {{ $color->is_active ? 'تعطيل' : 'تفعيل' }}
                                    </button>
                                </form>

                            </div>

                        </div>

                        {{-- نموذج التعديل المخفي --}}
                        <form
                            action="{{ route('admin.colors.update', $color) }}"
                            method="POST"
                            class="color-edit-form"
                            hidden
                        >
                            @csrf
                            @method('PUT')

                            <div class="color-edit-fields">

                                <div class="color-field">
                                    <label>اسم اللون</label>
                                    <input
                                        type="text"
                                        name="name"
                                        value="{{ $color->name }}"
                                        required
                                    >
                                </div>

                                <div class="color-field">
                                    <label>كود HEX</label>
                                    <input
                                        type="text"
                                        name="hex_code"
                                        value="{{ $color->hex_code }}"
                                        maxlength="7"
                                        data-hex-input
                                        required
                                        dir="ltr"
                                    >
                                </div>

                                <div class="color-field">
                                    <label>اختيار الدرجة</label>
                                    <input
                                        type="color"
                                        value="{{ $color->hex_code }}"
                                        data-color-picker
                                        class="color-edit-picker"
                                    >
                                </div>

                            </div>

                            <div class="color-edit-footer">
                                <button type="submit" class="color-save-btn">
                                    حفظ التعديلات
                                </button>

                                <button
                                    type="button"
                                    class="color-cancel-edit"
                                    data-edit-cancel
                                >
                                    إلغاء
                                </button>
                            </div>

                        </form>

                    </article>

                @endforeach

            </div>

        @endif

    </section>

</div>

@endsection


@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {

    // عناصر إضافة اللون
    const nameInput = document.getElementById('color-name');
    const hexInput = document.getElementById('color-hex');
    const picker = document.getElementById('color-picker');

    const previewCircle = document.getElementById('color-preview-circle');
    const previewName = document.getElementById('color-preview-name');
    const previewHex = document.getElementById('color-preview-hex');

    // التحقق من صحة كود HEX
    function validHex(value) {
        return /^#[0-9A-Fa-f]{6}$/.test(value);
    }

    // تحديث معاينة اللون
    function updatePreview() {

        if (!hexInput || !nameInput) return;

        const value = hexInput.value.trim();

        if (validHex(value)) {
            picker.value = value;
            previewCircle.style.backgroundColor = value;
            previewHex.textContent = value.toUpperCase();
        }

        previewName.textContent =
            nameInput.value.trim() || 'معاينة اللون';
    }

    if (picker) {
        picker.addEventListener('input', function () {
            hexInput.value = picker.value.toUpperCase();
            updatePreview();
        });
    }

    if (hexInput) {
        hexInput.addEventListener('input', updatePreview);
    }

    if (nameInput) {
        nameInput.addEventListener('input', updatePreview);
    }


    // فتح وإغلاق نموذج تعديل اللون
    document.querySelectorAll('.color-item').forEach(function (item) {

        const editButton = item.querySelector('[data-edit-toggle]');
        const cancelButton = item.querySelector('[data-edit-cancel]');
        const editForm = item.querySelector('.color-edit-form');

        if (!editButton || !editForm) return;

        editButton.addEventListener('click', function () {

            editForm.hidden = !editForm.hidden;

            editButton.textContent =
                editForm.hidden ? 'تعديل' : 'إغلاق التعديل';

        });

        if (cancelButton) {
            cancelButton.addEventListener('click', function () {

                editForm.hidden = true;
                editButton.textContent = 'تعديل';

            });
        }

        // مزامنة حقل HEX مع منتقي اللون
        const editHex = editForm.querySelector('[data-hex-input]');
        const editPicker = editForm.querySelector('[data-color-picker]');

        if (editHex && editPicker) {

            editPicker.addEventListener('input', function () {
                editHex.value = editPicker.value.toUpperCase();
            });

            editHex.addEventListener('input', function () {

                const value = editHex.value.trim();

                if (validHex(value)) {
                    editPicker.value = value;
                }

            });
        }

    });

});
</script>
@endpush
