<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Color;
use App\Models\WrappingType;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Storage;
use Illuminate\Database\Eloquent\Builder;

class WrappingTypeController extends Controller
{
 public function index(Request $request)
{
    $query = WrappingType::with('colors')
        ->withCount('customBouquetDesigns');

    // البحث بالاسم أو الوصف
    if ($request->filled('search')) {
        $search = trim($request->search);

        $query->where(function (Builder $q) use ($search) {
            $q->where('name', 'like', "%{$search}%")
              ->orWhere('description', 'like', "%{$search}%");
        });
    }

    // فلترة الحالة
    if ($request->filled('status')) {
        $query->where('is_active', $request->status === 'active');
    }

    // فلترة السعر
    if ($request->filled('price')) {
        if ($request->price === 'free') {
            $query->where('additional_price', 0);
        } elseif ($request->price === 'paid') {
            $query->where('additional_price', '>', 0);
        }
    }

    $wrappingTypes = $query
        ->latest()
        ->paginate(10)
        ->withQueryString();

    return view('admin.wrapping.index', compact('wrappingTypes'));
}

    public function create()
    {
        $colors = Color::where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('admin.wrapping.create', compact('colors'));
    }

    public function store(Request $request)
    {
        $data = $this->validateWrappingType($request);

        $colorIds = $data['colors'];
        unset($data['colors']);

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')
                ->store('wrapping-types', 'public');
        }

        $wrappingType = WrappingType::create($data);

        $wrappingType->colors()->sync($colorIds);

        return redirect()
            ->route('admin.wrapping.index')
            ->with('success', 'تمت إضافة نوع التغليف بنجاح.');
    }

    public function edit(WrappingType $wrappingType)
    {
        $wrappingType->load('colors');

        // إظهار الألوان النشطة، مع الألوان المرتبطة حاليًا
        // حتى لا تختفي العلاقات القديمة إذا عُطّل لون.
        $selectedColorIds = $wrappingType->colors->pluck('id');

        $colors = Color::where('is_active', true)
            ->orWhereIn('id', $selectedColorIds)
            ->orderBy('name')
            ->get();

        return view('admin.wrapping.edit', compact(
            'wrappingType',
            'colors'
        ));
    }

    public function update(Request $request, WrappingType $wrappingType)
    {
        $data = $this->validateWrappingType($request, $wrappingType);

        $colorIds = $data['colors'];
        unset($data['colors']);

        $oldImage = $wrappingType->image;

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')
                ->store('wrapping-types', 'public');
        }

        $wrappingType->update($data);

        $wrappingType->colors()->sync($colorIds);

        if ($request->hasFile('image') && $oldImage) {
            Storage::disk('public')->delete($oldImage);
        }

        return redirect()
            ->route('admin.wrapping.index')
            ->with('success', 'تم تحديث نوع التغليف بنجاح.');
    }

    public function destroy(WrappingType $wrappingType)
    {
        $wrappingType->update(['is_active' => false]);

        return redirect()
            ->route('admin.wrapping.index')
            ->with('success', 'تم تعطيل نوع التغليف بنجاح.');
    }

    private function validateWrappingType(

        Request $request,
        ?WrappingType $wrappingType = null
    ): array {
        $existingColorIds = $wrappingType
    ? $wrappingType->colors()->pluck('colors.id')->all()
    : [];
        return $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('wrapping_types', 'name')
                    ->ignore($wrappingType?->id),
            ],

            'description' => [
                'nullable',
                'string',
            ],

            'additional_price' => [
                'required',
                'numeric',
                'min:0',
            ],

            'image' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],

            'colors' => [
                'required',
                'array',
                'min:1',
            ],

         'colors.*' => [
    'required',
    'integer',
    'distinct',
    Rule::exists('colors', 'id')->where(
        fn ($query) => $query->where(function ($query) use ($existingColorIds) {
            $query->where('is_active', true);

            if (!empty($existingColorIds)) {
                $query->orWhereIn('id', $existingColorIds);
            }
        })
    ),
],
        ], [
            'name.required' => 'يرجى إدخال اسم نوع التغليف.',
            'name.unique' => 'اسم نوع التغليف مستخدم بالفعل.',
            'additional_price.required' => 'يرجى إدخال السعر الإضافي.',
            'additional_price.min' => 'لا يمكن أن يكون السعر سالبًا.',
            'image.image' => 'الملف المرفوع يجب أن يكون صورة.',
            'image.max' => 'حجم الصورة يجب ألا يتجاوز 5 ميجابايت.',
            'colors.required' => 'يرجى اختيار لون واحد على الأقل.',
            'colors.min' => 'يجب اختيار لون واحد على الأقل.',
            'colors.*.exists' => 'أحد الألوان المختارة غير متاح.',
        ]);
    }

    public function activate(WrappingType $wrappingType)
{
    $wrappingType->update([
        'is_active' => true,
    ]);

    return redirect()
        ->route('admin.wrapping.index')
        ->with('success', 'تم تفعيل نوع التغليف بنجاح.');
}
}

