<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\User;
use App\Services\FcmService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BookingController extends Controller
{
    public function __construct(private FcmService $fcm) {}

    public function index(Request $request)
    {
        $query = Booking::with(['customer:id,name,phone', 'barber:id,name', 'services'])
            ->latest('booking_date')
            ->latest('id');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('booking_code', 'like', "%{$search}%")
                  ->orWhereHas('customer', fn($q2) =>
                        $q2->where('name', 'like', "%{$search}%")
                           ->orWhere('phone', 'like', "%{$search}%")
                  );
            });
        }

        if ($request->filled('status'))    $query->where('status', $request->status);
        if ($request->filled('barber_id')) $query->where('barber_id', $request->barber_id);
        if ($request->filled('date'))      $query->whereDate('booking_date', $request->date);
        if ($request->filled('date_from')) $query->whereDate('booking_date', '>=', $request->date_from);
        if ($request->filled('date_to'))   $query->whereDate('booking_date', '<=', $request->date_to);

        // Barber hanya lihat miliknya
        if (auth()->user()->isBarber()) {
            $query->where('barber_id', auth()->id());
        }

        $bookings = $query->paginate(15)->withQueryString();
        $barbers  = User::barbers()->active()->get(['id', 'name']);

        // Stats
        $statsQuery = auth()->user()->isBarber()
            ? Booking::where('barber_id', auth()->id())
            : Booking::query();

        $stats = [
            'pending'   => (clone $statsQuery)->where('status', 'pending')->count(),
            'confirmed' => (clone $statsQuery)->where('status', 'confirmed')->count(),
            'today'     => (clone $statsQuery)->whereDate('booking_date', today())->count(),
            'completed' => (clone $statsQuery)->where('status', 'completed')->whereMonth('booking_date', now()->month)->count(),
        ];

        return view('admin.bookings.index', compact('bookings', 'barbers', 'stats'));
    }

    public function show(Booking $booking)
    {
        $booking->load(['customer', 'barber.barberProfile', 'services', 'review']);
        return view('admin.bookings.show', compact('booking'));
    }

    public function confirm(Booking $booking)
    {
        if (! $booking->isPending()) {
            return back()->with('error',
                "Booking <strong>{$booking->booking_code}</strong> tidak bisa dikonfirmasi karena statusnya sudah <strong>{$booking->status}</strong>."
            );
        }

        $booking->update(['status' => 'confirmed', 'confirmed_at' => now()]);

        $this->fcm->bookingConfirmed(
            User::find($booking->customer_id),
            $booking->booking_code
        );

        return back()->with('success',
            "Booking <strong>{$booking->booking_code}</strong> berhasil dikonfirmasi. Notifikasi dikirim ke customer."
        );
    }

    public function complete(Request $request, Booking $booking)
    {
        if (! in_array($booking->status, ['confirmed', 'in_progress'])) {
            return back()->with('error',
                "Booking <strong>{$booking->booking_code}</strong> tidak bisa diselesaikan dari status <strong>{$booking->status}</strong>."
            );
        }

        $request->validate([
            'payment_method' => 'nullable|in:cash,transfer,ewallet,qris',
        ]);

        DB::transaction(function () use ($booking, $request) {
            $booking->update([
                'status'       => 'completed',
                'completed_at' => now(),
                'payment_status' => 'paid',
                'payment_method' => $request->payment_method ?? $booking->payment_method ?? 'cash',
            ]);

            $booking->barber?->barberProfile?->increment('total_bookings');
        });

        return back()->with('success',
            "Booking <strong>{$booking->booking_code}</strong> selesai. Statistik barber diperbarui."
        );
    }

    public function cancel(Request $request, Booking $booking)
    {
        if (! in_array($booking->status, ['pending', 'confirmed'])) {
            return back()->with('error',
                "Booking dengan status <strong>{$booking->status}</strong> tidak dapat dibatalkan."
            );
        }

        $request->validate([
            'reason' => 'nullable|string|max:300',
        ]);

        DB::transaction(function () use ($booking, $request) {
            $booking->update([
                'status'              => 'cancelled',
                'cancellation_reason' => $request->reason,
                'cancelled_at'        => now(),
            ]);

            $booking->slot?->update(['status' => 'available']);
        });

        $this->fcm->bookingCancelled(
            User::find($booking->customer_id),
            $booking->booking_code,
            $request->reason ?? ''
        );

        return back()->with('success',
            "Booking <strong>{$booking->booking_code}</strong> dibatalkan. Slot dikembalikan & notifikasi dikirim."
        );
    }

    public function markNoShow(Booking $booking)
    {
        if ($booking->status !== 'confirmed') {
            return back()->with('error', 'Hanya booking terkonfirmasi yang bisa ditandai tidak hadir.');
        }

        $booking->update(['status' => 'no_show']);
        $booking->slot?->update(['status' => 'available']);

        return back()->with('success',
            "Booking <strong>{$booking->booking_code}</strong> ditandai sebagai Tidak Hadir."
        );
    }
}
