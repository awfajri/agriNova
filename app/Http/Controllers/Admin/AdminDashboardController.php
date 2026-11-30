<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductReview;
use App\Models\EduwisataReservation;
use App\Models\TrainingRegistration;
use App\Models\TrainingClass;
use App\Services\RevenueReportService;
use Illuminate\Contracts\View\View;

class AdminDashboardController extends Controller
{
    public function index(RevenueReportService $revenueReports): View
    {
        $report = $revenueReports->report('daily');

        return view('admin.dashboard', [
            'metrics' => [
                'orders' => Order::query()->count(),
                'pendingOrders' => Order::query()->where('status', 'pending')->count(),
                'revenue' => Order::query()->where('payment_status', 'paid')->whereNotNull('paid_at')->sum('total'),
                'lowStock' => Product::query()->where('is_active', true)->whereColumn('stock', '<=', 'min_order_quantity')->count(),
                'reviews' => ProductReview::query()->where('is_approved', false)->count(),
                'trainingRegistrations' => TrainingRegistration::query()->where('status', 'pending')->count(),
                'eduwisataReservations' => EduwisataReservation::query()->where('status', 'pending')->count(),
                'trainingClasses' => TrainingClass::query()->where('is_available', true)->count(),
            ],
            'recentOrders' => Order::query()->latest()->limit(5)->get(),
            'lowStockProducts' => Product::query()
                ->where('is_active', true)
                ->whereColumn('stock', '<=', 'min_order_quantity')
                ->orderBy('stock')
                ->limit(5)
                ->get(),
            'revenueChart' => [
                'period' => $report['period'],
                'periodLabel' => $report['periodLabel'],
                'total' => $report['total'],
                'transactionCount' => $report['transactionCount'],
                'points' => $report['points'],
            ],
        ]);
    }
}
