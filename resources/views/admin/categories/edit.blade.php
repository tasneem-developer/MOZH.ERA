
@extends('layouts.admin')

@section('title', 'تعديل التصنيف')
@section('page-title', 'تعديل التصنيف')
@section('breadcrumb', 'تعديل التصنيف')
@section('page-description', 'تحديث بيانات التصنيف.')

@section('content')

<div class="category-form-card">

    <form action="{{ route('admin.categories.update', $category) }}"
          method="POST"
          enctype="multipart/form-data">

        @csrf
        @method('PUT')


        <div class="admin-form-group">

            <label for="name">
                اسم التصنيف <span>*</span>
            </label>

            <input
                type="text"
                id="name"
                name="name"
                value="{{ old('name', $category->name) }}"
                placeholder="اسم التصنيف"
                required
                maxlength="100"
            >

            @error('name')
                <small class="admin-input-error">{{ $message }}</small>
            @enderror

        </div>


        <div class="admin-form-group">

            <label for="description">وصف التصنيف</label>

            <textarea
                id="description"
                name="description"
                rows="4"
                placeholder="وصف مختصر للتصنيف"
            >{{ old('description', $category->description) }}</textarea>

            @error('description')
                <small class="admin-input-error">{{ $message }}</small>
            @enderror

        </div>


        @if($category->image)

            <div class="admin-form-group">

                <label>الصورة الحالية</label>

                <img
                    src="{{ asset('storage/' . $category->image) }}"
                    alt="{{ $category->name }}"
                    class="category-current-image"
                >

            </div>

        @endif


        <div class="admin-form-group">

            <label for="image">صورة التصنيف</label>

            <input
                type="file"
                id="image"
                name="image"
                accept=".jpg,.jpeg,.png,.webp"
            >

            <small class="admin-field-hint">
                اتركي الحقل فارغًا للاحتفاظ بالصورة الحالية.
            </small>

            @error('image')
                <small class="admin-input-error">{{ $message }}</small>
            @enderror

        </div>


        <div class="admin-form-actions">

            <button type="submit" class="admin-primary-btn">

                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M5 3h12l4 4v14H3V3h2Z"/>
                    <path d="M7 3v6h10V3"/>
                    <path d="M7 21v-8h10v8"/>
                </svg>

                حفظ التعديلات

            </button>


            <a href="{{ route('admin.categories.index') }}"
               class="admin-cancel-btn">
                إلغاء
            </a>

        </div>

    </form>

</div>

@endsection
