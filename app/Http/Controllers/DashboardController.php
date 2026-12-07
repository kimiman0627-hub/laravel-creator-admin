<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\DashboardService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(DashboardService $dashboard): View
    {
        return view('dashboard', [
            'stats' => $dashboard->stats(),
            'recentPayments' => Payment::with(['member:id,name', 'creator:id,channel_name'])->latest('paid_at')->limit(8)->get(),
        ]);
    }
}
