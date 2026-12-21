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

{{-- Stats --}}
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-5">
    <div class="stat-card">
        <p class="text-xs font-medium text-zinc-400 uppercase tracking-wide">Menunggu Konfirmasi</p>
        <p class="text-3xl font-bold {{ $stats['pending'] > 0 ? 'text-amber-500' : 'text-zinc-900' }} mt-1">{{ $stats['pending'] }}</p>
        @if($stats['pending'] > 0)
        <p class="text-xs text-amber-500 mt-1 font-medium">Perlu tindakan segera</p>
        @endif
    </div>
    <div class="stat-card">
        <p class="text-xs font-medium text-zinc-400 uppercase tracking-wide">Sudah Dikonfirmasi</p>
        <p class="text-3xl font-bold text-blue-600 mt-1">{{ $stats['confirmed'] }}</p>
        <p class="text-xs text-zinc-400 mt-1">Menunggu giliran</p>
    </div>
    <div class="stat-card">
        <p class="text-xs font-medium text-zinc-400 uppercase tracking-wide">Booking Hari Ini</p>
        <p class="text-3xl font-bold text-zinc-900 mt-1">{{ $stats['today'] }}</p>
        <p class="text-xs text-zinc-400 mt-1">{{ now()->isoFormat('dddd, D MMM') }}</p>
    </div>
    <div class="stat-card">
        <p class="text-xs font-medium text-zinc-400 uppercase tracking-wide">Selesai Bulan Ini</p>
        <p class="text-3xl font-bold text-emerald-600 mt-1">{{ $stats['completed'] }}</p>
        <p class="text-xs text-zinc-400 mt-1">{{ now()->isoFormat('MMMM Y') }}</p>
    </div>
</div>

{{-- Filter --}}
<div class="card mb-5">
    <div class="card-body">
        <form method="GET" class="flex flex-wrap gap-3 items-end">
            <div class="flex-1 min-w-48">
                <label class="form-label">Cari</label>
                <input type="text" name="search" value="{{ request('search') }}"
                       placeholder="Kode booking, nama, atau nomor HP..." class="form-input">
            </div>
            <div class="w-44">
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
            <div class="w-36">
                <label class="form-label">Tanggal</label>
                <input type="date" name="date" value="{{ request('date') }}" class="form-input">
            </div>
            <div class="flex gap-2">
                <button type="submit" class="btn btn-primary">Cari</button>
                @if(request()->hasAny(['search','status','barber_id','date']))
                <a href="{{ route('admin.bookings.index') }}" class="btn btn-secondary">Reset</a>
                @endif
            </div>
        </form>
    </div>
</div>

{{-- Table --}}
<div class="card">
    <div class="card-header">
        <p class="text-sm font-medium text-zinc-600">
            Menampilkan <strong>{{ $bookings->total() }}</strong> booking
            @if(request('status')) dengan status <strong>{{ request('status') }}</strong>@endif
        </p>
    </div>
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
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($bookings as $booking)
                <tr>
                    <td>
                        <a href="{{ route('admin.bookings.show', $booking) }}"
                           class="font-mono text-xs font-bold text-amber-600 hover:text-amber-500 hover:underline">
                            {{ $booking->booking_code }}
                        </a>
                    </td>
                    <td>
                        <p class="font-medium text-zinc-800">{{ $booking->customer?->name ?? '-' }}</p>
                        <p class="text-xs text-zinc-400">{{ $booking->customer?->phone ?? '' }}</p>
                    </td>
                    <td class="text-zinc-600 text-sm">{{ $booking->barber?->name ?? '-' }}</td>
                    <td>
                        <p class="font-medium text-zinc-800 text-sm">{{ $booking->booking_date->format('d M Y') }}</p>
                        <p class="text-xs text-zinc-400">{{ substr($booking->start_time,0,5) }} – {{ substr($booking->end_time,0,5) }}</p>
                    </td>
                    <td class="max-w-36">
                        <p class="truncate text-xs text-zinc-600">{{ $booking->services->pluck('service_name')->join(', ') }}</p>
                        <p class="text-xs text-zinc-400">{{ $booking->services->count() }} layanan</p>
                    </td>
                    <td class="font-semibold text-zinc-800 text-sm">
                        Rp {{ number_format($booking->total_price,0,',','.') }}
                    </td>
                    <td>@include('admin.partials.booking-status', ['status' => $booking->status])</td>
                    <td>@include('admin.partials.payment-status', ['status' => $booking->payment_status])</td>
                    <td class="text-right">
                        <div class="flex items-center justify-end gap-1" x-data>

                            {{-- Konfirmasi --}}
                            @if($booking->isPending())
                            <form method="POST" action="{{ route('admin.bookings.confirm', $booking) }}">
                                @csrf
                                <button type="submit" class="btn btn-success btn-sm"
                                        @click.prevent="$el.closest('form').submit()"
                                        title="Konfirmasi booking ini">
                                    Konfirmasi
                                </button>
                            </form>

                            {{-- Selesai --}}
                            @elseif($booking->isConfirmed())
                            <form method="POST" action="{{ route('admin.bookings.complete', $booking) }}">
                                @csrf
                                <button type="submit" class="btn btn-primary btn-sm" title="Tandai selesai">
                                    Selesai
                                </button>
                            </form>
                            @endif

                            {{-- Batalkan --}}
                            @if(in_array($booking->status, ['pending','confirmed']))
                            <div x-data="{ open: false }" class="relative">
                                <button @click="open = !open"
                                        class="btn btn-danger btn-sm" title="Batalkan booking">
                                    Batal
                                </button>
                                <div x-show="open" @click.outside="open = false" x-cloak
                                     class="absolute right-0 mt-1 w-64 bg-white border border-zinc-200 rounded-xl shadow-xl p-4 z-20">
                                    <p class="text-xs font-semibold text-zinc-700 mb-2">Alasan pembatalan (opsional):</p>
                                    <form method="POST" action="{{ route('admin.bookings.cancel', $booking) }}" class="space-y-2">
                                        @csrf
                                        <input type="text" name="reason" placeholder="Contoh: Double booking..."
                                               class="form-input text-xs py-2">
                                        <button type="submit" class="btn btn-danger btn-sm w-full justify-center">
                                            Batalkan Booking
                                        </button>
                                    </form>
                                </div>
                            </div>
                            @endif

                            {{-- No Show --}}
                            @if($booking->isConfirmed())
                            <form method="POST" action="{{ route('admin.bookings.no-show', $booking) }}">
                                @csrf
                                <button type="submit" class="btn btn-ghost btn-sm" title="Tandai tidak hadir"
                                        data-confirm="Tandai booking #{{ $booking->booking_code }} sebagai Tidak Hadir?">
                                    No Show
                                </button>
                            </form>
                            @endif

                            <a href="{{ route('admin.bookings.show', $booking) }}"
                               class="btn btn-secondary btn-sm">Detail</a>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="9" class="py-16 text-center">
                        <p class="text-zinc-400 text-sm">Tidak ada booking ditemukan.</p>
                        @if(request()->hasAny(['search','status','barber_id','date']))
                        <a href="{{ route('admin.bookings.index') }}" class="text-amber-600 text-xs hover:underline mt-1 inline-block">Hapus filter</a>
                        @endif
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('admin.partials.pagination', ['paginator' => $bookings])
</div>
@endsection
