<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::with('category')->latest();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('brand', 'like', "%{$search}%")
                  ->orWhere('sku', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->filled('stock_filter')) {
            match ($request->stock_filter) {
                'out'   => $query->where('stock', 0),
                'low'   => $query->where('stock', '>', 0)->where('stock', '<=', 5),
                'ok'    => $query->where('stock', '>', 5),
                default => null,
            };
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->status === 'active');
        }

        $products        = $query->paginate(15)->withQueryString();
        $categories      = ProductCategory::where('is_active', true)->orderBy('name')->get();
        $totalProducts   = Product::count();
        $outOfStock      = Product::where('stock', 0)->count();
        $lowStock        = Product::where('stock', '>', 0)->where('stock', '<=', 5)->count();
        $totalCategories = ProductCategory::where('is_active', true)->count();

        return view('admin.products.index', compact(
            'products', 'categories',
            'totalProducts', 'outOfStock', 'lowStock', 'totalCategories'
        ));
    }

    public function create()
    {
        $categories = ProductCategory::where('is_active', true)->orderBy('name')->get();
        return view('admin.products.form', compact('categories'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'category_id'    => 'required|exists:product_categories,id',
            'name'           => 'required|string|max:150',
            'sku'            => 'nullable|string|max:50|unique:products,sku',
            'description'    => 'nullable|string|max:2000',
            'brand'          => 'nullable|string|max:100',
            'price'          => 'required|numeric|min:0|max:99999999',
            'discount_price' => 'nullable|numeric|min:0|lt:price',
            'stock'          => 'required|integer|min:0|max:99999',
            'unit'           => 'nullable|string|max:20',
            'weight_gram'    => 'nullable|numeric|min:0|max:99999',
            'is_active'      => 'sometimes|boolean',
            'is_featured'    => 'sometimes|boolean',
            'sort_order'     => 'nullable|integer|min:0',
            'image'          => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ], [
            'discount_price.lt' => 'Harga diskon harus lebih kecil dari harga normal.',
            'sku.unique'        => 'SKU sudah digunakan oleh produk lain.',
            'image.max'         => 'Ukuran foto maksimal 2 MB.',
        ]);

        $validated['slug']        = Str::slug($validated['name']) . '-' . uniqid();
        $validated['is_active']   = $request->boolean('is_active', true);
        $validated['is_featured'] = $request->boolean('is_featured', false);

        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')->store('products', 'public');
        }

        Product::create($validated);

        return redirect()->route('admin.products.index')
            ->with('success', "Produk <strong>{$validated['name']}</strong> berhasil ditambahkan.");
    }

    public function edit(Product $product)
    {
        $categories = ProductCategory::where('is_active', true)->orderBy('name')->get();
        return view('admin.products.form', compact('product', 'categories'));
    }

    public function update(Request $request, Product $product)
    {
        $validated = $request->validate([
            'category_id'    => 'required|exists:product_categories,id',
            'name'           => 'required|string|max:150',
            'sku'            => 'nullable|string|max:50|unique:products,sku,' . $product->id,
            'description'    => 'nullable|string|max:2000',
            'brand'          => 'nullable|string|max:100',
            'price'          => 'required|numeric|min:0|max:99999999',
            'discount_price' => 'nullable|numeric|min:0|lt:price',
            'stock'          => 'required|integer|min:0|max:99999',
            'unit'           => 'nullable|string|max:20',
            'weight_gram'    => 'nullable|numeric|min:0|max:99999',
            'is_active'      => 'sometimes|boolean',
            'is_featured'    => 'sometimes|boolean',
            'sort_order'     => 'nullable|integer|min:0',
            'image'          => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ], [
            'discount_price.lt' => 'Harga diskon harus lebih kecil dari harga normal.',
            'sku.unique'        => 'SKU sudah digunakan oleh produk lain.',
        ]);

        $validated['is_active']   = $request->boolean('is_active');
        $validated['is_featured'] = $request->boolean('is_featured');

        if ($request->hasFile('image')) {
            // Hapus gambar lama
            if ($product->image) {
                Storage::disk('public')->delete($product->image);
            }
            $validated['image'] = $request->file('image')->store('products', 'public');
        }

        $product->update($validated);

        return redirect()->route('admin.products.index')
            ->with('success', "Produk <strong>{$product->name}</strong> berhasil diperbarui.");
    }

    public function destroy(Product $product)
    {
        // Cek apakah produk ada di order aktif
        $activeOrders = $product->orderItems()
            ->whereHas('order', fn($q) => $q->whereNotIn('status', ['delivered', 'cancelled', 'returned']))
            ->count();

        if ($activeOrders > 0) {
            return back()->with('error',
                "Produk <strong>{$product->name}</strong> tidak dapat dihapus karena ada di {$activeOrders} pesanan aktif."
            );
        }

        $name = $product->name;

        // Hapus gambar
        if ($product->image) {
            Storage::disk('public')->delete($product->image);
        }

        $product->delete();

        return back()->with('success', "Produk <strong>{$name}</strong> berhasil dihapus.");
    }

    // ─── Tambah Stok Cepat ─────────────────────────────────
    public function addStock(Request $request, Product $product)
    {
        $request->validate([
            'quantity' => 'required|integer|min:1|max:9999',
            'note'     => 'nullable|string|max:200',
        ], [
            'quantity.min' => 'Jumlah stok minimal 1.',
        ]);

        $product->increment('stock', $request->quantity);

        return back()->with('success',
            "Stok <strong>{$product->name}</strong> berhasil ditambah <strong>+{$request->quantity}</strong>. Total sekarang: <strong>{$product->stock} {$product->unit}</strong>."
        );
    }
}
