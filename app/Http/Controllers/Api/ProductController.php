<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    /**
     * Semua kategori produk + produk aktif.
     */
    public function categories(): JsonResponse
    {
        $categories = ProductCategory::where('is_active', true)
            ->withCount(['products' => fn($q) => $q->where('is_active', true)])
            ->orderBy('sort_order')
            ->get();

        return response()->json([
            'success' => true,
            'data'    => $categories,
        ]);
    }

    /**
     * Daftar produk dengan filter & pagination.
     */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'category_id' => 'nullable|exists:product_categories,id',
            'brand'       => 'nullable|string',
            'search'      => 'nullable|string|max:100',
            'featured'    => 'nullable|boolean',
            'sort_by'     => 'nullable|in:newest,price_asc,price_desc,popular,rating',
            'per_page'    => 'nullable|integer|min:5|max:50',
        ]);

        $query = Product::with(['category', 'images' => fn($q) => $q->where('is_primary', true)])
            ->where('is_active', true)
            ->when($request->category_id, fn($q) => $q->where('category_id', $request->category_id))
            ->when($request->brand,       fn($q) => $q->where('brand', $request->brand))
            ->when($request->featured,    fn($q) => $q->where('is_featured', true))
            ->when($request->search,      fn($q) => $q->where(function ($q2) use ($request) {
                $q2->where('name', 'like', '%' . $request->search . '%')
                   ->orWhere('brand', 'like', '%' . $request->search . '%');
            }));

        match ($request->sort_by) {
            'price_asc'  => $query->orderBy('price', 'asc'),
            'price_desc' => $query->orderBy('price', 'desc'),
            'popular'    => $query->orderBy('total_sold', 'desc'),
            default      => $query->orderBy('sort_order')->orderBy('created_at', 'desc'),
        };

        $products = $query->paginate($request->per_page ?? 12);

        return response()->json([
            'success' => true,
            'data'    => $products->through(fn($p) => $this->productResource($p)),
        ]);
    }

    /**
     * Produk unggulan / featured.
     */
    public function featured(): JsonResponse
    {
        $products = Product::with(['category', 'images' => fn($q) => $q->where('is_primary', true)])
            ->where('is_active', true)
            ->where('is_featured', true)
            ->orderBy('sort_order')
            ->limit(10)
            ->get()
            ->map(fn($p) => $this->productResource($p));

        return response()->json([
            'success' => true,
            'data'    => $products,
        ]);
    }

    /**
     * Detail produk.
     */
    public function show(Product $product): JsonResponse
    {
        if (! $product->is_active) {
            return response()->json(['success' => false, 'message' => 'Produk tidak ditemukan.'], 404);
        }

        $product->load(['category', 'images', 'reviews' => fn($q) => $q->where('is_visible', true)->with('customer:id,name,avatar')->latest()->limit(5)]);

        $avgRating = $product->reviews->avg('rating');

        return response()->json([
            'success' => true,
            'data'    => array_merge($this->productResource($product), [
                'images'       => $product->images,
                'reviews'      => $product->reviews,
                'avg_rating'   => round($avgRating, 2),
                'total_reviews'=> $product->reviews->count(),
            ]),
        ]);
    }

    // ─── Admin ────────────────────────────────────────────────

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'category_id'    => 'required|exists:product_categories,id',
            'name'           => 'required|string|max:150',
            'sku'            => 'nullable|string|unique:products,sku',
            'description'    => 'nullable|string',
            'brand'          => 'nullable|string|max:100',
            'price'          => 'required|numeric|min:0',
            'discount_price' => 'nullable|numeric|min:0|lt:price',
            'stock'          => 'required|integer|min:0',
            'unit'           => 'nullable|string|max:20',
            'weight_gram'    => 'nullable|numeric|min:0',
            'is_active'      => 'boolean',
            'is_featured'    => 'boolean',
            'sort_order'     => 'integer',
            'image'          => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $validated['slug'] = \Str::slug($validated['name']) . '-' . uniqid();

        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')->store('products', 'public');
        }

        $product = Product::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Produk berhasil ditambahkan.',
            'data'    => $this->productResource($product->load('category')),
        ], 201);
    }

    public function update(Request $request, Product $product): JsonResponse
    {
        $validated = $request->validate([
            'category_id'    => 'sometimes|exists:product_categories,id',
            'name'           => 'sometimes|string|max:150',
            'sku'            => 'nullable|string|unique:products,sku,' . $product->id,
            'description'    => 'nullable|string',
            'brand'          => 'nullable|string|max:100',
            'price'          => 'sometimes|numeric|min:0',
            'discount_price' => 'nullable|numeric|min:0',
            'stock'          => 'sometimes|integer|min:0',
            'unit'           => 'nullable|string|max:20',
            'weight_gram'    => 'nullable|numeric|min:0',
            'is_active'      => 'boolean',
            'is_featured'    => 'boolean',
            'image'          => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')->store('products', 'public');
        }

        $product->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Produk berhasil diperbarui.',
            'data'    => $this->productResource($product->fresh('category')),
        ]);
    }

    public function destroy(Product $product): JsonResponse
    {
        $product->delete();

        return response()->json([
            'success' => true,
            'message' => 'Produk berhasil dihapus.',
        ]);
    }

    // ─── Helper ───────────────────────────────────────────────
    private function productResource(Product $product): array
    {
        return [
            'id'             => $product->id,
            'category_id'    => $product->category_id,
            'category'       => $product->relationLoaded('category') ? $product->category : null,
            'name'           => $product->name,
            'slug'           => $product->slug,
            'sku'            => $product->sku,
            'brand'          => $product->brand,
            'description'    => $product->description,
            'image'          => $product->image ? asset('storage/' . $product->image) : null,
            'price'          => $product->price,
            'discount_price' => $product->discount_price,
            'final_price'    => $product->final_price,
            'has_discount'   => $product->has_discount,
            'stock'          => $product->stock,
            'is_in_stock'    => $product->is_in_stock,
            'unit'           => $product->unit,
            'weight_gram'    => $product->weight_gram,
            'is_active'      => $product->is_active,
            'is_featured'    => $product->is_featured,
            'total_sold'     => $product->total_sold,
        ];
    }
}
