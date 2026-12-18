<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Voucher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VoucherController extends Controller
{
    /**
     * Validasi voucher.
     */
    public function validate(Request $request): JsonResponse
    {
        $request->validate([
            'code'        => 'required|string',
            'amount'      => 'required|numeric|min:0',
            'applies_to'  => 'required|in:booking,order',
        ]);

        $voucher = Voucher::where('code', strtoupper($request->code))->first();

        if (! $voucher) {
            return response()->json(['success' => false, 'message' => 'Kode voucher tidak ditemukan.'], 404);
        }

        if (! $voucher->isValid()) {
            return response()->json(['success' => false, 'message' => 'Voucher tidak aktif atau sudah kadaluarsa.'], 422);
        }

        if (! in_array($voucher->applies_to, [$request->applies_to, 'all'])) {
            return response()->json(['success' => false, 'message' => 'Voucher tidak berlaku untuk transaksi ini.'], 422);
        }

        if ($request->amount < $voucher->min_purchase) {
            return response()->json([
                'success' => false,
                'message' => 'Minimum transaksi Rp ' . number_format($voucher->min_purchase, 0, ',', '.') . ' untuk voucher ini.',
            ], 422);
        }

        $discount = $voucher->calculateDiscount($request->amount);

        return response()->json([
            'success' => true,
            'message' => 'Voucher valid!',
            'data'    => [
                'code'            => $voucher->code,
                'name'            => $voucher->name,
                'type'            => $voucher->type,
                'value'           => $voucher->value,
                'discount_amount' => $discount,
                'final_amount'    => $request->amount - $discount,
            ],
        ]);
    }

    /**
     * Daftar voucher aktif (untuk tampil di halaman promo).
     */
    public function active(): JsonResponse
    {
        $vouchers = Voucher::where('is_active', true)
            ->whereDate('valid_from', '<=', today())
            ->whereDate('valid_until', '>=', today())
            ->where(fn($q) => $q->whereNull('quota')->orWhereColumn('used_count', '<', 'quota'))
            ->get(['id', 'code', 'name', 'description', 'type', 'value', 'min_purchase', 'applies_to', 'valid_until']);

        return response()->json([
            'success' => true,
            'data'    => $vouchers,
        ]);
    }

    // ─── Admin CRUD ───────────────────────────────────────────

    public function index(): JsonResponse
    {
        $vouchers = Voucher::latest()->paginate(15);
        return response()->json(['success' => true, 'data' => $vouchers]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code'         => 'required|string|max:30|unique:vouchers,code',
            'name'         => 'required|string|max:100',
            'description'  => 'nullable|string',
            'type'         => 'required|in:percentage,fixed',
            'value'        => 'required|numeric|min:0',
            'min_purchase' => 'nullable|numeric|min:0',
            'max_discount' => 'nullable|numeric|min:0',
            'quota'        => 'nullable|integer|min:1',
            'applies_to'   => 'required|in:booking,order,all',
            'is_active'    => 'boolean',
            'valid_from'   => 'required|date',
            'valid_until'  => 'required|date|after_or_equal:valid_from',
        ]);

        $validated['code'] = strtoupper($validated['code']);
        $voucher = Voucher::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Voucher berhasil dibuat.',
            'data'    => $voucher,
        ], 201);
    }

    public function update(Request $request, Voucher $voucher): JsonResponse
    {
        $validated = $request->validate([
            'name'         => 'sometimes|string|max:100',
            'description'  => 'nullable|string',
            'type'         => 'sometimes|in:percentage,fixed',
            'value'        => 'sometimes|numeric|min:0',
            'min_purchase' => 'nullable|numeric|min:0',
            'max_discount' => 'nullable|numeric|min:0',
            'quota'        => 'nullable|integer|min:1',
            'applies_to'   => 'sometimes|in:booking,order,all',
            'is_active'    => 'boolean',
            'valid_from'   => 'sometimes|date',
            'valid_until'  => 'sometimes|date',
        ]);

        $voucher->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Voucher diperbarui.',
            'data'    => $voucher->fresh(),
        ]);
    }

    public function destroy(Voucher $voucher): JsonResponse
    {
        $voucher->delete();
        return response()->json(['success' => true, 'message' => 'Voucher dihapus.']);
    }
}
