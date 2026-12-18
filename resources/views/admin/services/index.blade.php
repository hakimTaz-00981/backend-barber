@extends('admin.layouts.app')
@section('title', 'Manajemen Layanan')
@section('breadcrumb', 'Katalog / Layanan')

@section('content')
<div class="page-header">
    <div>
        <h2 class="page-title">Layanan</h2>
        <p class="page-subtitle">Kelola layanan potong rambut dan perawatan.</p>
    </div>
    <a href="{{ route('admin.services.create') }}" class="btn btn-primary">Tambah Layanan</a>
</div>

<div class="card mb-5">
    <div class="card-body">
        <form method="GET" class="flex flex-wrap gap-3 items-end">
            <div class="flex-1 min-w-48">
                <label class="form-label">Cari Layanan</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Nama layanan..." class="form-input">
            </div>
            <div class="w-44">
                <label class="form-label">Kategori</label>
                <select name="category_id" class="form-select">
                    <option value="">Semua Kategori</option>
                    @foreach($categories as $cat)
                    <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="btn btn-primary">Cari</button>
                <a href="{{ route('admin.services.index') }}" class="btn btn-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Layanan</th>
                    <th>Kategori</th>
                    <th>Durasi</th>
                    <th>Harga</th>
                    <th>Diskon</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($services as $service)
                <tr>
                    <td>
                        <p class="font-medium text-zinc-800">{{ $service->name }}</p>
                        @if($service->description)
                        <p class="text-xs text-zinc-400 truncate max-w-48">{{ $service->description }}</p>
                        @endif
                    </td>
                    <td><span class="badge badge-zinc">{{ $service->category?->name }}</span></td>
                    <td class="text-zinc-600">{{ $service->duration_minutes }} menit</td>
                    <td class="font-semibold text-zinc-800">Rp {{ number_format($service->price,0,',','.') }}</td>
                    <td>
                        @if($service->discount_price)
                        <span class="text-emerald-600 font-medium text-sm">Rp {{ number_format($service->discount_price,0,',','.') }}</span>
                        @else
                        <span class="text-zinc-300">—</span>
                        @endif
                    </td>
                    <td>
                        <span class="badge {{ $service->is_active ? 'badge-green' : 'badge-zinc' }}">
                            {{ $service->is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </td>
                    <td>
                        <div class="flex items-center gap-2">
                            <a href="{{ route('admin.services.edit', $service) }}" class="btn btn-secondary btn-sm">Edit</a>
                            <form method="POST" action="{{ route('admin.services.destroy', $service) }}">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-danger btn-sm" data-confirm="Hapus layanan {{ $service->name }}?">Hapus</button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr><td colspan="7" class="text-center text-zinc-400 py-10">Belum ada layanan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('admin.partials.pagination', ['paginator' => $services])
</div>
@endsection
