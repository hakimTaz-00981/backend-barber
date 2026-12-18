<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /**
     * Statistik untuk admin dashboard.
     */
    public function admin(): JsonResponse
    {
        $today = today();
        $thisMonth = now()->startOfMonth();

        // Booking stats
        $bookings = [
            'today'     => Booking::whereDate('booking_date', $today)->count(),
            'this_month'=> Booking::whereDate('booking_date', '>=', $thisMonth)->count(),
            'pending'   => Booking::where('status', 'pending')->count(),
            'completed' => Booking::where('status', 'completed')->count(),
            'cancelled' => Booking::where('status', 'cancelled')->count(),
            'revenue_today'      => Booking::whereDate('booking_date', $today)->where('status', 'completed')->sum('total_price'),
            'revenue_this_month' => Booking::whereDate('booking_date', '>=', $thisMonth)->where('status', 'completed')->sum('total_price'),
        ];

        // Order stats
        $orders = [
            'today'           => Order::whereDate('created_at', $today)->count(),
            'this_month'      => Order::whereDate('created_at', '>=', $thisMonth)->count(),
            'pending'         => Order::where('status', 'pending')->count(),
            'revenue_today'   => Order::whereDate('created_at', $today)->where('payment_status', 'paid')->sum('total_amount'),
            'revenue_this_month' => Order::whereDate('created_at', '>=', $thisMonth)->where('payment_status', 'paid')->sum('total_amount'),
        ];

        // User stats
        $users = [
            'total_customers' => User::customers()->count(),
            'total_barbers'   => User::barbers()->count(),
            'new_today'       => User::whereDate('created_at', $today)->count(),
            'new_this_month'  => User::whereDate('created_at', '>=', $thisMonth)->count(),
        ];

        // Produk low stock
        $lowStock = Product::where('is_active', true)
            ->where('stock', '<=', 5)
            ->orderBy('stock')
            ->limit(5)
            ->get(['id', 'name', 'stock']);

        // Booking terbaru
        $recentBookings = Booking::with(['customer:id,name', 'barber:id,name'])
            ->latest()
            ->limit(5)
            ->get(['id', 'booking_code', 'customer_id', 'barber_id', 'booking_date', 'status', 'total_price']);

        // Grafik booking 7 hari terakhir
        $bookingChart = Booking::select(
            DB::raw('DATE(booking_date) as date'),
            DB::raw('COUNT(*) as total')
        )
        ->whereDate('booking_date', '>=', now()->subDays(6))
        ->groupBy('date')
        ->orderBy('date')
        ->get();

        return response()->json([
            'success' => true,
            'data'    => [
                'bookings'        => $bookings,
                'orders'          => $orders,
                'users'           => $users,
                'low_stock'       => $lowStock,
                'recent_bookings' => $recentBookings,
                'booking_chart'   => $bookingChart,
            ],
        ]);
    }

    /**
     * Statistik untuk barber dashboard.
     */
    public function barber(Request $request): JsonResponse
    {
        $barberId  = $request->user()->id;
        $today     = today();
        $thisMonth = now()->startOfMonth();

        $stats = [
            'bookings_today'       => Booking::where('barber_id', $barberId)->whereDate('booking_date', $today)->count(),
            'bookings_this_month'  => Booking::where('barber_id', $barberId)->whereDate('booking_date', '>=', $thisMonth)->count(),
            'revenue_today'        => Booking::where('barber_id', $barberId)->whereDate('booking_date', $today)->where('status', 'completed')->sum('total_price'),
            'revenue_this_month'   => Booking::where('barber_id', $barberId)->whereDate('booking_date', '>=', $thisMonth)->where('status', 'completed')->sum('total_price'),
            'pending_bookings'     => Booking::where('barber_id', $barberId)->where('status', 'pending')->count(),
            'rating'               => $request->user()->barberProfile?->rating ?? 0,
        ];

        $upcomingBookings = Booking::where('barber_id', $barberId)
            ->whereIn('status', ['pending', 'confirmed'])
            ->whereDate('booking_date', '>=', $today)
            ->with('customer:id,name,phone,avatar')
            ->orderBy('booking_date')
            ->orderBy('start_time')
            ->limit(5)
            ->get();

        return response()->json([
            'success' => true,
            'data'    => [
                'stats'            => $stats,
                'upcoming_bookings'=> $upcomingBookings,
            ],
        ]);
    }

    /**
     * Statistik untuk customer.
     */
    public function customer(Request $request): JsonResponse
    {
        $customerId = $request->user()->id;

        $stats = [
            'total_bookings'   => Booking::where('customer_id', $customerId)->count(),
            'completed'        => Booking::where('customer_id', $customerId)->where('status', 'completed')->count(),
            'cancelled'        => Booking::where('customer_id', $customerId)->where('status', 'cancelled')->count(),
            'total_orders'     => Order::where('customer_id', $customerId)->count(),
            'total_spent'      => Booking::where('customer_id', $customerId)->where('status', 'completed')->sum('total_price')
                                + Order::where('customer_id', $customerId)->where('payment_status', 'paid')->sum('total_amount'),
        ];

        $upcomingBooking = Booking::where('customer_id', $customerId)
            ->whereIn('status', ['pending', 'confirmed'])
            ->whereDate('booking_date', '>=', today())
            ->with('barber:id,name,avatar')
            ->orderBy('booking_date')
            ->first();

        return response()->json([
            'success' => true,
            'data'    => [
                'stats'           => $stats,
                'upcoming_booking'=> $upcomingBooking,
            ],
        ]);
    }
}
