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

{{-- Filter --}}
<div class="card mb-5">
    <div class="card-body">
        <form method="GET" class="flex flex-wrap gap-3 items-end">
            <div class="flex-1 min-w-48">
                <label class="form-label">Cari Pesanan / Customer</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Kode pesanan atau nama customer..." class="form-input">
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
            <div class="w-44">
                <label class="form-label">Status Pembayaran</label>
                <select name="payment_status" class="form-select">
                    <option value="">Semua</option>
                    <option value="unpaid" {{ request('payment_status') == 'unpaid' ? 'selected' : '' }}>Belum Bayar</option>
                    <option value="paid" {{ request('payment_status') == 'paid' ? 'selected' : '' }}>Lunas</option>
                    <option value="refunded" {{ request('payment_status') == 'refunded' ? 'selected' : '' }}>Dikembalikan</option>
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="btn btn-primary">Cari</button>
                <a href="{{ route('admin.orders.index') }}" class="btn btn-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card">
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
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($orders as $order)
                <tr>
                    <td>
                        <a href="{{ route('admin.orders.show', $order) }}" class="font-mono text-xs font-bold text-amber-600 hover:text-amber-500">
                            {{ $order->order_code }}
                        </a>
                    </td>
                    <td>
                        <p class="font-medium text-zinc-800">{{ $order->customer?->name ?? '-' }}</p>
                        <p class="text-xs text-zinc-400">{{ $order->customer?->phone ?? '' }}</p>
                    </td>
                    <td>
                        <span class="badge {{ $order->delivery_type == 'pickup' ? 'badge-zinc' : 'badge-blue' }}">
                            {{ $order->delivery_type == 'pickup' ? 'Ambil Langsung' : 'Dikirim' }}
                        </span>
                    </td>
                    <td class="font-semibold text-zinc-800">Rp {{ number_format($order->total_amount,0,',','.') }}</td>
                    <td>@include('admin.partials.payment-status', ['status' => $order->payment_status])</td>
                    <td>@include('admin.partials.order-status', ['status' => $order->status])</td>
                    <td class="text-zinc-500 text-xs">{{ $order->created_at->format('d M Y') }}</td>
                    <td>
                        <a href="{{ route('admin.orders.show', $order) }}" class="btn btn-ghost btn-sm">Detail</a>
                    </td>
                </tr>
                @empty
                <tr><td colspan="8" class="text-center text-zinc-400 py-10">Tidak ada pesanan ditemukan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('admin.partials.pagination', ['paginator' => $orders])
</div>
@endsection
