<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'order_status' => [
                'nullable',
                Rule::in([
                    'pending', 'confirmed', 'preparing',
                    'ready', 'completed', 'cancelled',
                ]),
            ],
            'payment_status' => [
                'nullable',
                Rule::in(['unpaid', 'paid']),
            ],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        $query = Order::query()->with('user');

        if (!empty($filters['search'])) {
            $search = trim($filters['search']);

            $query->where(function ($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($userQuery) use ($search) {
                        $userQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        if (!empty($filters['order_status'])) {
            $query->where('order_status', $filters['order_status']);
        }

        if (!empty($filters['payment_status'])) {
            $query->where('payment_status', $filters['payment_status']);
        }

        if (!empty($filters['date_from'])) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }

        $orders = $query->latest()->paginate(12)->withQueryString();

        $statistics = [
            'total' => Order::count(),
            'pending' => Order::where('order_status', 'pending')->count(),
            'preparing' => Order::where('order_status', 'preparing')->count(),
            'completed' => Order::where('order_status', 'completed')->count(),
        ];

        return view('admin.orders.index', compact(
            'orders',
            'statistics',
            'filters'
        ));
    }

    public function show(Order $order)
    {
        $order->load([
            'user',
            'items.components',
        ]);

        return view('admin.orders.show', compact('order'));
    }

    public function update(Request $request, Order $order)
    {
        $validated = $request->validate([
            'order_status' => [
                'required',
                Rule::in([
                    'pending', 'confirmed', 'preparing',
                    'ready', 'completed', 'cancelled',
                ]),
            ],
            'payment_status' => [
                'required',
                Rule::in(['unpaid', 'paid']),
            ],
        ], [
            'order_status.required' => 'يرجى تحديد حالة الطلب.',
            'payment_status.required' => 'يرجى تحديد حالة الدفع.',
            'order_status.in' => 'حالة الطلب المحددة غير صحيحة.',
            'payment_status.in' => 'حالة الدفع المحددة غير صحيحة.',
        ]);

        DB::transaction(function () use ($order, $validated) {
            $order->order_status = $validated['order_status'];
            $order->payment_status = $validated['payment_status'];
            $order->save();
        });

        return redirect()
            ->route('admin.orders.show', $order)
            ->with('success', 'تم تحديث بيانات الطلب بنجاح.');
    }
}
