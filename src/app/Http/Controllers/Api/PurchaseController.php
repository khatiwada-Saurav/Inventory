<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Setting;
use App\Models\Supplier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PurchaseController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Purchase::with('supplier')->withCount('items');

        // ?from=2026-01-01&to=2026-01-31 → filter by date range
        if ($request->filled('from')) {
            $query->whereDate('purchase_date', '>=', $request->from);
        }
        if ($request->filled('to')) {
            $query->whereDate('purchase_date', '<=', $request->to);
        }

        // ?per_page=N — how many results per page (default 15, max 100)
        $perPage   = min($request->integer('per_page', 15), 100);
        $purchases = $query->orderByDesc('purchase_date')->paginate($perPage)->withQueryString();

        return response()->json($purchases);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'supplier_id'        => ['nullable', 'string', Rule::exists(Supplier::class, 'id')],
            'purchase_date'      => 'required|date',
            'notes'              => 'nullable|string',
            'items'              => 'required|array|min:1',
            'items.*.product_id' => ['required', 'string', Rule::exists(Product::class, 'id')],
            'items.*.quantity'   => 'required|integer|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
        ]);

        // DB::transaction() — if anything fails inside, ALL database changes are rolled back
        // This prevents partial data (e.g. purchase saved but stock not updated)
        // Use the tenant connection for the transaction — Purchase, Product, PurchaseItem
        // all live in the tenant's isolated database, not the central inventory_db.
        $purchase = DB::connection('tenant')->transaction(function () use ($request) {
            $settings = Setting::first();
            $prefix   = $settings ? $settings->purchase_prefix : 'PO';

            // Auto-generate reference number: PO-2026-00001
            // Purchase::count() operates on the tenant's own database.
            $refNumber = $prefix . '-' . date('Y') . '-' . str_pad(Purchase::count() + 1, 5, '0', STR_PAD_LEFT);

            // Calculate total from items
            $total = collect($request->items)->sum(function ($item) {
                return $item['quantity'] * $item['unit_price'];
            });

            $purchase = Purchase::create([
                'supplier_id'      => $request->supplier_id,
                'reference_number' => $refNumber,
                'purchase_date'    => $request->purchase_date,
                'total_amount'     => $total,
                'notes'            => $request->notes,
            ]);

            // Create each line item and UPDATE the product's stock_quantity
            foreach ($request->items as $item) {
                $purchase->items()->create([
                    'product_id'  => $item['product_id'],
                    'quantity'    => $item['quantity'],
                    'unit_price'  => $item['unit_price'],
                    'total_price' => $item['quantity'] * $item['unit_price'],
                ]);

                // increment() is a safe atomic operation — avoids race conditions
                Product::where('id', $item['product_id'])
                       ->increment('stock_quantity', $item['quantity']);
            }

            return $purchase;
        });

        return response()->json($purchase->load('supplier', 'items.product'), 201);
    }

    public function show(Purchase $purchase): JsonResponse
    {
        return response()->json($purchase->load('supplier', 'items.product'));
    }

    public function update(Request $request, Purchase $purchase): JsonResponse
    {
        // Only allow editing notes and date — not items (to preserve stock accuracy)
        $request->validate([
            'supplier_id'   => ['nullable', 'string', Rule::exists(Supplier::class, 'id')],
            'purchase_date' => 'required|date',
            'notes'         => 'nullable|string',
        ]);

        $purchase->update($request->only('supplier_id', 'purchase_date', 'notes'));

        return response()->json($purchase->load('supplier', 'items.product'));
    }

    public function destroy(Purchase $purchase): JsonResponse
    {
        DB::transaction(function () use ($purchase) {
            // Reverse the stock changes before deleting
            foreach ($purchase->items as $item) {
                Product::where('id', $item->product_id)
                       ->decrement('stock_quantity', $item->quantity);
            }

            $purchase->delete(); // cascadeOnDelete removes items too
        });

        return response()->json(['message' => 'Purchase deleted and stock reversed']);
    }
}
