@extends('admin.layouts.app')
@section('title', isset($service) ? 'Edit Layanan' : 'Tambah Layanan')
@section('breadcrumb', 'Katalog / Layanan / ' . (isset($service) ? 'Edit' : 'Tambah'))

@section('content')
<div class="page-header">
    <div>
        <a href="{{ route('admin.services.index') }}" class="text-sm text-zinc-500 hover:text-zinc-700 inline-flex items-center gap-1 mb-1">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            Kembali
        </a>
        <h2 class="page-title">{{ isset($service) ? 'Edit Layanan' : 'Tambah Layanan Baru' }}</h2>
    </div>
</div>

<div class="max-w-2xl">
    <div class="card">
        <div class="card-body">
            <form method="POST"
                  action="{{ isset($service) ? route('admin.services.update', $service) : route('admin.services.store') }}"
                  enctype="multipart/form-data"
                  class="space-y-5">
                @csrf
                @if(isset($service)) @method('PUT') @endif

                <div class="grid grid-cols-2 gap-4">
                    <div class="col-span-2">
                        <label class="form-label">Nama Layanan <span class="text-red-500">*</span></label>
                        <input type="text" name="name" value="{{ old('name', $service->name ?? '') }}" required class="form-input {{ $errors->has('name') ? 'form-input-error' : '' }}" placeholder="Contoh: Fade Cut">
                        @error('name') <p class="form-error">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="form-label">Kategori <span class="text-red-500">*</span></label>
                        <select name="category_id" required class="form-select {{ $errors->has('category_id') ? 'form-input-error' : '' }}">
                            <option value="">Pilih Kategori</option>
                            @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" {{ old('category_id', $service->category_id ?? '') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                            @endforeach
                        </select>
                        @error('category_id') <p class="form-error">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="form-label">Durasi (menit) <span class="text-red-500">*</span></label>
                        <input type="number" name="duration_minutes" value="{{ old('duration_minutes', $service->duration_minutes ?? 30) }}" min="5" required class="form-input" placeholder="30">
                        <p class="form-hint">Estimasi waktu pengerjaan</p>
                        @error('duration_minutes') <p class="form-error">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="form-label">Harga Normal (Rp) <span class="text-red-500">*</span></label>
                        <input type="number" name="price" value="{{ old('price', $service->price ?? '') }}" min="0" required class="form-input" placeholder="50000">
                        @error('price') <p class="form-error">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="form-label">Harga Diskon (Rp)</label>
                        <input type="number" name="discount_price" value="{{ old('discount_price', $service->discount_price ?? '') }}" min="0" class="form-input" placeholder="Kosongkan jika tidak ada">
                        <p class="form-hint">Harus lebih kecil dari harga normal</p>
                        @error('discount_price') <p class="form-error">{{ $message }}</p> @enderror
                    </div>

                    <div class="col-span-2">
                        <label class="form-label">Deskripsi</label>
                        <textarea name="description" rows="3" class="form-textarea" placeholder="Deskripsi singkat layanan...">{{ old('description', $service->description ?? '') }}</textarea>
                    </div>

                    <div>
                        <label class="form-label">Foto Layanan</label>
                        <input type="file" name="image" accept="image/*" class="form-input py-2">
                        <p class="form-hint">JPG/PNG/WebP, maks 2MB</p>
                        @if(isset($service) && $service->image)
                        <img src="{{ asset('storage/'.$service->image) }}" class="mt-2 h-16 w-16 rounded-lg object-cover border border-zinc-200">
                        @endif
                    </div>

                    <div>
                        <label class="form-label">Urutan Tampil</label>
                        <input type="number" name="sort_order" value="{{ old('sort_order', $service->sort_order ?? 0) }}" min="0" class="form-input">
                        <p class="form-hint">Angka kecil tampil lebih dulu</p>
                    </div>
                </div>

                <div class="flex items-center gap-6 pt-2">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1" {{ old('is_active', $service->is_active ?? true) ? 'checked' : '' }}
                               class="w-4 h-4 rounded border-zinc-300 text-amber-500 focus:ring-amber-400">
                        <span class="text-sm font-medium text-zinc-700">Aktifkan layanan ini</span>
                    </label>
                </div>

                <div class="flex gap-3 pt-2 border-t border-zinc-100">
                    <button type="submit" class="btn btn-primary">{{ isset($service) ? 'Simpan Perubahan' : 'Tambah Layanan' }}</button>
                    <a href="{{ route('admin.services.index') }}" class="btn btn-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
