<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        // الإحصائيات الأساسية
        $stats = [
            'products' => Product::count(),

            'activeProducts' => Product::where('is_active', true)->count(),

            'customers' => User::where('role', 'customer')->count(),

            'orders' => Order::count(),

            'pendingOrders' => Order::where('order_status', 'pending')->count(),

            'completedOrders' => Order::where('order_status', 'completed')->count(),

            'categories' => DB::table('categories')->count(),

            'messages' => DB::table('contact_messages')->count(),

            'sales' => Order::where('payment_status', 'paid')
                ->where('order_status', '!=', 'cancelled')
                ->sum('total_amount'),
        ];

        // المبيعات خلال آخر ستة أشهر
        $startMonth = now()->startOfMonth()->subMonths(5);
        $endMonth = now()->endOfMonth();

        $monthlySales = [
            'labels' => [],
            'values' => [],
        ];

        $monthlyTotals = array_fill_keys(
            collect(range(0, 5))
                ->map(fn ($offset) => $startMonth->copy()->addMonths($offset)->format('Y-m'))
                ->all(),
            0
        );

        $salesRecords = Order::query()
            ->select(['created_at', 'total_amount'])
            ->where('payment_status', 'paid')
            ->where('order_status', '!=', 'cancelled')
            ->whereBetween('created_at', [$startMonth, $endMonth])
            ->get();

        foreach ($salesRecords as $record) {
            $key = $record->created_at->format('Y-m');

            if (array_key_exists($key, $monthlyTotals)) {
                $monthlyTotals[$key] += (float) $record->total_amount;
            }
        }

        for ($i = 0; $i < 6; $i++) {
            $month = $startMonth->copy()->addMonths($i);
            $key = $month->format('Y-m');

            $monthlySales['labels'][] = $month->format('m/Y');
            $monthlySales['values'][] = (float) $monthlyTotals[$key];
        }

        // توزيع الطلبات حسب الحالة
        $statusRecords = Order::query()
            ->select('order_status', DB::raw('COUNT(*) as total'))
            ->groupBy('order_status')
            ->pluck('total', 'order_status');

        $statusNames = [
            'pending' => 'قيد الانتظار',
            'confirmed' => 'تم التأكيد',
            'preparing' => 'قيد التجهيز',
            'ready' => 'جاهز للاستلام',
            'completed' => 'مكتمل',
            'cancelled' => 'ملغي',
        ];

        $orderStatuses = [
            'labels' => [],
            'values' => [],
        ];

        foreach ($statusNames as $status => $label) {
            $orderStatuses['labels'][] = $label;
            $orderStatuses['values'][] = (int) ($statusRecords[$status] ?? 0);
        }

        // المنتجات الأكثر طلبًا
       $topProducts = DB::table('order_items')
    ->join('orders', 'order_items.order_id', '=', 'orders.id')
    ->select(
        'order_items.product_name',
        DB::raw('SUM(order_items.quantity) as total_quantity'),
        DB::raw('SUM(order_items.subtotal) as total_sales')
    )
    ->where('orders.order_status', '!=', 'cancelled')
    ->whereNotNull('order_items.product_name')
    ->where('order_items.product_name', '!=', '')
    ->groupBy('order_items.product_name')
    ->orderByDesc('total_quantity')
    ->limit(5)
    ->get();

        // أحدث الطلبات
        $latestOrders = Order::with('user')
            ->latest()
            ->take(7)
            ->get();

        return view('admin.dashboard', compact(
            'stats',
            'monthlySales',
            'orderStatuses',
            'topProducts',
            'latestOrders'
        ));
    }
}
