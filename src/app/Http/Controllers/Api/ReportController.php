<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    // GET /api/reports/daily?date=2026-02-24
    public function daily(Request $request): JsonResponse
    {
        $date = $request->get('date', today()->toDateString());

        $sales = Sale::with('items')
                     ->whereDate('sale_date', $date)
                     ->get();

        return response()->json([
            'date'          => $date,
            'total_sales'   => $sales->count(),
            'total_revenue' => $sales->sum('total_amount'),
            'total_profit'  => $this->calculateProfit($sales),
            'sales'         => $sales,
        ]);
    }

    // GET /api/reports/monthly?year=2026&month=2
    public function monthly(Request $request): JsonResponse
    {
        $year  = $request->get('year', now()->year);
        $month = $request->get('month', now()->month);

        $sales = Sale::with('items')
                     ->whereYear('sale_date', $year)
                     ->whereMonth('sale_date', $month)
                     ->get();

        $dailyBreakdown = $sales->groupBy(fn ($s) => $s->sale_date->format('Y-m-d'))
            ->map(fn ($daySales) => [
                'total_revenue' => $daySales->sum('total_amount'),
                'total_sales'   => $daySales->count(),
            ]);

        return response()->json([
            'year'             => $year,
            'month'            => $month,
            'total_sales'      => $sales->count(),
            'total_revenue'    => $sales->sum('total_amount'),
            'total_profit'     => $this->calculateProfit($sales),
            'daily_breakdown'  => $dailyBreakdown,
        ]);
    }

    // GET /api/reports/products?from=2026-01-01&to=2026-12-31
    public function products(Request $request): JsonResponse
    {
        // With per-tenant databases, Sale and SaleItem are already isolated —
        // no need for explicit tenant_id filtering.
        $query = SaleItem::select(
            'product_id',
            'product_name',
            DB::raw('SUM(quantity) as total_quantity_sold'),
            DB::raw('SUM(total_price) as total_revenue')
        )->groupBy('product_id', 'product_name');

        if ($request->filled('from')) {
            $query->whereHas('sale', fn ($q) => $q->whereDate('sale_date', '>=', $request->from));
        }
        if ($request->filled('to')) {
            $query->whereHas('sale', fn ($q) => $q->whereDate('sale_date', '<=', $request->to));
        }

        return response()->json($query->orderByDesc('total_revenue')->get());
    }

    // GET /api/reports/low-stock
    public function lowStock(): JsonResponse
    {
        $products = Product::with('category')
            ->whereColumn('stock_quantity', '<=', 'min_stock_alert')
            ->orderBy('stock_quantity')
            ->get();

        return response()->json([
            'count'    => $products->count(),
            'products' => $products,
        ]);
    }

    // GET /api/reports/profit?from=2026-01-01&to=2026-12-31
    public function profit(Request $request): JsonResponse
    {
        $query = Sale::with('items.product');

        if ($request->filled('from')) {
            $query->whereDate('sale_date', '>=', $request->from);
        }
        if ($request->filled('to')) {
            $query->whereDate('sale_date', '<=', $request->to);
        }

        $sales        = $query->get();
        $totalRevenue = $sales->sum('total_amount');
        $totalProfit  = $this->calculateProfit($sales);

        return response()->json([
            'total_revenue'     => round($totalRevenue, 2),
            'total_cost'        => round($totalRevenue - $totalProfit, 2),
            'total_profit'      => round($totalProfit, 2),
            'profit_margin_pct' => $totalRevenue > 0
                ? round(($totalProfit / $totalRevenue) * 100, 2)
                : 0,
        ]);
    }

    private function calculateProfit($sales): float
    {
        $profit = 0;
        foreach ($sales as $sale) {
            foreach ($sale->items as $item) {
                $costPrice = $item->product?->cost_price ?? 0;
                $profit   += ($item->unit_price - $costPrice) * $item->quantity;
            }
        }
        return round($profit, 2);
    }
}
