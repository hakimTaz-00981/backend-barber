@extends('admin.layouts.app')
@section('title', isset($product) ? 'Edit Produk — ' . $product->name : 'Tambah Produk')
@section('breadcrumb', 'Katalog / Produk / ' . (isset($product) ? 'Edit' : 'Tambah'))

@section('content')
<div class="page-header">
    <div>
        <a href="{{ route('admin.products.index') }}"
           class="text-sm text-zinc-500 hover:text-zinc-700 inline-flex items-center gap-1 mb-1">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
            Kembali ke Daftar Produk
        </a>
        <h2 class="page-title">{{ isset($product) ? 'Edit Produk' : 'Tambah Produk Baru' }}</h2>
    </div>
    @if(isset($product))
    <div class="flex items-center gap-2">
        <span class="badge {{ $product->is_active ? 'badge-green' : 'badge-zinc' }}">
            {{ $product->is_active ? 'Aktif' : 'Nonaktif' }}
        </span>
        @if($product->stock <= 5)
        <span class="badge {{ $product->stock == 0 ? 'badge-red' : 'badge-amber' }}">
            Stok: {{ $product->stock }} {{ $product->unit }}
        </span>
        @endif
    </div>
    @endif
</div>

<form method="POST"
      action="{{ isset($product) ? route('admin.products.update', $product) : route('admin.products.store') }}"
      enctype="multipart/form-data"
      x-data="productForm()"
      class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    @csrf
    @if(isset($product)) @method('PUT') @endif

    {{-- ── Kolom Utama ─────────────────────────────── --}}
    <div class="lg:col-span-2 space-y-5">

        {{-- Info Dasar --}}
        <div class="card">
            <div class="card-header">
                <h3 class="font-semibold text-zinc-800">Informasi Produk</h3>
            </div>
            <div class="card-body space-y-4">
                <div>
                    <label class="form-label">Nama Produk <span class="text-red-500">*</span></label>
                    <input type="text" name="name" required
                           value="{{ old('name', $product->name ?? '') }}"
                           class="form-input {{ $errors->has('name') ? 'form-input-error' : '' }}"
                           placeholder="Contoh: Pomade Strong Hold 100gr">
                    @error('name') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="form-label">Kategori <span class="text-red-500">*</span></label>
                        <select name="category_id" required
                                class="form-select {{ $errors->has('category_id') ? 'form-input-error' : '' }}">
                            <option value="">— Pilih Kategori —</option>
                            @foreach($categories as $cat)
                            <option value="{{ $cat->id }}"
                                {{ old('category_id', $product->category_id ?? '') == $cat->id ? 'selected' : '' }}>
                                {{ $cat->name }}
                            </option>
                            @endforeach
                        </select>
                        @error('category_id') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="form-label">Brand / Merek</label>
                        <input type="text" name="brand"
                               value="{{ old('brand', $product->brand ?? '') }}"
                               class="form-input" placeholder="Suavecito, Gatsby, Hafer...">
                    </div>
                </div>

                <div>
                    <label class="form-label">Deskripsi Produk</label>
                    <textarea name="description" rows="4"
                              class="form-textarea"
                              placeholder="Deskripsikan produk secara singkat dan jelas...">{{ old('description', $product->description ?? '') }}</textarea>
                    <p class="form-hint">Maks 2000 karakter. Tampil di halaman detail produk.</p>
                </div>
            </div>
        </div>

        {{-- Harga --}}
        <div class="card">
            <div class="card-header">
                <h3 class="font-semibold text-zinc-800">Harga</h3>
                <p class="text-xs text-zinc-400">Harga diskon harus lebih kecil dari harga normal.</p>
            </div>
            <div class="card-body">
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="form-label">Harga Normal (Rp) <span class="text-red-500">*</span></label>
                        <input type="number" name="price" required min="0"
                               x-model="price"
                               value="{{ old('price', $product->price ?? '') }}"
                               class="form-input {{ $errors->has('price') ? 'form-input-error' : '' }}"
                               placeholder="85000">
                        @error('price') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="form-label">Harga Diskon (Rp)</label>
                        <input type="number" name="discount_price" min="0"
                               x-model="discountPrice"
                               value="{{ old('discount_price', $product->discount_price ?? '') }}"
                               class="form-input {{ $errors->has('discount_price') ? 'form-input-error' : '' }}"
                               placeholder="Kosongkan jika tidak ada diskon">
                        @error('discount_price') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                </div>

                {{-- Preview harga --}}
                <div x-show="price > 0" class="mt-4 p-3 bg-zinc-50 rounded-xl border border-zinc-100">
                    <p class="text-xs text-zinc-400 mb-1">Preview harga:</p>
                    <div class="flex items-center gap-3">
                        <template x-if="discountPrice > 0 && discountPrice < price">
                            <div class="flex items-center gap-2">
                                <span class="text-lg font-bold text-zinc-900"
                                      x-text="'Rp ' + parseInt(discountPrice).toLocaleString('id-ID')"></span>
                                <span class="text-sm text-zinc-400 line-through"
                                      x-text="'Rp ' + parseInt(price).toLocaleString('id-ID')"></span>
                                <span class="badge badge-red text-xs"
                                      x-text="'Hemat ' + Math.round((price - discountPrice) / price * 100) + '%'"></span>
                            </div>
                        </template>
                        <template x-if="!(discountPrice > 0 && discountPrice < price)">
                            <span class="text-lg font-bold text-zinc-900"
                                  x-text="'Rp ' + parseInt(price || 0).toLocaleString('id-ID')"></span>
                        </template>
                    </div>
                </div>
            </div>
        </div>

        {{-- Stok & Detail Fisik --}}
        <div class="card">
            <div class="card-header">
                <h3 class="font-semibold text-zinc-800">Stok & Fisik</h3>
            </div>
            <div class="card-body">
                <div class="grid grid-cols-3 gap-4">
                    <div>
                        <label class="form-label">Stok Awal <span class="text-red-500">*</span></label>
                        <input type="number" name="stock" required min="0"
                               value="{{ old('stock', $product->stock ?? 0) }}"
                               class="form-input {{ $errors->has('stock') ? 'form-input-error' : '' }}">
                        <p class="form-hint">
                            @if(isset($product))
                            Stok saat ini: <strong>{{ $product->stock }} {{ $product->unit }}</strong>
                            @else
                            Jumlah stok awal
                            @endif
                        </p>
                        @error('stock') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="form-label">Satuan</label>
                        <input type="text" name="unit"
                               value="{{ old('unit', $product->unit ?? 'pcs') }}"
                               class="form-input" placeholder="pcs / botol / ml / gr">
                    </div>
                    <div>
                        <label class="form-label">Berat (gram)</label>
                        <input type="number" name="weight_gram" min="0" step="0.1"
                               value="{{ old('weight_gram', $product->weight_gram ?? '') }}"
                               class="form-input" placeholder="150">
                        <p class="form-hint">Untuk kalkulasi ongkos kirim.</p>
                    </div>
                </div>

                <div class="mt-4">
                    <label class="form-label">SKU (Kode Produk)</label>
                    <input type="text" name="sku"
                           value="{{ old('sku', $product->sku ?? '') }}"
                           class="form-input font-mono {{ $errors->has('sku') ? 'form-input-error' : '' }}"
                           placeholder="HFR-PRD-0001 (opsional, harus unik)">
                    @error('sku') <p class="form-error">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>
    </div>

    {{-- ── Kolom Samping ────────────────────────────── --}}
    <div class="space-y-5">

        {{-- Foto --}}
        <div class="card">
            <div class="card-header">
                <h3 class="font-semibold text-zinc-800">Foto Produk</h3>
            </div>
            <div class="card-body space-y-3">
                @if(isset($product) && $product->image)
                <div class="relative group">
                    <img src="{{ asset('storage/'.$product->image) }}"
                         id="preview-img"
                         class="w-full aspect-square object-cover rounded-xl border border-zinc-200">
                    <p class="text-xs text-zinc-400 mt-2 text-center">Foto saat ini</p>
                </div>
                @else
                <div class="w-full aspect-square rounded-xl border-2 border-dashed border-zinc-200 flex items-center justify-center bg-zinc-50"
                     id="preview-placeholder">
                    <div class="text-center">
                        <p class="text-zinc-400 text-sm">Belum ada foto</p>
                        <p class="text-zinc-300 text-xs mt-1">JPG, PNG, WebP — maks 2MB</p>
                    </div>
                </div>
                <img id="preview-img" class="hidden w-full aspect-square object-cover rounded-xl border border-zinc-200">
                @endif

                <input type="file" name="image" accept="image/*" id="image-input"
                       class="form-input py-2 text-xs"
                       onchange="previewImage(this)">
                @error('image') <p class="form-error">{{ $message }}</p> @enderror
                <p class="form-hint">JPG/PNG/WebP, maksimal 2 MB.</p>
            </div>
        </div>

        {{-- Visibilitas --}}
        <div class="card">
            <div class="card-header">
                <h3 class="font-semibold text-zinc-800">Visibilitas</h3>
            </div>
            <div class="card-body space-y-4">
                <label class="flex items-start gap-3 cursor-pointer p-3 rounded-xl border border-zinc-200 hover:border-amber-300 hover:bg-amber-50 transition-colors">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1"
                           {{ old('is_active', $product->is_active ?? true) ? 'checked' : '' }}
                           class="mt-0.5 w-4 h-4 rounded border-zinc-300 text-amber-500 focus:ring-amber-400">
                    <div>
                        <p class="text-sm font-medium text-zinc-700">Produk Aktif</p>
                        <p class="text-xs text-zinc-400">Produk tampil di aplikasi mobile.</p>
                    </div>
                </label>

                <label class="flex items-start gap-3 cursor-pointer p-3 rounded-xl border border-zinc-200 hover:border-amber-300 hover:bg-amber-50 transition-colors">
                    <input type="hidden" name="is_featured" value="0">
                    <input type="checkbox" name="is_featured" value="1"
                           {{ old('is_featured', $product->is_featured ?? false) ? 'checked' : '' }}
                           class="mt-0.5 w-4 h-4 rounded border-zinc-300 text-amber-500 focus:ring-amber-400">
                    <div>
                        <p class="text-sm font-medium text-zinc-700">Produk Unggulan</p>
                        <p class="text-xs text-zinc-400">Tampil di bagian Featured di beranda.</p>
                    </div>
                </label>

                <div>
                    <label class="form-label">Urutan Tampil</label>
                    <input type="number" name="sort_order" min="0"
                           value="{{ old('sort_order', $product->sort_order ?? 0) }}"
                           class="form-input">
                    <p class="form-hint">Angka kecil tampil lebih awal.</p>
                </div>
            </div>
        </div>

        {{-- Tombol Simpan --}}
        <div class="flex flex-col gap-2">
            <button type="submit" class="btn btn-primary w-full justify-center py-3">
                {{ isset($product) ? 'Simpan Perubahan' : 'Tambah Produk' }}
            </button>
            <a href="{{ route('admin.products.index') }}"
               class="btn btn-secondary w-full justify-center">Batal</a>
        </div>
    </div>
</form>

<script>
function productForm() {
    return {
        price: {{ old('price', $product->price ?? 0) }},
        discountPrice: {{ old('discount_price', $product->discount_price ?? 0) }},
    };
}

function previewImage(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = (e) => {
            const img = document.getElementById('preview-img');
            const placeholder = document.getElementById('preview-placeholder');
            img.src = e.target.result;
            img.classList.remove('hidden');
            if (placeholder) placeholder.classList.add('hidden');
        };
        reader.readAsDataURL(input.files[0]);
    }
}
</script>
@endsection
