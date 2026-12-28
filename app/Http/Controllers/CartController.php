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
            'items.productVariant.size',
            'items.customDesign.flowers.flowerVariant.product',
            'items.customDesign.flowers.flowerVariant.color',
            'items.customDesign.flowers.flowerVariant.size',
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

        // يجب اختيار نوع واحد فقط من العناصر
        $typesCount = collect([
            $data['product_id'] ?? null,
            $data['custom_design_id'] ?? null,
        ])->filter()->count();

        if ($typesCount !== 1) {
            return back()->withErrors([
                'product_id' => 'اختيار عنصر واحد فقط مطلوب.',
            ]);
        }

        // التحقق من الوردة المفردة أو الباقة الجاهزة
        if (!empty($data['product_id'])) {
            $product = Product::where('is_active', true)
                ->findOrFail($data['product_id']);

            if ($product->product_type === 'single') {
                if (empty($data['product_variant_id'])) {
                    return back()->withErrors([
                        'product_variant_id' => 'يرجى اختيار اللون والحجم.',
                    ]);
                }

                $variant = ProductVariant::where('product_id', $product->id)
                    ->where('is_available', true)
                    ->findOrFail($data['product_variant_id']);
            } else {
                if (!empty($data['product_variant_id'])) {
                    return back()->withErrors([
                        'product_variant_id' => 'الباقة الجاهزة لا تحتاج إلى اختيار نسخة.',
                    ]);
                }
            }
        }

        // التحقق من التصميم المخصص
        if (!empty($data['custom_design_id'])) {
            $design = \App\Models\CustomBouquetDesign::where('user_id', Auth::id())
                ->findOrFail($data['custom_design_id']);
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
