@extends('admin.layouts.app')
@section('title', 'Dashboard')

@section('content')
<div class="page-header">
    <div>
        <h2 class="page-title">Selamat datang, {{ auth()->user()->name }} 👋</h2>
        <p class="page-subtitle">Berikut ringkasan aktivitas Hafer Barber Shop hari ini.</p>
    </div>
</div>

{{-- ── Stat Cards ─────────────────────────────────────────────── --}}
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">

    <div class="stat-card">
        <p class="text-xs font-medium text-zinc-400 uppercase tracking-wide">Booking Hari Ini</p>
        <p class="text-3xl font-bold text-zinc-900 mt-2">{{ $stats['bookings_today'] }}</p>
        <p class="text-xs text-zinc-400 mt-1">{{ $stats['bookings_month'] }} bulan ini</p>
        @if($stats['pending_bookings'] > 0)
        <div class="mt-3 flex items-center gap-1.5">
            <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
            <span class="text-xs text-amber-600 font-medium">{{ $stats['pending_bookings'] }} menunggu konfirmasi</span>
        </div>
        @endif
    </div>

    <div class="stat-card">
        <p class="text-xs font-medium text-zinc-400 uppercase tracking-wide">Pendapatan Hari Ini</p>
        <p class="text-2xl font-bold text-zinc-900 mt-2">Rp {{ number_format($stats['revenue_today'], 0, ',', '.') }}</p>
        <p class="text-xs text-zinc-400 mt-1">Rp {{ number_format($stats['revenue_month'], 0, ',', '.') }} bulan ini</p>
    </div>

    <div class="stat-card">
        <p class="text-xs font-medium text-zinc-400 uppercase tracking-wide">Pesanan Produk</p>
        <p class="text-3xl font-bold text-zinc-900 mt-2">{{ $stats['orders_today'] }}</p>
        <p class="text-xs text-zinc-400 mt-1">Rp {{ number_format($stats['revenue_orders_month'], 0, ',', '.') }} bulan ini</p>
        @if($stats['pending_orders'] > 0)
        <div class="mt-3 flex items-center gap-1.5">
            <span class="w-1.5 h-1.5 rounded-full bg-red-500 animate-pulse"></span>
            <span class="text-xs text-red-600 font-medium">{{ $stats['pending_orders'] }} pesanan baru</span>
        </div>
        @endif
    </div>

    <div class="stat-card">
        <p class="text-xs font-medium text-zinc-400 uppercase tracking-wide">Total Customer</p>
        <p class="text-3xl font-bold text-zinc-900 mt-2">{{ $stats['total_customers'] }}</p>
        <p class="text-xs text-zinc-400 mt-1">+{{ $stats['new_customers_month'] }} bulan ini</p>
        @if($stats['low_stock_count'] > 0)
        <div class="mt-3 flex items-center gap-1.5">
            <span class="w-1.5 h-1.5 rounded-full bg-orange-500"></span>
            <span class="text-xs text-orange-600 font-medium">{{ $stats['low_stock_count'] }} produk stok tipis</span>
        </div>
        @endif
    </div>
</div>

{{-- ── Grafik + Low Stock ──────────────────────────────────────── --}}
<div class="grid grid-cols-1 lg:grid-cols-3 gap-4 mb-6">

    {{-- Chart --}}
    <div class="card lg:col-span-2">
        <div class="card-header">
            <div>
                <h3 class="font-semibold text-zinc-800 text-sm">Booking 7 Hari Terakhir</h3>
            </div>
        </div>
        <div class="card-body">
            @if($chartData->isEmpty())
            <p class="text-sm text-zinc-400 text-center py-6">Belum ada data booking.</p>
            @else
            <div class="flex items-end gap-2 h-32">
                @php $maxTotal = $chartData->max('total') ?: 1; @endphp
                @foreach($chartData as $day)
                <div class="flex-1 flex flex-col items-center gap-1 group">
                    <div class="relative w-full">
                        <div class="bg-amber-500 rounded-t-md w-full transition-all group-hover:bg-amber-400"
                             style="height: {{ max(4, ($day->total / $maxTotal) * 112) }}px"></div>
                    </div>
                    <span class="text-xs text-zinc-400 whitespace-nowrap">
                        {{ \Carbon\Carbon::parse($day->date)->format('d/m') }}
                    </span>
                    <span class="text-xs font-semibold text-zinc-700">{{ $day->total }}</span>
                </div>
                @endforeach
            </div>
            @endif
        </div>
    </div>

    {{-- Low Stock --}}
    <div class="card">
        <div class="card-header">
            <h3 class="font-semibold text-zinc-800 text-sm">Stok Hampir Habis</h3>
            <a href="{{ route('admin.products.index') }}" class="text-xs text-amber-600 hover:text-amber-500 font-medium">Lihat semua</a>
        </div>
        <div class="divide-y divide-zinc-50">
            @forelse($lowStockProducts as $p)
            <div class="px-5 py-3 flex items-center justify-between">
                <div class="min-w-0">
                    <p class="text-sm font-medium text-zinc-800 truncate">{{ $p->name }}</p>
                    <p class="text-xs text-zinc-400">{{ $p->brand }}</p>
                </div>
                <span class="ml-3 flex-shrink-0 badge {{ $p->stock == 0 ? 'badge-red' : 'badge-amber' }}">
                    {{ $p->stock }} {{ $p->stock == 0 ? 'habis' : 'sisa' }}
                </span>
            </div>
            @empty
            <div class="px-5 py-6 text-center">
                <p class="text-sm text-zinc-400">Semua stok aman.</p>
            </div>
            @endforelse
        </div>
    </div>
</div>

{{-- ── Recent Bookings + Recent Orders ───────────────────────── --}}
<div class="grid grid-cols-1 lg:grid-cols-5 gap-4">

    {{-- Recent Bookings --}}
    <div class="card lg:col-span-3">
        <div class="card-header">
            <h3 class="font-semibold text-zinc-800 text-sm">Booking Terbaru</h3>
            <a href="{{ route('admin.bookings.index') }}" class="text-xs text-amber-600 hover:text-amber-500 font-medium">Lihat semua</a>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Customer</th>
                        <th>Barber</th>
                        <th>Tanggal</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentBookings as $booking)
                    <tr>
                        <td>
                            <a href="{{ route('admin.bookings.show', $booking) }}" class="font-mono text-xs text-amber-600 hover:text-amber-500 font-semibold">
                                {{ $booking->booking_code }}
                            </a>
                        </td>
                        <td class="font-medium text-zinc-800">{{ $booking->customer?->name ?? '-' }}</td>
                        <td class="text-zinc-500">{{ $booking->barber?->name ?? '-' }}</td>
                        <td class="text-zinc-500">{{ $booking->booking_date->format('d M Y') }}</td>
                        <td>@include('admin.partials.booking-status', ['status' => $booking->status])</td>
                    </tr>
                    @empty
                    <tr><td colspan="5" class="text-center text-zinc-400 py-6">Belum ada booking.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Recent Orders --}}
    <div class="card lg:col-span-2">
        <div class="card-header">
            <h3 class="font-semibold text-zinc-800 text-sm">Pesanan Terbaru</h3>
            <a href="{{ route('admin.orders.index') }}" class="text-xs text-amber-600 hover:text-amber-500 font-medium">Lihat semua</a>
        </div>
        <div class="divide-y divide-zinc-50">
            @forelse($recentOrders as $order)
            <div class="px-5 py-3">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <a href="{{ route('admin.orders.show', $order) }}" class="text-xs font-mono font-semibold text-amber-600 hover:text-amber-500">{{ $order->order_code }}</a>
                        <p class="text-sm font-medium text-zinc-800 truncate">{{ $order->customer?->name }}</p>
                    </div>
                    <div class="text-right flex-shrink-0">
                        <p class="text-sm font-semibold text-zinc-800">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</p>
                        @include('admin.partials.order-status', ['status' => $order->status])
                    </div>
                </div>
            </div>
            @empty
            <div class="px-5 py-6 text-center">
                <p class="text-sm text-zinc-400">Belum ada pesanan.</p>
            </div>
            @endforelse
        </div>
    </div>
</div>
@endsection
