@extends('admin.layouts.app')
@section('title', 'Manajemen Pengguna')
@section('breadcrumb', 'SDM / Pengguna')

@section('content')
<div class="page-header">
    <div>
        <h2 class="page-title">Pengguna</h2>
        <p class="page-subtitle">Kelola semua akun customer, barber, dan admin.</p>
    </div>
    <a href="{{ route('admin.users.create-barber') }}" class="btn btn-primary">Tambah Barber</a>
</div>

<div class="card mb-5">
    <div class="card-body">
        <form method="GET" class="flex flex-wrap gap-3 items-end">
            <div class="flex-1 min-w-48">
                <label class="form-label">Cari Pengguna</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Nama, email, atau nomor HP..." class="form-input">
            </div>
            <div class="w-36">
                <label class="form-label">Role</label>
                <select name="role" class="form-select">
                    <option value="">Semua Role</option>
                    <option value="customer" {{ request('role') == 'customer' ? 'selected' : '' }}>Customer</option>
                    <option value="barber"   {{ request('role') == 'barber'   ? 'selected' : '' }}>Barber</option>
                    <option value="admin"    {{ request('role') == 'admin'    ? 'selected' : '' }}>Admin</option>
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="btn btn-primary">Cari</button>
                <a href="{{ route('admin.users.index') }}" class="btn btn-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Pengguna</th>
                    <th>Role</th>
                    <th>Nomor HP</th>
                    <th>Status</th>
                    <th>Bergabung</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($users as $user)
                <tr>
                    <td>
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-full {{ $user->role == 'barber' ? 'bg-zinc-800' : 'bg-amber-100' }} flex items-center justify-center flex-shrink-0">
                                <span class="{{ $user->role == 'barber' ? 'text-white' : 'text-amber-700' }} font-bold text-xs">{{ strtoupper(substr($user->name,0,2)) }}</span>
                            </div>
                            <div>
                                <p class="font-medium text-zinc-800">{{ $user->name }}</p>
                                <p class="text-xs text-zinc-400">{{ $user->email }}</p>
                            </div>
                        </div>
                    </td>
                    <td>
                        <span class="badge {{ $user->role == 'admin' ? 'badge-purple' : ($user->role == 'barber' ? 'badge-zinc' : 'badge-blue') }}">
                            {{ ucfirst($user->role) }}
                        </span>
                    </td>
                    <td class="text-zinc-600">{{ $user->phone ?? '—' }}</td>
                    <td>
                        <span class="badge {{ $user->is_active ? 'badge-green' : 'badge-red' }}">
                            {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </td>
                    <td class="text-zinc-500 text-xs">{{ $user->created_at->format('d M Y') }}</td>
                    <td>
                        <div class="flex items-center gap-2">
                            <a href="{{ route('admin.users.show', $user) }}" class="btn btn-secondary btn-sm">Detail</a>
                            @if($user->id !== auth()->id())
                            <form method="POST" action="{{ route('admin.users.toggle-active', $user) }}">
                                @csrf
                                <button type="submit" class="btn btn-sm {{ $user->is_active ? 'btn-danger' : 'btn-success' }}"
                                        data-confirm="{{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }} akun {{ $user->name }}?">
                                    {{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                </button>
                            </form>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr><td colspan="6" class="text-center text-zinc-400 py-10">Tidak ada pengguna ditemukan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('admin.partials.pagination', ['paginator' => $users])
</div>
@endsection
