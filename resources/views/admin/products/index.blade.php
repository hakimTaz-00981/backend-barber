@extends('admin.layouts.app')
@section('title', 'Manajemen Produk')
@section('breadcrumb', 'Katalog / Produk')

@section('content')
<div class="page-header">
    <div>
        <h2 class="page-title">Produk</h2>
        <p class="page-subtitle">Kelola produk parfum, pomade, dan minyak rambut.</p>
    </div>
    <a href="{{ route('admin.products.create') }}" class="btn btn-primary">Tambah Produk</a>
</div>

<div class="card mb-5">
    <div class="card-body">
        <form method="GET" class="flex flex-wrap gap-3 items-end">
            <div class="flex-1 min-w-48">
                <label class="form-label">Cari Produk</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Nama produk atau brand..." class="form-input">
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
            <div class="w-36">
                <label class="form-label">Stok Maks</label>
                <input type="number" name="stock" value="{{ request('stock') }}" placeholder="Misal: 5" class="form-input" min="0">
            </div>
            <div class="flex gap-2">
                <button type="submit" class="btn btn-primary">Cari</button>
                <a href="{{ route('admin.products.index') }}" class="btn btn-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Produk</th>
                    <th>Kategori</th>
                    <th>Brand</th>
                    <th>Harga</th>
                    <th class="text-center">Stok</th>
                    <th class="text-center">Terjual</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($products as $product)
                <tr>
                    <td>
                        <div class="flex items-center gap-3">
                            @if($product->image)
                            <img src="{{ asset('storage/'.$product->image) }}" class="w-9 h-9 rounded-lg object-cover border border-zinc-100 flex-shrink-0">
                            @else
                            <div class="w-9 h-9 rounded-lg bg-zinc-100 flex-shrink-0"></div>
                            @endif
                            <div>
                                <p class="font-medium text-zinc-800">{{ $product->name }}</p>
                                <p class="text-xs text-zinc-400 font-mono">{{ $product->sku ?? '—' }}</p>
                            </div>
                        </div>
                    </td>
                    <td><span class="badge badge-zinc">{{ $product->category?->name }}</span></td>
                    <td class="text-zinc-600">{{ $product->brand ?? '—' }}</td>
                    <td>
                        <p class="font-semibold text-zinc-800">Rp {{ number_format($product->final_price,0,',','.') }}</p>
                        @if($product->has_discount)
                        <p class="text-xs text-zinc-400 line-through">Rp {{ number_format($product->price,0,',','.') }}</p>
                        @endif
                    </td>
                    <td class="text-center">
                        <span class="font-semibold {{ $product->stock == 0 ? 'text-red-600' : ($product->stock <= 5 ? 'text-amber-600' : 'text-zinc-800') }}">
                            {{ $product->stock }}
                        </span>
                        <span class="text-xs text-zinc-400"> {{ $product->unit }}</span>
                    </td>
                    <td class="text-center text-zinc-600">{{ $product->total_sold }}</td>
                    <td>
                        <div class="flex flex-col gap-1">
                            <span class="badge {{ $product->is_active ? 'badge-green' : 'badge-zinc' }}">{{ $product->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                            @if($product->is_featured)
                            <span class="badge badge-amber">Featured</span>
                            @endif
                        </div>
                    </td>
                    <td>
                        <div class="flex items-center gap-2">
                            <a href="{{ route('admin.products.edit', $product) }}" class="btn btn-secondary btn-sm">Edit</a>
                            <form method="POST" action="{{ route('admin.products.destroy', $product) }}">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-danger btn-sm" data-confirm="Hapus produk {{ $product->name }}?">Hapus</button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr><td colspan="8" class="text-center text-zinc-400 py-10">Belum ada produk.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('admin.partials.pagination', ['paginator' => $products])
</div>
@endsection
