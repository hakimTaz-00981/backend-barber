<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\FcmService;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function __construct(private FcmService $fcm) {}

    public function index(Request $request)
    {
        $query = Order::with('customer:id,name,phone')->latest();

        if ($request->filled('status'))         $query->where('status', $request->status);
        if ($request->filled('payment_status')) $query->where('payment_status', $request->payment_status);
        if ($request->filled('search')) {
            $query->where('order_code', 'like', '%'.$request->search.'%')
                  ->orWhereHas('customer', fn($q) => $q->where('name', 'like', '%'.$request->search.'%'));
        }

        $orders = $query->paginate(15)->withQueryString();
        return view('admin.orders.index', compact('orders'));
    }

    public function show(Order $order)
    {
        $order->load(['customer', 'items.product']);
        return view('admin.orders.show', compact('order'));
    }

    public function updateStatus(Request $request, Order $order)
    {
        $request->validate(['status' => 'required|in:confirmed,processing,shipped,delivered,cancelled,returned']);

        $timestamps = ['shipped' => 'shipped_at', 'delivered' => 'delivered_at', 'cancelled' => 'cancelled_at'];
        $update = ['status' => $request->status];
        if (isset($timestamps[$request->status])) $update[$timestamps[$request->status]] = now();

        $order->update($update);

        if ($request->status === 'shipped') {
            $this->fcm->orderShipped(\App\Models\User::find($order->customer_id), $order->order_code);
        }

        return back()->with('success', 'Status pesanan diperbarui ke: ' . $request->status);
    }

    public function confirmPayment(Order $order)
    {
        $order->update(['payment_status' => 'paid', 'paid_at' => now()]);
        return back()->with('success', 'Pembayaran dikonfirmasi.');
    }
}
