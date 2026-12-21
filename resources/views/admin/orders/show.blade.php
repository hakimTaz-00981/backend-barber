@extends('admin.layouts.app')
@section('title', 'Detail Pesanan — #' . $order->order_code)
@section('breadcrumb', 'Operasional / Pesanan / Detail')

@section('content')
<div class="page-header">
    <div>
        <a href="{{ route('admin.orders.index') }}"
           class="text-sm text-zinc-500 hover:text-zinc-700 inline-flex items-center gap-1 mb-1">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
            Kembali ke Daftar Pesanan
        </a>
        <div class="flex items-center gap-3">
            <h2 class="page-title">Pesanan</h2>
            <span class="font-mono text-lg font-bold text-amber-600">{{ $order->order_code }}</span>
            @include('admin.partials.order-status', ['status' => $order->status])
        </div>
    </div>

    <div class="flex flex-wrap gap-2" x-data>
        {{-- Konfirmasi Pembayaran --}}
        @if($order->payment_status === 'unpaid' && !in_array($order->status, ['cancelled','returned']))
        <form method="POST" action="{{ route('admin.orders.confirm-payment', $order) }}">
            @csrf
            <button type="submit" class="btn btn-success"
                    data-confirm="Konfirmasi pembayaran pesanan ini?">
                Konfirmasi Pembayaran
            </button>
        </form>
        @endif

        {{-- Next Status --}}
        @php
            $nextStatuses = [
                'pending'    => ['confirmed' => 'Konfirmasi Pesanan'],
                'confirmed'  => ['processing' => 'Proses Pesanan'],
                'processing' => ['shipped' => 'Tandai Dikirim'],
                'shipped'    => ['delivered' => 'Tandai Diterima'],
            ];
            $next = $nextStatuses[$order->status] ?? [];
        @endphp

        @foreach($next as $statusVal => $statusLabel)
        <form method="POST" action="{{ route('admin.orders.status', $order) }}">
            @csrf
            <input type="hidden" name="status" value="{{ $statusVal }}">
            <button type="submit" class="btn btn-primary"
                    data-confirm="Ubah status ke '{{ $statusLabel }}'?">
                {{ $statusLabel }}
            </button>
        </form>
        @endforeach

        {{-- Batalkan --}}
        @if(in_array($order->status, ['pending','confirmed']))
        <div x-data="{ open: false }" class="relative">
            <button @click="open = !open" class="btn btn-danger">Batalkan Pesanan</button>
            <div x-show="open" @click.outside="open = false" x-cloak
                 class="absolute right-0 mt-2 w-72 bg-white border border-zinc-200 rounded-xl shadow-xl p-4 z-20">
                <p class="text-sm font-semibold text-zinc-800 mb-1">Batalkan Pesanan?</p>
                <p class="text-xs text-zinc-500 mb-3">Stok produk akan dikembalikan secara otomatis.</p>
                <form method="POST" action="{{ route('admin.orders.status', $order) }}" class="space-y-3">
                    @csrf
                    <input type="hidden" name="status" value="cancelled">
                    <div>
                        <label class="form-label">Alasan Pembatalan</label>
                        <input type="text" name="cancel_reason"
                               placeholder="Contoh: Stok habis, produk rusak..."
                               class="form-input text-sm">
                    </div>
                    <button type="submit" class="btn btn-danger btn-sm w-full justify-center">
                        Ya, Batalkan Pesanan
                    </button>
                </form>
            </div>
        </div>
        @endif
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">

    {{-- ── Kolom Utama ─────────────────────────────── --}}
    <div class="lg:col-span-2 space-y-5">

        {{-- Item Pesanan --}}
        <div class="card">
            <div class="card-header">
                <h3 class="font-semibold text-zinc-800">Item Pesanan</h3>
                <span class="text-xs text-zinc-400">{{ $order->items->count() }} item</span>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Produk</th>
                            <th class="text-center">Qty</th>
                            <th class="text-right">Harga Satuan</th>
                            <th class="text-right">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($order->items as $item)
                        <tr>
                            <td>
                                <div class="flex items-center gap-3">
                                    @if($item->product?->image)
                                    <img src="{{ asset('storage/'.$item->product->image) }}"
                                         class="w-9 h-9 rounded-lg object-cover border border-zinc-100 flex-shrink-0">
                                    @else
                                    <div class="w-9 h-9 rounded-lg bg-zinc-100 flex-shrink-0"></div>
                                    @endif
                                    <div>
                                        <p class="font-medium text-zinc-800">{{ $item->product_name }}</p>
                                        <p class="text-xs text-zinc-400">
                                            {{ $item->product?->brand ?? '' }}
                                            @if($item->product_sku) · <span class="font-mono">{{ $item->product_sku }}</span> @endif
                                        </p>
                                    </div>
                                </div>
                            </td>
                            <td class="text-center font-semibold text-zinc-800">{{ $item->quantity }}</td>
                            <td class="text-right text-zinc-600">Rp {{ number_format($item->unit_price,0,',','.') }}</td>
                            <td class="text-right font-semibold text-zinc-800">Rp {{ number_format($item->subtotal,0,',','.') }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="border-t-2 border-zinc-100">
                        <tr>
                            <td colspan="3" class="px-4 py-2.5 text-xs text-zinc-500">Subtotal</td>
                            <td class="px-4 py-2.5 text-right text-sm text-zinc-700">Rp {{ number_format($order->subtotal,0,',','.') }}</td>
                        </tr>
                        @if($order->discount_amount > 0)
                        <tr>
                            <td colspan="3" class="px-4 py-1 text-xs text-zinc-500">
                                Diskon voucher
                                <span class="font-mono font-semibold text-zinc-700 bg-zinc-100 px-1 rounded">{{ $order->voucher_code }}</span>
                            </td>
                            <td class="px-4 py-1 text-right text-sm text-emerald-600 font-medium">
                                −Rp {{ number_format($order->discount_amount,0,',','.') }}
                            </td>
                        </tr>
                        @endif
                        @if($order->delivery_fee > 0)
                        <tr>
                            <td colspan="3" class="px-4 py-1 text-xs text-zinc-500">Ongkos kirim</td>
                            <td class="px-4 py-1 text-right text-sm text-zinc-700">Rp {{ number_format($order->delivery_fee,0,',','.') }}</td>
                        </tr>
                        @endif
                        <tr class="border-t border-zinc-100">
                            <td colspan="3" class="px-4 py-3 text-sm font-bold text-zinc-900">Total Pembayaran</td>
                            <td class="px-4 py-3 text-right text-base font-bold text-zinc-900">
                                Rp {{ number_format($order->total_amount,0,',','.') }}
                            </td>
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
                @include('admin.partials.payment-status', ['status' => $order->payment_status])
            </div>
            <div class="card-body">
                <a href="{{ asset('storage/'.$order->payment_proof) }}" target="_blank">
                    <img src="{{ asset('storage/'.$order->payment_proof) }}" alt="Bukti Bayar"
                         class="max-h-80 rounded-xl border border-zinc-200 object-contain cursor-zoom-in hover:opacity-90 transition-opacity">
                </a>
                <p class="text-xs text-zinc-400 mt-2">Klik gambar untuk memperbesar di tab baru.</p>
            </div>
        </div>
        @elseif($order->payment_status === 'unpaid')
        <div class="card">
            <div class="card-body">
                <div class="flex items-center gap-3 p-3 bg-amber-50 border border-amber-200 rounded-xl">
                    <svg class="w-5 h-5 text-amber-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                    </svg>
                    <p class="text-sm text-amber-700">Customer belum mengunggah bukti pembayaran.</p>
                </div>
            </div>
        </div>
        @endif

        {{-- Catatan Pembatalan --}}
        @if($order->cancellation_reason)
        <div class="card">
            <div class="card-header">
                <h3 class="font-semibold text-zinc-800">Alasan Pembatalan</h3>
            </div>
            <div class="card-body">
                <p class="text-sm text-red-600 p-3 bg-red-50 rounded-xl">{{ $order->cancellation_reason }}</p>
            </div>
        </div>
        @endif
    </div>

    {{-- ── Kolom Samping ────────────────────────────── --}}
    <div class="space-y-5">

        {{-- Timeline --}}
        <div class="card">
            <div class="card-header"><h3 class="font-semibold text-zinc-800">Timeline</h3></div>
            <div class="card-body">
                @php
                    $timeline = [
                        ['label' => 'Pesanan Dibuat',          'at' => $order->created_at,   'color' => 'bg-zinc-400',    'done' => true],
                        ['label' => 'Pembayaran Dikonfirmasi', 'at' => $order->paid_at,       'color' => 'bg-emerald-500', 'done' => (bool)$order->paid_at],
                        ['label' => 'Pesanan Dikonfirmasi',    'at' => $order->confirmed_at,  'color' => 'bg-blue-500',    'done' => (bool)$order->confirmed_at],
                        ['label' => 'Sedang Diproses',         'at' => null,                  'color' => 'bg-blue-400',    'done' => in_array($order->status, ['processing','shipped','delivered'])],
                        ['label' => 'Dikirim',                 'at' => $order->shipped_at,    'color' => 'bg-indigo-500',  'done' => (bool)$order->shipped_at],
                        ['label' => 'Diterima Customer',       'at' => $order->delivered_at,  'color' => 'bg-emerald-500', 'done' => (bool)$order->delivered_at],
                    ];
                    if ($order->cancelled_at) {
                        $timeline[] = ['label' => 'Dibatalkan', 'at' => $order->cancelled_at, 'color' => 'bg-red-500', 'done' => true];
                    }
                @endphp
                <div class="space-y-3">
                    @foreach($timeline as $t)
                    @if($t['done'] || !($t['at'] === null && !$t['done']))
                    <div class="flex items-start gap-3">
                        <div class="w-2.5 h-2.5 rounded-full mt-1.5 flex-shrink-0 {{ $t['done'] ? $t['color'] : 'bg-zinc-200' }}"></div>
                        <div>
                            <p class="text-sm font-medium {{ $t['done'] ? 'text-zinc-800' : 'text-zinc-400' }}">{{ $t['label'] }}</p>
                            @if($t['done'] && $t['at'])
                            <p class="text-xs text-zinc-400">{{ \Carbon\Carbon::parse($t['at'])->isoFormat('D MMM Y, HH:mm') }}</p>
                            @endif
                        </div>
                    </div>
                    @endif
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Customer --}}
        <div class="card">
            <div class="card-header"><h3 class="font-semibold text-zinc-800">Customer</h3></div>
            <div class="card-body space-y-3">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full bg-amber-100 flex items-center justify-center flex-shrink-0">
                        <span class="text-amber-700 font-bold text-sm">
                            {{ strtoupper(substr($order->customer?->name ?? '?', 0, 2)) }}
                        </span>
                    </div>
                    <div>
                        <p class="font-semibold text-zinc-800">{{ $order->customer?->name ?? '-' }}</p>
                        <p class="text-xs text-zinc-500">{{ $order->customer?->phone }}</p>
                    </div>
                </div>
                <a href="{{ route('admin.users.show', $order->customer) }}"
                   class="btn btn-secondary btn-sm w-full justify-center">Lihat Profil</a>
            </div>
        </div>

        {{-- Pembayaran & Pengiriman --}}
        <div class="card">
            <div class="card-header"><h3 class="font-semibold text-zinc-800">Pembayaran & Kirim</h3></div>
            <div class="card-body divide-y divide-zinc-100 space-y-3">
                <div class="flex justify-between pb-3">
                    <span class="text-xs text-zinc-400">Status Bayar</span>
                    @include('admin.partials.payment-status', ['status' => $order->payment_status])
                </div>
                @if($order->payment_method)
                <div class="flex justify-between py-3">
                    <span class="text-xs text-zinc-400">Metode</span>
                    <span class="text-sm font-semibold text-zinc-700 uppercase">{{ $order->payment_method }}</span>
                </div>
                @endif
                <div class="flex justify-between py-3">
                    <span class="text-xs text-zinc-400">Jenis Kirim</span>
                    <span class="badge {{ $order->delivery_type == 'pickup' ? 'badge-zinc' : 'badge-blue' }}">
                        {{ $order->delivery_type == 'pickup' ? 'Ambil Langsung' : 'Dikirim' }}
                    </span>
                </div>
                @if($order->delivery_address)
                <div class="pt-3">
                    <p class="text-xs text-zinc-400 mb-1">Alamat Pengiriman</p>
                    <p class="text-sm text-zinc-700">{{ $order->delivery_address }}</p>
                </div>
                @endif
                @if($order->notes)
                <div class="pt-3">
                    <p class="text-xs text-zinc-400 mb-1">Catatan</p>
                    <p class="text-sm text-zinc-600 p-2 bg-zinc-50 rounded-lg">{{ $order->notes }}</p>
                </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
