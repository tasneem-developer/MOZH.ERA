<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Category;
use App\Models\Color;
use App\Models\ProductVariant;
use App\Models\ProductImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class ProductController extends Controller
{
    // المقاسات الثابتة للورود
    private const SIZES = [
        'small' => 'صغير',
        'large' => 'كبير',
    ];

    /*
    |--------------------------------------------------------------------------
    | عرض المنتجات
    |--------------------------------------------------------------------------
    */

    public function index(Request $request)
    {
        $search = $request->input('search');
        $status = $request->input('status');
        $type = $request->input('type');
        $categoryId = $request->input('category_id');
        $sort = $request->input('sort', 'newest');

        $query = Product::with(['category', 'images'])
            ->withCount('variants');

        $query->when($search, function ($query) use ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        });

        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        if (in_array($type, ['single', 'bouquet'], true)) {
            $query->where('product_type', $type);
        }

        if ($categoryId && ctype_digit((string) $categoryId)) {
            $query->where('category_id', $categoryId);
        }

        switch ($sort) {
            case 'oldest':
                $query->oldest();
                break;

            case 'name_asc':
                $query->orderBy('name');
                break;

            case 'name_desc':
                $query->orderByDesc('name');
                break;

            case 'price_asc':
                $query->orderByRaw('price IS NULL ASC')
                    ->orderBy('price');
                break;

            case 'price_desc':
                $query->orderByRaw('price IS NULL ASC')
                    ->orderByDesc('price');
                break;

            default:
                $query->latest();
        }

        $products = $query->paginate(12)->withQueryString();

        $categories = Category::orderBy('name')->get();
        $hasAnyProducts = Product::exists();

        return view('admin.products.index', compact(
            'products',
            'categories',
            'search',
            'status',
            'type',
            'categoryId',
            'sort',
            'hasAnyProducts'
        ));
    }

    /*
    |--------------------------------------------------------------------------
    | تجهيز صفحة إضافة منتج
    |--------------------------------------------------------------------------
    */

    public function create()
    {
        $categories = Category::where('is_active', true)
            ->orderBy('name')
            ->get();

        $colors = Color::where('is_active', true)
            ->orderBy('name')
            ->get();

        $flowers = Product::where('product_type', 'single')
            ->where('is_active', true)
            ->with([
                'variants' => function ($query) {
                    $query->where('is_available', true)
                        ->with('productColor.color');
                }
            ])
            ->orderBy('name')
            ->get();

        return view('admin.products.create', compact(
            'categories',
            'colors',
            'flowers'
        ));
    }

    /*
    |--------------------------------------------------------------------------
    | التحقق من بيانات المنتج
    |--------------------------------------------------------------------------
    */

    private function validateProduct(
        Request $request,
        ?Product $product = null
    ): array {
        $type = $product?->product_type
            ?? $request->input('product_type');

        $isUpdate = $product !== null;

        $rules = [
            'category_id' => [
                'required',
                'exists:categories,id',
            ],

            'name' => [
                'required',
                'string',
                'max:150',
            ],

            'description' => [
                'nullable',
                'string',
            ],

            'product_type' => $product
                ? ['required', Rule::in([$product->product_type])]
                : ['required', Rule::in(['single', 'bouquet'])],

            'price' => $type === 'bouquet'
                ? ['required', 'numeric', 'min:0']
                : ['nullable', 'numeric', 'min:0'],
        ];

        if ($type === 'single') {
            $rules = array_merge($rules, [
                'product_colors' => [
                    'required',
                    'array',
                    'min:1',
                ],

                'product_colors.*.color_id' => [
                    'required',
                    'integer',
                    'distinct',
                    'exists:colors,id',
                ],

                'product_colors.*.images' => [
                    $isUpdate ? 'nullable' : 'required',
                    'array',
                    $isUpdate ? 'sometimes' : 'min:1',
                ],

                'product_colors.*.images.*' => [
                    'required',
                    'image',
                    'mimes:jpg,jpeg,png,webp',
                    'max:5120',
                ],

                'product_colors.*.primary_image' => [
                    'nullable',
                    'string',
                ],

                'product_colors.*.keep_images' => [
                    'sometimes',
                    'array',
                ],

                'product_colors.*.keep_images.*' => [
                    'integer',
                ],

                'product_colors.*.variants' => [
                    'required',
                    'array',
                    'min:1',
                ],

                'product_colors.*.variants.*.size' => [
                    'required',
                    'string',
                    Rule::in(array_keys(self::SIZES)),
                ],

                'product_colors.*.variants.*.price' => [
                    'required',
                    'numeric',
                    'min:0',
                ],
            ]);
        } else {
            $rules = array_merge($rules, [
                'images' => [
                    $isUpdate ? 'nullable' : 'required',
                    'array',
                    $isUpdate ? 'sometimes' : 'min:1',
                ],

                'images.*' => [
                    'required',
                    'image',
                    'mimes:jpg,jpeg,png,webp',
                    'max:5120',
                ],

                'keep_images' => [
                    'sometimes',
                    'array',
                ],

                'keep_images.*' => [
                    'integer',
                ],

                'primary_image' => [
                    'nullable',
                    'string',
                ],

                'bouquet_items' => [
                    'required',
                    'array',
                    'min:1',
                ],

                'bouquet_items.*.flower_variant_id' => [
                    'required',
                    'integer',
                    'distinct',
                    'exists:product_variants,id',
                ],

                'bouquet_items.*.quantity' => [
                    'required',
                    'integer',
                    'min:1',
                ],
            ]);
        }

        $data = $request->validate($rules);

        if ($type === 'single') {
            // التأكد من أن الألوان المختارة نشطة
            $colorIds = collect($data['product_colors'])
                ->pluck('color_id')
                ->unique();

            $activeColorsCount = Color::whereIn('id', $colorIds)
                ->where('is_active', true)
                ->count();

            if ($activeColorsCount !== $colorIds->count()) {
                throw ValidationException::withMessages([
                    'product_colors' =>
                        'توجد ألوان غير نشطة ضمن الخيارات المختارة.',
                ]);
            }

            foreach ($data['product_colors'] as $index => $color) {
                // التأكد من عدم تكرار المقاس داخل اللون نفسه
                $sizes = collect($color['variants'])
                    ->pluck('size');

                if ($sizes->unique()->count() !== $sizes->count()) {
                    throw ValidationException::withMessages([
                        'product_colors' =>
                            'لا يمكن تكرار المقاس نفسه داخل اللون الواحد.',
                    ]);
                }

                // في الإضافة: الصورة الرئيسية رقم الصورة المرفوعة
                if (!$isUpdate) {
                    $images = $color['images'] ?? [];

                    if (
                        !isset($color['primary_image']) ||
                        !is_numeric($color['primary_image']) ||
                        (int) $color['primary_image'] >= count($images)
                    ) {
                        throw ValidationException::withMessages([
                            "product_colors.$index.primary_image" =>
                                'اختيار الصورة الرئيسية غير صحيح.',
                        ]);
                    }
                }
            }
        }

        return $data;
    }

    /*
    |--------------------------------------------------------------------------
    | التحقق من صلاحية الوردة المستخدمة في الباقة
    |--------------------------------------------------------------------------
    */

    private function getAvailableFlowerVariant(int $variantId): ProductVariant
    {
        return ProductVariant::where('is_available', true)
            ->whereHas('productColor.product', function ($query) {
                $query->where('product_type', 'single')
                    ->where('is_active', true);
            })
            ->findOrFail($variantId);
    }

    /*
    |--------------------------------------------------------------------------
    | حفظ الصور عند الإضافة
    |--------------------------------------------------------------------------
    */

    private function storeProductImages(
        $relation,
        array $images,
        int $productId,
        array &$uploadedPaths,
        ?int $primaryIndex = null
    ): void {
        foreach ($images as $index => $image) {
            $path = $image->store('products', 'public');

            if (!$path) {
                throw new \RuntimeException(
                    'تعذر حفظ إحدى صور المنتج.'
                );
            }

            $uploadedPaths[] = $path;

            $relation->create([
                'product_id' => $productId,
                'image_path' => $path,
                'is_primary' => $index === ($primaryIndex ?? 0),
                'sort_order' => $index,
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | تحديث الصور القديمة والجديدة
    |--------------------------------------------------------------------------
    |
    | صيغة primary_image:
    | existing:15  = صورة قديمة رقم 15
    | new:0        = أول صورة جديدة
    |
    */

    private function syncProductImages(
        $relation,
        int $productId,
        array $keepImageIds,
        array $newImages,
        ?string $primarySelection,
        array &$uploadedPaths,
        array &$deletedPaths
    ): void {
        $existingImages = $relation->get();

        $keepImageIds = array_map('intval', $keepImageIds);

        // التأكد أن الصور المختارة تتبع هذا المنتج أو اللون
        $validIds = $existingImages
            ->whereIn('id', $keepImageIds)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if (count($validIds) !== count(array_unique($keepImageIds))) {
            throw ValidationException::withMessages([
                'images' => 'توجد صورة غير تابعة لهذا المنتج.',
            ]);
        }

        // حذف الصور القديمة التي أزيلت من النموذج
        foreach ($existingImages as $existingImage) {
            if (!in_array((int) $existingImage->id, $keepImageIds, true)) {
                $deletedPaths[] = $existingImage->image_path;
                $existingImage->delete();
            }
        }

        // إضافة الصور الجديدة
        $newImageRecords = [];

        $nextOrder = (
            $relation->max('sort_order') ?? -1
        ) + 1;

        foreach ($newImages as $index => $image) {
            $path = $image->store('products', 'public');

            if (!$path) {
                throw new \RuntimeException(
                    'تعذر حفظ إحدى صور المنتج.'
                );
            }

            $uploadedPaths[] = $path;

            $newImageRecords[$index] = $relation->create([
                'product_id' => $productId,
                'image_path' => $path,
                'is_primary' => false,
                'sort_order' => $nextOrder + $index,
            ]);
        }

        $allImages = $relation->get();

        if ($allImages->isEmpty()) {
            throw ValidationException::withMessages([
                'images' => 'يجب الاحتفاظ بصورة واحدة على الأقل للمنتج.',
            ]);
        }

        // تحديد الصورة الرئيسية المطلوبة
        $primaryImage = null;

        if ($primarySelection) {
            if (str_starts_with($primarySelection, 'existing:')) {
                $primaryId = (int) substr($primarySelection, 9);

                $primaryImage = $allImages->firstWhere('id', $primaryId);
            } elseif (str_starts_with($primarySelection, 'new:')) {
                $newIndex = (int) substr($primarySelection, 4);

                $primaryImage = $newImageRecords[$newIndex] ?? null;
            }
        }

        // إذا لم تحدد الواجهة صورة رئيسية، نحتفظ بالقديمة إن أمكن
        if (!$primaryImage) {
            $primaryImage = $allImages->firstWhere('is_primary', true);
        }

        // إذا حُذفت الصورة الرئيسية، نختار أول صورة متبقية
        if (!$primaryImage) {
            $primaryImage = $allImages->first();
        }

        if (!$primaryImage) {
            throw ValidationException::withMessages([
                'images' => 'تعذر تحديد الصورة الرئيسية.',
            ]);
        }

        // ضمان وجود صورة رئيسية واحدة فقط
        $relation->update(['is_primary' => false]);

        $primaryImage->update([
            'is_primary' => true,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | حذف الملفات التي لم تعد مرتبطة بأي صورة
    |--------------------------------------------------------------------------
    */

    private function deleteUnusedImageFiles(array $paths): void
    {
        foreach (array_unique($paths) as $path) {
            $stillUsed = ProductImage::where('image_path', $path)->exists();

            if (!$stillUsed) {
                Storage::disk('public')->delete($path);
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | حفظ منتج جديد
    |--------------------------------------------------------------------------
    */

    public function store(Request $request)
    {
        $data = $this->validateProduct($request);

        $productType = $data['product_type'];
        $uploadedPaths = [];

        try {
            DB::transaction(function () use (
                $request,
                $data,
                $productType,
                &$uploadedPaths
            ) {
                $product = Product::create([
                    'category_id' => $data['category_id'],
                    'name' => $data['name'],
                    'description' => $data['description'] ?? null,
                    'product_type' => $productType,
                    'price' => $productType === 'bouquet'
                        ? $data['price']
                        : null,
                    'is_active' => true,
                ]);

                if ($productType === 'single') {
                    foreach ($data['product_colors'] as $colorData) {
                        $productColor = $product->productColors()->create([
                            'color_id' => $colorData['color_id'],
                        ]);

                        // حفظ صور اللون
                        $this->storeProductImages(
                            $productColor->images(),
                            $colorData['images'],
                            $product->id,
                            $uploadedPaths,
                            (int) $colorData['primary_image']
                        );

                        // حفظ المقاسات والأسعار
                        foreach ($colorData['variants'] as $variant) {
                            $productColor->variants()->create([
                                'size' => $variant['size'],
                                'price' => $variant['price'],
                                'is_available' => true,
                            ]);
                        }
                    }
                }

                if ($productType === 'bouquet') {
                    // حفظ صور الباقة
                    $this->storeProductImages(
                        $product->images(),
                        $request->file('images', []),
                        $product->id,
                        $uploadedPaths,
                        0
                    );

                    // حفظ مكونات الباقة
                    foreach ($data['bouquet_items'] as $item) {
                        $variant = $this->getAvailableFlowerVariant(
                            $item['flower_variant_id']
                        );

                        $product->bouquetItems()->create([
                            'flower_variant_id' => $variant->id,
                            'quantity' => $item['quantity'],
                        ]);
                    }
                }
            });
        } catch (Throwable $exception) {
            foreach ($uploadedPaths as $path) {
                Storage::disk('public')->delete($path);
            }

            throw $exception;
        }

        return redirect()
            ->route('admin.products.index')
            ->with('success', 'تمت إضافة المنتج بنجاح.');
    }

    /*
    |--------------------------------------------------------------------------
    | عرض تفاصيل المنتج
    |--------------------------------------------------------------------------
    */

    public function show(Product $product)
    {
        $product->load([
            'category',
            'images',
            'productColors.color',
            'productColors.images',
            'productColors.variants',
            'bouquetItems.flowerVariant.productColor.color',
        ]);

        return view('admin.products.show', compact('product'));
    }

    /*
    |--------------------------------------------------------------------------
    | تجهيز صفحة تعديل المنتج
    |--------------------------------------------------------------------------
    */

    public function edit(Product $product)
    {
        $product->load([
            'category',
            'images',
            'productColors.color',
            'productColors.images',
            'productColors.variants',
            'bouquetItems.flowerVariant.productColor.color',
        ]);

        $categories = Category::where('is_active', true)
            ->orderBy('name')
            ->get();

        $colors = Color::where('is_active', true)
            ->orderBy('name')
            ->get();

        $flowers = Product::where('product_type', 'single')
            ->where('is_active', true)
            ->with([
                'variants' => function ($query) {
                    $query->where('is_available', true)
                        ->with('productColor.color');
                }
            ])
            ->orderBy('name')
            ->get();

        return view('admin.products.edit', compact(
            'product',
            'categories',
            'colors',
            'flowers'
        ));
    }

    /*
    |--------------------------------------------------------------------------
    | تحديث المنتج
    |--------------------------------------------------------------------------
    */

    public function update(Request $request, Product $product)
    {
        $data = $this->validateProduct($request, $product);

        $uploadedPaths = [];
        $deletedPaths = [];

        try {
            DB::transaction(function () use (
                $request,
                $data,
                $product,
                &$uploadedPaths,
                &$deletedPaths
            ) {
                // تحديث البيانات الأساسية
                $product->update([
                    'category_id' => $data['category_id'],
                    'name' => $data['name'],
                    'description' => $data['description'] ?? null,
                    'price' => $product->product_type === 'bouquet'
                        ? $data['price']
                        : null,
                ]);

                /*
                |--------------------------------------------------------------------------
                | تحديث الوردة المفردة
                |--------------------------------------------------------------------------
                */

                if ($product->product_type === 'single') {
                    $selectedColorIds = [];

                    foreach ($data['product_colors'] as $index => $colorData) {
                        $selectedColorIds[] = $colorData['color_id'];

                        $productColor = $product->productColors()
                            ->firstOrCreate([
                                'color_id' => $colorData['color_id'],
                            ]);

                        // تحديث صور اللون القديمة والجديدة
                        $this->syncProductImages(
                            $productColor->images(),
                            $product->id,
                            $colorData['keep_images'] ?? [],
                            $colorData['images'] ?? [],
                            $colorData['primary_image'] ?? null,
                            $uploadedPaths,
                            $deletedPaths
                        );

                        // تحديث المقاسات والأسعار
                        $selectedSizes = [];

                        foreach ($colorData['variants'] as $variantData) {
                            $selectedSizes[] = $variantData['size'];

                            $productColor->variants()->updateOrCreate(
                                ['size' => $variantData['size']],
                                [
                                    'price' => $variantData['price'],
                                    'is_available' => true,
                                ]
                            );
                        }

                        // تعطيل المقاسات التي أزيلت من النموذج
                        $productColor->variants()
                            ->whereNotIn('size', $selectedSizes)
                            ->update(['is_available' => false]);
                    }

                    // تعطيل متغيرات الألوان التي أزيلت من النموذج
                    $product->variants()
                        ->whereHas('productColor', function ($query) use ($selectedColorIds) {
                            $query->whereNotIn('color_id', $selectedColorIds);
                        })
                        ->update(['is_available' => false]);
                }

                /*
                |--------------------------------------------------------------------------
                | تحديث الباقة الجاهزة
                |--------------------------------------------------------------------------
                */

                if ($product->product_type === 'bouquet') {
                    // تحديث صور الباقة القديمة والجديدة
                    $this->syncProductImages(
                        $product->images(),
                        $product->id,
                        $data['keep_images'] ?? [],
                        $request->file('images', []),
                        $data['primary_image'] ?? null,
                        $uploadedPaths,
                        $deletedPaths
                    );

                    // تحديث مكونات الباقة
                    $selectedItems = [];

                    foreach ($data['bouquet_items'] as $item) {
                        $variant = $this->getAvailableFlowerVariant(
                            $item['flower_variant_id']
                        );

                        $selectedItems[] = $variant->id;

                        $product->bouquetItems()->updateOrCreate(
                            ['flower_variant_id' => $variant->id],
                            ['quantity' => $item['quantity']]
                        );
                    }

                    // حذف المكونات التي أزيلت من الباقة
                    $product->bouquetItems()
                        ->whereNotIn('flower_variant_id', $selectedItems)
                        ->delete();
                }
            });

            // حذف الملفات بعد نجاح المعاملة فقط
            $this->deleteUnusedImageFiles($deletedPaths);

        } catch (Throwable $exception) {
            // حذف الصور التي رُفعت أثناء العملية الفاشلة
            foreach ($uploadedPaths as $path) {
                Storage::disk('public')->delete($path);
            }

            throw $exception;
        }

        return redirect()
            ->route('admin.products.index')
            ->with('success', 'تم تحديث المنتج بنجاح.');
    }

    /*
    |--------------------------------------------------------------------------
    | تعطيل المنتج
    |--------------------------------------------------------------------------
    */

    public function destroy(Product $product)
    {
        $product->update([
            'is_active' => false,
        ]);

        return redirect()
            ->route('admin.products.index')
            ->with('success', 'تم تعطيل المنتج بنجاح.');
    }

    /*
    |--------------------------------------------------------------------------
    | تفعيل أو تعطيل المنتج
    |--------------------------------------------------------------------------
    */

    public function toggleStatus(Product $product)
    {
        $product->update([
            'is_active' => !$product->is_active,
        ]);

        return redirect()
            ->route('admin.products.index')
            ->with(
                'success',
                $product->is_active
                    ? 'تم تفعيل المنتج بنجاح.'
                    : 'تم تعطيل المنتج بنجاح.'
            );
    }
}
