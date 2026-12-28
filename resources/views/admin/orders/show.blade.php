
@extends('layouts.admin')

@section('title', 'تفاصيل الطلب')
@section('page-title', 'تفاصيل الطلب')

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

<div class="orders-page orders-details-page">

    <div class="orders-details-heading">
        <div>
            <a href="{{ route('admin.orders.index') }}" class="orders-back-link">
                العودة إلى الطلبات
            </a>
            <h2>طلب #{{ $order->order_number }}</h2>
            <p>تم إنشاء الطلب في {{ $order->created_at->format('Y/m/d - h:i A') }}</p>
        </div>

        <span class="orders-status status-{{ $order->order_status }}">
            {{ $statusLabels[$order->order_status] ?? $order->order_status }}
        </span>
    </div>

    <div class="orders-details-layout">

        <main class="orders-details-main">

            <section class="orders-panel">
                <div class="orders-panel-heading">
                    <h3>عناصر الطلب</h3>
                    <span>{{ $order->items->count() }} عناصر</span>
                </div>

                @forelse($order->items as $item)
                    <div class="orders-item">
                        <div class="orders-item-info">
                            <strong>{{ $item->product_name }}</strong>
                            <span>
                                {{ $item->product_type === 'bouquet' ? 'باقة جاهزة' : ($item->product_type === 'single' ? 'زهرة مفردة' : $item->product_type) }}
                            </span>
                        </div>

                        <div class="orders-item-numbers">
                            <span>الكمية: {{ $item->quantity }}</span>
                            <strong>{{ number_format((float) $item->subtotal, 2) }}</strong>
                        </div>
                    </div>

                    @if($item->components->isNotEmpty())
                        <div class="orders-components">
                            <h4>مكونات الباقة المخصصة</h4>

                            <div class="orders-components-table">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>الزهرة</th>
                                            <th>اللون</th>
                                            <th>الحجم</th>
                                            <th>الكمية</th>
                                            <th>السعر</th>
                                            <th>الإجمالي</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($item->components as $component)
                                            <tr>
                                                <td>{{ $component->flower_name }}</td>
                                                <td>{{ $component->color_name }}</td>
                                                <td>{{ $component->size_name }}</td>
                                                <td>{{ $component->quantity }}</td>
                                                <td>{{ number_format((float) $component->unit_price, 2) }}</td>
                                                <td>{{ number_format((float) $component->subtotal, 2) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif

                    @if($item->wrapping_type_name || $item->wrapping_color_name)
                        <div class="orders-wrapping">
                            <strong>تفاصيل التغليف</strong>
                            <span>النوع: {{ $item->wrapping_type_name ?? '—' }}</span>
                            <span>اللون: {{ $item->wrapping_color_name ?? '—' }}</span>
                            <span>السعر: {{ number_format((float) ($item->wrapping_price ?? 0), 2) }}</span>
                        </div>
                    @endif

                @empty
                    <div class="orders-empty">
                        <p>لا توجد عناصر مسجلة لهذا الطلب.</p>
                    </div>
                @endforelse
            </section>

            <section class="orders-panel">
                <div class="orders-panel-heading">
                    <h3>ملخص المبلغ</h3>
                </div>

                <div class="orders-summary-row">
                    <span>إجمالي الطلب</span>
                    <strong>{{ number_format((float) $order->total_amount, 2) }}</strong>
                </div>

                <div class="orders-summary-row">
                    <span>طريقة الدفع</span>
                    <strong>{{ $order->payment_method === 'cash' ? 'نقدًا' : $order->payment_method }}</strong>
                </div>

                <div class="orders-summary-row">
                    <span>طريقة الاستلام</span>
                    <strong>{{ $order->fulfillment_type === 'pickup' ? 'الاستلام من المتجر' : $order->fulfillment_type }}</strong>
                </div>
            </section>

            @if($order->customer_note)
                <section class="orders-panel">
                    <div class="orders-panel-heading">
                        <h3>ملاحظة العميل</h3>
                    </div>
                    <p class="orders-customer-note">{{ $order->customer_note }}</p>
                </section>
            @endif

        </main>

        <aside class="orders-details-side">

            <section class="orders-panel">
                <div class="orders-panel-heading">
                    <h3>بيانات العميل</h3>
                </div>

                <div class="orders-customer-details">
                    <strong>{{ $order->user?->name ?? 'عميل غير متاح' }}</strong>
                    <span>{{ $order->user?->email ?? '—' }}</span>
                </div>
            </section>

            <section class="orders-panel">
                <div class="orders-panel-heading">
                    <h3>تحديث حالة الطلب</h3>
                </div>

                <form method="POST"
                      action="{{ route('admin.orders.update', $order) }}"
                      class="orders-update-form">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="order_status">حالة الطلب</label>
                        <select name="order_status" id="order_status" required>
                            @foreach($statusLabels as $value => $label)
                                <option value="{{ $value }}"
                                    @selected(old('order_status', $order->order_status) === $value)>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                        @error('order_status')
                            <small class="orders-error">{{ $message }}</small>
                        @enderror
                    </div>

                    <div>
                        <label for="payment_status">حالة الدفع</label>
                        <select name="payment_status" id="payment_status" required>
                            @foreach($paymentLabels as $value => $label)
                                <option value="{{ $value }}"
                                    @selected(old('payment_status', $order->payment_status) === $value)>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                        @error('payment_status')
                            <small class="orders-error">{{ $message }}</small>
                        @enderror
                    </div>

                    <button type="submit" class="orders-primary-btn orders-save-btn">
                        حفظ التغييرات
                    </button>
                </form>
            </section>

            <section class="orders-panel">
                <div class="orders-panel-heading">
                    <h3>معلومات إضافية</h3>
                </div>

                <div class="orders-summary-row">
                    <span>رقم الطلب</span>
                    <strong>#{{ $order->order_number }}</strong>
                </div>
                <div class="orders-summary-row">
                    <span>تاريخ الإنشاء</span>
                    <strong>{{ $order->created_at->format('Y/m/d') }}</strong>
                </div>
                <div class="orders-summary-row">
                    <span>آخر تحديث</span>
                    <strong>{{ $order->updated_at->format('Y/m/d') }}</strong>
                </div>
            </section>

        </aside>
    </div>
</div>
@endsection
