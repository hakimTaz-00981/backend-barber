@extends('admin.layouts.app')
@section('title', 'Notifikasi')
@section('breadcrumb', 'Sistem / Notifikasi')

@section('content')
<div class="page-header">
    <div>
        <h2 class="page-title">Notifikasi</h2>
        <p class="page-subtitle">Kirim broadcast notifikasi ke user dan lihat riwayat pengiriman.</p>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">

    {{-- ── Form Broadcast ───────────────────────── --}}
    <div class="card">
        <div class="card-header">
            <h3 class="font-semibold text-zinc-800">Kirim Broadcast</h3>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('admin.notifications.broadcast') }}" class="space-y-4">
                @csrf

                <div>
                    <label class="form-label">Target Penerima</label>
                    <select name="target_role" class="form-select">
                        <option value="all">Semua Pengguna</option>
                        <option value="customer">Customer Saja</option>
                        <option value="barber">Barber Saja</option>
                    </select>
                </div>

                <div>
                    <label class="form-label">Judul Notifikasi <span class="text-red-500">*</span></label>
                    <input type="text" name="title" value="{{ old('title') }}" required
                           class="form-input {{ $errors->has('title') ? 'form-input-error' : '' }}"
                           placeholder="Promo Akhir Tahun! 🎉" maxlength="100">
                    @error('title') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="form-label">Isi Pesan <span class="text-red-500">*</span></label>
                    <textarea name="body" rows="4" required
                              class="form-textarea {{ $errors->has('body') ? 'form-input-error' : '' }}"
                              placeholder="Dapatkan diskon 20% untuk semua layanan s/d 31 Desember..." maxlength="500">{{ old('body') }}</textarea>
                    <p class="form-hint">Maks 500 karakter</p>
                    @error('body') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="form-label">Tipe Notifikasi</label>
                    <select name="type" class="form-select">
                        <option value="promo">Promo</option>
                        <option value="announcement">Pengumuman</option>
                        <option value="reminder">Reminder</option>
                        <option value="update">Update Sistem</option>
                    </select>
                </div>

                <button type="submit" class="btn btn-primary w-full"
                        data-confirm="Kirim notifikasi ke semua user yang dipilih?">
                    Kirim Sekarang
                </button>
            </form>
        </div>
    </div>

    {{-- ── Riwayat Notifikasi ───────────────────── --}}
    <div class="lg:col-span-2 card">
        <div class="card-header">
            <h3 class="font-semibold text-zinc-800">Riwayat Pengiriman</h3>
            <span class="text-xs text-zinc-400">{{ $notifications->total() }} total</span>
        </div>
        <div class="divide-y divide-zinc-50">
            @forelse($notifications as $notif)
            <div class="px-5 py-4">
                <div class="flex items-start justify-between gap-4">
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2 mb-1 flex-wrap">
                            <p class="font-semibold text-zinc-800 text-sm">{{ $notif->title }}</p>
                            <span class="badge badge-zinc capitalize">{{ $notif->type }}</span>
                            @if(!$notif->is_read)
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500 flex-shrink-0"></span>
                            @endif
                        </div>
                        <p class="text-sm text-zinc-500 truncate">{{ $notif->body }}</p>
                        <div class="flex items-center gap-3 mt-1.5">
                            @if($notif->user)
                            <span class="text-xs text-zinc-400">
                                ke: <span class="font-medium text-zinc-600">{{ $notif->user->name }}</span>
                                <span class="badge badge-zinc ml-1">{{ $notif->user->role }}</span>
                            </span>
                            @endif
                        </div>
                    </div>
                    <div class="text-right flex-shrink-0">
                        <p class="text-xs text-zinc-400">{{ $notif->created_at->diffForHumans() }}</p>
                        @if($notif->is_read)
                        <p class="text-xs text-emerald-500 mt-0.5">Dibaca</p>
                        @else
                        <p class="text-xs text-zinc-400 mt-0.5">Belum dibaca</p>
                        @endif
                    </div>
                </div>
            </div>
            @empty
            <div class="px-5 py-12 text-center">
                <p class="text-zinc-400">Belum ada notifikasi terkirim.</p>
            </div>
            @endforelse
        </div>
        @include('admin.partials.pagination', ['paginator' => $notifications])
    </div>
</div>
@endsection
