<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\DashboardStatsService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(DashboardStatsService $stats): View
    {
        return view('admin.dashboard', [
            ...$stats->summary(),
            'recentOrders' => Order::query()->with('user')->latest()->limit(8)->get(),
        ]);
    }
}