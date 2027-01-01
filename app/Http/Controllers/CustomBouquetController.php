<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\Color;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\WrappingType;
use App\Models\CustomBouquetDesign;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CustomBouquetController extends Controller
{
    // عرض صفحة تصميم الباقة
    public function create()
    {
        $flowers = Product::where('product_type', 'single')
            ->where('is_active', true)
            ->with(['variants' => fn ($query) => $query
                ->where('is_available', true)
                ->with('productColor.color')])
            ->get();

        $wrappingTypes = WrappingType::where('is_active', true)
            ->with(['colors' => fn ($query) => $query->where('colors.is_active', true)])
            ->get();
        $wrappingColors = Color::where('is_active', true)
            ->whereHas('wrappingTypes', fn ($query) => $query->where('wrapping_types.is_active', true))
            ->get();

        return view('custom-bouquet.create', compact(
            'flowers',
            'wrappingTypes',
            'wrappingColors'
        ));
    }

    // حفظ تصميم الباقة وإضافته إلى السلة
    public function store(Request $request)
    {
        $data = $request->validate([
            'flowers' => 'required|array|min:1',
            'flowers.*.variant_id' => 'required|distinct|exists:product_variants,id',
            'flowers.*.quantity' => 'required|integer|min:1',
            'wrapping_type_id' => 'required|exists:wrapping_types,id',
            'wrapping_color_id' => 'required|exists:colors,id',
        ]);

        DB::transaction(function () use ($data) {

            $cart = Cart::firstOrCreate([
                'user_id' => Auth::id(),
            ]);

            $cart->load('items.customDesign.flowers');

            $wrappingType = WrappingType::where('is_active', true)
                ->findOrFail($data['wrapping_type_id']);

            $wrappingColor = Color::where('is_active', true)
                ->findOrFail($data['wrapping_color_id']);

            abort_unless(
                $wrappingType->colors()
                    ->where('colors.id', $wrappingColor->id)
                    ->where('colors.is_active', true)
                    ->exists(),
                422,
                'لون التغليف غير متاح لهذا النوع.'
            );

            $totalFlowersPrice = 0;
            $selectedFlowers = [];
            $selectedVariants = [];

            foreach ($data['flowers'] as $flower) {

                $variant = ProductVariant::where('is_available', true)
                    ->with(['product', 'color'])
                    ->findOrFail($flower['variant_id']);

                if (
                    !$variant->product ||
                    !$variant->product->is_active ||
                    $variant->product->product_type !== 'single'
                ) {
                    abort(422, 'اختيار الوردة غير صالح.');
                }

                $quantity = (int) $flower['quantity'];
                $subtotal = $variant->price * $quantity;

                $selectedFlowers[$variant->id] = $quantity;
                $selectedVariants[$variant->id] = $variant;
                $totalFlowersPrice += $subtotal;
            }

            ksort($selectedFlowers);

            // البحث عن تصميم مطابق داخل السلة
            $existingItem = $cart->items->first(function ($item) use (
                $data,
                $selectedFlowers
            ) {
                $design = $item->customDesign;

                if (
                    !$design ||
                    $design->wrapping_type_id != $data['wrapping_type_id'] ||
                    $design->wrapping_color_id != $data['wrapping_color_id']
                ) {
                    return false;
                }

                $existingFlowers = $design->flowers
                    ->mapWithKeys(fn ($flower) => [
                        $flower->flower_variant_id => (int) $flower->quantity
                    ])
                    ->sortKeys()
                    ->all();

                return $existingFlowers == $selectedFlowers;
            });

            // إذا كان التصميم موجودًا، نزيد كميته
            if ($existingItem) {
                $existingItem->increment('quantity');
                return;
            }

            // إنشاء تصميم جديد
            $design = CustomBouquetDesign::create([
                'user_id' => Auth::id(),
                'wrapping_type_id' => $wrappingType->id,
                'wrapping_color_id' => $wrappingColor->id,
                'wrapping_type_name' => $wrappingType->name,
                'wrapping_color_name' => $wrappingColor->name,
                'wrapping_price' => $wrappingType->additional_price,
                'total_price' => $totalFlowersPrice + $wrappingType->additional_price,
            ]);

            // حفظ تفاصيل الورود
            foreach ($data['flowers'] as $flower) {

                $variant = $selectedVariants[$flower['variant_id']];

                $quantity = (int) $flower['quantity'];
                $subtotal = $variant->price * $quantity;

                $design->flowers()->create([
                    'flower_variant_id' => $variant->id,
                    'flower_name' => $variant->product->name,
                    'color_name' => $variant->color->name,
                    'size_name' => $variant->size,
                    'unit_price' => $variant->price,
                    'quantity' => $quantity,
                    'subtotal' => $subtotal,
                ]);
            }

            // إضافة التصميم إلى السلة
            $cart->items()->create([
                'custom_design_id' => $design->id,
                'quantity' => 1,
            ]);
        });

        return redirect()->route('cart.index')
            ->with('success', 'تمت إضافة الباقة المخصصة إلى السلة بنجاح.');
    }
}
