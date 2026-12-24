<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BookingSlot;
use App\Models\User;
use App\Models\WorkCalendar;
use App\Models\WorkSchedule;
use Illuminate\Http\Request;

class BarberController extends Controller
{
    public function schedule(User $barber)
    {
        $barber->load('workSchedules');
        $schedules = $barber->workSchedules->keyBy('day_of_week');
        $days      = WorkSchedule::DAY_NAMES;

        return view('admin.barbers.schedule', compact('barber', 'schedules', 'days'));
    }

    public function saveSchedule(Request $request, User $barber)
    {
        $request->validate([
            'schedules'                 => 'required|array',
            'schedules.*.day_of_week'   => 'required|integer|between:0,6',
            'schedules.*.start_time'    => 'required|date_format:H:i',
            'schedules.*.end_time'      => 'required|date_format:H:i',
            'schedules.*.is_active'     => 'sometimes|boolean',
        ]);

        foreach ($request->schedules as $sch) {
            WorkSchedule::updateOrCreate(
                ['barber_id' => $barber->id, 'day_of_week' => $sch['day_of_week']],
                [
                    'start_time' => $sch['start_time'],
                    'end_time'   => $sch['end_time'],
                    'is_active'  => isset($sch['is_active']) ? (bool)$sch['is_active'] : false,
                ]
            );
        }

        return back()->with('success', 'Jadwal mingguan disimpan.');
    }

    public function calendar(Request $request, User $barber)
    {
        $month = $request->get('month', now()->format('Y-m'));
        [$year, $mon] = explode('-', $month);

        $calendars = WorkCalendar::where('barber_id', $barber->id)
            ->whereYear('work_date', $year)
            ->whereMonth('work_date', $mon)
            ->get()->keyBy(fn($c) => $c->work_date->format('Y-m-d'));

        $daysInMonth = cal_days_in_month(CAL_GREGORIAN, (int)$mon, (int)$year);
        $schedules   = $barber->workSchedules()->where('is_active', true)->get()->keyBy('day_of_week');

        $calendarDays = [];
        for ($d = 1; $d <= $daysInMonth; $d++) {
            $date      = sprintf('%04d-%02d-%02d', $year, $mon, $d);
            $dow       = (int) date('w', strtotime($date));
            $cal       = $calendars[$date] ?? null;
            $sch       = $schedules[$dow] ?? null;
            $status    = $cal ? $cal->status : ($sch ? 'available' : 'day_off');

            $calendarDays[] = [
                'date'       => $date,
                'day'        => $d,
                'day_of_week'=> $dow,
                'status'     => $status,
                'start_time' => $cal?->start_time ?? $sch?->start_time,
                'end_time'   => $cal?->end_time   ?? $sch?->end_time,
                'note'       => $cal?->note,
                'has_override' => (bool) $cal,
            ];
        }

        $prevMonth = now()->setYear((int)$year)->setMonth((int)$mon)->subMonth()->format('Y-m');
        $nextMonth = now()->setYear((int)$year)->setMonth((int)$mon)->addMonth()->format('Y-m');

        return view('admin.barbers.calendar', compact(
            'barber', 'calendarDays', 'month', 'prevMonth', 'nextMonth', 'year', 'mon'
        ));
    }

    public function saveCalendar(Request $request, User $barber)
    {
        $request->validate([
            'work_date'  => 'required|date',
            'status'     => 'required|in:available,day_off,holiday,fully_booked',
            'start_time' => 'nullable|date_format:H:i',
            'end_time'   => 'nullable|date_format:H:i',
            'note'       => 'nullable|string|max:200',
        ]);

        WorkCalendar::updateOrCreate(
            ['barber_id' => $barber->id, 'work_date' => $request->work_date],
            $request->only(['status', 'start_time', 'end_time', 'note'])
        );

        // Generate/hapus slot jika perlu
        if (in_array($request->status, ['day_off', 'holiday'])) {
            BookingSlot::where('barber_id', $barber->id)
                ->where('slot_date', $request->work_date)
                ->where('status', 'available')
                ->delete();
        }

        return back()->with('success', 'Kalender diperbarui untuk ' . $request->work_date);
    }

    public function generateSlots(Request $request, User $barber)
    {
        $request->validate([
            'date'          => 'nullable|date',
            'month'         => 'nullable|date_format:Y-m',
            'slot_duration' => 'required|integer|in:30,60,90',
        ]);

        $duration = (int) $request->slot_duration;
        $count    = 0;

        // Tentukan range tanggal yang akan di-generate
        if ($request->filled('month')) {
            [$y, $m]   = explode('-', $request->month);
            $daysInMonth = cal_days_in_month(CAL_GREGORIAN, (int)$m, (int)$y);
            $dates = [];
            for ($d = 1; $d <= $daysInMonth; $d++) {
                $dates[] = sprintf('%04d-%02d-%02d', $y, $m, $d);
            }
        } else {
            $dates = [$request->date];
        }

        foreach ($dates as $date) {
            // Skip hari yang sudah lewat
            if ($date < now()->toDateString()) continue;

            $dow = (int) date('w', strtotime($date));

            // Cek override kalender
            $cal = WorkCalendar::where('barber_id', $barber->id)->where('work_date', $date)->first();
            if ($cal && in_array($cal->status, ['day_off', 'holiday'])) continue;

            // Ambil jadwal
            $sch = WorkSchedule::where('barber_id', $barber->id)
                ->where('day_of_week', $dow)
                ->where('is_active', true)
                ->first();

            if (! $sch && ! $cal) continue; // Tidak ada jadwal

            $startTime = $cal?->start_time ?? $sch?->start_time ?? '09:00:00';
            $endTime   = $cal?->end_time   ?? $sch?->end_time   ?? '18:00:00';

            // Hapus slot available lama
            \App\Models\BookingSlot::where('barber_id', $barber->id)
                ->where('slot_date', $date)
                ->where('status', 'available')
                ->delete();

            $current = strtotime($date . ' ' . $startTime);
            $end     = strtotime($date . ' ' . $endTime);

            while ($current + ($duration * 60) <= $end) {
                $slotEnd = $current + ($duration * 60);
                \App\Models\BookingSlot::create([
                    'barber_id'  => $barber->id,
                    'slot_date'  => $date,
                    'start_time' => date('H:i:s', $current),
                    'end_time'   => date('H:i:s', $slotEnd),
                    'status'     => 'available',
                ]);
                $current = $slotEnd;
                $count++;
            }
        }

        $label = $request->filled('month') ? "bulan {$request->month}" : $request->date;
        return back()->with('success', "{$count} slot berhasil dibuat untuk {$label}.");
    }
}
