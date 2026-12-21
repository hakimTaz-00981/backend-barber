@extends('admin.layouts.app')
@section('title', 'Manajemen Pesanan')
@section('breadcrumb', 'Operasional / Pesanan Produk')

@section('content')
<div class="page-header">
    <div>
        <h2 class="page-title">Pesanan Produk</h2>
        <p class="page-subtitle">Kelola semua transaksi pembelian produk.</p>
    </div>
</div>

{{-- Stats --}}
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-5">
    <div class="stat-card">
        <p class="text-xs font-medium text-zinc-400 uppercase tracking-wide">Total Pesanan</p>
        <p class="text-3xl font-bold text-zinc-900 mt-1">{{ $stats['total'] }}</p>
    </div>
    <div class="stat-card">
        <p class="text-xs font-medium text-zinc-400 uppercase tracking-wide">Menunggu Konfirmasi</p>
        <p class="text-3xl font-bold {{ $stats['pending'] > 0 ? 'text-amber-500' : 'text-zinc-900' }} mt-1">{{ $stats['pending'] }}</p>
        @if($stats['pending'] > 0)
        <p class="text-xs text-amber-500 mt-1 font-medium">Perlu tindakan</p>
        @endif
    </div>
    <div class="stat-card">
        <p class="text-xs font-medium text-zinc-400 uppercase tracking-wide">Belum Dibayar</p>
        <p class="text-3xl font-bold {{ $stats['unpaid'] > 0 ? 'text-red-500' : 'text-zinc-900' }} mt-1">{{ $stats['unpaid'] }}</p>
        @if($stats['unpaid'] > 0)
        <p class="text-xs text-red-500 mt-1 font-medium">Verifikasi pembayaran</p>
        @endif
    </div>
    <div class="stat-card">
        <p class="text-xs font-medium text-zinc-400 uppercase tracking-wide">Sedang Berjalan</p>
        <p class="text-3xl font-bold text-blue-600 mt-1">{{ $stats['shipping'] }}</p>
        <p class="text-xs text-zinc-400 mt-1">Dikonfirmasi / Proses / Kirim</p>
    </div>
</div>

{{-- Filter --}}
<div class="card mb-5">
    <div class="card-body">
        <form method="GET" class="flex flex-wrap gap-3 items-end">
            <div class="flex-1 min-w-48">
                <label class="form-label">Cari</label>
                <input type="text" name="search" value="{{ request('search') }}"
                       placeholder="Kode pesanan, nama, atau nomor HP..." class="form-input">
            </div>
            <div class="w-44">
                <label class="form-label">Status Pesanan</label>
                <select name="status" class="form-select">
                    <option value="">Semua Status</option>
                    @foreach(['pending'=>'Pending','confirmed'=>'Dikonfirmasi','processing'=>'Diproses','shipped'=>'Dikirim','delivered'=>'Diterima','cancelled'=>'Dibatalkan','returned'=>'Dikembalikan'] as $val => $label)
                    <option value="{{ $val }}" {{ request('status') == $val ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="w-40">
                <label class="form-label">Status Bayar</label>
                <select name="payment_status" class="form-select">
                    <option value="">Semua</option>
                    <option value="unpaid"   {{ request('payment_status') == 'unpaid'   ? 'selected' : '' }}>Belum Bayar</option>
                    <option value="paid"     {{ request('payment_status') == 'paid'     ? 'selected' : '' }}>Lunas</option>
                    <option value="refunded" {{ request('payment_status') == 'refunded' ? 'selected' : '' }}>Dikembalikan</option>
                </select>
            </div>
            <div class="w-36">
                <label class="form-label">Jenis Kirim</label>
                <select name="delivery_type" class="form-select">
                    <option value="">Semua</option>
                    <option value="pickup"   {{ request('delivery_type') == 'pickup'   ? 'selected' : '' }}>Ambil Langsung</option>
                    <option value="delivery" {{ request('delivery_type') == 'delivery' ? 'selected' : '' }}>Dikirim</option>
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="btn btn-primary">Cari</button>
                @if(request()->hasAny(['search','status','payment_status','delivery_type','date_from','date_to']))
                <a href="{{ route('admin.orders.index') }}" class="btn btn-secondary">Reset</a>
                @endif
            </div>
        </form>
    </div>
</div>

{{-- Table --}}
<div class="card">
    <div class="card-header">
        <p class="text-sm font-medium text-zinc-600">
            Menampilkan <strong>{{ $orders->total() }}</strong> pesanan
        </p>
    </div>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Kode Pesanan</th>
                    <th>Customer</th>
                    <th>Jenis</th>
                    <th>Total</th>
                    <th>Pembayaran</th>
                    <th>Status</th>
                    <th>Tanggal</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($orders as $order)
                <tr>
                    <td>
                        <a href="{{ route('admin.orders.show', $order) }}"
                           class="font-mono text-xs font-bold text-amber-600 hover:text-amber-500 hover:underline">
                            {{ $order->order_code }}
                        </a>
                    </td>
                    <td>
                        <p class="font-medium text-zinc-800">{{ $order->customer?->name ?? '-' }}</p>
                        <p class="text-xs text-zinc-400">{{ $order->customer?->phone ?? '' }}</p>
                    </td>
                    <td>
                        <span class="badge {{ $order->delivery_type == 'pickup' ? 'badge-zinc' : 'badge-blue' }}">
                            {{ $order->delivery_type == 'pickup' ? 'Ambil' : 'Kirim' }}
                        </span>
                    </td>
                    <td>
                        <p class="font-semibold text-zinc-800 text-sm">Rp {{ number_format($order->total_amount,0,',','.') }}</p>
                        @if($order->discount_amount > 0)
                        <p class="text-xs text-emerald-600">Hemat Rp {{ number_format($order->discount_amount,0,',','.') }}</p>
                        @endif
                    </td>
                    <td>
                        <div class="space-y-1">
                            @include('admin.partials.payment-status', ['status' => $order->payment_status])
                            {{-- Tombol konfirmasi bayar cepat --}}
                            @if($order->payment_status === 'unpaid' && !in_array($order->status, ['cancelled','returned']))
                            <form method="POST" action="{{ route('admin.orders.confirm-payment', $order) }}">
                                @csrf
                                <button type="submit" class="text-xs text-emerald-600 hover:text-emerald-700 font-medium underline"
                                        data-confirm="Konfirmasi pembayaran pesanan {{ $order->order_code }}?">
                                    Konfirmasi Bayar
                                </button>
                            </form>
                            @endif
                        </div>
                    </td>
                    <td>
                        <div class="space-y-1">
                            @include('admin.partials.order-status', ['status' => $order->status])
                        </div>
                    </td>
                    <td class="text-xs text-zinc-500">
                        <p>{{ $order->created_at->format('d M Y') }}</p>
                        <p class="text-zinc-400">{{ $order->created_at->format('H:i') }}</p>
                    </td>
                    <td class="text-right">
                        <div class="flex items-center justify-end gap-1" x-data>
                            {{-- Ubah status --}}
                            @php
                                $nextStatuses = [
                                    'pending'    => ['confirmed' => 'Konfirmasi'],
                                    'confirmed'  => ['processing' => 'Proses'],
                                    'processing' => ['shipped' => 'Kirim'],
                                    'shipped'    => ['delivered' => 'Diterima'],
                                ];
                                $next = $nextStatuses[$order->status] ?? [];
                            @endphp

                            @foreach($next as $statusVal => $statusLabel)
                            <form method="POST" action="{{ route('admin.orders.status', $order) }}">
                                @csrf
                                <input type="hidden" name="status" value="{{ $statusVal }}">
                                <button type="submit" class="btn btn-success btn-sm"
                                        data-confirm="Ubah status pesanan ke '{{ $statusLabel }}'?">
                                    {{ $statusLabel }}
                                </button>
                            </form>
                            @endforeach

                            {{-- Batalkan --}}
                            @if(in_array($order->status, ['pending','confirmed']))
                            <div x-data="{ open: false }" class="relative">
                                <button @click="open = !open" class="btn btn-danger btn-sm">Batal</button>
                                <div x-show="open" @click.outside="open = false" x-cloak
                                     class="absolute right-0 mt-1 w-64 bg-white border border-zinc-200 rounded-xl shadow-xl p-4 z-20">
                                    <p class="text-xs font-semibold text-zinc-700 mb-2">Alasan pembatalan (opsional):</p>
                                    <form method="POST" action="{{ route('admin.orders.status', $order) }}" class="space-y-2">
                                        @csrf
                                        <input type="hidden" name="status" value="cancelled">
                                        <input type="text" name="cancel_reason" placeholder="Contoh: Stok habis..."
                                               class="form-input text-xs py-2">
                                        <button type="submit" class="btn btn-danger btn-sm w-full justify-center">
                                            Batalkan Pesanan
                                        </button>
                                    </form>
                                </div>
                            </div>
                            @endif

                            <a href="{{ route('admin.orders.show', $order) }}" class="btn btn-secondary btn-sm">Detail</a>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" class="py-16 text-center">
                        <p class="text-zinc-400 text-sm">Tidak ada pesanan ditemukan.</p>
                        @if(request()->hasAny(['search','status','payment_status']))
                        <a href="{{ route('admin.orders.index') }}" class="text-amber-600 text-xs hover:underline mt-1 inline-block">Hapus filter</a>
                        @endif
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('admin.partials.pagination', ['paginator' => $orders])
</div>
@endsection
