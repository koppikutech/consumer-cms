<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Location;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderActivityLog;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        // Get total customers
        $totalCustomers = Customer::count();

        // Get locations statistics
        $locationStats = [
            'total' => Location::count(),
            'with_menu' => Location::where('with_menu', 1)->count()
        ];

        // Get total transactions
        $totalTransactions = Order::count();

        // Get total items sold
        $totalItemsSold = OrderItem::sum('quantity');

        // Get total gross sales
        $totalGrossSales = Order::sum('total_amount');

        // Get current month's sales
        $currentMonthSales = Order::whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->sum('total_amount');

        // Get last 5 orders
        $recentOrders = Order::latest('created_at')
            ->take(5)
            ->get();

        // Get last 5 customer signups
        $recentCustomers = Customer::latest('created_at')
            ->take(5)
            ->get();

        // Get last 5 order activities
        $recentActivities = OrderActivityLog::with('order')
            ->latest('created_at')
            ->take(5)
            ->get();

        return view('admin.pages.dashboard.index', compact(
            'totalCustomers',
            'locationStats',
            'totalTransactions',
            'totalItemsSold',
            'totalGrossSales',
            'currentMonthSales',
            'recentOrders',
            'recentCustomers',
            'recentActivities',
            'currentMonthSales'
        ));
    }
} 