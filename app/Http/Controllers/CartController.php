<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\Auth;

class CartController extends Controller
{
    // عرض السلة
    public function index()
    {
        $cart = Cart::firstOrCreate([
            'user_id' => Auth::id(),
        ]);

        $cart->load([
            'items.product.images',
            'items.productVariant.product',
            'items.productVariant.color',
            'items.customDesign.flowers.flowerVariant.productColor.product',
            'items.customDesign.flowers.flowerVariant.productColor.color',
            'items.customDesign.wrappingType',
            'items.customDesign.wrappingColor',
        ]);

        return view('cart.index', compact('cart'));
    }

    // إضافة عنصر إلى السلة
    public function store(Request $request)
    {
        $data = $request->validate([
            'product_id' => 'nullable|exists:products,id',
            'product_variant_id' => 'nullable|exists:product_variants,id',
            'custom_design_id' => 'nullable|exists:custom_bouquet_designs,id',
            'quantity' => 'required|integer|min:1',
        ]);

        $productId = $data['product_id'] ?? null;
        $variantId = $data['product_variant_id'] ?? null;
        $customDesignId = $data['custom_design_id'] ?? null;

        if (
            ($productId !== null && $customDesignId !== null) ||
            ($productId === null && $customDesignId === null)
        ) {
            return back()->withErrors([
                'product_id' => 'يجب اختيار منتج واحد أو تصميم باقة مخصص واحد.',
            ]);
        }

        // التحقق من الوردة المفردة أو الباقة الجاهزة
        if ($productId !== null) {
            $product = Product::where('is_active', true)
                ->findOrFail($productId);

            if ($product->product_type === 'single') {
                if ($variantId === null) {
                    return back()->withErrors([
                        'product_variant_id' => 'يرجى اختيار اللون والحجم.',
                    ]);
                }

                $variant = ProductVariant::whereHas('productColor', function ($query) use ($product) {
                    $query->where('product_id', $product->id);
                })
                    ->where('is_available', true)
                    ->find($variantId);

                if (!$variant) {
                    return back()->withErrors([
                        'product_variant_id' => 'اللون والمقاس المختاران غير متاحين لهذا المنتج.',
                    ]);
                }
            } else {
                if ($variantId !== null) {
                    return back()->withErrors([
                        'product_variant_id' => 'الباقة الجاهزة لا تحتاج إلى اختيار نسخة.',
                    ]);
                }
            }
        }

        // التحقق من التصميم المخصص
        if ($customDesignId !== null) {
            if ($variantId !== null) {
                return back()->withErrors([
                    'product_variant_id' => 'تصميم الباقة المخصصة لا يحتاج إلى اختيار نسخة.',
                ]);
            }

            $design = \App\Models\CustomBouquetDesign::where('user_id', Auth::id())
                ->findOrFail($customDesignId);
        }

        $cart = Cart::firstOrCreate([
            'user_id' => Auth::id(),
        ]);

        $item = CartItem::query()
            ->where('cart_id', $cart->id)
            ->where('product_id', $data['product_id'] ?? null)
            ->where('product_variant_id', $data['product_variant_id'] ?? null)
            ->where('custom_design_id', $data['custom_design_id'] ?? null)
            ->first();

        if ($item) {
            $item->increment('quantity', $data['quantity']);
        } else {
            $cart->items()->create($data);
        }

        return redirect()->route('cart.index')
            ->with('success', 'تمت إضافة العنصر إلى السلة بنجاح.');
    }

    // تعديل كمية عنصر
    public function update(Request $request, CartItem $cartItem)
    {
        $request->validate([
            'quantity' => 'required|integer|min:1',
        ]);

        abort_unless(
            $cartItem->cart->user_id === Auth::id(),
            403
        );

        $cartItem->update([
            'quantity' => $request->quantity,
        ]);

        return back()->with('success', 'تم تحديث الكمية.');
    }

    // حذف عنصر من السلة
    public function destroy(CartItem $cartItem)
    {
        abort_unless(
            $cartItem->cart->user_id === Auth::id(),
            403
        );

        $cartItem->delete();

        return back()->with('success', 'تم حذف العنصر من السلة.');
    }
}
