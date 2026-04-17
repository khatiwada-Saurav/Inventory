<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Sale;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    // GET /api/dashboard
    public function index(): JsonResponse
    {
        $today = today()->toDateString();
        $monthStart = now()->startOfMonth()->toDateString();

        // Today's sales
        $todaySales = Sale::whereDate('sale_date', $today)->get();
        $todayRevenue = $todaySales->sum('total_amount');

        // This month's sales
        $monthSales   = Sale::whereDate('sale_date', '>=', $monthStart)->get();
        $monthRevenue = $monthSales->sum('total_amount');

        // Products
        $totalProducts  = Product::count();
        $lowStockCount  = Product::whereColumn('stock_quantity', '<=', 'min_stock_alert')->count();

        // Recent 10 sales (for dashboard table)
        $recentSales = Sale::with('items')
            ->orderByDesc('sale_date')
            ->orderByDesc('id')
            ->limit(10)
            ->get();

        return response()->json([
            'total_products'       => $totalProducts,
            'low_stock_count'      => $lowStockCount,
            'today_sales_count'    => $todaySales->count(),
            'today_revenue'        => round($todayRevenue, 2),
            'month_sales_count'    => $monthSales->count(),
            'month_revenue'        => round($monthRevenue, 2),
            'recent_sales'         => $recentSales,
        ]);
    }
}
