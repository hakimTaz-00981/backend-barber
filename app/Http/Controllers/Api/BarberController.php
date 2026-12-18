<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BookingReview;
use App\Models\User;
use App\Models\WorkCalendar;
use App\Models\WorkSchedule;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BarberController extends Controller
{
    /**
     * Daftar semua barber aktif.
     */
    public function index(): JsonResponse
    {
        $barbers = User::barbers()
            ->active()
            ->with('barberProfile')
            ->get()
            ->map(fn($b) => $this->barberResource($b));

        return response()->json([
            'success' => true,
            'data'    => $barbers,
        ]);
    }

    /**
     * Detail barber + jadwal mingguan.
     */
    public function show(User $barber): JsonResponse
    {
        if ($barber->role !== 'barber' || ! $barber->is_active) {
            return response()->json(['success' => false, 'message' => 'Barber tidak ditemukan.'], 404);
        }

        $barber->load(['barberProfile', 'workSchedules' => fn($q) => $q->where('is_active', true)->orderBy('day_of_week')]);

        $recentReviews = BookingReview::where('barber_id', $barber->id)
            ->where('is_visible', true)
            ->with('customer:id,name,avatar')
            ->latest()
            ->limit(5)
            ->get();

        return response()->json([
            'success' => true,
            'data'    => array_merge($this->barberResource($barber), [
                'work_schedules' => $barber->workSchedules->map(fn($s) => [
                    'day_of_week' => $s->day_of_week,
                    'day_name'    => $s->day_name,
                    'start_time'  => $s->start_time,
                    'end_time'    => $s->end_time,
                ]),
                'recent_reviews' => $recentReviews,
            ]),
        ]);
    }

    /**
     * Kalender ketersediaan barber untuk bulan tertentu.
     */
    public function calendar(Request $request, User $barber): JsonResponse
    {
        $request->validate([
            'month' => 'required|date_format:Y-m',
        ]);

        [$year, $month] = explode('-', $request->month);

        $calendars = WorkCalendar::where('barber_id', $barber->id)
            ->whereYear('work_date', $year)
            ->whereMonth('work_date', $month)
            ->get()
            ->keyBy(fn($c) => $c->work_date->format('Y-m-d'));

        // Generate semua hari dalam bulan
        $daysInMonth = cal_days_in_month(CAL_GREGORIAN, (int) $month, (int) $year);
        $schedules   = $barber->workSchedules()->where('is_active', true)->get()->keyBy('day_of_week');

        $result = [];
        for ($day = 1; $day <= $daysInMonth; $day++) {
            $date       = sprintf('%04d-%02d-%02d', $year, $month, $day);
            $dayOfWeek  = (int) date('w', strtotime($date));
            $calEntry   = $calendars[$date] ?? null;
            $schedule   = $schedules[$dayOfWeek] ?? null;

            if ($calEntry) {
                // Gunakan data kalender aktual (override)
                $result[] = [
                    'date'       => $date,
                    'status'     => $calEntry->status,
                    'start_time' => $calEntry->start_time,
                    'end_time'   => $calEntry->end_time,
                    'note'       => $calEntry->note,
                    'source'     => 'calendar',
                ];
            } elseif ($schedule) {
                // Gunakan jadwal mingguan default
                $result[] = [
                    'date'       => $date,
                    'status'     => 'available',
                    'start_time' => $schedule->start_time,
                    'end_time'   => $schedule->end_time,
                    'note'       => null,
                    'source'     => 'schedule',
                ];
            } else {
                $result[] = [
                    'date'   => $date,
                    'status' => 'day_off',
                    'start_time' => null,
                    'end_time'   => null,
                    'note'       => null,
                    'source'     => 'default',
                ];
            }
        }

        return response()->json([
            'success' => true,
            'data'    => $result,
        ]);
    }

    /**
     * Slot tersedia barber pada tanggal tertentu.
     */
    public function availableSlots(Request $request, User $barber): JsonResponse
    {
        $request->validate([
            'date' => 'required|date|after_or_equal:today',
        ]);

        $slots = $barber->bookingSlots()
            ->where('slot_date', $request->date)
            ->where('status', 'available')
            ->orderBy('start_time')
            ->get(['id', 'start_time', 'end_time', 'status']);

        return response()->json([
            'success' => true,
            'data'    => $slots,
        ]);
    }

    // ─── Admin: Kelola Jadwal Barber ──────────────────────────

    public function storeSchedule(Request $request, User $barber): JsonResponse
    {
        $validated = $request->validate([
            'schedules'                 => 'required|array',
            'schedules.*.day_of_week'   => 'required|integer|between:0,6',
            'schedules.*.start_time'    => 'required|date_format:H:i',
            'schedules.*.end_time'      => 'required|date_format:H:i|after:schedules.*.start_time',
            'schedules.*.is_active'     => 'boolean',
        ]);

        foreach ($validated['schedules'] as $schedule) {
            WorkSchedule::updateOrCreate(
                ['barber_id' => $barber->id, 'day_of_week' => $schedule['day_of_week']],
                [
                    'start_time' => $schedule['start_time'],
                    'end_time'   => $schedule['end_time'],
                    'is_active'  => $schedule['is_active'] ?? true,
                ]
            );
        }

        return response()->json([
            'success' => true,
            'message' => 'Jadwal mingguan barber diperbarui.',
        ]);
    }

    public function storeCalendar(Request $request, User $barber): JsonResponse
    {
        $validated = $request->validate([
            'work_date'  => 'required|date',
            'status'     => 'required|in:available,day_off,holiday,fully_booked',
            'start_time' => 'nullable|required_if:status,available|date_format:H:i',
            'end_time'   => 'nullable|required_if:status,available|date_format:H:i|after:start_time',
            'note'       => 'nullable|string|max:200',
        ]);

        $calendar = WorkCalendar::updateOrCreate(
            ['barber_id' => $barber->id, 'work_date' => $validated['work_date']],
            $validated
        );

        return response()->json([
            'success' => true,
            'message' => 'Kalender kerja diperbarui.',
            'data'    => $calendar,
        ]);
    }

    // ─── Helper ───────────────────────────────────────────────
    private function barberResource(User $barber): array
    {
        $profile = $barber->barberProfile;

        return [
            'id'             => $barber->id,
            'name'           => $barber->name,
            'email'          => $barber->email,
            'phone'          => $barber->phone,
            'avatar'         => $barber->avatar ? asset('storage/' . $barber->avatar) : null,
            'is_active'      => $barber->is_active,
            'barber_profile' => $profile ? [
                'nickname'          => $profile->nickname,
                'bio'               => $profile->bio,
                'experience_years'  => $profile->experience_years,
                'rating'            => $profile->rating,
                'total_reviews'     => $profile->total_reviews,
                'total_bookings'    => $profile->total_bookings,
                'is_available'      => $profile->is_available,
                'specialization'    => $profile->specialization,
            ] : null,
        ];
    }
}
