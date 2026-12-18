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
            ->latest('booking_date');

        if ($request->filled('status'))    $query->where('status', $request->status);
        if ($request->filled('barber_id')) $query->where('barber_id', $request->barber_id);
        if ($request->filled('date'))      $query->whereDate('booking_date', $request->date);
        if ($request->filled('search')) {
            $query->whereHas('customer', fn($q) =>
                $q->where('name', 'like', '%'.$request->search.'%')
                  ->orWhere('phone', 'like', '%'.$request->search.'%')
            );
        }

        // Barber hanya lihat miliknya
        if (auth()->user()->isBarber()) {
            $query->where('barber_id', auth()->id());
        }

        $bookings = $query->paginate(15)->withQueryString();
        $barbers  = User::barbers()->active()->get(['id', 'name']);

        return view('admin.bookings.index', compact('bookings', 'barbers'));
    }

    public function show(Booking $booking)
    {
        $booking->load(['customer', 'barber.barberProfile', 'services', 'review']);
        return view('admin.bookings.show', compact('booking'));
    }

    public function confirm(Booking $booking)
    {
        if (! $booking->isPending()) {
            return back()->with('error', 'Hanya booking pending yang bisa dikonfirmasi.');
        }

        $booking->update(['status' => 'confirmed', 'confirmed_at' => now()]);
        $this->fcm->bookingConfirmed(User::find($booking->customer_id), $booking->booking_code);

        return back()->with('success', 'Booking #'.$booking->booking_code.' dikonfirmasi.');
    }

    public function complete(Booking $booking)
    {
        $booking->update(['status' => 'completed', 'completed_at' => now()]);
        $booking->barber->barberProfile?->increment('total_bookings');
        return back()->with('success', 'Booking selesai.');
    }

    public function cancel(Request $request, Booking $booking)
    {
        $request->validate(['reason' => 'nullable|string|max:300']);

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

        return back()->with('success', 'Booking dibatalkan.');
    }
}
