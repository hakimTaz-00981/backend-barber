@extends('admin.layouts.app')
@section('title', isset($service) ? 'Edit Layanan — ' . $service->name : 'Tambah Layanan')
@section('breadcrumb', 'Katalog / Layanan / ' . (isset($service) ? 'Edit' : 'Tambah'))

@section('content')
<div class="page-header">
    <div>
        <a href="{{ route('admin.services.index') }}"
           class="text-sm text-zinc-500 hover:text-zinc-700 inline-flex items-center gap-1 mb-1">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
            Kembali ke Daftar Layanan
        </a>
        <h2 class="page-title">{{ isset($service) ? 'Edit Layanan' : 'Tambah Layanan Baru' }}</h2>
    </div>
</div>

<form method="POST"
      action="{{ isset($service) ? route('admin.services.update', $service) : route('admin.services.store') }}"
      enctype="multipart/form-data"
      x-data="serviceForm()"
      class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    @csrf
    @if(isset($service)) @method('PUT') @endif

    {{-- ── Kolom Utama ─────────────────────────────── --}}
    <div class="lg:col-span-2 space-y-5">

        <div class="card">
            <div class="card-header">
                <h3 class="font-semibold text-zinc-800">Informasi Layanan</h3>
            </div>
            <div class="card-body space-y-4">
                <div>
                    <label class="form-label">Nama Layanan <span class="text-red-500">*</span></label>
                    <input type="text" name="name" required
                           value="{{ old('name', $service->name ?? '') }}"
                           class="form-input {{ $errors->has('name') ? 'form-input-error' : '' }}"
                           placeholder="Contoh: Fade Cut, Pompadour, Beard Trim...">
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
                                {{ old('category_id', $service->category_id ?? '') == $cat->id ? 'selected' : '' }}>
                                {{ $cat->name }}
                            </option>
                            @endforeach
                        </select>
                        @error('category_id') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="form-label">Durasi (menit) <span class="text-red-500">*</span></label>
                        <input type="number" name="duration_minutes" required min="5"
                               value="{{ old('duration_minutes', $service->duration_minutes ?? 30) }}"
                               class="form-input {{ $errors->has('duration_minutes') ? 'form-input-error' : '' }}"
                               placeholder="30">
                        <p class="form-hint">Estimasi waktu pengerjaan layanan ini.</p>
                        @error('duration_minutes') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label class="form-label">Deskripsi</label>
                    <textarea name="description" rows="3" class="form-textarea"
                              placeholder="Deskripsi singkat layanan...">{{ old('description', $service->description ?? '') }}</textarea>
                </div>
            </div>
        </div>

        {{-- Harga --}}
        <div class="card">
            <div class="card-header">
                <h3 class="font-semibold text-zinc-800">Harga Layanan</h3>
            </div>
            <div class="card-body space-y-4">
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="form-label">Harga Normal (Rp) <span class="text-red-500">*</span></label>
                        <input type="number" name="price" required min="0"
                               x-model="price"
                               value="{{ old('price', $service->price ?? '') }}"
                               class="form-input {{ $errors->has('price') ? 'form-input-error' : '' }}"
                               placeholder="50000">
                        @error('price') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="form-label">Harga Diskon (Rp)</label>
                        <input type="number" name="discount_price" min="0"
                               x-model="discountPrice"
                               value="{{ old('discount_price', $service->discount_price ?? '') }}"
                               class="form-input {{ $errors->has('discount_price') ? 'form-input-error' : '' }}"
                               placeholder="Kosongkan jika tidak ada">
                        <p class="form-hint">Harus lebih kecil dari harga normal.</p>
                        @error('discount_price') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                </div>

                {{-- Preview harga --}}
                <div x-show="price > 0" class="p-3 bg-zinc-50 rounded-xl border border-zinc-100">
                    <p class="text-xs text-zinc-400 mb-1">Preview di aplikasi:</p>
                    <div class="flex items-center gap-3">
                        <template x-if="discountPrice > 0 && discountPrice < price">
                            <div class="flex items-center gap-2">
                                <span class="text-lg font-bold text-zinc-900"
                                      x-text="'Rp ' + parseInt(discountPrice).toLocaleString('id-ID')"></span>
                                <span class="text-sm text-zinc-400 line-through"
                                      x-text="'Rp ' + parseInt(price).toLocaleString('id-ID')"></span>
                                <span class="badge badge-red text-xs"
                                      x-text="Math.round((price - discountPrice) / price * 100) + '% OFF'"></span>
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
    </div>

    {{-- ── Kolom Samping ────────────────────────────── --}}
    <div class="space-y-5">

        {{-- Foto --}}
        <div class="card">
            <div class="card-header"><h3 class="font-semibold text-zinc-800">Foto Layanan</h3></div>
            <div class="card-body space-y-3">
                @if(isset($service) && $service->image)
                <img src="{{ asset('storage/'.$service->image) }}" id="preview-img"
                     class="w-full aspect-video object-cover rounded-xl border border-zinc-200">
                @else
                <div class="w-full aspect-video rounded-xl border-2 border-dashed border-zinc-200
                            flex items-center justify-center bg-zinc-50" id="preview-placeholder">
                    <p class="text-zinc-400 text-sm">Belum ada foto</p>
                </div>
                <img id="preview-img" class="hidden w-full aspect-video object-cover rounded-xl border border-zinc-200">
                @endif
                <input type="file" name="image" accept="image/*"
                       class="form-input py-2 text-xs"
                       onchange="previewImg(this)">
                @error('image') <p class="form-error">{{ $message }}</p> @enderror
                <p class="form-hint">JPG/PNG/WebP, maks 2MB.</p>
            </div>
        </div>

        {{-- Visibilitas & Urutan --}}
        <div class="card">
            <div class="card-header"><h3 class="font-semibold text-zinc-800">Pengaturan</h3></div>
            <div class="card-body space-y-4">
                <label class="flex items-start gap-3 cursor-pointer p-3 rounded-xl border border-zinc-200
                              hover:border-amber-300 hover:bg-amber-50 transition-colors">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1"
                           {{ old('is_active', $service->is_active ?? true) ? 'checked' : '' }}
                           class="mt-0.5 w-4 h-4 rounded border-zinc-300 text-amber-500 focus:ring-amber-400">
                    <div>
                        <p class="text-sm font-medium text-zinc-700">Layanan Aktif</p>
                        <p class="text-xs text-zinc-400">Tampil & bisa dipesan di aplikasi.</p>
                    </div>
                </label>
                <div>
                    <label class="form-label">Urutan Tampil</label>
                    <input type="number" name="sort_order" min="0"
                           value="{{ old('sort_order', $service->sort_order ?? 0) }}"
                           class="form-input">
                    <p class="form-hint">Angka kecil tampil lebih awal.</p>
                </div>
            </div>
        </div>

        {{-- Tombol --}}
        <div class="flex flex-col gap-2">
            <button type="submit" class="btn btn-primary w-full justify-center py-3">
                {{ isset($service) ? 'Simpan Perubahan' : 'Tambah Layanan' }}
            </button>
            <a href="{{ route('admin.services.index') }}"
               class="btn btn-secondary w-full justify-center">Batal</a>
        </div>
    </div>
</form>

<script>
function serviceForm() {
    return {
        price: {{ old('price', $service->price ?? 0) }},
        discountPrice: {{ old('discount_price', $service->discount_price ?? 0) }},
    };
}
function previewImg(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = (e) => {
            const img = document.getElementById('preview-img');
            const ph  = document.getElementById('preview-placeholder');
            img.src = e.target.result;
            img.classList.remove('hidden');
            if (ph) ph.classList.add('hidden');
        };
        reader.readAsDataURL(input.files[0]);
    }
}
</script>
@endsection
