
@extends('layouts.admin')

@section('title', 'إدارة الطلبات')
@section('page-title', 'إدارة الطلبات')

@section('content')
@php
    $statusLabels = [
        'pending' => 'قيد الانتظار',
        'confirmed' => 'تم التأكيد',
        'preparing' => 'قيد التجهيز',
        'ready' => 'جاهز للاستلام',
        'completed' => 'مكتمل',
        'cancelled' => 'ملغي',
    ];

    $paymentLabels = [
        'unpaid' => 'غير مدفوع',
        'paid' => 'مدفوع',
    ];
@endphp

<div class="orders-page">

    <div class="orders-heading">
        <div>
            <h2>الطلبات</h2>
            <p>متابعة طلبات العملاء وإدارة مراحل تنفيذها.</p>
        </div>

        <div class="orders-total">
            <span>إجمالي الطلبات</span>
            <strong>{{ number_format($statistics['total']) }}</strong>
        </div>
    </div>

    <div class="orders-stats">
        <div class="orders-stat">
            <span>جميع الطلبات</span>
            <strong>{{ number_format($statistics['total']) }}</strong>
        </div>
        <div class="orders-stat">
            <span>قيد الانتظار</span>
            <strong>{{ number_format($statistics['pending']) }}</strong>
        </div>
        <div class="orders-stat">
            <span>قيد التجهيز</span>
            <strong>{{ number_format($statistics['preparing']) }}</strong>
        </div>
        <div class="orders-stat">
            <span>مكتملة</span>
            <strong>{{ number_format($statistics['completed']) }}</strong>
        </div>
    </div>

    <form method="GET" action="{{ route('admin.orders.index') }}" class="orders-filters">
        <div class="orders-search">
            <label for="orders-search">البحث</label>
            <input
                id="orders-search"
                type="search"
                name="search"
                value="{{ $filters['search'] ?? '' }}"
                placeholder="رقم الطلب أو اسم العميل أو بريده"
            >
        </div>

        <div>
            <label for="order-status-filter">حالة الطلب</label>
            <select name="order_status" id="order-status-filter">
                <option value="">جميع الحالات</option>
                @foreach($statusLabels as $value => $label)
                    <option value="{{ $value }}"
                        @selected(($filters['order_status'] ?? '') === $value)>
                        {{ $label }}
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="payment-status-filter">حالة الدفع</label>
            <select name="payment_status" id="payment-status-filter">
                <option value="">جميع الحالات</option>
                @foreach($paymentLabels as $value => $label)
                    <option value="{{ $value }}"
                        @selected(($filters['payment_status'] ?? '') === $value)>
                        {{ $label }}
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="date-from">من تاريخ</label>
            <input type="date" name="date_from" id="date-from"
                value="{{ $filters['date_from'] ?? '' }}">
        </div>

        <div>
            <label for="date-to">إلى تاريخ</label>
            <input type="date" name="date_to" id="date-to"
                value="{{ $filters['date_to'] ?? '' }}">
        </div>

        <div class="orders-filter-actions">
            <button type="submit" class="orders-primary-btn">تطبيق</button>
            <a href="{{ route('admin.orders.index') }}" class="orders-reset-btn">إعادة ضبط</a>
        </div>
    </form>

    <div class="orders-table-wrap">
        @if($orders->isNotEmpty())
            <table class="orders-table">
                <thead>
                    <tr>
                        <th>رقم الطلب</th>
                        <th>العميل</th>
                        <th>تاريخ الطلب</th>
                        <th>الإجمالي</th>
                        <th>حالة الطلب</th>
                        <th>الدفع</th>
                        <th>التفاصيل</th>
                    </tr>
                </thead>

                <tbody>
                    @foreach($orders as $order)
                        <tr>
                            <td>
                                <span class="orders-number">
                                    #{{ $order->order_number }}
                                </span>
                            </td>

                            <td>
                                <div class="orders-customer">
                                    <strong>{{ $order->user?->name ?? 'عميل غير متاح' }}</strong>
                                    <span>{{ $order->user?->email ?? '—' }}</span>
                                </div>
                            </td>

                            <td>
                                <div class="orders-date">
                                    {{ $order->created_at->format('Y/m/d') }}
                                    <span>{{ $order->created_at->format('h:i A') }}</span>
                                </div>
                            </td>

                            <td class="orders-amount">
                                {{ number_format((float) $order->total_amount, 2) }}
                            </td>

                            <td>
                                <span class="orders-status status-{{ $order->order_status }}">
                                    {{ $statusLabels[$order->order_status] ?? $order->order_status }}
                                </span>
                            </td>

                            <td>
                                <span class="orders-payment payment-{{ $order->payment_status }}">
                                    {{ $paymentLabels[$order->payment_status] ?? $order->payment_status }}
                                </span>
                            </td>

                            <td>
                                <a href="{{ route('admin.orders.show', $order) }}"
                                   class="orders-view-btn">
                                    عرض التفاصيل
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <div class="orders-pagination">
                <span>
                    عرض {{ $orders->firstItem() }}–{{ $orders->lastItem() }}
                    من {{ $orders->total() }} طلب
                </span>
                {{ $orders->links() }}
            </div>
        @else
            <div class="orders-empty">
                <h3>لا توجد طلبات مطابقة</h3>
                <p>لم يتم العثور على طلبات وفق معايير البحث المحددة.</p>
                @if(request()->hasAny(['search', 'order_status', 'payment_status', 'date_from', 'date_to']))
                    <a href="{{ route('admin.orders.index') }}">عرض جميع الطلبات</a>
                @endif
            </div>
        @endif
    </div>
</div>
@endsection
