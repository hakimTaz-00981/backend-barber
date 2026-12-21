<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Services\FcmService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function __construct(private FcmService $fcm) {}

    public function index(Request $request)
    {
        $query = Order::with('customer:id,name,phone')->latest();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('order_code', 'like', "%{$search}%")
                  ->orWhereHas('customer', fn($q2) =>
                        $q2->where('name', 'like', "%{$search}%")
                           ->orWhere('phone', 'like', "%{$search}%")
                  );
            });
        }

        if ($request->filled('status'))         $query->where('status', $request->status);
        if ($request->filled('payment_status')) $query->where('payment_status', $request->payment_status);
        if ($request->filled('delivery_type'))  $query->where('delivery_type', $request->delivery_type);
        if ($request->filled('date_from'))      $query->whereDate('created_at', '>=', $request->date_from);
        if ($request->filled('date_to'))        $query->whereDate('created_at', '<=', $request->date_to);

        $orders = $query->paginate(15)->withQueryString();

        // Summary stats
        $stats = [
            'total'    => Order::count(),
            'pending'  => Order::where('status', 'pending')->count(),
            'unpaid'   => Order::where('payment_status', 'unpaid')->whereNotIn('status', ['cancelled'])->count(),
            'shipping' => Order::whereIn('status', ['confirmed', 'processing', 'shipped'])->count(),
        ];

        return view('admin.orders.index', compact('orders', 'stats'));
    }

    public function show(Order $order)
    {
        $order->load(['customer', 'items.product', 'items.review']);
        return view('admin.orders.show', compact('order'));
    }

    public function updateStatus(Request $request, Order $order)
    {
        $request->validate([
            'status' => 'required|in:confirmed,processing,shipped,delivered,cancelled,returned',
        ]);

        $newStatus = $request->status;

        // Validasi transisi status yang logis
        $allowed = [
            'pending'    => ['confirmed', 'cancelled'],
            'confirmed'  => ['processing', 'cancelled'],
            'processing' => ['shipped', 'cancelled'],
            'shipped'    => ['delivered'],
            'delivered'  => ['returned'],
            'cancelled'  => [],
            'returned'   => [],
        ];

        if (! in_array($newStatus, $allowed[$order->status] ?? [])) {
            $statusLabel = [
                'pending' => 'Pending', 'confirmed' => 'Dikonfirmasi',
                'processing' => 'Diproses', 'shipped' => 'Dikirim',
                'delivered' => 'Diterima', 'cancelled' => 'Dibatalkan',
            ];
            $fromLabel = $statusLabel[$order->status] ?? $order->status;
            $toLabel   = $statusLabel[$newStatus]    ?? $newStatus;
            return back()->with('error',
                "Status tidak dapat diubah dari <strong>{$fromLabel}</strong> ke <strong>{$toLabel}</strong>."
            );
        }

        DB::transaction(function () use ($order, $newStatus, $request) {
            $update = ['status' => $newStatus];

            $timestamps = [
                'confirmed'  => 'confirmed_at',
                'shipped'    => 'shipped_at',
                'delivered'  => 'delivered_at',
                'cancelled'  => 'cancelled_at',
            ];

            if (isset($timestamps[$newStatus])) {
                $update[$timestamps[$newStatus]] = now();
            }

            if ($newStatus === 'cancelled' && $request->filled('cancel_reason')) {
                $update['cancellation_reason'] = $request->cancel_reason;
            }

            $order->update($update);

            // Kembalikan stok jika dibatalkan dari sisi admin
            if ($newStatus === 'cancelled') {
                foreach ($order->items as $item) {
                    Product::find($item->product_id)?->increment('stock', $item->quantity);
                }
            }
        });

        if ($newStatus === 'shipped') {
            $this->fcm->orderShipped(\App\Models\User::find($order->customer_id), $order->order_code);
        }

        $labels = [
            'confirmed'  => 'Dikonfirmasi',
            'processing' => 'Sedang Diproses',
            'shipped'    => 'Dikirim',
            'delivered'  => 'Diterima',
            'cancelled'  => 'Dibatalkan',
            'returned'   => 'Dikembalikan',
        ];

        return back()->with('success',
            "Pesanan <strong>{$order->order_code}</strong> berhasil diubah ke status <strong>{$labels[$newStatus]}</strong>."
        );
    }

    public function confirmPayment(Order $order)
    {
        if ($order->payment_status === 'paid') {
            return back()->with('error', 'Pembayaran pesanan ini sudah dikonfirmasi sebelumnya.');
        }

        if (in_array($order->status, ['cancelled', 'returned'])) {
            return back()->with('error', 'Tidak dapat konfirmasi pembayaran untuk pesanan yang dibatalkan.');
        }

        $order->update([
            'payment_status' => 'paid',
            'paid_at'        => now(),
            // Auto-confirm jika masih pending
            'status'         => $order->status === 'pending' ? 'confirmed' : $order->status,
            'confirmed_at'   => $order->status === 'pending' ? now() : $order->confirmed_at,
        ]);

        $this->fcm->orderConfirmed(\App\Models\User::find($order->customer_id), $order->order_code);

        return back()->with('success',
            "Pembayaran pesanan <strong>{$order->order_code}</strong> berhasil dikonfirmasi."
        );
    }
}
