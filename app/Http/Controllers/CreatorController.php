<?php

namespace App\Http\Controllers;

use App\Enums\PaymentStatus;
use App\Enums\SubscriptionStatus;
use App\Models\Creator;
use Illuminate\View\View;

class CreatorController extends Controller
{
    public function index(): View
    {
        $monthStart = now()->startOfMonth();

        $creators = Creator::query()
            ->withCount(['subscriptions as active_subscribers' => fn ($q) => $q->where('status', SubscriptionStatus::Active)])
            ->withSum(['payments as month_revenue' => fn ($q) => $q->where('status', PaymentStatus::Paid)->where('paid_at', '>=', $monthStart)], 'amount')
            ->withSum(['payments as total_revenue' => fn ($q) => $q->where('status', PaymentStatus::Paid)], 'amount')
            ->get()
            ->sortByDesc(fn (Creator $c) => (int) $c->month_revenue) // DB별 NULL 정렬 차이 방지
            ->values();

        return view('creators.index', compact('creators'));
    }
}
