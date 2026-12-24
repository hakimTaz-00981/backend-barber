@extends('admin.layouts.app')
@section('title', 'Kalender Kerja — ' . $barber->name)
@section('breadcrumb', 'SDM / Jadwal Barber / ' . $barber->name . ' / Kalender')

@section('content')
<div class="page-header">
    <div>
        <h2 class="page-title">Kalender Kerja — {{ $barber->name }}</h2>
        <p class="page-subtitle">Override jadwal harian: libur mendadak, jam khusus, atau generate slot.</p>
    </div>
    <a href="{{ route('admin.barbers.schedule', $barber) }}" class="btn btn-secondary">Jadwal Mingguan</a>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">

    {{-- ── Kalender ─────────────────────────────────── --}}
    <div class="lg:col-span-2 card">
        {{-- Nav bulan --}}
        <div class="card-header">
            <a href="{{ route('admin.barbers.calendar', $barber) }}?month={{ $prevMonth }}"
               class="btn btn-secondary btn-sm">← Sebelumnya</a>
            <h3 class="font-bold text-zinc-800 text-base">
                {{ \Carbon\Carbon::createFromDate($year, $mon, 1)->isoFormat('MMMM YYYY') }}
            </h3>
            <a href="{{ route('admin.barbers.calendar', $barber) }}?month={{ $nextMonth }}"
               class="btn btn-secondary btn-sm">Berikutnya →</a>
        </div>

        <div class="card-body">
            {{-- Header hari --}}
            <div class="grid grid-cols-7 mb-2">
                @foreach(['Min','Sen','Sel','Rab','Kam','Jum','Sab'] as $h)
                <div class="text-center text-xs font-semibold text-zinc-400 py-1">{{ $h }}</div>
                @endforeach
            </div>

            {{-- Grid tanggal --}}
            @php
                $firstDay = (int)\Carbon\Carbon::createFromDate($year, $mon, 1)->dayOfWeek;
                $dayIndex = 0;
            @endphp
            <div class="grid grid-cols-7 gap-1" x-data="{ selected: null }">
                {{-- Padding awal --}}
                @for($i = 0; $i < $firstDay; $i++)
                <div></div>
                @endfor

                @foreach($calendarDays as $cd)
                @php
                    $isToday = $cd['date'] === now()->toDateString();
                    $isPast  = $cd['date'] < now()->toDateString();
                    $colorMap = [
                        'available'    => 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100',
                        'day_off'      => 'bg-zinc-100 text-zinc-400 border-zinc-200',
                        'holiday'      => 'bg-red-50 text-red-500 border-red-200',
                        'fully_booked' => 'bg-amber-50 text-amber-700 border-amber-200',
                    ];
                    $color = $colorMap[$cd['status']] ?? 'bg-zinc-50 text-zinc-400 border-zinc-100';
                    $overrideDot = $cd['has_override'];
                @endphp
                <button
                    @click="selected = {{ json_encode($cd) }}"
                    class="relative aspect-square rounded-xl border text-xs font-semibold transition-all
                           {{ $color }}
                           {{ $isToday ? 'ring-2 ring-amber-500 ring-offset-1' : '' }}
                           {{ $isPast ? 'opacity-50' : 'cursor-pointer' }}">
                    {{ $cd['day'] }}
                    @if($overrideDot)
                    <span class="absolute top-0.5 right-0.5 w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                    @endif
                </button>
                @endforeach
            </div>

            {{-- Legenda --}}
            <div class="flex flex-wrap gap-4 mt-4 pt-4 border-t border-zinc-100">
                <div class="flex items-center gap-1.5"><span class="w-3 h-3 rounded bg-emerald-100 border border-emerald-200"></span><span class="text-xs text-zinc-500">Tersedia</span></div>
                <div class="flex items-center gap-1.5"><span class="w-3 h-3 rounded bg-zinc-100 border border-zinc-200"></span><span class="text-xs text-zinc-500">Libur</span></div>
                <div class="flex items-center gap-1.5"><span class="w-3 h-3 rounded bg-red-50 border border-red-200"></span><span class="text-xs text-zinc-500">Hari Libur</span></div>
                <div class="flex items-center gap-1.5"><span class="w-3 h-3 rounded bg-amber-50 border border-amber-200"></span><span class="text-xs text-zinc-500">Penuh</span></div>
                <div class="flex items-center gap-1.5"><span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span><span class="text-xs text-zinc-500">Override manual</span></div>
            </div>
        </div>
    </div>

    {{-- ── Panel Kanan ──────────────────────────────── --}}
    <div class="space-y-4">

        {{-- Form Override --}}
        <div class="card">
            <div class="card-header">
                <h3 class="font-semibold text-zinc-800">Set Tanggal Spesifik</h3>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.barbers.save-calendar', $barber) }}" class="space-y-4">
                    @csrf
                    <div>
                        <label class="form-label">Tanggal</label>
                        <input type="date" name="work_date" required
                               value="{{ old('work_date', request('date', '')) }}"
                               min="{{ now()->toDateString() }}"
                               class="form-input">
                        @error('work_date') <p class="form-error">{{ $message }}</p> @enderror
                    </div>

                    <div x-data="{ status: '{{ old('status','available') }}' }">
                        <label class="form-label">Status</label>
                        <select name="status" x-model="status" required class="form-select">
                            <option value="available">Tersedia (Override jam)</option>
                            <option value="day_off">Libur</option>
                            <option value="holiday">Hari Libur Nasional</option>
                            <option value="fully_booked">Penuh (Tutup booking baru)</option>
                        </select>

                        <div x-show="status === 'available'" class="mt-3 grid grid-cols-2 gap-3">
                            <div>
                                <label class="form-label">Jam Mulai</label>
                                <input type="time" name="start_time" value="{{ old('start_time','09:00') }}" class="form-input">
                            </div>
                            <div>
                                <label class="form-label">Jam Selesai</label>
                                <input type="time" name="end_time" value="{{ old('end_time','18:00') }}" class="form-input">
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="form-label">Catatan (opsional)</label>
                        <input type="text" name="note" value="{{ old('note') }}" placeholder="Contoh: Libur Lebaran" class="form-input" maxlength="200">
                    </div>

                    <button type="submit" class="btn btn-primary w-full">Simpan Override</button>
                </form>
            </div>
        </div>

        {{-- Form Generate Slot --}}
        <div class="card">
            <div class="card-header">
                <h3 class="font-semibold text-zinc-800">Generate Slot Booking</h3>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.barbers.generate-slots', $barber) }}" class="space-y-4">
                    @csrf

                    <div x-data="{ mode: 'date' }">
                        <label class="form-label">Mode Generate</label>
                        <div class="flex gap-2 mb-3">
                            <button type="button" @click="mode = 'date'"
                                    :class="mode === 'date' ? 'bg-amber-500 text-zinc-900' : 'bg-zinc-100 text-zinc-600'"
                                    class="btn btn-sm flex-1 justify-center">Per Tanggal</button>
                            <button type="button" @click="mode = 'month'"
                                    :class="mode === 'month' ? 'bg-amber-500 text-zinc-900' : 'bg-zinc-100 text-zinc-600'"
                                    class="btn btn-sm flex-1 justify-center">1 Bulan</button>
                        </div>

                        <div x-show="mode === 'date'">
                            <label class="form-label">Tanggal</label>
                            <input type="date" name="date"
                                   value="{{ old('date', request('date', '')) }}"
                                   min="{{ now()->toDateString() }}"
                                   class="form-input">
                        </div>
                        <div x-show="mode === 'month'" x-cloak>
                            <label class="form-label">Bulan</label>
                            <input type="month" name="month"
                                   value="{{ old('month', $month) }}"
                                   class="form-input">
                            <p class="form-hint">Generate semua hari kerja dalam bulan ini.</p>
                        </div>
                    </div>

                    <div>
                        <label class="form-label">Durasi per Slot</label>
                        <select name="slot_duration" class="form-select">
                            <option value="30">30 menit</option>
                            <option value="60" selected>60 menit (1 jam)</option>
                            <option value="90">90 menit</option>
                        </select>
                        <p class="form-hint">Slot lama yang belum terisi akan diganti.</p>
                    </div>
                    <button type="submit" class="btn btn-secondary w-full"
                            data-confirm="Generate ulang slot untuk tanggal/bulan ini?">
                        Generate Slot
                    </button>
                </form>
            </div>
        </div>

        {{-- Info bulan ini --}}
        <div class="card">
            <div class="card-header"><h3 class="font-semibold text-zinc-800">Ringkasan Bulan Ini</h3></div>
            <div class="card-body">
                @php
                    $avail     = collect($calendarDays)->where('status','available')->count();
                    $dayOff    = collect($calendarDays)->where('status','day_off')->count();
                    $holiday   = collect($calendarDays)->where('status','holiday')->count();
                    $overrides = collect($calendarDays)->where('has_override',true)->count();
                @endphp
                <div class="space-y-2">
                    <div class="flex justify-between text-sm">
                        <span class="text-zinc-500">Hari Kerja</span>
                        <span class="font-semibold text-emerald-600">{{ $avail }} hari</span>
                    </div>
                    <div class="flex justify-between text-sm">
                        <span class="text-zinc-500">Libur</span>
                        <span class="font-semibold text-zinc-500">{{ $dayOff + $holiday }} hari</span>
                    </div>
                    <div class="flex justify-between text-sm">
                        <span class="text-zinc-500">Override Manual</span>
                        <span class="font-semibold text-amber-600">{{ $overrides }} hari</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
