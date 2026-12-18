<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\Voucher;
use App\Services\FcmService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function __construct(private FcmService $fcm) {}

    /**
     * Buat order baru.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'items'              => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity'   => 'required|integer|min:1',
            'delivery_type'      => 'required|in:pickup,delivery',
            'delivery_address'   => 'required_if:delivery_type,delivery|string',
            'delivery_fee'       => 'nullable|numeric|min:0',
            'payment_method'     => 'nullable|in:cash,transfer,ewallet,qris',
            'voucher_code'       => 'nullable|string',
            'notes'              => 'nullable|string|max:500',
        ]);

        // Validasi stok & hitung subtotal
        $productIds = collect($validated['items'])->pluck('product_id')->unique();
        $products   = Product::whereIn('id', $productIds)->where('is_active', true)->get()->keyBy('id');

        foreach ($validated['items'] as $item) {
            $product = $products[$item['product_id']] ?? null;
            if (! $product) {
                return response()->json(['success' => false, 'message' => 'Produk ID ' . $item['product_id'] . ' tidak valid.'], 422);
            }
            if ($product->stock < $item['quantity']) {
                return response()->json(['success' => false, 'message' => "Stok {$product->name} tidak mencukupi. Tersedia: {$product->stock}."], 422);
            }
        }

        // Hitung subtotal
        $subtotal = collect($validated['items'])->sum(
            fn($item) => $products[$item['product_id']]->final_price * $item['quantity']
        );

        // Voucher
        $discountAmount = 0;
        $voucher        = null;
        if (! empty($validated['voucher_code'])) {
            $voucher = Voucher::where('code', $validated['voucher_code'])->first();
            if (! $voucher || ! $voucher->isValid()) {
                return response()->json(['success' => false, 'message' => 'Voucher tidak valid atau sudah kadaluarsa.'], 422);
            }
            if (! in_array($voucher->applies_to, ['order', 'all'])) {
                return response()->json(['success' => false, 'message' => 'Voucher ini hanya untuk booking.'], 422);
            }
            if ($subtotal < $voucher->min_purchase) {
                return response()->json(['success' => false, 'message' => "Minimum pembelian Rp " . number_format($voucher->min_purchase, 0, ',', '.') . " untuk voucher ini."], 422);
            }
            $discountAmount = $voucher->calculateDiscount($subtotal);
        }

        $deliveryFee = $validated['delivery_fee'] ?? 0;
        $totalAmount = $subtotal - $discountAmount + $deliveryFee;

        DB::beginTransaction();
        try {
            $order = Order::create([
                'order_code'       => Order::generateCode(),
                'customer_id'      => $request->user()->id,
                'subtotal'         => $subtotal,
                'discount_amount'  => $discountAmount,
                'delivery_fee'     => $deliveryFee,
                'total_amount'     => $totalAmount,
                'delivery_type'    => $validated['delivery_type'],
                'delivery_address' => $validated['delivery_address'] ?? null,
                'payment_method'   => $validated['payment_method'] ?? null,
                'voucher_code'     => $validated['voucher_code'] ?? null,
                'notes'            => $validated['notes'] ?? null,
                'status'           => 'pending',
                'payment_status'   => 'unpaid',
            ]);

            foreach ($validated['items'] as $item) {
                $product = $products[$item['product_id']];
                $order->items()->create([
                    'product_id'   => $product->id,
                    'product_name' => $product->name,
                    'product_sku'  => $product->sku,
                    'unit_price'   => $product->final_price,
                    'quantity'     => $item['quantity'],
                    'subtotal'     => $product->final_price * $item['quantity'],
                ]);

                // Kurangi stok
                $product->decrement('stock', $item['quantity']);
            }

            // Tambah used_count voucher
            if ($voucher) {
                $voucher->increment('used_count');
            }

            DB::commit();

            $this->fcm->orderConfirmed($request->user(), $order->order_code);

            return response()->json([
                'success' => true,
                'message' => 'Pesanan berhasil dibuat.',
                'data'    => $this->orderResource($order->load('items')),
            ], 201);

        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Gagal membuat pesanan: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Riwayat order customer.
     */
    public function myOrders(Request $request): JsonResponse
    {
        $request->validate([
            'status'   => 'nullable|in:pending,confirmed,processing,shipped,delivered,cancelled,returned',
            'per_page' => 'nullable|integer|min:5|max:50',
        ]);

        $orders = Order::where('customer_id', $request->user()->id)
            ->with('items.product')
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->latest()
            ->paginate($request->per_page ?? 10);

        return response()->json([
            'success' => true,
            'data'    => $orders->through(fn($o) => $this->orderResource($o)),
        ]);
    }

    /**
     * Detail order.
     */
    public function show(Request $request, Order $order): JsonResponse
    {
        if ($request->user()->isCustomer() && $order->customer_id !== $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Tidak diizinkan.'], 403);
        }

        $order->load(['customer', 'items.product', 'items.review']);

        return response()->json([
            'success' => true,
            'data'    => $this->orderResource($order),
        ]);
    }

    /**
     * Upload bukti bayar.
     */
    public function uploadPaymentProof(Request $request, Order $order): JsonResponse
    {
        if ($order->customer_id !== $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Tidak diizinkan.'], 403);
        }

        $request->validate([
            'payment_proof' => 'required|image|mimes:jpg,jpeg,png,webp,pdf|max:5120',
        ]);

        $path = $request->file('payment_proof')->store('payment_proofs', 'public');
        $order->update(['payment_proof' => $path]);

        return response()->json([
            'success' => true,
            'message' => 'Bukti pembayaran berhasil diunggah.',
        ]);
    }

    /**
     * Batalkan order (customer).
     */
    public function cancel(Request $request, Order $order): JsonResponse
    {
        if ($order->customer_id !== $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Tidak diizinkan.'], 403);
        }

        if (! in_array($order->status, ['pending', 'confirmed'])) {
            return response()->json(['success' => false, 'message' => 'Pesanan tidak dapat dibatalkan.'], 422);
        }

        $request->validate(['reason' => 'nullable|string|max:300']);

        DB::transaction(function () use ($order, $request) {
            $order->update([
                'status'              => 'cancelled',
                'cancellation_reason' => $request->reason,
                'cancelled_at'        => now(),
            ]);

            // Kembalikan stok
            foreach ($order->items as $item) {
                Product::find($item->product_id)?->increment('stock', $item->quantity);
            }
        });

        return response()->json([
            'success' => true,
            'message' => 'Pesanan berhasil dibatalkan.',
        ]);
    }

    /**
     * Admin update status order.
     */
    public function updateStatus(Request $request, Order $order): JsonResponse
    {
        $request->validate([
            'status' => 'required|in:confirmed,processing,shipped,delivered,cancelled,returned',
        ]);

        $timestamps = [
            'shipped'   => 'shipped_at',
            'delivered' => 'delivered_at',
            'cancelled' => 'cancelled_at',
        ];

        $update = ['status' => $request->status];
        if (isset($timestamps[$request->status])) {
            $update[$timestamps[$request->status]] = now();
        }

        $order->update($update);

        if ($request->status === 'shipped') {
            $this->fcm->orderShipped(
                \App\Models\User::find($order->customer_id),
                $order->order_code
            );
        }

        return response()->json([
            'success' => true,
            'message' => 'Status pesanan diperbarui.',
        ]);
    }

    /**
     * Semua order (admin).
     */
    public function adminIndex(Request $request): JsonResponse
    {
        $request->validate([
            'status'   => 'nullable|string',
            'per_page' => 'nullable|integer|min:5|max:100',
        ]);

        $orders = Order::with(['customer', 'items'])
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->latest()
            ->paginate($request->per_page ?? 15);

        return response()->json([
            'success' => true,
            'data'    => $orders->through(fn($o) => $this->orderResource($o)),
        ]);
    }

    // ─── Helper ───────────────────────────────────────────────
    private function orderResource(Order $order): array
    {
        return [
            'id'                  => $order->id,
            'order_code'          => $order->order_code,
            'subtotal'            => $order->subtotal,
            'discount_amount'     => $order->discount_amount,
            'delivery_fee'        => $order->delivery_fee,
            'total_amount'        => $order->total_amount,
            'status'              => $order->status,
            'payment_status'      => $order->payment_status,
            'payment_method'      => $order->payment_method,
            'payment_proof'       => $order->payment_proof ? asset('storage/' . $order->payment_proof) : null,
            'delivery_type'       => $order->delivery_type,
            'delivery_address'    => $order->delivery_address,
            'voucher_code'        => $order->voucher_code,
            'notes'               => $order->notes,
            'cancellation_reason' => $order->cancellation_reason,
            'paid_at'             => $order->paid_at?->toIso8601String(),
            'shipped_at'          => $order->shipped_at?->toIso8601String(),
            'delivered_at'        => $order->delivered_at?->toIso8601String(),
            'cancelled_at'        => $order->cancelled_at?->toIso8601String(),
            'created_at'          => $order->created_at?->toIso8601String(),
            'items'               => $order->relationLoaded('items') ? $order->items->map(fn($i) => [
                'id'           => $i->id,
                'product_id'   => $i->product_id,
                'product_name' => $i->product_name,
                'product_sku'  => $i->product_sku,
                'unit_price'   => $i->unit_price,
                'quantity'     => $i->quantity,
                'subtotal'     => $i->subtotal,
                'product'      => $i->relationLoaded('product') ? $i->product : null,
                'review'       => $i->relationLoaded('review') ? $i->review : null,
            ]) : null,
            'customer'            => $order->relationLoaded('customer') ? [
                'id'    => $order->customer->id,
                'name'  => $order->customer->name,
                'phone' => $order->customer->phone,
            ] : null,
        ];
    }
}
