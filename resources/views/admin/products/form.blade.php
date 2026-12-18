@extends('admin.layouts.app')
@section('title', isset($product) ? 'Edit Produk' : 'Tambah Produk')
@section('breadcrumb', 'Katalog / Produk / ' . (isset($product) ? 'Edit' : 'Tambah'))

@section('content')
<div class="page-header">
    <div>
        <a href="{{ route('admin.products.index') }}" class="text-sm text-zinc-500 hover:text-zinc-700 inline-flex items-center gap-1 mb-1">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            Kembali
        </a>
        <h2 class="page-title">{{ isset($product) ? 'Edit Produk' : 'Tambah Produk Baru' }}</h2>
    </div>
</div>

<div class="max-w-2xl">
    <div class="card">
        <div class="card-body">
            <form method="POST"
                  action="{{ isset($product) ? route('admin.products.update', $product) : route('admin.products.store') }}"
                  enctype="multipart/form-data"
                  class="space-y-5">
                @csrf
                @if(isset($product)) @method('PUT') @endif

                <div class="grid grid-cols-2 gap-4">
                    <div class="col-span-2">
                        <label class="form-label">Nama Produk <span class="text-red-500">*</span></label>
                        <input type="text" name="name" value="{{ old('name', $product->name ?? '') }}" required class="form-input {{ $errors->has('name') ? 'form-input-error' : '' }}" placeholder="Contoh: Pomade Strong Hold">
                        @error('name') <p class="form-error">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="form-label">Kategori <span class="text-red-500">*</span></label>
                        <select name="category_id" required class="form-select">
                            <option value="">Pilih Kategori</option>
                            @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" {{ old('category_id', $product->category_id ?? '') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                            @endforeach
                        </select>
                        @error('category_id') <p class="form-error">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="form-label">Brand</label>
                        <input type="text" name="brand" value="{{ old('brand', $product->brand ?? '') }}" class="form-input" placeholder="Contoh: Suavecito">
                    </div>

                    <div>
                        <label class="form-label">SKU</label>
                        <input type="text" name="sku" value="{{ old('sku', $product->sku ?? '') }}" class="form-input" placeholder="HFR-PRD-0001">
                        <p class="form-hint">Kode unik produk (opsional)</p>
                    </div>

                    <div>
                        <label class="form-label">Satuan</label>
                        <input type="text" name="unit" value="{{ old('unit', $product->unit ?? 'pcs') }}" class="form-input" placeholder="pcs / botol / ml">
                    </div>

                    <div>
                        <label class="form-label">Harga Normal (Rp) <span class="text-red-500">*</span></label>
                        <input type="number" name="price" value="{{ old('price', $product->price ?? '') }}" min="0" required class="form-input" placeholder="85000">
                        @error('price') <p class="form-error">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="form-label">Harga Diskon (Rp)</label>
                        <input type="number" name="discount_price" value="{{ old('discount_price', $product->discount_price ?? '') }}" min="0" class="form-input" placeholder="Kosongkan jika tidak ada">
                    </div>

                    <div>
                        <label class="form-label">Stok <span class="text-red-500">*</span></label>
                        <input type="number" name="stock" value="{{ old('stock', $product->stock ?? 0) }}" min="0" required class="form-input">
                        @error('stock') <p class="form-error">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="form-label">Berat (gram)</label>
                        <input type="number" name="weight_gram" value="{{ old('weight_gram', $product->weight_gram ?? '') }}" min="0" step="0.01" class="form-input" placeholder="150">
                        <p class="form-hint">Untuk kalkulasi ongkos kirim</p>
                    </div>

                    <div class="col-span-2">
                        <label class="form-label">Deskripsi Produk</label>
                        <textarea name="description" rows="4" class="form-textarea" placeholder="Deskripsi lengkap produk...">{{ old('description', $product->description ?? '') }}</textarea>
                    </div>

                    <div class="col-span-2">
                        <label class="form-label">Foto Utama Produk</label>
                        <input type="file" name="image" accept="image/*" class="form-input py-2">
                        <p class="form-hint">JPG/PNG/WebP, maks 2MB</p>
                        @if(isset($product) && $product->image)
                        <div class="mt-2 flex items-center gap-3">
                            <img src="{{ asset('storage/'.$product->image) }}" class="h-16 w-16 rounded-xl object-cover border border-zinc-200">
                            <span class="text-xs text-zinc-400">Foto saat ini</span>
                        </div>
                        @endif
                    </div>
                </div>

                <div class="flex items-center gap-6 pt-2">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1" {{ old('is_active', $product->is_active ?? true) ? 'checked' : '' }}
                               class="w-4 h-4 rounded border-zinc-300 text-amber-500 focus:ring-amber-400">
                        <span class="text-sm font-medium text-zinc-700">Aktifkan produk</span>
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="hidden" name="is_featured" value="0">
                        <input type="checkbox" name="is_featured" value="1" {{ old('is_featured', $product->is_featured ?? false) ? 'checked' : '' }}
                               class="w-4 h-4 rounded border-zinc-300 text-amber-500 focus:ring-amber-400">
                        <span class="text-sm font-medium text-zinc-700">Tampilkan sebagai Featured</span>
                    </label>
                </div>

                <div class="flex gap-3 pt-2 border-t border-zinc-100">
                    <button type="submit" class="btn btn-primary">{{ isset($product) ? 'Simpan Perubahan' : 'Tambah Produk' }}</button>
                    <a href="{{ route('admin.products.index') }}" class="btn btn-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
