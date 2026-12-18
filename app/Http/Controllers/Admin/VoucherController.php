<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Voucher;
use Illuminate\Http\Request;

class VoucherController extends Controller
{
    public function index()
    {
        $vouchers = Voucher::latest()->paginate(15);
        return view('admin.vouchers.index', compact('vouchers'));
    }

    public function create()
    {
        return view('admin.vouchers.form');
    }

    public function store(Request $request)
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

        $validated['code']      = strtoupper($validated['code']);
        $validated['is_active'] = $request->boolean('is_active', true);

        Voucher::create($validated);
        return redirect()->route('admin.vouchers.index')->with('success', 'Voucher dibuat.');
    }

    public function edit(Voucher $voucher)
    {
        return view('admin.vouchers.form', compact('voucher'));
    }

    public function update(Request $request, Voucher $voucher)
    {
        $validated = $request->validate([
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

        $validated['is_active'] = $request->boolean('is_active');
        $voucher->update($validated);

        return redirect()->route('admin.vouchers.index')->with('success', 'Voucher diperbarui.');
    }

    public function destroy(Voucher $voucher)
    {
        $voucher->delete();
        return back()->with('success', 'Voucher dihapus.');
    }
}
