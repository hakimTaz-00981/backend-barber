<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Models\ServiceCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ServiceController extends Controller
{
    /**
     * Semua kategori + services aktif.
     */
    public function categories(): JsonResponse
    {
        $categories = ServiceCategory::where('is_active', true)
            ->with(['services' => fn($q) => $q->where('is_active', true)->orderBy('sort_order')])
            ->orderBy('sort_order')
            ->get();

        return response()->json([
            'success' => true,
            'data'    => $categories,
        ]);
    }

    /**
     * Daftar semua service aktif (dengan filter opsional).
     */
    public function index(Request $request): JsonResponse
    {
        $query = Service::with('category')
            ->where('is_active', true)
            ->orderBy('sort_order');

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        $services = $query->get()->map(fn($s) => $this->serviceResource($s));

        return response()->json([
            'success' => true,
            'data'    => $services,
        ]);
    }

    /**
     * Detail satu service.
     */
    public function show(Service $service): JsonResponse
    {
        if (! $service->is_active) {
            return response()->json(['success' => false, 'message' => 'Layanan tidak ditemukan.'], 404);
        }

        return response()->json([
            'success' => true,
            'data'    => $this->serviceResource($service->load('category')),
        ]);
    }

    // ─── Admin ────────────────────────────────────────────────

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'category_id'      => 'required|exists:service_categories,id',
            'name'             => 'required|string|max:100',
            'description'      => 'nullable|string',
            'price'            => 'required|numeric|min:0',
            'discount_price'   => 'nullable|numeric|min:0|lt:price',
            'duration_minutes' => 'required|integer|min:5',
            'is_active'        => 'boolean',
            'sort_order'       => 'integer',
            'image'            => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $validated['slug'] = \Str::slug($validated['name']) . '-' . uniqid();

        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')->store('services', 'public');
        }

        $service = Service::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Layanan berhasil ditambahkan.',
            'data'    => $this->serviceResource($service->load('category')),
        ], 201);
    }

    public function update(Request $request, Service $service): JsonResponse
    {
        $validated = $request->validate([
            'category_id'      => 'sometimes|exists:service_categories,id',
            'name'             => 'sometimes|string|max:100',
            'description'      => 'nullable|string',
            'price'            => 'sometimes|numeric|min:0',
            'discount_price'   => 'nullable|numeric|min:0',
            'duration_minutes' => 'sometimes|integer|min:5',
            'is_active'        => 'boolean',
            'sort_order'       => 'integer',
            'image'            => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')->store('services', 'public');
        }

        $service->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Layanan berhasil diperbarui.',
            'data'    => $this->serviceResource($service->fresh('category')),
        ]);
    }

    public function destroy(Service $service): JsonResponse
    {
        $service->delete();

        return response()->json([
            'success' => true,
            'message' => 'Layanan berhasil dihapus.',
        ]);
    }

    // ─── Helper ───────────────────────────────────────────────
    private function serviceResource(Service $service): array
    {
        return [
            'id'               => $service->id,
            'category_id'      => $service->category_id,
            'category'         => $service->relationLoaded('category') ? $service->category : null,
            'name'             => $service->name,
            'slug'             => $service->slug,
            'description'      => $service->description,
            'image'            => $service->image ? asset('storage/' . $service->image) : null,
            'price'            => $service->price,
            'discount_price'   => $service->discount_price,
            'final_price'      => $service->final_price,
            'has_discount'     => $service->has_discount,
            'duration_minutes' => $service->duration_minutes,
            'is_active'        => $service->is_active,
            'sort_order'       => $service->sort_order,
        ];
    }
}
