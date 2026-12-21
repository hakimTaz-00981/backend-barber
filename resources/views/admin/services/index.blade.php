@extends('admin.layouts.app')
@section('title', 'Manajemen Layanan')
@section('breadcrumb', 'Katalog / Layanan')

@section('content')
<div class="page-header">
    <div>
        <h2 class="page-title">Layanan</h2>
        <p class="page-subtitle">Kelola layanan potong rambut, perawatan, dan lainnya.</p>
    </div>
    <a href="{{ route('admin.services.create') }}" class="btn btn-primary">Tambah Layanan</a>
</div>

{{-- Filter --}}
<div class="card mb-5">
    <div class="card-body">
        <form method="GET" class="flex flex-wrap gap-3 items-end">
            <div class="flex-1 min-w-48">
                <label class="form-label">Cari Layanan</label>
                <input type="text" name="search" value="{{ request('search') }}"
                       placeholder="Nama layanan..." class="form-input">
            </div>
            <div class="w-44">
                <label class="form-label">Kategori</label>
                <select name="category_id" class="form-select">
                    <option value="">Semua Kategori</option>
                    @foreach($categories as $cat)
                    <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>
                        {{ $cat->name }}
                    </option>
                    @endforeach
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="btn btn-primary">Cari</button>
                @if(request()->hasAny(['search','category_id']))
                <a href="{{ route('admin.services.index') }}" class="btn btn-secondary">Reset</a>
                @endif
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <p class="text-sm font-medium text-zinc-600">
            <strong>{{ $services->total() }}</strong> layanan terdaftar
        </p>
    </div>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Layanan</th>
                    <th>Kategori</th>
                    <th class="text-center">Durasi</th>
                    <th class="text-right">Harga</th>
                    <th>Status</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($services as $service)
                <tr>
                    <td>
                        <div class="flex items-center gap-3">
                            @if($service->image)
                            <img src="{{ asset('storage/'.$service->image) }}"
                                 class="w-9 h-9 rounded-lg object-cover border border-zinc-100 flex-shrink-0">
                            @else
                            <div class="w-9 h-9 rounded-lg bg-zinc-100 flex-shrink-0"></div>
                            @endif
                            <div>
                                <p class="font-medium text-zinc-800">{{ $service->name }}</p>
                                @if($service->description)
                                <p class="text-xs text-zinc-400 truncate max-w-52">{{ $service->description }}</p>
                                @endif
                            </div>
                        </div>
                    </td>
                    <td>
                        <span class="badge badge-zinc">{{ $service->category?->name }}</span>
                    </td>
                    <td class="text-center text-zinc-600 text-sm">
                        {{ $service->duration_minutes }} menit
                    </td>
                    <td class="text-right">
                        @if($service->has_discount)
                        <p class="font-semibold text-zinc-800 text-sm">
                            Rp {{ number_format($service->discount_price,0,',','.') }}
                        </p>
                        <p class="text-xs text-zinc-400 line-through">
                            Rp {{ number_format($service->price,0,',','.') }}
                        </p>
                        @else
                        <p class="font-semibold text-zinc-800 text-sm">
                            Rp {{ number_format($service->price,0,',','.') }}
                        </p>
                        @endif
                    </td>
                    <td>
                        <span class="badge {{ $service->is_active ? 'badge-green' : 'badge-zinc' }}">
                            {{ $service->is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </td>
                    <td class="text-right">
                        <div class="flex items-center justify-end gap-2">
                            <a href="{{ route('admin.services.edit', $service) }}"
                               class="btn btn-secondary btn-sm">Edit</a>
                            <form method="POST" action="{{ route('admin.services.destroy', $service) }}">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-danger btn-sm"
                                        data-confirm="Hapus layanan '{{ $service->name }}'?">
                                    Hapus
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="py-16 text-center">
                        <p class="text-zinc-400 text-sm">Belum ada layanan.</p>
                        <a href="{{ route('admin.services.create') }}"
                           class="text-amber-600 text-xs hover:underline mt-1 inline-block">
                            Tambah layanan pertama
                        </a>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('admin.partials.pagination', ['paginator' => $services])
</div>
@endsection
