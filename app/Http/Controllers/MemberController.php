<?php

namespace App\Http\Controllers;

use App\Enums\MemberStatus;
use App\Enums\PaymentStatus;
use App\Enums\SubscriptionStatus;
use App\Models\Member;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MemberController extends Controller
{
    public function index(Request $request): View
    {
        $members = Member::query()
            ->search($request->string('q')->trim()->value())
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->withCount(['subscriptions as active_subscriptions' => fn ($q) => $q->where('status', SubscriptionStatus::Active)])
            ->withSum(['payments as paid_total' => fn ($q) => $q->where('status', PaymentStatus::Paid)], 'amount')
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('members.index', [
            'members' => $members,
            'statuses' => MemberStatus::options(),
        ]);
    }

    public function show(Member $member): View
    {
        $member->load([
            'subscriptions' => fn ($q) => $q->with('creator:id,channel_name')->latest('started_at'),
        ]);

        return view('members.show', [
            'member' => $member,
            'payments' => $member->payments()->with('creator:id,channel_name')->latest('paid_at')->paginate(10),
            'paidTotal' => (int) $member->payments()->where('status', PaymentStatus::Paid)->sum('amount'),
        ]);
    }
}
