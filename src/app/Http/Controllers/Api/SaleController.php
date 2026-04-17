<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SaleController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Sale::withCount('items');

        if ($request->filled('from')) {
            $query->whereDate('sale_date', '>=', $request->from);
        }
        if ($request->filled('to')) {
            $query->whereDate('sale_date', '<=', $request->to);
        }
        if ($request->filled('payment_method')) {
            $query->where('payment_method', $request->payment_method);
        }

        // ?per_page=N — how many results per page (default 15, max 100)
        $perPage = min($request->integer('per_page', 15), 100);
        $sales   = $query->orderByDesc('sale_date')->orderByDesc('id')->paginate($perPage)->withQueryString();

        return response()->json($sales);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'sale_date'          => 'required|date',
            'discount_amount'    => 'nullable|numeric|min:0',
            'apply_vat'          => 'nullable|boolean', // true = apply default VAT rate
            'payment_method'     => 'required|in:cash,online,khalti',
            'customer_name'      => 'nullable|string|max:255',
            'notes'              => 'nullable|string',
            'items'              => 'required|array|min:1',
            'items.*.product_id' => ['required', Rule::exists(Product::class, 'id')],
            'items.*.quantity'   => 'required|integer|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
        ]);

        // Use the tenant connection for the transaction — Sale, Product, SaleItem
        // all live in the tenant's isolated database, not the central inventory_db.
        $sale = DB::connection('tenant')->transaction(function () use ($request) {
            $settings = Setting::first();

            // Check stock availability for ALL items before making any changes
            foreach ($request->items as $item) {
                $product = Product::find($item['product_id']);
                if ($product->stock_quantity < $item['quantity']) {
                    throw ValidationException::withMessages([
                        'items' => ["Insufficient stock for '{$product->name}'. Available: {$product->stock_quantity}"],
                    ]);
                }
            }

            // Calculate subtotal
            $subtotal = collect($request->items)->sum(fn ($i) => $i['quantity'] * $i['unit_price']);

            // Apply discount
            $discountAmount = $request->discount_amount ?? 0;
            $afterDiscount  = $subtotal - $discountAmount;

            // Apply VAT if requested
            $vatRate   = 0;
            $vatAmount = 0;
            if ($request->boolean('apply_vat') && $settings) {
                $vatRate   = $settings->default_vat_rate;
                $vatAmount = round($afterDiscount * ($vatRate / 100), 2);
            }

            $totalAmount = $afterDiscount + $vatAmount;

            // Generate invoice number: INV-2026-00001
            // Sale::count() operates on the tenant's own database, so numbers are
            // naturally sequential per tenant with no global scope needed.
            $prefix        = $settings ? $settings->invoice_prefix : 'INV';
            $invoiceNumber = $prefix . '-' . date('Y') . '-' . str_pad(Sale::count() + 1, 5, '0', STR_PAD_LEFT);

            $sale = Sale::create([
                'invoice_number'  => $invoiceNumber,
                'sale_date'       => $request->sale_date,
                'subtotal'        => $subtotal,
                'discount_amount' => $discountAmount,
                'vat_rate'        => $vatRate,
                'vat_amount'      => $vatAmount,
                'total_amount'    => $totalAmount,
                'payment_method'  => $request->payment_method,
                'customer_name'   => $request->customer_name,
                'notes'           => $request->notes,
            ]);

            // Save each item and reduce stock
            foreach ($request->items as $item) {
                $product = Product::find($item['product_id']);

                $sale->items()->create([
                    'product_id'   => $product->id,
                    'product_name' => $product->name, // Snapshot — so history is preserved if product name changes
                    'quantity'     => $item['quantity'],
                    'unit_price'   => $item['unit_price'],
                    'total_price'  => $item['quantity'] * $item['unit_price'],
                ]);

                // Reduce stock
                $product->decrement('stock_quantity', $item['quantity']);
            }

            return $sale;
        });

        return response()->json($sale->load('items.product'), 201);
    }

    public function show(Sale $sale): JsonResponse
    {
        return response()->json($sale->load('items.product'));
    }

    public function update(Request $request, Sale $sale): JsonResponse
    {
        // Only allow updating non-financial fields (customer name, notes, payment method)
        // Recalculating totals after-the-fact would corrupt stock and profit reports
        $request->validate([
            'customer_name'  => 'nullable|string|max:255',
            'payment_method' => 'required|in:cash,online,khalti',
            'notes'          => 'nullable|string',
        ]);

        $sale->update($request->only('customer_name', 'payment_method', 'notes'));

        return response()->json($sale->load('items.product'));
    }

    public function destroy(Sale $sale): JsonResponse
    {
        DB::transaction(function () use ($sale) {
            // Restore stock for each sold item
            foreach ($sale->items as $item) {
                Product::where('id', $item->product_id)
                       ->increment('stock_quantity', $item->quantity);
            }

            $sale->delete(); // cascadeOnDelete removes sale_items too
        });

        return response()->json(['message' => 'Sale cancelled and stock restored']);
    }
}
