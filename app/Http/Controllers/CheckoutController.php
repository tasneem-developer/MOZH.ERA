<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Models\Cart;
use App\Models\Order;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CheckoutController extends Controller
{
    // عرض صفحة إتمام الطلب
    public function index()
    {
        $cart = Cart::where('user_id', Auth::id())
            ->with([
                'items.product',
                'items.productVariant.productColor.color',
                'items.customDesign.flowers',
            ])
            ->firstOrFail();

        if ($cart->items->isEmpty()) {
            return redirect()->route('cart.index')
                ->with('error', 'السلة فارغة.');
        }

        return view('checkout.index', compact('cart'));
    }

    // إنشاء الطلب وحفظ تفاصيله
    public function store(Request $request)
    {
        $data = $request->validate([
            'customer_note' => 'nullable|string|max:1000',
        ]);

        $order = DB::transaction(function () use ($data) {

            $cart = Cart::where('user_id', Auth::id())
                ->with([
                    'items.product',
                    'items.productVariant.productColor.product',
                    'items.productVariant.productColor.color',
                    'items.customDesign.flowers.flowerVariant.productColor.product',
                    'items.customDesign.flowers.flowerVariant.productColor.color',
                ])
                ->lockForUpdate()
                ->firstOrFail();

            if ($cart->items->isEmpty()) {
                abort(422, 'السلة فارغة.');
            }

            $totalAmount = 0;

            $order = Order::create([
                'user_id' => Auth::id(),
                'order_number' => 'MZ-' . Str::upper(Str::random(10)),
                'total_amount' => 0,
                'payment_method' => 'cash',
                'payment_status' => 'unpaid',
                'order_status' => 'pending',
                'fulfillment_type' => 'pickup',
                'customer_note' => $data['customer_note'] ?? null,
            ]);

            foreach ($cart->items as $cartItem) {
                $quantity = $cartItem->quantity;
                $product = $cartItem->product;
                $variant = $cartItem->productVariant;
                $design = $cartItem->customDesign;

                if (
                    (bool) $product === (bool) $design ||
                    ($design && $variant) ||
                    ($product?->product_type === 'bouquet' && $variant) ||
                    ($product?->product_type === 'single' && !$variant)
                ) {
                    abort(422, 'يوجد عنصر غير صالح في السلة.');
                }

                // الوردة المفردة
                if ($product && $product->product_type === 'single') {

                    if (
                        !$product->is_active ||
                        !$variant ||
                        !$variant->is_available ||
                        $variant->productColor?->product_id != $product->id
                    ) {
                        abort(422, 'إحدى الورود في السلة لم تعد متاحة.');
                    }

                    $unitPrice = (float) $variant->price;
                    $subtotal = $unitPrice * $quantity;

                    $item = $order->items()->create([
                        'product_id' => $product->id,
                        'custom_design_id' => null,
                        'product_name' => $product->name,
                        'product_type' => 'single',
                        'unit_price' => $unitPrice,
                        'quantity' => $quantity,
                        'subtotal' => $subtotal,
                    ]);

                    $item->components()->create([
                        'flower_name' => $product->name,
                        'color_name' => $variant->color->name,
                        'size_name' => $variant->size,
                        'unit_price' => $unitPrice,
                        'quantity' => 1,
                        'subtotal' => $unitPrice,
                    ]);
                }

                // الباقة الجاهزة
                elseif ($product && $product->product_type === 'bouquet') {

                    if (!$product->is_active) {
                        abort(422, 'إحدى الباقات في السلة غير متاحة.');
                    }


$product->loadMissing([
    'bouquetItems.flowerVariant.productColor.product',
    'bouquetItems.flowerVariant.productColor.color',
]);

if (is_null($product->price) || $product->price < 0) {
    abort(422, 'سعر الباقة غير محدد بصورة صحيحة.');
}

if ($product->bouquetItems->isEmpty()) {
    abort(422, 'الباقة لا تحتوي على مكونات.');
}

$unitPrice = (float) $product->price;

                    $subtotal = $unitPrice * $quantity;

                    $item = $order->items()->create([
                        'product_id' => $product->id,
                        'custom_design_id' => null,
                        'product_name' => $product->name,
                        'product_type' => 'bouquet',
                        'unit_price' => $unitPrice,
                        'quantity' => $quantity,
                        'subtotal' => $subtotal,
                    ]);

                    foreach ($product->bouquetItems as $bouquetFlower) {

                        $flowerVariant = $bouquetFlower->flowerVariant;

                     if (
    !$flowerVariant ||
    !$flowerVariant->product ||
    !$flowerVariant->product->is_active ||
    !$flowerVariant->is_available
) {
    abort(422, 'أحد مكونات الباقة غير متاح.');
}

                        $componentPrice = (float) $flowerVariant->price;
                        $componentQuantity = $bouquetFlower->quantity;

                        $item->components()->create([
                            'flower_name' => $flowerVariant->product->name,
                            'color_name' => $flowerVariant->color->name,
                            'size_name' => $flowerVariant->size,
                            'unit_price' => $componentPrice,
                            'quantity' => $componentQuantity,
                            'subtotal' => $componentPrice * $componentQuantity,
                        ]);
                    }
                }

                // الباقة المخصصة
                elseif ($design && $design->user_id == Auth::id()) {

                    $design->load('flowers');

                    if ($design->flowers->isEmpty()) {
                        abort(422, 'تصميم الباقة لا يحتوي على ورود.');
                    }

                    $flowersPrice = 0;

                    foreach ($design->flowers as $flower) {
                        $flowersPrice += (float) $flower->subtotal;
                    }

                    $unitPrice = $flowersPrice + (float) $design->wrapping_price;
                    $subtotal = $unitPrice * $quantity;

                    $item = $order->items()->create([
                        'product_id' => null,
                        'custom_design_id' => $design->id,
                        'product_name' => 'باقة مخصصة',
                        'product_type' => 'custom_bouquet',
                        'unit_price' => $unitPrice,
                        'quantity' => $quantity,
                        'subtotal' => $subtotal,
                        'wrapping_type_name' => $design->wrapping_type_name,
                        'wrapping_color_name' => $design->wrapping_color_name,
                        'wrapping_price' => $design->wrapping_price,
                    ]);

                    foreach ($design->flowers as $flower) {
                        $item->components()->create([
                            'flower_name' => $flower->flower_name,
                            'color_name' => $flower->color_name,
                            'size_name' => $flower->size_name,
                            'unit_price' => $flower->unit_price,
                            'quantity' => $flower->quantity,
                            'subtotal' => $flower->subtotal,
                        ]);
                    }
                } else {
                    abort(422, 'يوجد عنصر غير صالح في السلة.');
                }

                $totalAmount += $subtotal;
            }

            $order->update([
                'total_amount' => $totalAmount,
            ]);

            // تفريغ السلة بعد إنشاء الطلب
            $cart->items()->delete();

            return $order;
        });

        return redirect()->route('orders.show', $order)
            ->with('success', 'تم إرسال طلبك بنجاح.');
    }
}
