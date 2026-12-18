@extends('admin.layouts.app')
@section('title', 'Detail Pesanan #' . $order->order_code)
@section('breadcrumb', 'Operasional / Pesanan / Detail')

@section('content')
<div class="page-header">
    <div>
        <a href="{{ route('admin.orders.index') }}" class="text-sm text-zinc-500 hover:text-zinc-700 inline-flex items-center gap-1 mb-1">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            Kembali ke Daftar Pesanan
        </a>
        <h2 class="page-title">Pesanan <span class="font-mono text-amber-600">{{ $order->order_code }}</span></h2>
    </div>
    <div class="flex flex-wrap gap-2" x-data>
        @if($order->payment_status === 'unpaid')
        <form method="POST" action="{{ route('admin.orders.confirm-payment', $order) }}">
            @csrf
            <button class="btn btn-success" onclick="return confirm('Konfirmasi pembayaran pesanan ini?')">Konfirmasi Bayar</button>
        </form>
        @endif

        @if(!in_array($order->status, ['delivered','cancelled','returned']))
        <div x-data="{ open: false }" class="relative">
            <button @click="open = !open" class="btn btn-primary">Ubah Status</button>
            <div x-show="open" @click.outside="open = false" x-cloak
                 class="absolute right-0 mt-2 w-44 bg-white border border-zinc-200 rounded-xl shadow-lg py-1 z-10">
                @foreach(['confirmed'=>'Konfirmasi','processing'=>'Proses','shipped'=>'Kirim','delivered'=>'Diterima','cancelled'=>'Batalkan'] as $val => $label)
                @if($val !== $order->status)
                <form method="POST" action="{{ route('admin.orders.status', $order) }}">
                    @csrf
                    <input type="hidden" name="status" value="{{ $val }}">
                    <button type="submit" class="w-full text-left px-4 py-2 text-sm text-zinc-700 hover:bg-zinc-50 transition-colors">{{ $label }}</button>
                </form>
                @endif
                @endforeach
            </div>
        </div>
        @endif
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    <div class="lg:col-span-2 space-y-5">

        {{-- Item Pesanan --}}
        <div class="card">
            <div class="card-header">
                <h3 class="font-semibold text-zinc-800">Item Pesanan</h3>
                @include('admin.partials.order-status', ['status' => $order->status])
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Produk</th>
                            <th>SKU</th>
                            <th class="text-center">Qty</th>
                            <th class="text-right">Harga Satuan</th>
                            <th class="text-right">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($order->items as $item)
                        <tr>
                            <td>
                                <p class="font-medium text-zinc-800">{{ $item->product_name }}</p>
                                @if($item->product)
                                <p class="text-xs text-zinc-400">{{ $item->product->brand }}</p>
                                @endif
                            </td>
                            <td class="font-mono text-xs text-zinc-500">{{ $item->product_sku ?? '-' }}</td>
                            <td class="text-center font-medium">{{ $item->quantity }}</td>
                            <td class="text-right text-zinc-600">Rp {{ number_format($item->unit_price,0,',','.') }}</td>
                            <td class="text-right font-semibold text-zinc-800">Rp {{ number_format($item->subtotal,0,',','.') }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="border-t-2 border-zinc-200">
                        <tr>
                            <td colspan="4" class="px-4 py-2 text-xs text-zinc-500">Subtotal</td>
                            <td class="px-4 py-2 text-right text-sm text-zinc-700">Rp {{ number_format($order->subtotal,0,',','.') }}</td>
                        </tr>
                        @if($order->discount_amount > 0)
                        <tr>
                            <td colspan="4" class="px-4 py-1 text-xs text-zinc-500">Diskon voucher <span class="font-mono text-zinc-600">{{ $order->voucher_code }}</span></td>
                            <td class="px-4 py-1 text-right text-sm text-emerald-600">-Rp {{ number_format($order->discount_amount,0,',','.') }}</td>
                        </tr>
                        @endif
                        @if($order->delivery_fee > 0)
                        <tr>
                            <td colspan="4" class="px-4 py-1 text-xs text-zinc-500">Ongkos kirim</td>
                            <td class="px-4 py-1 text-right text-sm text-zinc-700">Rp {{ number_format($order->delivery_fee,0,',','.') }}</td>
                        </tr>
                        @endif
                        <tr>
                            <td colspan="4" class="px-4 py-3 text-sm font-bold text-zinc-800">Total</td>
                            <td class="px-4 py-3 text-right text-base font-bold text-zinc-900">Rp {{ number_format($order->total_amount,0,',','.') }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        {{-- Bukti Bayar --}}
        @if($order->payment_proof)
        <div class="card">
            <div class="card-header">
                <h3 class="font-semibold text-zinc-800">Bukti Pembayaran</h3>
            </div>
            <div class="card-body">
                <a href="{{ asset('storage/'.$order->payment_proof) }}" target="_blank">
                    <img src="{{ asset('storage/'.$order->payment_proof) }}" alt="Bukti Bayar"
                         class="max-h-72 rounded-xl border border-zinc-200 object-contain">
                </a>
                <p class="text-xs text-zinc-400 mt-2">Klik untuk memperbesar</p>
            </div>
        </div>
        @endif
    </div>

    <div class="space-y-5">
        {{-- Customer --}}
        <div class="card">
            <div class="card-header"><h3 class="font-semibold text-zinc-800">Customer</h3></div>
            <div class="card-body space-y-2">
                <p class="font-semibold text-zinc-800">{{ $order->customer?->name }}</p>
                <p class="text-sm text-zinc-500">{{ $order->customer?->phone }}</p>
                <a href="{{ route('admin.users.show', $order->customer) }}" class="btn btn-secondary btn-sm w-full justify-center mt-2">Lihat Profil</a>
            </div>
        </div>

        {{-- Info Pengiriman --}}
        <div class="card">
            <div class="card-header"><h3 class="font-semibold text-zinc-800">Pengiriman</h3></div>
            <div class="card-body space-y-3">
                <div>
                    <p class="text-xs text-zinc-400">Jenis</p>
                    <p class="text-sm font-medium text-zinc-700 capitalize">{{ $order->delivery_type == 'pickup' ? 'Ambil Langsung' : 'Dikirim ke alamat' }}</p>
                </div>
                @if($order->delivery_address)
                <div>
                    <p class="text-xs text-zinc-400">Alamat</p>
                    <p class="text-sm text-zinc-700">{{ $order->delivery_address }}</p>
                </div>
                @endif
            </div>
        </div>

        {{-- Pembayaran --}}
        <div class="card">
            <div class="card-header"><h3 class="font-semibold text-zinc-800">Pembayaran</h3></div>
            <div class="card-body space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs text-zinc-400">Status</span>
                    @include('admin.partials.payment-status', ['status' => $order->payment_status])
                </div>
                @if($order->payment_method)
                <div class="flex items-center justify-between">
                    <span class="text-xs text-zinc-400">Metode</span>
                    <span class="text-sm font-medium text-zinc-700 uppercase">{{ $order->payment_method }}</span>
                </div>
                @endif
                @if($order->paid_at)
                <div class="flex items-center justify-between">
                    <span class="text-xs text-zinc-400">Waktu Bayar</span>
                    <span class="text-xs text-zinc-500">{{ $order->paid_at->isoFormat('D MMM Y, HH:mm') }}</span>
                </div>
                @endif
            </div>
        </div>

        {{-- Timeline --}}
        <div class="card">
            <div class="card-header"><h3 class="font-semibold text-zinc-800">Timeline</h3></div>
            <div class="card-body">
                <div class="space-y-3">
                    <div class="flex gap-3">
                        <div class="w-2 h-2 rounded-full bg-zinc-300 mt-1.5 flex-shrink-0"></div>
                        <div>
                            <p class="text-xs font-medium text-zinc-700">Pesanan dibuat</p>
                            <p class="text-xs text-zinc-400">{{ $order->created_at->isoFormat('D MMM Y, HH:mm') }}</p>
                        </div>
                    </div>
                    @if($order->paid_at)
                    <div class="flex gap-3">
                        <div class="w-2 h-2 rounded-full bg-emerald-400 mt-1.5 flex-shrink-0"></div>
                        <div>
                            <p class="text-xs font-medium text-zinc-700">Pembayaran dikonfirmasi</p>
                            <p class="text-xs text-zinc-400">{{ $order->paid_at->isoFormat('D MMM Y, HH:mm') }}</p>
                        </div>
                    </div>
                    @endif
                    @if($order->shipped_at)
                    <div class="flex gap-3">
                        <div class="w-2 h-2 rounded-full bg-blue-400 mt-1.5 flex-shrink-0"></div>
                        <div>
                            <p class="text-xs font-medium text-zinc-700">Dikirim</p>
                            <p class="text-xs text-zinc-400">{{ $order->shipped_at->isoFormat('D MMM Y, HH:mm') }}</p>
                        </div>
                    </div>
                    @endif
                    @if($order->delivered_at)
                    <div class="flex gap-3">
                        <div class="w-2 h-2 rounded-full bg-emerald-500 mt-1.5 flex-shrink-0"></div>
                        <div>
                            <p class="text-xs font-medium text-zinc-700">Diterima customer</p>
                            <p class="text-xs text-zinc-400">{{ $order->delivered_at->isoFormat('D MMM Y, HH:mm') }}</p>
                        </div>
                    </div>
                    @endif
                    @if($order->cancelled_at)
                    <div class="flex gap-3">
                        <div class="w-2 h-2 rounded-full bg-red-400 mt-1.5 flex-shrink-0"></div>
                        <div>
                            <p class="text-xs font-medium text-zinc-700">Dibatalkan</p>
                            <p class="text-xs text-zinc-400">{{ $order->cancelled_at->isoFormat('D MMM Y, HH:mm') }}</p>
                        </div>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
