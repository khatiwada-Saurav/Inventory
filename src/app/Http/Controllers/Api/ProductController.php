<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Product::with('category', 'suppliers');

        // ?search=milk → filter by name, SKU, or barcode
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('sku', 'like', "%{$search}%")
                  ->orWhere('barcode', 'like', "%{$search}%");
            });
        }

        // ?category_id=3 → filter by category
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        // ?low_stock=1 → only show products below minimum stock level
        if ($request->boolean('low_stock')) {
            $query->whereColumn('stock_quantity', '<=', 'min_stock_alert');
        }

        // ?per_page=N — how many results per page (default 15, max 100)
        $perPage  = min($request->integer('per_page', 15), 100);
        $products = $query->orderBy('name')->paginate($perPage)->withQueryString();

        return response()->json($products);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'name'            => 'required|string|max:255',
            'category_id'     => ['nullable', Rule::exists(Category::class, 'id')],
            'sku'             => ['nullable', 'string', Rule::unique(Product::class, 'sku')],
            'barcode'         => 'nullable|string',
            'cost_price'      => 'required|numeric|min:0',
            'selling_price'   => 'required|numeric|min:0',
            'stock_quantity'  => 'required|integer|min:0',
            'min_stock_alert' => 'required|integer|min:0',
            'description'     => 'nullable|string',
            'supplier_ids'    => 'nullable|array',
            'supplier_ids.*'  => Rule::exists(Supplier::class, 'id'),
        ]);

        $product = Product::create($request->except('supplier_ids'));

        // sync() links the product to suppliers (replaces any existing links)
        if ($request->has('supplier_ids')) {
            $product->suppliers()->sync($request->supplier_ids);
        }

        return response()->json($product->load('category', 'suppliers'), 201);
    }

    public function show(Product $product): JsonResponse
    {
        return response()->json($product->load('category', 'suppliers'));
    }

    public function update(Request $request, Product $product): JsonResponse
    {
        $request->validate([
            'name'            => 'required|string|max:255',
            'category_id'     => ['nullable', Rule::exists(Category::class, 'id')],
            'sku'             => ['nullable', 'string', Rule::unique(Product::class, 'sku')->ignore($product->id)],
            'barcode'         => 'nullable|string',
            'cost_price'      => 'required|numeric|min:0',
            'selling_price'   => 'required|numeric|min:0',
            'stock_quantity'  => 'required|integer|min:0',
            'min_stock_alert' => 'required|integer|min:0',
            'description'     => 'nullable|string',
            'supplier_ids'    => 'nullable|array',
            'supplier_ids.*'  => Rule::exists(Supplier::class, 'id'),
        ]);

        $product->update($request->except('supplier_ids'));

        if ($request->has('supplier_ids')) {
            $product->suppliers()->sync($request->supplier_ids);
        }

        return response()->json($product->load('category', 'suppliers'));
    }

    public function destroy(Product $product): JsonResponse
    {
        // Delete the image file from storage if it exists
        if ($product->image) {
            Storage::disk('public')->delete($product->image);
        }

        $product->delete();

        return response()->json(['message' => 'Product deleted successfully']);
    }

    // POST /api/products/{id}/image
    // Handles product image upload separately (multipart/form-data)
    public function uploadImage(Request $request, Product $product): JsonResponse
    {
        $request->validate([
            'image' => 'required|image|mimes:jpeg,png,jpg,webp|max:2048', // max 2MB
        ]);

        // Delete old image if exists
        if ($product->image) {
            Storage::disk('public')->delete($product->image);
        }

        // store() saves the file and returns its path (e.g. "products/abc123.jpg")
        $path = $request->file('image')->store('products', 'public');
        $product->update(['image' => $path]);

        return response()->json([
            'message'   => 'Image uploaded successfully',
            'image_url' => url(Storage::url($path)),
        ]);
    }
}
