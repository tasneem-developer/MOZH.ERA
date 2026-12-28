<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Support\Facades\Auth;

class OrderController extends Controller
{
    // عرض طلبات العميل
    public function index()
    {
        $orders = Auth::user()
            ->orders()
            ->latest()
            ->paginate(10);

        return view('orders.index', compact('orders'));
    }

    // عرض تفاصيل طلب محدد
    public function show(Order $order)
    {
        $order = Auth::user()
            ->orders()
            ->with('items.components')
            ->findOrFail($order->id);

        return view('orders.show', compact('order'));
    }
}
