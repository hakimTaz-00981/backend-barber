@extends('admin.layouts.app')
@section('title', 'Detail Pengguna — ' . $user->name)
@section('breadcrumb', 'SDM / Pengguna / Detail')

@section('content')
<div class="page-header">
    <div>
        <a href="{{ route('admin.users.index') }}" class="text-sm text-zinc-500 hover:text-zinc-700 inline-flex items-center gap-1 mb-1">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            Kembali
        </a>
        <h2 class="page-title">{{ $user->name }}</h2>
    </div>
    @if($user->id !== auth()->id())
    <form method="POST" action="{{ route('admin.users.toggle-active', $user) }}">
        @csrf
        <button type="submit" class="btn {{ $user->is_active ? 'btn-danger' : 'btn-success' }}"
                data-confirm="{{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }} akun {{ $user->name }}?">
            {{ $user->is_active ? 'Nonaktifkan Akun' : 'Aktifkan Akun' }}
        </button>
    </form>
    @endif
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">

    {{-- Profil --}}
    <div class="space-y-5">
        <div class="card">
            <div class="card-body text-center">
                <div class="w-20 h-20 rounded-full {{ $user->role == 'barber' ? 'bg-zinc-800' : 'bg-amber-100' }} flex items-center justify-center mx-auto mb-3">
                    <span class="{{ $user->role == 'barber' ? 'text-white' : 'text-amber-700' }} font-black text-2xl">{{ strtoupper(substr($user->name,0,2)) }}</span>
                </div>
                <h3 class="font-bold text-zinc-900 text-lg">{{ $user->name }}</h3>
                <p class="text-sm text-zinc-500">{{ $user->email }}</p>
                <div class="flex items-center justify-center gap-2 mt-2">
                    <span class="badge {{ $user->role == 'admin' ? 'badge-purple' : ($user->role == 'barber' ? 'badge-zinc' : 'badge-blue') }}">{{ ucfirst($user->role) }}</span>
                    <span class="badge {{ $user->is_active ? 'badge-green' : 'badge-red' }}">{{ $user->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                </div>
            </div>
            <div class="border-t border-zinc-100 divide-y divide-zinc-50">
                @if($user->phone)
                <div class="px-5 py-3 flex justify-between">
                    <span class="text-xs text-zinc-400">Nomor HP</span>
                    <span class="text-sm font-medium text-zinc-700">{{ $user->phone }}</span>
                </div>
                @endif
                @if($user->gender)
                <div class="px-5 py-3 flex justify-between">
                    <span class="text-xs text-zinc-400">Jenis Kelamin</span>
                    <span class="text-sm font-medium text-zinc-700 capitalize">{{ $user->gender }}</span>
                </div>
                @endif
                @if($user->date_of_birth)
                <div class="px-5 py-3 flex justify-between">
                    <span class="text-xs text-zinc-400">Tanggal Lahir</span>
                    <span class="text-sm font-medium text-zinc-700">{{ $user->date_of_birth->format('d M Y') }}</span>
                </div>
                @endif
                <div class="px-5 py-3 flex justify-between">
                    <span class="text-xs text-zinc-400">Bergabung</span>
                    <span class="text-sm font-medium text-zinc-700">{{ $user->created_at->format('d M Y') }}</span>
                </div>
            </div>
        </div>

        @if($user->isBarber() && $user->barberProfile)
        <div class="card">
            <div class="card-header"><h3 class="font-semibold text-zinc-800">Profil Barber</h3></div>
            <div class="card-body space-y-3">
                @if($user->barberProfile->nickname)
                <div>
                    <p class="text-xs text-zinc-400">Nama Panggilan</p>
                    <p class="text-sm font-medium text-zinc-700">{{ $user->barberProfile->nickname }}</p>
                </div>
                @endif
                @if($user->barberProfile->specialization)
                <div>
                    <p class="text-xs text-zinc-400">Spesialisasi</p>
                    <p class="text-sm font-medium text-zinc-700">{{ $user->barberProfile->specialization }}</p>
                </div>
                @endif
                @if($user->barberProfile->bio)
                <div>
                    <p class="text-xs text-zinc-400">Bio</p>
                    <p class="text-sm text-zinc-600">{{ $user->barberProfile->bio }}</p>
                </div>
                @endif
                <div class="pt-2 border-t border-zinc-100 grid grid-cols-2 gap-3 text-center">
                    <div>
                        <p class="text-xl font-bold text-amber-500">{{ $user->barberProfile->rating }}</p>
                        <p class="text-xs text-zinc-400">Rating</p>
                    </div>
                    <div>
                        <p class="text-xl font-bold text-zinc-800">{{ $user->barberProfile->experience_years }}</p>
                        <p class="text-xs text-zinc-400">Tahun Pengalaman</p>
                    </div>
                </div>
                <div class="flex gap-2">
                    <a href="{{ route('admin.barbers.schedule', $user) }}" class="btn btn-secondary btn-sm flex-1 justify-center">Jadwal</a>
                    <a href="{{ route('admin.barbers.calendar', $user) }}" class="btn btn-secondary btn-sm flex-1 justify-center">Kalender</a>
                </div>
            </div>
        </div>
        @endif
    </div>

    {{-- Statistik --}}
    <div class="lg:col-span-2 space-y-5">
        @if(!empty($stats))
        <div class="grid grid-cols-2 sm:grid-cols-{{ count($stats) }} gap-4">
            @foreach($stats as $key => $value)
            <div class="stat-card text-center">
                <p class="text-2xl font-bold text-zinc-900">
                    @if(str_contains($key,'revenue') || str_contains($key,'spent'))
                        Rp {{ number_format($value,0,',','.') }}
                    @elseif($key == 'rating')
                        {{ $value }} <span class="text-amber-400">★</span>
                    @else
                        {{ $value }}
                    @endif
                </p>
                <p class="text-xs text-zinc-400 mt-1 capitalize">{{ str_replace('_',' ',$key) }}</p>
            </div>
            @endforeach
        </div>
        @endif

        @if($user->isCustomer())
        {{-- Riwayat Booking --}}
        <div class="card">
            <div class="card-header">
                <h3 class="font-semibold text-zinc-800">Riwayat Booking</h3>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Kode</th><th>Barber</th><th>Tanggal</th><th>Total</th><th>Status</th></tr></thead>
                    <tbody>
                        @forelse($user->bookingsAsCustomer()->with('barber:id,name')->latest()->limit(5)->get() as $b)
                        <tr>
                            <td><a href="{{ route('admin.bookings.show', $b) }}" class="font-mono text-xs text-amber-600 font-semibold">{{ $b->booking_code }}</a></td>
                            <td class="text-zinc-600">{{ $b->barber?->name }}</td>
                            <td class="text-zinc-500 text-xs">{{ $b->booking_date->format('d M Y') }}</td>
                            <td class="font-semibold">Rp {{ number_format($b->total_price,0,',','.') }}</td>
                            <td>@include('admin.partials.booking-status', ['status' => $b->status])</td>
                        </tr>
                        @empty
                        <tr><td colspan="5" class="text-center text-zinc-400 py-4 text-sm">Belum ada booking.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @elseif($user->isBarber())
        {{-- Booking sebagai barber --}}
        <div class="card">
            <div class="card-header">
                <h3 class="font-semibold text-zinc-800">Booking Terbaru</h3>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Kode</th><th>Customer</th><th>Tanggal</th><th>Total</th><th>Status</th></tr></thead>
                    <tbody>
                        @forelse($user->bookingsAsBarber()->with('customer:id,name')->latest()->limit(5)->get() as $b)
                        <tr>
                            <td><a href="{{ route('admin.bookings.show', $b) }}" class="font-mono text-xs text-amber-600 font-semibold">{{ $b->booking_code }}</a></td>
                            <td class="text-zinc-600">{{ $b->customer?->name }}</td>
                            <td class="text-zinc-500 text-xs">{{ $b->booking_date->format('d M Y') }}</td>
                            <td class="font-semibold">Rp {{ number_format($b->total_price,0,',','.') }}</td>
                            <td>@include('admin.partials.booking-status', ['status' => $b->status])</td>
                        </tr>
                        @empty
                        <tr><td colspan="5" class="text-center text-zinc-400 py-4 text-sm">Belum ada booking.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @endif
    </div>
</div>
@endsection
