@extends('admin.layouts.app')
@section('title', 'Detail Booking #' . $booking->booking_code)
@section('breadcrumb', 'Operasional / Booking / Detail')

@section('content')
<div class="page-header">
    <div>
        <a href="{{ route('admin.bookings.index') }}" class="text-sm text-zinc-500 hover:text-zinc-700 inline-flex items-center gap-1 mb-1">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            Kembali ke Daftar Booking
        </a>
        <h2 class="page-title">Booking <span class="font-mono text-amber-600">{{ $booking->booking_code }}</span></h2>
    </div>

    {{-- Action Buttons --}}
    <div class="flex flex-wrap gap-2">
        @if($booking->isPending())
        <form method="POST" action="{{ route('admin.bookings.confirm', $booking) }}">
            @csrf
            <button type="submit" class="btn btn-success">Konfirmasi Booking</button>
        </form>
        <form method="POST" action="{{ route('admin.bookings.cancel', $booking) }}" x-data>
            @csrf
            <button type="submit" class="btn btn-danger" @click.prevent="
                const r = prompt('Alasan pembatalan (opsional):','');
                if(r !== null){ $el.closest('form').querySelector('[name=reason]').value = r; $el.closest('form').submit(); }
            ">Batalkan</button>
            <input type="hidden" name="reason" value="">
        </form>
        @elseif($booking->isConfirmed())
        <form method="POST" action="{{ route('admin.bookings.complete', $booking) }}">
            @csrf
            <button type="submit" class="btn btn-primary">Tandai Selesai</button>
        </form>
        <form method="POST" action="{{ route('admin.bookings.cancel', $booking) }}" x-data>
            @csrf
            <button type="button" class="btn btn-danger" @click="
                const r = prompt('Alasan pembatalan (opsional):','');
                if(r !== null){ $el.closest('form').querySelector('[name=reason]').value = r; $el.closest('form').submit(); }
            ">Batalkan</button>
            <input type="hidden" name="reason" value="">
        </form>
        @endif
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">

    {{-- Info Utama --}}
    <div class="lg:col-span-2 space-y-5">

        {{-- Detail Booking --}}
        <div class="card">
            <div class="card-header">
                <h3 class="font-semibold text-zinc-800">Informasi Booking</h3>
                @include('admin.partials.booking-status', ['status' => $booking->status])
            </div>
            <div class="card-body">
                <dl class="grid grid-cols-2 gap-x-6 gap-y-4">
                    <div>
                        <dt class="text-xs text-zinc-400 font-medium uppercase tracking-wide">Tanggal</dt>
                        <dd class="text-sm font-semibold text-zinc-800 mt-1">{{ $booking->booking_date->isoFormat('dddd, D MMMM Y') }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-zinc-400 font-medium uppercase tracking-wide">Waktu</dt>
                        <dd class="text-sm font-semibold text-zinc-800 mt-1">{{ substr($booking->start_time,0,5) }} – {{ substr($booking->end_time,0,5) }} WIB</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-zinc-400 font-medium uppercase tracking-wide">Total Harga</dt>
                        <dd class="text-sm font-semibold text-zinc-800 mt-1">Rp {{ number_format($booking->total_price,0,',','.') }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-zinc-400 font-medium uppercase tracking-wide">Pembayaran</dt>
                        <dd class="mt-1 flex items-center gap-2">
                            @include('admin.partials.payment-status', ['status' => $booking->payment_status])
                            @if($booking->payment_method)
                            <span class="text-xs text-zinc-500 capitalize">{{ $booking->payment_method }}</span>
                            @endif
                        </dd>
                    </div>
                    @if($booking->notes)
                    <div class="col-span-2">
                        <dt class="text-xs text-zinc-400 font-medium uppercase tracking-wide">Catatan</dt>
                        <dd class="text-sm text-zinc-700 mt-1">{{ $booking->notes }}</dd>
                    </div>
                    @endif
                    @if($booking->cancellation_reason)
                    <div class="col-span-2">
                        <dt class="text-xs text-zinc-400 font-medium uppercase tracking-wide">Alasan Pembatalan</dt>
                        <dd class="text-sm text-red-600 mt-1">{{ $booking->cancellation_reason }}</dd>
                    </div>
                    @endif
                    <div>
                        <dt class="text-xs text-zinc-400 font-medium uppercase tracking-wide">Dibuat</dt>
                        <dd class="text-xs text-zinc-500 mt-1">{{ $booking->created_at->isoFormat('D MMM Y, HH:mm') }}</dd>
                    </div>
                    @if($booking->confirmed_at)
                    <div>
                        <dt class="text-xs text-zinc-400 font-medium uppercase tracking-wide">Dikonfirmasi</dt>
                        <dd class="text-xs text-zinc-500 mt-1">{{ $booking->confirmed_at->isoFormat('D MMM Y, HH:mm') }}</dd>
                    </div>
                    @endif
                    @if($booking->completed_at)
                    <div>
                        <dt class="text-xs text-zinc-400 font-medium uppercase tracking-wide">Selesai</dt>
                        <dd class="text-xs text-zinc-500 mt-1">{{ $booking->completed_at->isoFormat('D MMM Y, HH:mm') }}</dd>
                    </div>
                    @endif
                </dl>
            </div>
        </div>

        {{-- Layanan --}}
        <div class="card">
            <div class="card-header">
                <h3 class="font-semibold text-zinc-800">Layanan yang Dipesan</h3>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Layanan</th>
                            <th>Durasi</th>
                            <th class="text-right">Harga</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($booking->services as $s)
                        <tr>
                            <td class="font-medium text-zinc-800">{{ $s->service_name }}</td>
                            <td class="text-zinc-500">{{ $s->duration_minutes }} menit</td>
                            <td class="text-right font-semibold text-zinc-800">Rp {{ number_format($s->service_price,0,',','.') }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="border-t-2 border-zinc-200">
                            <td colspan="2" class="px-4 py-3 text-sm font-bold text-zinc-800">Total</td>
                            <td class="px-4 py-3 text-right font-bold text-zinc-900">Rp {{ number_format($booking->total_price,0,',','.') }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        {{-- Review --}}
        @if($booking->review)
        <div class="card">
            <div class="card-header">
                <h3 class="font-semibold text-zinc-800">Ulasan Customer</h3>
            </div>
            <div class="card-body">
                <div class="flex items-start gap-4">
                    <div class="flex-1">
                        <div class="flex items-center gap-1 mb-2">
                            @for($i=1;$i<=5;$i++)
                            <span class="text-lg {{ $i <= $booking->review->rating ? 'text-amber-400' : 'text-zinc-200' }}">★</span>
                            @endfor
                            <span class="text-sm font-semibold text-zinc-700 ml-1">{{ $booking->review->rating }}/5</span>
                        </div>
                        @if($booking->review->comment)
                        <p class="text-sm text-zinc-600">"{{ $booking->review->comment }}"</p>
                        @endif
                        <p class="text-xs text-zinc-400 mt-2">{{ $booking->review->created_at->isoFormat('D MMM Y, HH:mm') }}</p>
                    </div>
                </div>
            </div>
        </div>
        @endif
    </div>

    {{-- Sidebar --}}
    <div class="space-y-5">

        {{-- Customer --}}
        <div class="card">
            <div class="card-header">
                <h3 class="font-semibold text-zinc-800">Customer</h3>
            </div>
            <div class="card-body space-y-3">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full bg-amber-100 flex items-center justify-center flex-shrink-0">
                        <span class="text-amber-700 font-bold text-sm">{{ strtoupper(substr($booking->customer?->name ?? '?', 0, 2)) }}</span>
                    </div>
                    <div>
                        <p class="font-semibold text-zinc-800">{{ $booking->customer?->name ?? '-' }}</p>
                        <p class="text-xs text-zinc-500">{{ $booking->customer?->email }}</p>
                    </div>
                </div>
                @if($booking->customer?->phone)
                <div class="pt-2 border-t border-zinc-100">
                    <p class="text-xs text-zinc-400">Nomor HP</p>
                    <p class="text-sm font-medium text-zinc-700">{{ $booking->customer->phone }}</p>
                </div>
                @endif
                <a href="{{ route('admin.users.show', $booking->customer) }}" class="btn btn-secondary btn-sm w-full justify-center">Lihat Profil</a>
            </div>
        </div>

        {{-- Barber --}}
        <div class="card">
            <div class="card-header">
                <h3 class="font-semibold text-zinc-800">Barber</h3>
            </div>
            <div class="card-body space-y-3">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full bg-zinc-100 flex items-center justify-center flex-shrink-0">
                        <span class="text-zinc-600 font-bold text-sm">{{ strtoupper(substr($booking->barber?->name ?? '?', 0, 2)) }}</span>
                    </div>
                    <div>
                        <p class="font-semibold text-zinc-800">{{ $booking->barber?->name ?? '-' }}</p>
                        @if($booking->barber?->barberProfile?->specialization)
                        <p class="text-xs text-zinc-500">{{ $booking->barber->barberProfile->specialization }}</p>
                        @endif
                    </div>
                </div>
                @if($booking->barber?->barberProfile)
                <div class="pt-2 border-t border-zinc-100 flex items-center justify-between">
                    <span class="text-xs text-zinc-400">Rating</span>
                    <span class="text-sm font-semibold text-amber-600">★ {{ $booking->barber->barberProfile->rating }}</span>
                </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
