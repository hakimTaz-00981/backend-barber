@extends('admin.layouts.app')
@section('title', 'Tambah Barber Baru')
@section('breadcrumb', 'SDM / Pengguna / Tambah Barber')

@section('content')
<div class="page-header">
    <div>
        <a href="{{ route('admin.users.index') }}" class="text-sm text-zinc-500 hover:text-zinc-700 inline-flex items-center gap-1 mb-1">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            Kembali
        </a>
        <h2 class="page-title">Tambah Barber Baru</h2>
    </div>
</div>

<div class="max-w-2xl">
    <div class="card">
        <div class="card-header">
            <h3 class="font-semibold text-zinc-800">Informasi Akun & Profil</h3>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('admin.users.store-barber') }}" class="space-y-5">
                @csrf

                <p class="text-xs font-semibold text-zinc-400 uppercase tracking-widest">Akun Login</p>
                <div class="grid grid-cols-2 gap-4">
                    <div class="col-span-2">
                        <label class="form-label">Nama Lengkap <span class="text-red-500">*</span></label>
                        <input type="text" name="name" value="{{ old('name') }}" required class="form-input" placeholder="Ahmad Hafer">
                        @error('name') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="form-label">Email <span class="text-red-500">*</span></label>
                        <input type="email" name="email" value="{{ old('email') }}" required class="form-input" placeholder="barber@haferbarber.com">
                        @error('email') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="form-label">Nomor HP <span class="text-red-500">*</span></label>
                        <input type="text" name="phone" value="{{ old('phone') }}" required class="form-input" placeholder="0812xxxxxxxx">
                        @error('phone') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="col-span-2">
                        <label class="form-label">Password <span class="text-red-500">*</span></label>
                        <input type="password" name="password" required class="form-input" placeholder="Minimal 8 karakter">
                        @error('password') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="border-t border-zinc-100 pt-5">
                    <p class="text-xs font-semibold text-zinc-400 uppercase tracking-widest mb-4">Profil Barber</p>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="form-label">Nama Panggilan</label>
                            <input type="text" name="nickname" value="{{ old('nickname') }}" class="form-input" placeholder="Mas Ahmad">
                        </div>
                        <div>
                            <label class="form-label">Pengalaman (tahun)</label>
                            <input type="number" name="experience_years" value="{{ old('experience_years', 0) }}" min="0" class="form-input">
                        </div>
                        <div class="col-span-2">
                            <label class="form-label">Spesialisasi</label>
                            <input type="text" name="specialization" value="{{ old('specialization') }}" class="form-input" placeholder="Fade, Pompadour, Undercut">
                            <p class="form-hint">Pisahkan dengan koma</p>
                        </div>
                        <div class="col-span-2">
                            <label class="form-label">Bio</label>
                            <textarea name="bio" rows="3" class="form-textarea" placeholder="Deskripsi singkat tentang barber ini...">{{ old('bio') }}</textarea>
                        </div>
                    </div>
                </div>

                <div class="flex gap-3 pt-2 border-t border-zinc-100">
                    <button type="submit" class="btn btn-primary">Tambah Barber</button>
                    <a href="{{ route('admin.users.index') }}" class="btn btn-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
