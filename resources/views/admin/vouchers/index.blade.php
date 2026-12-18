@extends('admin.layouts.app')
@section('title', 'Manajemen Voucher')
@section('breadcrumb', 'Katalog / Voucher')

@section('content')
<div class="page-header">
    <div>
        <h2 class="page-title">Voucher & Promo</h2>
        <p class="page-subtitle">Kelola kode diskon untuk booking dan pembelian produk.</p>
    </div>
    <a href="{{ route('admin.vouchers.create') }}" class="btn btn-primary">Buat Voucher</a>
</div>

<div class="card">
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama</th>
                    <th>Tipe</th>
                    <th>Nilai</th>
                    <th>Min. Belanja</th>
                    <th>Berlaku</th>
                    <th>Kuota</th>
                    <th>Untuk</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($vouchers as $voucher)
                @php
                    $isExpired = $voucher->valid_until < today();
                    $isQuotaFull = $voucher->quota && $voucher->used_count >= $voucher->quota;
                @endphp
                <tr>
                    <td>
                        <span class="font-mono font-bold text-zinc-800 bg-zinc-100 px-2 py-0.5 rounded text-xs">{{ $voucher->code }}</span>
                    </td>
                    <td>
                        <p class="font-medium text-zinc-800">{{ $voucher->name }}</p>
                        @if($voucher->description)
                        <p class="text-xs text-zinc-400 truncate max-w-40">{{ $voucher->description }}</p>
                        @endif
                    </td>
                    <td>
                        <span class="badge {{ $voucher->type == 'percentage' ? 'badge-blue' : 'badge-purple' }}">
                            {{ $voucher->type == 'percentage' ? 'Persentase' : 'Nominal' }}
                        </span>
                    </td>
                    <td class="font-semibold text-zinc-800">
                        @if($voucher->type == 'percentage')
                            {{ $voucher->value }}%
                            @if($voucher->max_discount)
                            <p class="text-xs text-zinc-400 font-normal">maks Rp {{ number_format($voucher->max_discount,0,',','.') }}</p>
                            @endif
                        @else
                            Rp {{ number_format($voucher->value,0,',','.') }}
                        @endif
                    </td>
                    <td class="text-zinc-600 text-sm">
                        @if($voucher->min_purchase > 0)
                            Rp {{ number_format($voucher->min_purchase,0,',','.') }}
                        @else
                            <span class="text-zinc-300">—</span>
                        @endif
                    </td>
                    <td>
                        <p class="text-xs text-zinc-700">{{ $voucher->valid_from->format('d M Y') }}</p>
                        <p class="text-xs text-zinc-400">s/d {{ $voucher->valid_until->format('d M Y') }}</p>
                    </td>
                    <td class="text-sm text-center">
                        @if($voucher->quota)
                            <span class="{{ $isQuotaFull ? 'text-red-500 font-semibold' : 'text-zinc-700' }}">
                                {{ $voucher->used_count }}/{{ $voucher->quota }}
                            </span>
                        @else
                            <span class="text-zinc-400">∞</span>
                        @endif
                    </td>
                    <td>
                        <span class="badge badge-zinc capitalize">{{ $voucher->applies_to }}</span>
                    </td>
                    <td>
                        @if($isExpired)
                            <span class="badge badge-zinc">Kadaluarsa</span>
                        @elseif($isQuotaFull)
                            <span class="badge badge-red">Kuota Habis</span>
                        @elseif($voucher->is_active)
                            <span class="badge badge-green">Aktif</span>
                        @else
                            <span class="badge badge-zinc">Nonaktif</span>
                        @endif
                    </td>
                    <td>
                        <div class="flex items-center gap-2">
                            <a href="{{ route('admin.vouchers.edit', $voucher) }}" class="btn btn-secondary btn-sm">Edit</a>
                            <form method="POST" action="{{ route('admin.vouchers.destroy', $voucher) }}">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-danger btn-sm"
                                        data-confirm="Hapus voucher {{ $voucher->code }}?">Hapus</button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr><td colspan="10" class="text-center text-zinc-400 py-10">Belum ada voucher.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('admin.partials.pagination', ['paginator' => $vouchers])
</div>
@endsection
