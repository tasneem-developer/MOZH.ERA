
@extends('layouts.admin')

@section('content')
@php
$hasSalesData = collect($monthlySales['values'])->sum() > 0;
$hasOrderData = collect($orderStatuses['values'])->sum() > 0;
$statusLabels = [
        'pending' => 'قيد الانتظار',
        'confirmed' => 'تم التأكيد',
        'preparing' => 'قيد التجهيز',
        'ready' => 'جاهز للاستلام',
        'completed' => 'مكتمل',
        'cancelled' => 'ملغي',
    ];

    $statusClasses = [
        'pending' => 'pending',
        'confirmed' => 'confirmed',
        'preparing' => 'preparing',
        'ready' => 'ready',
        'completed' => 'completed',
        'cancelled' => 'cancelled',
    ];
@endphp

<div class="lux-dashboard">

    {{-- Header --}}
    <header class="lux-header">
        <div>
            <p>إدارة المتجر ومتابعة الأداء اليومي.</p>
        </div>

        <div class="lux-header-date">
            <span>التاريخ</span>
            <strong>{{ now()->format('d / m / Y') }}</strong>
        </div>
    </header>

    {{-- Main financial highlight --}}
    <section class="lux-revenue">
        <div class="lux-revenue-label">
            <span>إجمالي المبيعات المحصلة</span>
            <span class="lux-revenue-period">الطلبات المدفوعة غير الملغاة</span>
        </div>

        <div class="lux-revenue-number">
            {{ number_format($stats['sales'], 0) }}
            <small>ر.ي</small>
        </div>

        <div class="lux-revenue-bottom">
            <span>إجمالي الإيرادات المسجلة في المتجر</span>
            <span>MOZH.ERA</span>
        </div>
    </section>

    {{-- Statistics --}}
    <section class="lux-statistics">
        <div class="lux-stat">
            <span>إجمالي الطلبات</span>
            <strong>{{ number_format($stats['orders']) }}</strong>
            <small>كل الطلبات المسجلة</small>
        </div>

        <div class="lux-stat">
            <span>طلبات الانتظار</span>
            <strong>{{ number_format($stats['pendingOrders']) }}</strong>
            <small>تحتاج إلى متابعة</small>
        </div>

        <div class="lux-stat">
            <span>طلبات مكتملة</span>
            <strong>{{ number_format($stats['completedOrders']) }}</strong>
            <small>تم إنجازها</small>
        </div>

        <div class="lux-stat">
            <span>العملاء</span>
            <strong>{{ number_format($stats['customers']) }}</strong>
            <small>العملاء المسجلون</small>
        </div>

        <div class="lux-stat">
            <span>المنتجات</span>
            <strong>{{ number_format($stats['products']) }}</strong>
            <small>{{ number_format($stats['activeProducts']) }} منتج نشط</small>
        </div>

        <div class="lux-stat">
            <span>التصنيفات</span>
            <strong>{{ number_format($stats['categories']) }}</strong>
            <small>تصنيفات المتجر</small>
        </div>

        <div class="lux-stat">
            <span>رسائل التواصل</span>
            <strong>{{ number_format($stats['messages']) }}</strong>
            <small>إجمالي الرسائل</small>
        </div>
    </section>

    {{-- Analytics --}}
    <section class="lux-analytics">
        <div class="lux-section-heading">
            <div>
                <span class="lux-overline">BUSINESS ANALYTICS</span>
                <h2>تحليل أداء المتجر</h2>
            </div>
            <span class="lux-section-note">آخر ستة أشهر</span>
        </div>

        <div class="lux-chart-grid">
            <div class="lux-chart-box">
                <div class="lux-chart-title">
                    <h3>المبيعات الشهرية</h3>
                    <span>القيمة بالريال اليمني</span>
                </div>
                <div class="lux-chart-area">
                    <canvas id="luxSalesChart"></canvas>
                </div>
            </div>

            <div class="lux-chart-box lux-status-box">
                <div class="lux-chart-title">
                    <h3>حالة الطلبات</h3>
                    <span>توزيع الطلبات المسجلة</span>
                </div>
                <div class="lux-status-chart">
                    <canvas id="luxOrdersChart"></canvas>
                </div>
            </div>
        </div>
    </section>

    {{-- Top products --}}
    <section class="lux-section">
        <div class="lux-section-heading">
            <div>
                <span class="lux-overline">PRODUCT PERFORMANCE</span>
                <h2>المنتجات الأكثر طلبًا</h2>
            </div>
            <span class="lux-section-note">حسب إجمالي الكميات</span>
        </div>

        @if($topProducts->isNotEmpty())
            <div class="lux-table-wrap">
                <table class="lux-table">
                    <thead>
                        <tr>
                            <th>الترتيب</th>
                            <th>اسم المنتج</th>
                            <th>الكمية المطلوبة</th>
                            <th>إجمالي القيمة</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($topProducts as $index => $product)
                            <tr>
                                <td class="lux-rank">
                                    {{ str_pad($index + 1, 2, '0', STR_PAD_LEFT) }}
                                </td>
                                <td class="lux-product-name">
                                    {{ $product->product_name }}
                                </td>
                                <td>{{ number_format($product->total_quantity) }}</td>
                                <td class="lux-money">
                                    {{ number_format($product->total_sales, 0) }} ر.ي
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="lux-empty">لا توجد بيانات طلبات لعرضها حاليًا.</p>
        @endif
    </section>

    {{-- Latest orders --}}
    <section class="lux-section lux-latest">
        <div class="lux-section-heading">
            <div>
                <span class="lux-overline">RECENT ACTIVITY</span>
                <h2>أحدث الطلبات</h2>
            </div>

            <a href="{{ route('admin.orders.index') }}" class="lux-text-link">
                جميع الطلبات <span>←</span>
            </a>
        </div>

        @if($latestOrders->isNotEmpty())
            <div class="lux-table-wrap">
                <table class="lux-table">
                    <thead>
                        <tr>
                            <th>رقم الطلب</th>
                            <th>العميل</th>
                            <th>تاريخ الطلب</th>
                            <th>قيمة الطلب</th>
                            <th>حالة الطلب</th>
                            <th>الدفع</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach($latestOrders as $order)
                            <tr>
                                <td class="lux-order-number">
                                    {{ $order->order_number }}
                                </td>

                                <td>{{ $order->user?->name ?? 'غير معروف' }}</td>

                                <td>{{ $order->created_at?->format('d/m/Y') }}</td>

                                <td class="lux-money">
                                    {{ number_format($order->total_amount, 0) }} ر.ي
                                </td>

                                <td>
                                    <span class="lux-status {{ $statusClasses[$order->order_status] ?? 'default' }}">
                                        {{ $statusLabels[$order->order_status] ?? $order->order_status }}
                                    </span>
                                </td>

                                <td>
                                    <span class="lux-payment {{ $order->payment_status === 'paid' ? 'paid' : 'unpaid' }}">
                                        {{ $order->payment_status === 'paid' ? 'مدفوع' : 'غير مدفوع' }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="lux-empty">لا توجد طلبات مسجلة حتى الآن.</p>
        @endif
    </section>

</div>
@endsection

@push('styles')
<style>
.lux-dashboard {
    --wine: #5F1B27;
    --ivory: #F4EEE7;
    --paper: #FFFFFF;
    --ink: #343034;
    --muted: #827A78;
    --line: #E8DFD8;
    direction: rtl;
    color: var(--ink);
    width: 100%;
    font-family: 'Alexandria', sans-serif;
}

.lux-dashboard * {
    box-sizing: border-box;
}

.lux-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
    margin-bottom: 28px;
    gap: 20px;
}

.lux-overline {
    display: block;
    color: #9A8582;
    font-family: 'Inter', sans-serif;
    font-size: 10px;
    letter-spacing: 1.8px;
    margin-bottom: 12px;
}

.lux-header h1 {
    font-size: 27px;
    font-weight: 700;
    margin: 0 0 9px;
    color: var(--ink);
}

.lux-header p {
    font-size: 12px;
    color: var(--muted);
    margin: 0;
}

.lux-header-date {
    display: flex;
    flex-direction: column;
    gap: 7px;
    text-align: left;
}

.lux-header-date span {
    font-size: 10px;
    color: var(--muted);
}

.lux-header-date strong {
    font-size: 13px;
    font-family: 'Inter', sans-serif;
    color: var(--wine);
}

.lux-revenue {
    background: var(--wine);
    color: white;
    padding: 27px 32px 22px;
    margin-bottom: 22px;
}

.lux-revenue-label,
.lux-revenue-bottom {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
}

.lux-revenue-label > span:first-child {
    font-size: 12px;
    color: #F4EEE7;
}

.lux-revenue-period {
    color: #D8C2BF;
    font-size: 10px;
}

.lux-revenue-number {
    font-family: 'Inter', sans-serif;
    font-size: clamp(34px, 5vw, 48px);
    font-weight: 600;
    letter-spacing: -1.5px;
    margin: 16px 0 22px;
}

.lux-revenue-number small {
    font-family: 'Alexandria', sans-serif;
    font-size: 12px;
    font-weight: 400;
    letter-spacing: 0;
}

.lux-revenue-bottom {
    border-top: 1px solid rgba(255,255,255,.18);
    padding-top: 13px;
    font-size: 9px;
    color: #D8C2BF;
}

.lux-statistics {
    display: grid;
    grid-template-columns: repeat(7, minmax(0, 1fr));
    background: white;
    border: 1px solid var(--line);
    margin-bottom: 42px;
}

.lux-stat {
    padding: 19px 15px;
    min-width: 0;
    border-left: 1px solid var(--line);
}

.lux-stat:last-child {
    border-left: 0;
}

.lux-stat > span {
    display: block;
    color: var(--muted);
    font-size: 10px;
    min-height: 25px;
}

.lux-stat strong {
    display: block;
    font-family: 'Inter', sans-serif;
    font-size: 25px;
    font-weight: 600;
    color: var(--wine);
    margin: 9px 0;
}

.lux-stat small {
    display: block;
    color: #A49B98;
    font-size: 9px;
}

.lux-section {
    margin-bottom: 42px;
}

.lux-section-heading {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    gap: 20px;
    margin-bottom: 19px;
}

.lux-section-heading .lux-overline {
    margin-bottom: 7px;
}

.lux-section-heading h2 {
    font-size: 17px;
    font-weight: 700;
    margin: 0;
    color: var(--ink);
}

.lux-section-note {
    color: var(--muted);
    font-size: 10px;
}

.lux-chart-grid {
    display: grid;
    grid-template-columns: minmax(0, 1.7fr) minmax(260px, 1fr);
    gap: 20px;
}

.lux-chart-box {
    background: white;
    border: 1px solid var(--line);
    padding: 22px;
    min-width: 0;
}

.lux-chart-title {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    margin-bottom: 22px;
}

.lux-chart-title h3 {
    font-size: 12px;
    font-weight: 700;
    margin: 0;
}

.lux-chart-title span {
    font-size: 9px;
    color: var(--muted);
}

.lux-chart-area {
    height: 260px;
    position: relative;
}

.lux-status-chart {
    position: relative;
    height: 260px;
    max-width: 340px;
    margin: auto;
}

.lux-table-wrap {
    width: 100%;
    overflow-x: auto;
    background: white;
    border: 1px solid var(--line);
}

.lux-table {
    width: 100%;
    border-collapse: collapse;
    text-align: right;
    min-width: 680px;
}

.lux-table th {
    background: #F8F6F2;
    color: #746B69;
    font-size: 10px;
    font-weight: 600;
    padding: 16px 19px;
    white-space: nowrap;
}

.lux-table td {
    padding: 17px 19px;
    font-size: 11px;
    color: #514B4D;
    border-bottom: 1px solid #F0EBE7;
    white-space: nowrap;
}

.lux-table tbody tr:last-child td {
    border-bottom: 0;
}

.lux-table tbody tr:hover {
    background: #FCFAF8;
}

.lux-rank {
    color: #A58B86 !important;
    font-family: 'Inter', sans-serif;
}

.lux-product-name {
    font-weight: 600;
    color: var(--ink) !important;
}

.lux-money {
    font-family: 'Inter', sans-serif;
    font-weight: 600;
    color: var(--wine) !important;
}

.lux-order-number {
    color: var(--wine) !important;
    font-family: 'Inter', sans-serif;
    font-weight: 600;
}

.lux-status,
.lux-payment {
    display: inline-block;
    font-size: 9px;
    padding: 6px 9px;
    border: 1px solid var(--line);
    color: #675D5E;
    background: #F8F6F2;
}

.lux-status.pending,
.lux-payment.unpaid {
    color: #80652F;
    background: #F8F4EA;
    border-color: #EAE0C8;
}

.lux-status.completed,
.lux-status.ready,
.lux-payment.paid {
    color: #46644F;
    background: #F0F4EF;
    border-color: #DCE7DA;
}

.lux-status.cancelled {
    color: var(--wine);
    background: #F5EDEF;
    border-color: #E9D8DA;
}

.lux-status.confirmed,
.lux-status.preparing {
    color: #665B69;
    background: #F3F0F3;
    border-color: #E6DEE6;
}

.lux-status.default {
    color: var(--ink);
}

.lux-text-link {
    color: var(--wine);
    text-decoration: none;
    font-size: 11px;
    font-weight: 600;
}

.lux-text-link span {
    margin-right: 5px;
}

.lux-text-link:hover {
    text-decoration: underline;
}

.lux-empty {
    background: white;
    border: 1px solid var(--line);
    padding: 30px;
    text-align: center;
    font-size: 12px;
    color: var(--muted);
    margin: 0;
}

@media (max-width: 1250px) {
    .lux-statistics {
        grid-template-columns: repeat(4, minmax(0, 1fr));
    }

    .lux-stat:nth-child(4) {
        border-left: 0;
    }

    .lux-stat:nth-child(n+5) {
        border-top: 1px solid var(--line);
    }
}

@media (max-width: 850px) {
    .lux-chart-grid {
        grid-template-columns: 1fr;
    }

    .lux-statistics {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .lux-stat {
        border-top: 1px solid var(--line);
    }

    .lux-stat:nth-child(odd) {
        border-left: 1px solid var(--line);
    }

    .lux-stat:nth-child(even) {
        border-left: 0;
    }
}

@media (max-width: 520px) {
    .lux-header {
        align-items: flex-start;
    }

    .lux-header h1 {
        font-size: 22px;
    }

    .lux-revenue {
        padding: 22px 18px;
    }

    .lux-revenue-period {
        display: none;
    }

    .lux-section-heading {
        align-items: flex-start;
        flex-direction: column;
    }

    .lux-stat {
        padding: 15px 12px;
    }
}
</style>
@endpush
@push('scripts')

<script>
document.addEventListener('DOMContentLoaded', function () {
const Chart = window.Chart;

if (!Chart) {
    console.error('Chart.js لم يتم تحميلها من Vite');
    return;
}
    Chart.defaults.font.family = "'Alexandria', sans-serif";
    Chart.defaults.font.size = 10;
    Chart.defaults.color = '#827A78';

    const hasSalesData = @json($hasSalesData);
    const hasOrderData = @json($hasOrderData);

    // إضافة رسائل توضيحية داخل الرسوم عند عدم وجود بيانات
    const emptyMessagePlugin = {
        id: 'emptyMessage',

        afterDraw(chart) {
            if (chart.config.options.plugins.emptyMessage?.enabled !== true) {
                return;
            }

            const { ctx, chartArea } = chart;
            if (!chartArea) return;

            const centerX = (chartArea.left + chartArea.right) / 2;
            const centerY = (chartArea.top + chartArea.bottom) / 2;

            ctx.save();
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            ctx.fillStyle = '#9A908D';
            ctx.font = "12px 'Alexandria', sans-serif";
            ctx.fillText('لا توجد بيانات مسجلة بعد', centerX, centerY);
            ctx.restore();
        }
    };

    Chart.register(emptyMessagePlugin);

    // رسم المبيعات
    const salesCanvas = document.getElementById('luxSalesChart');

    if (salesCanvas) {
        new Chart(salesCanvas, {
            type: 'line',

            data: {
                labels: @json($monthlySales['labels']),

                datasets: [{
                    data: @json($monthlySales['values']),
                    borderColor: '#5F1B27',
                    backgroundColor: 'rgba(95,27,39,.07)',
                    borderWidth: 2,
                    fill: true,
                    tension: .3,
                    pointRadius: hasSalesData ? 3 : 0,
                    pointHoverRadius: 5,
                    pointBackgroundColor: '#5F1B27',
                    spanGaps: true
                }]
            },

            options: {
                responsive: true,
                maintainAspectRatio: false,

                plugins: {
                    legend: {
                        display: false
                    },

                    emptyMessage: {
                        enabled: !hasSalesData
                    },

                    tooltip: {
                        enabled: hasSalesData,
                        rtl: true,
                        callbacks: {
                            label: context =>
                                Number(context.raw).toLocaleString('en-US') + ' ر.ي'
                        }
                    }
                },

                scales: {
                    x: {
                        grid: {
                            display: false
                        },
                        border: {
                            display: false
                        }
                    },

                    y: {
                        beginAtZero: true,
                        suggestedMax: 1,

                        grid: {
                            color: '#F0EBE7'
                        },

                        border: {
                            display: false
                        },

                        ticks: {
                            callback: value =>
                                Number(value).toLocaleString('en-US')
                        }
                    }
                }
            }
        });
    }

    // رسم حالات الطلبات
    const ordersCanvas = document.getElementById('luxOrdersChart');

    if (ordersCanvas) {
        const orderValues = @json($orderStatuses['values']);

        new Chart(ordersCanvas, {
            type: 'doughnut',

            data: {
                labels: @json($orderStatuses['labels']),

                datasets: [{
                    data: hasOrderData ? orderValues : [1],

                    backgroundColor: hasOrderData
                        ? [
                            '#5F1B27',
                            '#92736F',
                            '#B69B91',
                            '#D2BDB0',
                            '#8C9A88',
                            '#C9C1BB'
                        ]
                        : ['#EAE4DF'],

                    borderWidth: 2,
                    borderColor: '#FFFFFF',
                    hoverOffset: 4
                }]
            },

            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '73%',

                plugins: {
                    emptyMessage: {
                        enabled: !hasOrderData
                    },

                    tooltip: {
                        enabled: hasOrderData
                    },

                    legend: {
                        display: hasOrderData,
                        position: 'bottom',
                        rtl: true,

                        labels: {
                            usePointStyle: true,
                            pointStyle: 'circle',
                            padding: 15,
                            boxWidth: 7
                        }
                    }
                }
            }
        });
    }
});
</script>
@endpush
