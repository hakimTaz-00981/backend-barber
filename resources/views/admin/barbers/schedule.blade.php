@extends('admin.layouts.app')
@section('title', 'Jadwal Mingguan — ' . $barber->name)
@section('breadcrumb', 'SDM / Jadwal Barber / ' . $barber->name)

@section('content')
<div class="page-header">
    <div>
        <h2 class="page-title">Jadwal Mingguan — {{ $barber->name }}</h2>
        <p class="page-subtitle">Atur hari dan jam kerja reguler barber ini.</p>
    </div>
    <a href="{{ route('admin.barbers.calendar', $barber) }}" class="btn btn-secondary">Lihat Kalender</a>
</div>

<div class="max-w-2xl">
    <div class="card">
        <div class="card-header">
            <h3 class="font-semibold text-zinc-800">Jam Kerja per Hari</h3>
            <p class="text-xs text-zinc-400">Nonaktifkan hari yang tidak masuk kerja.</p>
        </div>
        <form method="POST" action="{{ route('admin.barbers.save-schedule', $barber) }}">
            @csrf
            <div class="divide-y divide-zinc-100">
                @foreach($days as $dow => $dayName)
                @php $sch = $schedules[$dow] ?? null; @endphp
                <div class="px-5 py-4" x-data="{ active: {{ $sch && $sch->is_active ? 'true' : 'false' }} }">
                    <input type="hidden" name="schedules[{{ $dow }}][day_of_week]" value="{{ $dow }}">

                    <div class="flex items-center justify-between mb-3">
                        <div class="flex items-center gap-3">
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="hidden" name="schedules[{{ $dow }}][is_active]" value="0">
                                <input type="checkbox" name="schedules[{{ $dow }}][is_active]" value="1"
                                       x-model="active"
                                       {{ $sch && $sch->is_active ? 'checked' : '' }}
                                       class="sr-only peer">
                                <div class="w-9 h-5 bg-zinc-200 rounded-full peer peer-checked:bg-amber-500 transition-colors after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:bg-white after:rounded-full after:h-4 after:w-4 after:transition-transform peer-checked:after:translate-x-4"></div>
                            </label>
                            <span class="font-semibold text-zinc-800">{{ $dayName }}</span>
                        </div>
                        <span x-show="!active" class="text-xs text-zinc-400">Libur</span>
                    </div>

                    <div x-show="active" class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="form-label">Mulai</label>
                            <input type="time" name="schedules[{{ $dow }}][start_time]"
                                   value="{{ $sch?->start_time ? substr($sch->start_time,0,5) : '09:00' }}"
                                   class="form-input">
                        </div>
                        <div>
                            <label class="form-label">Selesai</label>
                            <input type="time" name="schedules[{{ $dow }}][end_time]"
                                   value="{{ $sch?->end_time ? substr($sch->end_time,0,5) : '18:00' }}"
                                   class="form-input">
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
            <div class="px-5 py-4 border-t border-zinc-100 flex gap-3">
                <button type="submit" class="btn btn-primary">Simpan Jadwal</button>
                <a href="{{ route('admin.users.index') }}" class="btn btn-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection
