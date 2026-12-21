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

{{-- Stats --}}
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-5">
    <div class="stat-card">
        <p class="text-xs font-medium text-zinc-400 uppercase tracking-wide">Total Produk</p>
        <p class="text-3xl font-bold text-zinc-900 mt-1">{{ $totalProducts }}</p>
        <p class="text-xs text-zinc-400 mt-1">{{ $totalCategories }} kategori</p>
    </div>
    <div class="stat-card">
        <p class="text-xs font-medium text-zinc-400 uppercase tracking-wide">Stok Habis</p>
        <p class="text-3xl font-bold {{ $outOfStock > 0 ? 'text-red-500' : 'text-zinc-900' }} mt-1">{{ $outOfStock }}</p>
        @if($outOfStock > 0)
        <a href="{{ route('admin.products.index', ['stock_filter' => 'out']) }}"
           class="text-xs text-red-500 hover:underline mt-1 inline-block font-medium">Lihat produk</a>
        @else
        <p class="text-xs text-zinc-400 mt-1">Semua tersedia</p>
        @endif
    </div>
    <div class="stat-card">
        <p class="text-xs font-medium text-zinc-400 uppercase tracking-wide">Stok Menipis (≤5)</p>
        <p class="text-3xl font-bold {{ $lowStock > 0 ? 'text-amber-500' : 'text-zinc-900' }} mt-1">{{ $lowStock }}</p>
        @if($lowStock > 0)
        <a href="{{ route('admin.products.index', ['stock_filter' => 'low']) }}"
           class="text-xs text-amber-500 hover:underline mt-1 inline-block font-medium">Lihat produk</a>
        @endif
    </div>
    <div class="stat-card">
        <p class="text-xs font-medium text-zinc-400 uppercase tracking-wide">Stok Normal</p>
        <p class="text-3xl font-bold text-emerald-600 mt-1">{{ $totalProducts - $outOfStock - $lowStock }}</p>
        <p class="text-xs text-zinc-400 mt-1">Stok > 5</p>
    </div>
</div>

{{-- Filter --}}
<div class="card mb-5">
    <div class="card-body">
        <form method="GET" class="flex flex-wrap gap-3 items-end">
            <div class="flex-1 min-w-48">
                <label class="form-label">Cari Produk</label>
                <input type="text" name="search" value="{{ request('search') }}"
                       placeholder="Nama, brand, atau SKU..." class="form-input">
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
            <div class="w-40">
                <label class="form-label">Kondisi Stok</label>
                <select name="stock_filter" class="form-select">
                    <option value="">Semua</option>
                    <option value="out" {{ request('stock_filter') == 'out' ? 'selected' : '' }}>Habis</option>
                    <option value="low" {{ request('stock_filter') == 'low' ? 'selected' : '' }}>Menipis (≤5)</option>
                    <option value="ok"  {{ request('stock_filter') == 'ok'  ? 'selected' : '' }}>Normal (>5)</option>
                </select>
            </div>
            <div class="w-36">
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    <option value="">Semua</option>
                    <option value="active"   {{ request('status') == 'active'   ? 'selected' : '' }}>Aktif</option>
                    <option value="inactive" {{ request('status') == 'inactive' ? 'selected' : '' }}>Nonaktif</option>
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="btn btn-primary">Cari</button>
                @if(request()->hasAny(['search','category_id','stock_filter','status']))
                <a href="{{ route('admin.products.index') }}" class="btn btn-secondary">Reset</a>
                @endif
            </div>
        </form>
    </div>
</div>

{{-- Table --}}
<div class="card">
    <div class="card-header">
        <p class="text-sm font-medium text-zinc-600">
            Menampilkan <strong>{{ $products->total() }}</strong> produk
        </p>
    </div>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Produk</th>
                    <th>Kategori</th>
                    <th>Harga</th>
                    <th class="text-center">Stok</th>
                    <th class="text-center">Terjual</th>
                    <th>Status</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($products as $product)
                <tr>
                    <td>
                        <div class="flex items-center gap-3">
                            @if($product->image)
                            <img src="{{ asset('storage/'.$product->image) }}"
                                 class="w-10 h-10 rounded-xl object-cover border border-zinc-100 flex-shrink-0">
                            @else
                            <div class="w-10 h-10 rounded-xl bg-zinc-100 flex-shrink-0 flex items-center justify-center">
                                <span class="text-zinc-400 text-xs">foto</span>
                            </div>
                            @endif
                            <div>
                                <p class="font-medium text-zinc-800">{{ $product->name }}</p>
                                <p class="text-xs text-zinc-400">
                                    {{ $product->brand ?? '' }}
                                    @if($product->sku)
                                    · <span class="font-mono">{{ $product->sku }}</span>
                                    @endif
                                </p>
                            </div>
                        </div>
                    </td>
                    <td><span class="badge badge-zinc">{{ $product->category?->name }}</span></td>
                    <td>
                        <p class="font-semibold text-zinc-800 text-sm">Rp {{ number_format($product->final_price,0,',','.') }}</p>
                        @if($product->has_discount)
                        <p class="text-xs text-zinc-400 line-through">Rp {{ number_format($product->price,0,',','.') }}</p>
                        @endif
                    </td>
                    <td class="text-center" x-data="{ open: false }">
                        {{-- Badge stok --}}
                        <div class="flex flex-col items-center gap-1">
                            @if($product->stock == 0)
                                <span class="badge badge-red">Habis</span>
                            @elseif($product->stock <= 5)
                                <span class="badge badge-amber">{{ $product->stock }} {{ $product->unit }}</span>
                            @else
                                <span class="font-semibold text-zinc-800">{{ $product->stock }}</span>
                                <span class="text-xs text-zinc-400">{{ $product->unit }}</span>
                            @endif

                            {{-- Tambah Stok Cepat --}}
                            <button @click="open = !open"
                                    class="text-xs text-amber-600 hover:text-amber-500 font-medium hover:underline">
                                + Tambah
                            </button>
                        </div>

                        {{-- Modal tambah stok --}}
                        <div x-show="open" @click.outside="open = false" x-cloak
                             class="absolute mt-1 w-56 bg-white border border-zinc-200 rounded-xl shadow-xl p-4 z-20 text-left">
                            <p class="text-xs font-semibold text-zinc-700 mb-3">Tambah Stok — {{ Str::limit($product->name, 20) }}</p>
                            <form method="POST" action="{{ route('admin.products.add-stock', $product) }}" class="space-y-2">
                                @csrf
                                <div>
                                    <label class="form-label">Jumlah</label>
                                    <input type="number" name="quantity" min="1" max="9999"
                                           value="1" required class="form-input text-sm py-2">
                                </div>
                                <div>
                                    <label class="form-label">Catatan (opsional)</label>
                                    <input type="text" name="note" placeholder="Misal: Restock dari supplier"
                                           class="form-input text-xs py-2">
                                </div>
                                <button type="submit" class="btn btn-primary btn-sm w-full justify-center">
                                    Tambah Stok
                                </button>
                            </form>
                        </div>
                    </td>
                    <td class="text-center text-zinc-600 text-sm">{{ $product->total_sold }}</td>
                    <td>
                        <div class="flex flex-col gap-1">
                            <span class="badge {{ $product->is_active ? 'badge-green' : 'badge-zinc' }}">
                                {{ $product->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                            @if($product->is_featured)
                            <span class="badge badge-amber">Featured</span>
                            @endif
                        </div>
                    </td>
                    <td class="text-right">
                        <div class="flex items-center justify-end gap-2">
                            <a href="{{ route('admin.products.edit', $product) }}"
                               class="btn btn-secondary btn-sm">Edit</a>
                            <form method="POST" action="{{ route('admin.products.destroy', $product) }}">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-danger btn-sm"
                                        data-confirm="Hapus produk '{{ $product->name }}'? Tindakan ini tidak bisa dibatalkan.">
                                    Hapus
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="py-16 text-center">
                        <p class="text-zinc-400 text-sm">Belum ada produk.</p>
                        @if(request()->hasAny(['search','category_id','stock_filter','status']))
                        <a href="{{ route('admin.products.index') }}" class="text-amber-600 text-xs hover:underline mt-1 inline-block">Hapus filter</a>
                        @endif
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('admin.partials.pagination', ['paginator' => $products])
</div>
@endsection
