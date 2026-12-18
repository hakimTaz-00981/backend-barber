@extends('admin.layouts.app')
@section('title', isset($voucher) ? 'Edit Voucher' : 'Buat Voucher')
@section('breadcrumb', 'Katalog / Voucher / ' . (isset($voucher) ? 'Edit' : 'Buat'))

@section('content')
<div class="page-header">
    <div>
        <a href="{{ route('admin.vouchers.index') }}" class="text-sm text-zinc-500 hover:text-zinc-700 inline-flex items-center gap-1 mb-1">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            Kembali
        </a>
        <h2 class="page-title">{{ isset($voucher) ? 'Edit Voucher' : 'Buat Voucher Baru' }}</h2>
    </div>
</div>

<div class="max-w-2xl">
    <div class="card">
        <div class="card-body">
            <form method="POST"
                  action="{{ isset($voucher) ? route('admin.vouchers.update', $voucher) : route('admin.vouchers.store') }}"
                  class="space-y-5"
                  x-data="{ type: '{{ old('type', $voucher->type ?? 'fixed') }}' }">
                @csrf
                @if(isset($voucher)) @method('PUT') @endif

                <div class="grid grid-cols-2 gap-4">
                    {{-- Kode --}}
                    <div class="col-span-2 sm:col-span-1">
                        <label class="form-label">Kode Voucher <span class="text-red-500">*</span></label>
                        <input type="text" name="code"
                               value="{{ old('code', $voucher->code ?? '') }}"
                               {{ isset($voucher) ? 'readonly' : 'required' }}
                               class="form-input uppercase tracking-widest font-mono {{ isset($voucher) ? 'bg-zinc-50 text-zinc-500' : '' }}"
                               placeholder="HAFER10" maxlength="30">
                        <p class="form-hint">Otomatis diubah ke huruf kapital.</p>
                        @error('code') <p class="form-error">{{ $message }}</p> @enderror
                    </div>

                    {{-- Nama --}}
                    <div class="col-span-2 sm:col-span-1">
                        <label class="form-label">Nama Voucher <span class="text-red-500">*</span></label>
                        <input type="text" name="name" value="{{ old('name', $voucher->name ?? '') }}" required class="form-input" placeholder="Diskon 10%">
                        @error('name') <p class="form-error">{{ $message }}</p> @enderror
                    </div>

                    {{-- Deskripsi --}}
                    <div class="col-span-2">
                        <label class="form-label">Deskripsi</label>
                        <input type="text" name="description" value="{{ old('description', $voucher->description ?? '') }}" class="form-input" placeholder="Keterangan singkat voucher">
                    </div>

                    {{-- Tipe --}}
                    <div>
                        <label class="form-label">Tipe Diskon <span class="text-red-500">*</span></label>
                        <select name="type" x-model="type" required class="form-select">
                            <option value="fixed">Nominal (Rp)</option>
                            <option value="percentage">Persentase (%)</option>
                        </select>
                    </div>

                    {{-- Nilai --}}
                    <div>
                        <label class="form-label">Nilai Diskon <span class="text-red-500">*</span></label>
                        <div class="relative">
                            <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-zinc-400 text-sm font-medium pointer-events-none"
                                  x-text="type === 'percentage' ? '%' : 'Rp'"></span>
                            <input type="number" name="value"
                                   value="{{ old('value', $voucher->value ?? '') }}"
                                   min="0" required
                                   class="form-input pl-10"
                                   placeholder="10">
                        </div>
                        @error('value') <p class="form-error">{{ $message }}</p> @enderror
                    </div>

                    {{-- Max diskon (hanya untuk persentase) --}}
                    <div x-show="type === 'percentage'">
                        <label class="form-label">Maks Diskon (Rp)</label>
                        <input type="number" name="max_discount" value="{{ old('max_discount', $voucher->max_discount ?? '') }}" min="0" class="form-input" placeholder="Kosongkan = tidak ada batas">
                        <p class="form-hint">Cap maksimal nominal diskon</p>
                    </div>

                    {{-- Min Belanja --}}
                    <div x-show="type !== 'percentage'" class="transition-all">
                        <label class="form-label">Min. Pembelian (Rp)</label>
                        <input type="number" name="min_purchase" value="{{ old('min_purchase', $voucher->min_purchase ?? 0) }}" min="0" class="form-input" placeholder="0 = tidak ada minimum">
                    </div>
                    <div x-show="type === 'percentage'" class="transition-all">
                        <label class="form-label">Min. Pembelian (Rp)</label>
                        <input type="number" name="min_purchase" value="{{ old('min_purchase', $voucher->min_purchase ?? 0) }}" min="0" class="form-input" placeholder="0 = tidak ada minimum">
                    </div>

                    {{-- Kuota --}}
                    <div>
                        <label class="form-label">Kuota Pemakaian</label>
                        <input type="number" name="quota" value="{{ old('quota', $voucher->quota ?? '') }}" min="1" class="form-input" placeholder="Kosongkan = tidak terbatas">
                    </div>

                    {{-- Berlaku Untuk --}}
                    <div>
                        <label class="form-label">Berlaku Untuk <span class="text-red-500">*</span></label>
                        <select name="applies_to" required class="form-select">
                            <option value="all"     {{ old('applies_to', $voucher->applies_to ?? '') == 'all'     ? 'selected' : '' }}>Semua Transaksi</option>
                            <option value="booking" {{ old('applies_to', $voucher->applies_to ?? '') == 'booking' ? 'selected' : '' }}>Booking Saja</option>
                            <option value="order"   {{ old('applies_to', $voucher->applies_to ?? '') == 'order'   ? 'selected' : '' }}>Produk Saja</option>
                        </select>
                    </div>

                    {{-- Tanggal --}}
                    <div>
                        <label class="form-label">Berlaku Mulai <span class="text-red-500">*</span></label>
                        <input type="date" name="valid_from"
                               value="{{ old('valid_from', isset($voucher) ? $voucher->valid_from->format('Y-m-d') : '') }}"
                               required class="form-input">
                        @error('valid_from') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="form-label">Berlaku Sampai <span class="text-red-500">*</span></label>
                        <input type="date" name="valid_until"
                               value="{{ old('valid_until', isset($voucher) ? $voucher->valid_until->format('Y-m-d') : '') }}"
                               required class="form-input">
                        @error('valid_until') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="flex items-center gap-2 pt-2">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" id="is_active" value="1"
                           {{ old('is_active', $voucher->is_active ?? true) ? 'checked' : '' }}
                           class="w-4 h-4 rounded border-zinc-300 text-amber-500 focus:ring-amber-400">
                    <label for="is_active" class="text-sm font-medium text-zinc-700 cursor-pointer">Aktifkan voucher ini</label>
                </div>

                @if(isset($voucher) && $voucher->used_count > 0)
                <div class="bg-amber-50 border border-amber-200 rounded-xl px-4 py-3 text-sm text-amber-800">
                    Voucher ini sudah digunakan <strong>{{ $voucher->used_count }} kali</strong>. Kode tidak dapat diubah.
                </div>
                @endif

                <div class="flex gap-3 pt-2 border-t border-zinc-100">
                    <button type="submit" class="btn btn-primary">{{ isset($voucher) ? 'Simpan Perubahan' : 'Buat Voucher' }}</button>
                    <a href="{{ route('admin.vouchers.index') }}" class="btn btn-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
