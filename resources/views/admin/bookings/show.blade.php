@extends('admin.layouts.app')
@section('title', 'Detail Booking — #' . $booking->booking_code)
@section('breadcrumb', 'Operasional / Booking / Detail')

@section('content')
<div class="page-header">
    <div>
        <a href="{{ route('admin.bookings.index') }}"
           class="text-sm text-zinc-500 hover:text-zinc-700 inline-flex items-center gap-1 mb-1">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
            Kembali ke Daftar Booking
        </a>
        <div class="flex items-center gap-3">
            <h2 class="page-title">Booking</h2>
            <span class="font-mono text-lg font-bold text-amber-600">{{ $booking->booking_code }}</span>
            @include('admin.partials.booking-status', ['status' => $booking->status])
        </div>
    </div>

    {{-- Action Buttons --}}
    <div class="flex flex-wrap gap-2" x-data>

        @if($booking->isPending())
        {{-- Konfirmasi --}}
        <form method="POST" action="{{ route('admin.bookings.confirm', $booking) }}">
            @csrf
            <button type="submit" class="btn btn-success">
                Konfirmasi Booking
            </button>
        </form>

        @elseif($booking->isConfirmed())
        {{-- Selesai --}}
        <div x-data="{ open: false }" class="relative">
            <button @click="open = !open" class="btn btn-primary">Tandai Selesai</button>
            <div x-show="open" @click.outside="open = false" x-cloak
                 class="absolute right-0 mt-2 w-64 bg-white border border-zinc-200 rounded-xl shadow-xl p-4 z-20">
                <p class="text-xs font-semibold text-zinc-700 mb-3">Konfirmasi Penyelesaian</p>
                <form method="POST" action="{{ route('admin.bookings.complete', $booking) }}" class="space-y-3">
                    @csrf
                    <div>
                        <label class="form-label">Metode Pembayaran</label>
                        <select name="payment_method" class="form-select text-sm">
                            <option value="cash">Cash</option>
                            <option value="transfer">Transfer Bank</option>
                            <option value="ewallet">E-Wallet</option>
                            <option value="qris">QRIS</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm w-full justify-center">
                        Selesaikan Booking
                    </button>
                </form>
            </div>
        </div>

        {{-- No Show --}}
        <form method="POST" action="{{ route('admin.bookings.no-show', $booking) }}">
            @csrf
            <button type="submit" class="btn btn-secondary"
                    data-confirm="Tandai booking #{{ $booking->booking_code }} sebagai Tidak Hadir?">
                Tidak Hadir
            </button>
        </form>
        @endif

        {{-- Batalkan --}}
        @if(in_array($booking->status, ['pending', 'confirmed']))
        <div x-data="{ open: false }" class="relative">
            <button @click="open = !open" class="btn btn-danger">Batalkan</button>
            <div x-show="open" @click.outside="open = false" x-cloak
                 class="absolute right-0 mt-2 w-72 bg-white border border-zinc-200 rounded-xl shadow-xl p-4 z-20">
                <p class="text-sm font-semibold text-zinc-800 mb-1">Batalkan Booking?</p>
                <p class="text-xs text-zinc-500 mb-3">Slot waktu akan dibebaskan & notifikasi dikirim ke customer.</p>
                <form method="POST" action="{{ route('admin.bookings.cancel', $booking) }}" class="space-y-3">
                    @csrf
                    <div>
                        <label class="form-label">Alasan Pembatalan</label>
                        <input type="text" name="reason" placeholder="Contoh: Barber berhalangan hadir..."
                               class="form-input text-sm">
                    </div>
                    <button type="submit" class="btn btn-danger btn-sm w-full justify-center">
                        Ya, Batalkan Booking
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

        {{-- Detail Booking --}}
        <div class="card">
            <div class="card-header">
                <h3 class="font-semibold text-zinc-800">Detail Booking</h3>
                @include('admin.partials.payment-status', ['status' => $booking->payment_status])
            </div>
            <div class="card-body">
                <dl class="grid grid-cols-2 sm:grid-cols-3 gap-x-6 gap-y-5">
                    <div>
                        <dt class="text-xs font-medium text-zinc-400 uppercase tracking-wide">Tanggal</dt>
                        <dd class="text-sm font-semibold text-zinc-800 mt-1">
                            {{ $booking->booking_date->isoFormat('dddd') }}<br>
                            {{ $booking->booking_date->isoFormat('D MMMM Y') }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-zinc-400 uppercase tracking-wide">Jam</dt>
                        <dd class="text-sm font-semibold text-zinc-800 mt-1">
                            {{ substr($booking->start_time,0,5) }} – {{ substr($booking->end_time,0,5) }} WIB
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-zinc-400 uppercase tracking-wide">Total Bayar</dt>
                        <dd class="text-lg font-bold text-zinc-900 mt-1">
                            Rp {{ number_format($booking->total_price,0,',','.') }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-zinc-400 uppercase tracking-wide">Metode Bayar</dt>
                        <dd class="text-sm font-medium text-zinc-700 mt-1 capitalize">
                            {{ $booking->payment_method ?? '—' }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-zinc-400 uppercase tracking-wide">Dibuat</dt>
                        <dd class="text-xs text-zinc-500 mt-1">
                            {{ $booking->created_at->isoFormat('D MMM Y, HH:mm') }}
                        </dd>
                    </div>
                    @if($booking->confirmed_at)
                    <div>
                        <dt class="text-xs font-medium text-zinc-400 uppercase tracking-wide">Dikonfirmasi</dt>
                        <dd class="text-xs text-zinc-500 mt-1">{{ $booking->confirmed_at->isoFormat('D MMM Y, HH:mm') }}</dd>
                    </div>
                    @endif
                    @if($booking->completed_at)
                    <div>
                        <dt class="text-xs font-medium text-zinc-400 uppercase tracking-wide">Selesai</dt>
                        <dd class="text-xs text-emerald-600 mt-1 font-medium">{{ $booking->completed_at->isoFormat('D MMM Y, HH:mm') }}</dd>
                    </div>
                    @endif
                    @if($booking->cancelled_at)
                    <div>
                        <dt class="text-xs font-medium text-zinc-400 uppercase tracking-wide">Dibatalkan</dt>
                        <dd class="text-xs text-red-500 mt-1 font-medium">{{ $booking->cancelled_at->isoFormat('D MMM Y, HH:mm') }}</dd>
                    </div>
                    @endif
                    @if($booking->notes)
                    <div class="col-span-2 sm:col-span-3">
                        <dt class="text-xs font-medium text-zinc-400 uppercase tracking-wide">Catatan dari Customer</dt>
                        <dd class="text-sm text-zinc-600 mt-1 p-3 bg-zinc-50 rounded-lg">{{ $booking->notes }}</dd>
                    </div>
                    @endif
                    @if($booking->cancellation_reason)
                    <div class="col-span-2 sm:col-span-3">
                        <dt class="text-xs font-medium text-zinc-400 uppercase tracking-wide">Alasan Pembatalan</dt>
                        <dd class="text-sm text-red-600 mt-1 p-3 bg-red-50 rounded-lg">{{ $booking->cancellation_reason }}</dd>
                    </div>
                    @endif
                </dl>
            </div>
        </div>

        {{-- Layanan --}}
        <div class="card">
            <div class="card-header">
                <h3 class="font-semibold text-zinc-800">Layanan Dipesan</h3>
                <span class="text-xs text-zinc-400">{{ $booking->services->count() }} layanan</span>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Layanan</th>
                            <th class="text-center">Durasi</th>
                            <th class="text-right">Harga</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($booking->services as $s)
                        <tr>
                            <td class="font-medium text-zinc-800">{{ $s->service_name }}</td>
                            <td class="text-center text-zinc-500">{{ $s->duration_minutes }} menit</td>
                            <td class="text-right font-semibold">Rp {{ number_format($s->service_price,0,',','.') }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="border-t-2 border-zinc-200">
                            <td colspan="2" class="px-4 py-3 text-sm font-bold text-zinc-800">Total</td>
                            <td class="px-4 py-3 text-right text-base font-bold text-zinc-900">
                                Rp {{ number_format($booking->total_price,0,',','.') }}
                            </td>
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
                    <div class="w-9 h-9 rounded-full bg-amber-100 flex items-center justify-center flex-shrink-0">
                        <span class="text-amber-700 font-bold text-xs">
                            {{ strtoupper(substr($booking->customer?->name ?? '?', 0, 2)) }}
                        </span>
                    </div>
                    <div class="flex-1">
                        <div class="flex items-center gap-2 mb-1">
                            <div class="flex">
                                @for($i = 1; $i <= 5; $i++)
                                <span class="text-xl {{ $i <= $booking->review->rating ? 'text-amber-400' : 'text-zinc-200' }}">★</span>
                                @endfor
                            </div>
                            <span class="text-sm font-bold text-zinc-700">{{ $booking->review->rating }}/5</span>
                        </div>
                        @if($booking->review->comment)
                        <p class="text-sm text-zinc-600 mt-2 p-3 bg-zinc-50 rounded-xl">
                            "{{ $booking->review->comment }}"
                        </p>
                        @endif
                        <p class="text-xs text-zinc-400 mt-2">
                            {{ $booking->review->created_at->isoFormat('D MMM Y, HH:mm') }}
                        </p>
                    </div>
                </div>
            </div>
        </div>
        @elseif($booking->isCompleted())
        <div class="card">
            <div class="card-body">
                <p class="text-sm text-zinc-400 text-center py-2">Customer belum memberikan ulasan untuk booking ini.</p>
            </div>
        </div>
        @endif
    </div>

    {{-- ── Kolom Samping ────────────────────────────── --}}
    <div class="space-y-5">

        {{-- Timeline Status --}}
        <div class="card">
            <div class="card-header"><h3 class="font-semibold text-zinc-800">Status Booking</h3></div>
            <div class="card-body">
                <div class="space-y-3">
                    @php
                        $timeline = [
                            ['label' => 'Booking Dibuat',   'at' => $booking->created_at,   'done' => true,                          'color' => 'bg-zinc-400'],
                            ['label' => 'Dikonfirmasi',     'at' => $booking->confirmed_at,  'done' => !is_null($booking->confirmed_at), 'color' => 'bg-blue-500'],
                            ['label' => 'Selesai',          'at' => $booking->completed_at,  'done' => !is_null($booking->completed_at), 'color' => 'bg-emerald-500'],
                        ];
                        if ($booking->isCancelled()) {
                            $timeline[] = ['label' => 'Dibatalkan', 'at' => $booking->cancelled_at, 'done' => true, 'color' => 'bg-red-500'];
                        }
                        if ($booking->status === 'no_show') {
                            $timeline[] = ['label' => 'Tidak Hadir', 'at' => $booking->updated_at, 'done' => true, 'color' => 'bg-zinc-400'];
                        }
                    @endphp
                    @foreach($timeline as $t)
                    <div class="flex items-start gap-3">
                        <div class="w-2.5 h-2.5 rounded-full mt-1 flex-shrink-0 {{ $t['done'] ? $t['color'] : 'bg-zinc-200' }}"></div>
                        <div>
                            <p class="text-sm font-medium {{ $t['done'] ? 'text-zinc-800' : 'text-zinc-400' }}">{{ $t['label'] }}</p>
                            @if($t['done'] && $t['at'])
                            <p class="text-xs text-zinc-400">{{ \Carbon\Carbon::parse($t['at'])->isoFormat('D MMM Y, HH:mm') }}</p>
                            @endif
                        </div>
                    </div>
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
                            {{ strtoupper(substr($booking->customer?->name ?? '?', 0, 2)) }}
                        </span>
                    </div>
                    <div>
                        <p class="font-semibold text-zinc-800">{{ $booking->customer?->name ?? '-' }}</p>
                        <p class="text-xs text-zinc-500">{{ $booking->customer?->email }}</p>
                    </div>
                </div>
                @if($booking->customer?->phone)
                <div class="pt-2 border-t border-zinc-100 flex justify-between items-center">
                    <span class="text-xs text-zinc-400">Nomor HP</span>
                    <span class="text-sm font-medium text-zinc-700">{{ $booking->customer->phone }}</span>
                </div>
                @endif
                <a href="{{ route('admin.users.show', $booking->customer) }}"
                   class="btn btn-secondary btn-sm w-full justify-center">Lihat Profil</a>
            </div>
        </div>

        {{-- Barber --}}
        <div class="card">
            <div class="card-header"><h3 class="font-semibold text-zinc-800">Barber</h3></div>
            <div class="card-body space-y-3">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full bg-zinc-800 flex items-center justify-center flex-shrink-0">
                        <span class="text-white font-bold text-sm">
                            {{ strtoupper(substr($booking->barber?->name ?? '?', 0, 2)) }}
                        </span>
                    </div>
                    <div>
                        <p class="font-semibold text-zinc-800">{{ $booking->barber?->name ?? '-' }}</p>
                        @if($booking->barber?->barberProfile?->specialization)
                        <p class="text-xs text-zinc-500">{{ $booking->barber->barberProfile->specialization }}</p>
                        @endif
                    </div>
                </div>
                @if($booking->barber?->barberProfile)
                <div class="pt-2 border-t border-zinc-100 grid grid-cols-2 gap-3 text-center">
                    <div>
                        <p class="text-lg font-bold text-amber-500">★ {{ $booking->barber->barberProfile->rating }}</p>
                        <p class="text-xs text-zinc-400">Rating</p>
                    </div>
                    <div>
                        <p class="text-lg font-bold text-zinc-800">{{ $booking->barber->barberProfile->total_bookings }}</p>
                        <p class="text-xs text-zinc-400">Total Booking</p>
                    </div>
                </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
