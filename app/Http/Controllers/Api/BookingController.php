<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingReview;
use App\Models\BookingSlot;
use App\Models\Service;
use App\Models\User;
use App\Services\FcmService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BookingController extends Controller
{
    public function __construct(private FcmService $fcm) {}

    /**
     * Buat booking baru.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'barber_id'       => 'required|exists:users,id',
            'booking_slot_id' => 'required|exists:booking_slots,id',
            'service_ids'     => 'required|array|min:1',
            'service_ids.*'   => 'exists:services,id',
            'notes'           => 'nullable|string|max:500',
            'payment_method'  => 'nullable|in:cash,transfer,ewallet,qris',
        ]);

        $barber = User::find($validated['barber_id']);
        if ($barber->role !== 'barber') {
            return response()->json(['success' => false, 'message' => 'Barber tidak valid.'], 422);
        }

        $slot = BookingSlot::find($validated['booking_slot_id']);
        if (! $slot->isAvailable() || $slot->barber_id != $validated['barber_id']) {
            return response()->json(['success' => false, 'message' => 'Slot tidak tersedia.'], 422);
        }

        $services = Service::whereIn('id', $validated['service_ids'])->where('is_active', true)->get();
        if ($services->count() !== count($validated['service_ids'])) {
            return response()->json(['success' => false, 'message' => 'Beberapa layanan tidak valid.'], 422);
        }

        DB::beginTransaction();
        try {
            $totalPrice   = $services->sum('final_price');
            $totalMinutes = $services->sum('duration_minutes');

            $booking = Booking::create([
                'booking_code'    => Booking::generateCode(),
                'customer_id'     => $request->user()->id,
                'barber_id'       => $validated['barber_id'],
                'booking_slot_id' => $slot->id,
                'booking_date'    => $slot->slot_date,
                'start_time'      => $slot->start_time,
                'end_time'        => $slot->end_time,
                'total_price'     => $totalPrice,
                'notes'           => $validated['notes'] ?? null,
                'payment_method'  => $validated['payment_method'] ?? null,
                'status'          => 'pending',
                'payment_status'  => 'unpaid',
            ]);

            // Simpan snapshot layanan
            foreach ($services as $service) {
                $booking->services()->create([
                    'service_id'       => $service->id,
                    'service_name'     => $service->name,
                    'service_price'    => $service->final_price,
                    'duration_minutes' => $service->duration_minutes,
                ]);
            }

            // Tandai slot sebagai booked
            $slot->update(['status' => 'booked']);

            DB::commit();

            // Notifikasi ke barber
            $this->fcm->newBookingAlert($barber, $booking->booking_code, $request->user()->name);

            return response()->json([
                'success' => true,
                'message' => 'Booking berhasil dibuat. Menunggu konfirmasi barber.',
                'data'    => $this->bookingResource($booking->load(['services', 'barber.barberProfile'])),
            ], 201);

        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Gagal membuat booking: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Riwayat booking customer.
     */
    public function myBookings(Request $request): JsonResponse
    {
        $request->validate([
            'status'   => 'nullable|in:pending,confirmed,in_progress,completed,cancelled,no_show',
            'per_page' => 'nullable|integer|min:5|max:50',
        ]);

        $bookings = Booking::where('customer_id', $request->user()->id)
            ->with(['barber.barberProfile', 'services'])
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->latest()
            ->paginate($request->per_page ?? 10);

        return response()->json([
            'success' => true,
            'data'    => $bookings->through(fn($b) => $this->bookingResource($b)),
        ]);
    }

    /**
     * Detail booking.
     */
    public function show(Request $request, Booking $booking): JsonResponse
    {
        // Customer hanya bisa lihat booking miliknya
        if ($request->user()->isCustomer() && $booking->customer_id !== $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Tidak diizinkan.'], 403);
        }

        $booking->load(['customer', 'barber.barberProfile', 'services', 'review']);

        return response()->json([
            'success' => true,
            'data'    => $this->bookingResource($booking),
        ]);
    }

    /**
     * Customer membatalkan booking.
     */
    public function cancel(Request $request, Booking $booking): JsonResponse
    {
        if ($booking->customer_id !== $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Tidak diizinkan.'], 403);
        }

        if (! $booking->isPending() && ! $booking->isConfirmed()) {
            return response()->json([
                'success' => false,
                'message' => 'Booking dengan status ' . $booking->status . ' tidak dapat dibatalkan.',
            ], 422);
        }

        $request->validate(['reason' => 'nullable|string|max:300']);

        DB::transaction(function () use ($booking, $request) {
            $booking->update([
                'status'              => 'cancelled',
                'cancellation_reason' => $request->reason,
                'cancelled_at'        => now(),
            ]);

            // Bebaskan slot
            if ($booking->slot) {
                $booking->slot->update(['status' => 'available']);
            }
        });

        $this->fcm->bookingCancelled(
            User::find($booking->barber_id),
            $booking->booking_code,
            $request->reason ?? ''
        );

        return response()->json([
            'success' => true,
            'message' => 'Booking berhasil dibatalkan.',
        ]);
    }

    /**
     * Barber/Admin konfirmasi booking.
     */
    public function confirm(Request $request, Booking $booking): JsonResponse
    {
        if (! in_array($request->user()->role, ['admin', 'barber'])) {
            return response()->json(['success' => false, 'message' => 'Tidak diizinkan.'], 403);
        }

        if (! $booking->isPending()) {
            return response()->json(['success' => false, 'message' => 'Hanya booking pending yang bisa dikonfirmasi.'], 422);
        }

        $booking->update([
            'status'       => 'confirmed',
            'confirmed_at' => now(),
        ]);

        $this->fcm->bookingConfirmed(User::find($booking->customer_id), $booking->booking_code);

        return response()->json([
            'success' => true,
            'message' => 'Booking dikonfirmasi.',
            'data'    => $this->bookingResource($booking->fresh()),
        ]);
    }

    /**
     * Barber/Admin selesaikan booking.
     */
    public function complete(Request $request, Booking $booking): JsonResponse
    {
        if (! in_array($request->user()->role, ['admin', 'barber'])) {
            return response()->json(['success' => false, 'message' => 'Tidak diizinkan.'], 403);
        }

        $booking->update([
            'status'       => 'completed',
            'completed_at' => now(),
        ]);

        // Update statistik barber
        $booking->barber->barberProfile?->increment('total_bookings');

        return response()->json([
            'success' => true,
            'message' => 'Booking selesai.',
        ]);
    }

    /**
     * Customer beri review setelah selesai.
     */
    public function review(Request $request, Booking $booking): JsonResponse
    {
        if ($booking->customer_id !== $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Tidak diizinkan.'], 403);
        }

        if (! $booking->isCompleted()) {
            return response()->json(['success' => false, 'message' => 'Hanya booking selesai yang bisa diulas.'], 422);
        }

        if ($booking->review) {
            return response()->json(['success' => false, 'message' => 'Booking ini sudah pernah diulas.'], 422);
        }

        $validated = $request->validate([
            'rating'  => 'required|integer|between:1,5',
            'comment' => 'nullable|string|max:500',
            'image'   => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')->store('reviews', 'public');
        }

        $review = BookingReview::create(array_merge($validated, [
            'booking_id'  => $booking->id,
            'customer_id' => $request->user()->id,
            'barber_id'   => $booking->barber_id,
        ]));

        // Recalculate rating barber
        $this->recalculateBarberRating($booking->barber_id);

        return response()->json([
            'success' => true,
            'message' => 'Review berhasil dikirim. Terima kasih!',
            'data'    => $review,
        ], 201);
    }

    /**
     * Semua booking (admin/barber view).
     */
    public function adminIndex(Request $request): JsonResponse
    {
        $request->validate([
            'status'    => 'nullable|in:pending,confirmed,in_progress,completed,cancelled,no_show',
            'barber_id' => 'nullable|exists:users,id',
            'date'      => 'nullable|date',
            'per_page'  => 'nullable|integer|min:5|max:100',
        ]);

        $query = Booking::with(['customer', 'barber', 'services'])
            ->when($request->status,    fn($q) => $q->where('status', $request->status))
            ->when($request->barber_id, fn($q) => $q->where('barber_id', $request->barber_id))
            ->when($request->date,      fn($q) => $q->whereDate('booking_date', $request->date))
            ->latest();

        // Barber hanya lihat bookingnya sendiri
        if ($request->user()->isBarber()) {
            $query->where('barber_id', $request->user()->id);
        }

        $bookings = $query->paginate($request->per_page ?? 15);

        return response()->json([
            'success' => true,
            'data'    => $bookings->through(fn($b) => $this->bookingResource($b)),
        ]);
    }

    // ─── Helpers ──────────────────────────────────────────────
    private function recalculateBarberRating(int $barberId): void
    {
        $avg = BookingReview::where('barber_id', $barberId)->where('is_visible', true)->avg('rating');
        $total = BookingReview::where('barber_id', $barberId)->where('is_visible', true)->count();

        User::find($barberId)?->barberProfile?->update([
            'rating'        => round($avg, 2),
            'total_reviews' => $total,
        ]);
    }

    private function bookingResource(Booking $booking): array
    {
        return [
            'id'                  => $booking->id,
            'booking_code'        => $booking->booking_code,
            'booking_date'        => $booking->booking_date?->format('Y-m-d'),
            'start_time'          => $booking->start_time,
            'end_time'            => $booking->end_time,
            'total_price'         => $booking->total_price,
            'status'              => $booking->status,
            'payment_status'      => $booking->payment_status,
            'payment_method'      => $booking->payment_method,
            'notes'               => $booking->notes,
            'cancellation_reason' => $booking->cancellation_reason,
            'confirmed_at'        => $booking->confirmed_at?->toIso8601String(),
            'completed_at'        => $booking->completed_at?->toIso8601String(),
            'cancelled_at'        => $booking->cancelled_at?->toIso8601String(),
            'created_at'          => $booking->created_at?->toIso8601String(),
            'services'            => $booking->relationLoaded('services') ? $booking->services : null,
            'barber'              => $booking->relationLoaded('barber')   ? [
                'id'     => $booking->barber->id,
                'name'   => $booking->barber->name,
                'avatar' => $booking->barber->avatar ? asset('storage/' . $booking->barber->avatar) : null,
            ] : null,
            'customer'            => $booking->relationLoaded('customer') ? [
                'id'    => $booking->customer->id,
                'name'  => $booking->customer->name,
                'phone' => $booking->customer->phone,
            ] : null,
            'review'              => $booking->relationLoaded('review') ? $booking->review : null,
        ];
    }
}
