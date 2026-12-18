@extends('admin.layouts.app')
@section('title', 'Manajemen Booking')
@section('breadcrumb', 'Operasional / Booking')

@section('content')
<div class="page-header">
    <div>
        <h2 class="page-title">Booking</h2>
        <p class="page-subtitle">Kelola semua jadwal booking pelanggan.</p>
    </div>
</div>

{{-- Filter --}}
<div class="card mb-5">
    <div class="card-body">
        <form method="GET" class="flex flex-wrap gap-3 items-end">
            <div class="flex-1 min-w-40">
                <label class="form-label">Cari Customer</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Nama atau nomor HP..." class="form-input">
            </div>
            <div class="w-40">
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    <option value="">Semua Status</option>
                    @foreach(['pending'=>'Pending','confirmed'=>'Dikonfirmasi','in_progress'=>'Berlangsung','completed'=>'Selesai','cancelled'=>'Dibatalkan','no_show'=>'Tidak Hadir'] as $val => $label)
                    <option value="{{ $val }}" {{ request('status') == $val ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            @if(auth()->user()->isAdmin())
            <div class="w-44">
                <label class="form-label">Barber</label>
                <select name="barber_id" class="form-select">
                    <option value="">Semua Barber</option>
                    @foreach($barbers as $b)
                    <option value="{{ $b->id }}" {{ request('barber_id') == $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                    @endforeach
                </select>
            </div>
            @endif
            <div class="w-40">
                <label class="form-label">Tanggal</label>
                <input type="date" name="date" value="{{ request('date') }}" class="form-input">
            </div>
            <div class="flex gap-2">
                <button type="submit" class="btn btn-primary">Cari</button>
                <a href="{{ route('admin.bookings.index') }}" class="btn btn-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

{{-- Table --}}
<div class="card">
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Kode Booking</th>
                    <th>Customer</th>
                    <th>Barber</th>
                    <th>Tanggal & Jam</th>
                    <th>Layanan</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Bayar</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($bookings as $booking)
                <tr>
                    <td>
                        <a href="{{ route('admin.bookings.show', $booking) }}" class="font-mono text-xs font-bold text-amber-600 hover:text-amber-500">
                            {{ $booking->booking_code }}
                        </a>
                    </td>
                    <td>
                        <p class="font-medium text-zinc-800">{{ $booking->customer?->name ?? '-' }}</p>
                        <p class="text-xs text-zinc-400">{{ $booking->customer?->phone ?? '' }}</p>
                    </td>
                    <td class="text-zinc-600">{{ $booking->barber?->name ?? '-' }}</td>
                    <td>
                        <p class="font-medium text-zinc-800">{{ $booking->booking_date->format('d M Y') }}</p>
                        <p class="text-xs text-zinc-400">{{ substr($booking->start_time,0,5) }} – {{ substr($booking->end_time,0,5) }}</p>
                    </td>
                    <td class="text-zinc-600 max-w-32">
                        <p class="truncate text-xs">{{ $booking->services->pluck('service_name')->join(', ') }}</p>
                    </td>
                    <td class="font-semibold text-zinc-800">Rp {{ number_format($booking->total_price,0,',','.') }}</td>
                    <td>@include('admin.partials.booking-status', ['status' => $booking->status])</td>
                    <td>@include('admin.partials.payment-status', ['status' => $booking->payment_status])</td>
                    <td>
                        <a href="{{ route('admin.bookings.show', $booking) }}" class="btn btn-ghost btn-sm">Detail</a>
                    </td>
                </tr>
                @empty
                <tr><td colspan="9" class="text-center text-zinc-400 py-10">Tidak ada booking ditemukan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('admin.partials.pagination', ['paginator' => $bookings])
</div>
@endsection
