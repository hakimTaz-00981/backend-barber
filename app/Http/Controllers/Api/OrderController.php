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

    // ─── POST /orders ─────────────────────────────────────────
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'items'              => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity'   => 'required|integer|min:1|max:99',
            'delivery_type'      => 'required|in:pickup,delivery',
            'delivery_address'   => 'required_if:delivery_type,delivery|string|max:500',
            'delivery_fee'       => 'nullable|numeric|min:0',
            'payment_method'     => 'nullable|in:cash,transfer,ewallet,qris',
            'voucher_code'       => 'nullable|string|max:30',
            'notes'              => 'nullable|string|max:500',
        ]);

        // Validasi stok
        $productIds = collect($validated['items'])->pluck('product_id')->unique();
        $products   = Product::whereIn('id', $productIds)->where('is_active', true)->get()->keyBy('id');

        foreach ($validated['items'] as $item) {
            $product = $products[$item['product_id']] ?? null;
            if (! $product) {
                return response()->json([
                    'success' => false,
                    'message' => 'Produk tidak ditemukan atau sudah tidak aktif.',
                    'code'    => 'PRODUCT_INVALID',
                ], 422);
            }
            if ($product->stock < $item['quantity']) {
                return response()->json([
                    'success' => false,
                    'message' => "Stok {$product->name} tidak mencukupi. Tersisa: {$product->stock} {$product->unit}.",
                    'code'    => 'INSUFFICIENT_STOCK',
                    'data'    => ['product_id' => $product->id, 'available_stock' => $product->stock],
                ], 422);
            }
        }

        $subtotal = collect($validated['items'])->sum(
            fn($item) => $products[$item['product_id']]->final_price * $item['quantity']
        );

        // Validasi & hitung voucher
        $discountAmount = 0;
        $voucher        = null;
        if (! empty($validated['voucher_code'])) {
            $voucher = Voucher::where('code', strtoupper($validated['voucher_code']))->first();
            if (! $voucher || ! $voucher->isValid()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Voucher tidak valid atau sudah kadaluarsa.',
                    'code'    => 'VOUCHER_INVALID',
                ], 422);
            }
            if (! in_array($voucher->applies_to, ['order', 'all'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Voucher ini tidak berlaku untuk pembelian produk.',
                    'code'    => 'VOUCHER_NOT_APPLICABLE',
                ], 422);
            }
            if ($subtotal < $voucher->min_purchase) {
                return response()->json([
                    'success' => false,
                    'message' => 'Minimum pembelian Rp ' . number_format($voucher->min_purchase, 0, ',', '.') . ' untuk voucher ini.',
                    'code'    => 'VOUCHER_MIN_NOT_MET',
                    'data'    => ['min_purchase' => $voucher->min_purchase, 'current_subtotal' => $subtotal],
                ], 422);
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
                'voucher_code'     => $voucher ? strtoupper($validated['voucher_code']) : null,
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
                $product->decrement('stock', $item['quantity']);
            }

            if ($voucher) {
                $voucher->increment('used_count');
            }

            DB::commit();

            $this->fcm->orderConfirmed($request->user(), $order->order_code);

            return response()->json([
                'success' => true,
                'message' => 'Pesanan berhasil dibuat.',
                'data'    => $this->orderResource($order->load('items.product')),
            ], 201);

        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Gagal membuat pesanan. Silakan coba lagi.'], 500);
        }
    }

    // ─── GET /orders/my ───────────────────────────────────────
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

    // ─── GET /orders/{id} ─────────────────────────────────────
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

    // ─── POST /orders/{id}/payment-proof ──────────────────────
    public function uploadPaymentProof(Request $request, Order $order): JsonResponse
    {
        if ($order->customer_id !== $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Tidak diizinkan.'], 403);
        }

        if (in_array($order->status, ['delivered', 'cancelled', 'returned'])) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak dapat mengunggah bukti bayar untuk pesanan yang sudah selesai/dibatalkan.',
            ], 422);
        }

        $request->validate([
            'payment_proof' => 'required|file|mimes:jpg,jpeg,png,webp,pdf|max:5120',
        ]);

        $path = $request->file('payment_proof')->store('payment_proofs', 'public');
        $order->update(['payment_proof' => $path]);

        return response()->json([
            'success' => true,
            'message' => 'Bukti pembayaran berhasil diunggah. Admin akan verifikasi segera.',
            'data'    => ['payment_proof_url' => asset('storage/' . $path)],
        ]);
    }

    // ─── POST /orders/{id}/cancel ─────────────────────────────
    public function cancel(Request $request, Order $order): JsonResponse
    {
        if ($order->customer_id !== $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Tidak diizinkan.'], 403);
        }

        if (! in_array($order->status, ['pending', 'confirmed'])) {
            return response()->json([
                'success' => false,
                'message' => 'Pesanan tidak dapat dibatalkan karena sudah diproses.',
                'code'    => 'CANNOT_CANCEL',
            ], 422);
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

    // ─── PATCH /orders/{id}/status (admin) ────────────────────
    public function updateStatus(Request $request, Order $order): JsonResponse
    {
        $request->validate([
            'status' => 'required|in:confirmed,processing,shipped,delivered,cancelled,returned',
        ]);

        $allowed = [
            'pending'    => ['confirmed', 'cancelled'],
            'confirmed'  => ['processing', 'cancelled'],
            'processing' => ['shipped', 'cancelled'],
            'shipped'    => ['delivered'],
            'delivered'  => ['returned'],
        ];

        if (! in_array($request->status, $allowed[$order->status] ?? [])) {
            return response()->json([
                'success' => false,
                'message' => 'Transisi status tidak valid.',
            ], 422);
        }

        $timestamps = [
            'confirmed'  => 'confirmed_at',
            'shipped'    => 'shipped_at',
            'delivered'  => 'delivered_at',
            'cancelled'  => 'cancelled_at',
        ];

        $update = ['status' => $request->status];
        if (isset($timestamps[$request->status])) {
            $update[$timestamps[$request->status]] = now();
        }

        if ($request->status === 'cancelled') {
            foreach ($order->items as $item) {
                Product::find($item->product_id)?->increment('stock', $item->quantity);
            }
        }

        $order->update($update);

        if ($request->status === 'shipped') {
            $this->fcm->orderShipped(\App\Models\User::find($order->customer_id), $order->order_code);
        }

        return response()->json([
            'success' => true,
            'message' => 'Status pesanan diperbarui.',
            'data'    => $this->orderResource($order->fresh()),
        ]);
    }

    // ─── GET /manage/orders (admin) ───────────────────────────
    public function adminIndex(Request $request): JsonResponse
    {
        $request->validate([
            'status'         => 'nullable|in:pending,confirmed,processing,shipped,delivered,cancelled,returned',
            'payment_status' => 'nullable|in:unpaid,paid,refunded',
            'per_page'       => 'nullable|integer|min:5|max:100',
        ]);

        $orders = Order::with(['customer:id,name,phone', 'items'])
            ->when($request->status,         fn($q) => $q->where('status', $request->status))
            ->when($request->payment_status, fn($q) => $q->where('payment_status', $request->payment_status))
            ->latest()
            ->paginate($request->per_page ?? 15);

        return response()->json([
            'success' => true,
            'data'    => $orders->through(fn($o) => $this->orderResource($o)),
        ]);
    }

    // ─── Helper ───────────────────────────────────────────────
    private function statusLabel(string $status): string
    {
        return [
            'pending'    => 'Menunggu',
            'confirmed'  => 'Dikonfirmasi',
            'processing' => 'Diproses',
            'shipped'    => 'Dikirim',
            'delivered'  => 'Diterima',
            'cancelled'  => 'Dibatalkan',
            'returned'   => 'Dikembalikan',
        ][$status] ?? $status;
    }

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
            'status_label'        => $this->statusLabel($order->status),
            'payment_status'      => $order->payment_status,
            'payment_method'      => $order->payment_method,
            'payment_proof'       => $order->payment_proof ? asset('storage/' . $order->payment_proof) : null,
            'delivery_type'       => $order->delivery_type,
            'delivery_address'    => $order->delivery_address,
            'voucher_code'        => $order->voucher_code,
            'notes'               => $order->notes,
            'cancellation_reason' => $order->cancellation_reason,
            // Timestamps
            'confirmed_at'        => $order->confirmed_at?->toIso8601String(),
            'paid_at'             => $order->paid_at?->toIso8601String(),
            'shipped_at'          => $order->shipped_at?->toIso8601String(),
            'delivered_at'        => $order->delivered_at?->toIso8601String(),
            'cancelled_at'        => $order->cancelled_at?->toIso8601String(),
            'created_at'          => $order->created_at?->toIso8601String(),
            // Flags untuk frontend
            'can_cancel'          => in_array($order->status, ['pending', 'confirmed']),
            'can_upload_proof'    => $order->payment_status === 'unpaid'
                                     && !in_array($order->status, ['delivered','cancelled','returned']),
            'is_paid'             => $order->payment_status === 'paid',
            // Items
            'items'               => $order->relationLoaded('items')
                                        ? $order->items->map(fn($i) => [
                                            'id'           => $i->id,
                                            'product_id'   => $i->product_id,
                                            'product_name' => $i->product_name,
                                            'product_sku'  => $i->product_sku,
                                            'unit_price'   => $i->unit_price,
                                            'quantity'     => $i->quantity,
                                            'subtotal'     => $i->subtotal,
                                            'product'      => $i->relationLoaded('product') && $i->product ? [
                                                'id'          => $i->product->id,
                                                'name'        => $i->product->name,
                                                'image'       => $i->product->image ? asset('storage/' . $i->product->image) : null,
                                                'brand'       => $i->product->brand,
                                                'is_in_stock' => $i->product->is_in_stock,
                                            ] : null,
                                            'review'       => $i->relationLoaded('review') ? $i->review : null,
                                        ])
                                        : null,
            'customer'            => $order->relationLoaded('customer') && $order->customer ? [
                                        'id'    => $order->customer->id,
                                        'name'  => $order->customer->name,
                                        'phone' => $order->customer->phone,
                                    ] : null,
        ];
    }
}
