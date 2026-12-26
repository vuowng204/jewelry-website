@extends('layouts.layoutmaster')

@section('title', 'Chi tiết đơn hàng #'.$order->order_code.' | Luna Jewelry')

@section('content')
    @php
        $statusEnum = \App\Enum\OrderStatus::tryFrom($order->status);
        $paymentStatusEnum = \App\Enum\PaymentStatus::tryFrom($order->payment_status);
        $paymentMethodEnum = \App\Enum\PaymentMethod::tryFrom($order->payment_method);

        $badgeClasses = [
            'warning' => 'bg-amber-100 text-amber-800',
            'info' => 'bg-sky-100 text-sky-700',
            'primary' => 'bg-purple-100 text-purple-700',
            'success' => 'bg-emerald-100 text-emerald-700',
            'danger' => 'bg-rose-100 text-rose-700',
            'gray' => 'bg-stone-200 text-stone-700',
        ];
        $statusClass = $badgeClasses[$statusEnum?->getColor() ?? 'gray'] ?? 'bg-stone-100 text-stone-700';
        $paymentClass = $badgeClasses[$paymentStatusEnum?->getColor() ?? 'gray'] ?? 'bg-stone-100 text-stone-700';
    @endphp

    <div class="border-b border-[#efebe4] bg-[#f8f6f2] px-5 py-8 sm:py-10">
        <div class="mx-auto flex max-w-5xl flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <a href="{{ route('profile.edit') }}#recent-orders-card" class="text-xs font-medium uppercase tracking-[0.12em] text-[#756e65] hover:text-[#b89762]">
                    ← Quay lại tài khoản
                </a>
                <h1 class="mt-2 font-storefront-heading text-2xl font-medium text-[#1c1714] sm:text-3xl">
                    Đơn hàng #{{ $order->order_code }}
                </h1>
                <p class="mt-1 text-sm text-[#6e675e]">
                    Đặt lúc {{ $order->created_at?->format('d/m/Y H:i') }}
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center rounded-md px-3 py-1 text-xs font-medium {{ $statusClass }}">
                    {{ $statusEnum?->getLabel() ?? $order->status }}
                </span>
                <span class="inline-flex items-center rounded-md px-3 py-1 text-xs font-medium {{ $paymentClass }}">
                    {{ $paymentStatusEnum?->getLabel() ?? $order->payment_status }}
                </span>
            </div>
        </div>
    </div>

    <div class="bg-white">
        <div class="mx-auto grid max-w-5xl gap-8 px-5 py-9 lg:grid-cols-[minmax(0,1.4fr)_minmax(0,0.9fr)] lg:py-12">
            <section class="rounded-xl border border-[#e8e3db] bg-white p-6">
                <h2 class="border-b border-[#efebe4] pb-3 font-storefront-heading text-xl text-[#1f1d1a]">Sản phẩm đã đặt</h2>
                <ul class="divide-y divide-[#efebe4]">
                    @foreach ($order->items as $item)
                        <li class="flex items-center gap-4 py-4">
                            @if ($item->product_thumbnail)
                                <img src="{{ asset('storage/'.$item->product_thumbnail) }}" alt="{{ $item->product_name }}" class="h-16 w-16 shrink-0 rounded-md border border-[#e8e3db] object-cover">
                            @else
                                <div class="grid h-16 w-16 shrink-0 place-items-center rounded-md border border-[#e8e3db] bg-[#f8f6f2] text-xs text-[#9c958b]">Ảnh</div>
                            @endif
                            <div class="min-w-0 flex-1">
                                @if ($item->product && $item->product->category)
                                    <a href="{{ route('products.show', [$item->product->category->slug, $item->product->slug]) }}" class="font-storefront-heading text-base text-[#1f1d1a] hover:text-[#b89762]">
                                        {{ $item->product_name }}
                                    </a>
                                @else
                                    <p class="font-storefront-heading text-base text-[#1f1d1a]">{{ $item->product_name }}</p>
                                @endif
                                @if ($item->product_material)
                                    <p class="text-xs text-[#756e65]">Chất liệu: {{ $item->product_material }}</p>
                                @endif
                                <p class="mt-1 text-xs text-[#756e65]">
                                    {{ number_format((float) $item->unit_price, 0, ',', '.') }}đ × {{ $item->quantity }}
                                </p>
                            </div>
                            <strong class="shrink-0 text-sm text-[#9e7d47]">
                                {{ number_format((float) $item->line_total, 0, ',', '.') }}đ
                            </strong>
                        </li>
                    @endforeach
                </ul>

                <div class="mt-4 space-y-2 border-t border-[#efebe4] pt-4 text-sm">
                    <div class="flex justify-between text-[#6e675e]">
                        <span>Tạm tính</span>
                        <span>{{ number_format((float) $order->subtotal, 0, ',', '.') }}đ</span>
                    </div>
                    @if ((float) $order->discount_amount > 0)
                        <div class="flex justify-between text-emerald-700">
                            <span>Giảm giá</span>
                            <span>-{{ number_format((float) $order->discount_amount, 0, ',', '.') }}đ</span>
                        </div>
                    @endif
                    <div class="flex justify-between text-[#6e675e]">
                        <span>Phí vận chuyển</span>
                        <span>{{ number_format((float) $order->shipping_fee, 0, ',', '.') }}đ</span>
                    </div>
                    <div class="flex justify-between border-t border-[#efebe4] pt-2 text-base font-semibold text-[#1f1d1a]">
                        <span>Tổng cộng</span>
                        <span class="text-[#9e7d47]">{{ number_format((float) $order->total_amount, 0, ',', '.') }}đ</span>
                    </div>
                </div>
            </section>

            <aside class="flex flex-col gap-6">
                <section class="rounded-xl border border-[#e8e3db] bg-white p-6">
                    <h2 class="border-b border-[#efebe4] pb-3 font-storefront-heading text-xl text-[#1f1d1a]">Thông tin nhận hàng</h2>
                    <dl class="mt-4 space-y-2.5 text-sm">
                        <div>
                            <dt class="text-xs text-[#756e65]">Người nhận</dt>
                            <dd class="font-medium text-[#1f1d1a]">{{ $order->customer_name }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-[#756e65]">Số điện thoại</dt>
                            <dd class="text-[#1f1d1a]">{{ $order->customer_phone }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-[#756e65]">Địa chỉ</dt>
                            <dd class="text-[#1f1d1a]">{{ $order->customer_address }}</dd>
                        </div>
                        @if ($order->customer_note)
                            <div>
                                <dt class="text-xs text-[#756e65]">Ghi chú</dt>
                                <dd class="text-[#1f1d1a]">{{ $order->customer_note }}</dd>
                            </div>
                        @endif
                        <div>
                            <dt class="text-xs text-[#756e65]">Phương thức thanh toán</dt>
                            <dd class="font-medium text-[#1f1d1a]">{{ $paymentMethodEnum?->getLabel() ?? $order->payment_method }}</dd>
                        </div>
                    </dl>
                </section>

                @if ($order->payment_method === \App\Enum\PaymentMethod::BankTransfer->value && $order->payment_status !== \App\Enum\PaymentStatus::Paid->value && ($vietQrUrl = $order->vietQrUrl()))
                    <section class="rounded-xl border border-[#e8e3db] bg-[#faf8f4] p-6 text-center">
                        <h2 class="font-storefront-heading text-lg text-[#1f1d1a]">Thanh toán VietQR</h2>
                        <img src="{{ $vietQrUrl }}" alt="Mã VietQR đơn {{ $order->order_code }}" class="mx-auto mt-3 w-full max-w-52 rounded-md bg-white p-2 shadow-sm">
                        <p class="mt-3 text-xs text-[#6e675e]">
                            Số tiền: <strong class="text-[#1f1d1a]">{{ number_format((float) $order->total_amount, 0, ',', '.') }}đ</strong><br>
                            Nội dung CK: <strong class="text-[#1f1d1a]">{{ $order->order_code }}</strong>
                        </p>
                    </section>
                @endif

                @if ($order->canBeCancelledByCustomer())
                    <section class="rounded-xl border border-[#e8e3db] bg-white p-6" x-data="{ open: false }">
                        <button type="button" @click="open = !open" class="w-full rounded-md border border-rose-200 bg-rose-50 px-4 py-2.5 text-xs font-medium uppercase tracking-[0.12em] text-rose-700 transition hover:bg-rose-100">
                            Hủy đơn hàng
                        </button>
                        <form x-show="open" x-cloak method="POST" action="{{ route('orders.cancel', $order->order_code) }}" class="mt-4 flex flex-col gap-3">
                            @csrf
                            @method('PATCH')
                            <label for="cancel-reason-detail" class="text-xs text-[#6e675e]">Lý do hủy (không bắt buộc)</label>
                            <input id="cancel-reason-detail" type="text" name="cancel_reason" maxlength="255" class="w-full rounded-md border border-[#ddd7cd] bg-white px-3 py-2 text-sm text-[#1f1d1a] focus:border-[#b89762] focus:outline-none focus:ring-1 focus:ring-[#b89762]">
                            <button type="submit" class="bg-[#23201d] px-4 py-2.5 text-xs font-medium uppercase tracking-[0.12em] text-[#faf9f7] transition hover:bg-[#b89762]">
                                Xác nhận hủy
                            </button>
                        </form>
                    </section>
                @endif
            </aside>
        </div>
    </div>
@endsection
