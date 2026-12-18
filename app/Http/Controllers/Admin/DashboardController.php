<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $today     = today();
        $thisMonth = now()->startOfMonth();

        $stats = [
            'bookings_today'       => Booking::whereDate('booking_date', $today)->count(),
            'bookings_month'       => Booking::whereDate('booking_date', '>=', $thisMonth)->count(),
            'pending_bookings'     => Booking::where('status', 'pending')->count(),
            'revenue_today'        => Booking::whereDate('booking_date', $today)->where('status', 'completed')->sum('total_price'),
            'revenue_month'        => Booking::whereDate('booking_date', '>=', $thisMonth)->where('status', 'completed')->sum('total_price'),
            'orders_today'         => Order::whereDate('created_at', $today)->count(),
            'pending_orders'       => Order::where('status', 'pending')->count(),
            'revenue_orders_month' => Order::whereDate('created_at', '>=', $thisMonth)->where('payment_status', 'paid')->sum('total_amount'),
            'total_customers'      => User::customers()->count(),
            'new_customers_month'  => User::customers()->whereDate('created_at', '>=', $thisMonth)->count(),
            'low_stock_count'      => Product::where('is_active', true)->where('stock', '<=', 5)->count(),
        ];

        $recentBookings = Booking::with(['customer:id,name', 'barber:id,name'])
            ->latest()
            ->limit(8)
            ->get();

        $recentOrders = Order::with('customer:id,name')
            ->latest()
            ->limit(5)
            ->get();

        $chartData = Booking::select(
            DB::raw('DATE(booking_date) as date'),
            DB::raw('COUNT(*) as total'),
            DB::raw('SUM(CASE WHEN status="completed" THEN total_price ELSE 0 END) as revenue')
        )
        ->whereDate('booking_date', '>=', now()->subDays(6))
        ->groupBy('date')
        ->orderBy('date')
        ->get();

        $lowStockProducts = Product::where('is_active', true)
            ->where('stock', '<=', 5)
            ->orderBy('stock')
            ->limit(5)
            ->get(['id', 'name', 'stock', 'brand']);

        return view('admin.dashboard', compact(
            'stats', 'recentBookings', 'recentOrders', 'chartData', 'lowStockProducts'
        ));
    }
}
