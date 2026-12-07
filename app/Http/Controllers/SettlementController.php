<?php

namespace App\Http\Controllers;

use App\Models\Settlement;
use App\Services\SettlementService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SettlementController extends Controller
{
    public function __construct(private readonly SettlementService $service) {}

    public function index(Request $request): View
    {
        $periods = collect(range(1, 12))->map(fn ($i) => now()->startOfMonth()->subMonths($i)->format('Y-m'));
        $period = in_array($request->input('period'), $periods->all(), true) ? $request->input('period') : $periods->first();

        $settlements = Settlement::with(['creator:id,channel_name,name,bank_name', 'approver:id,name'])
            ->where('period', $period)
            ->orderByDesc('net_amount')
            ->get();

        return view('settlements.index', compact('periods', 'period', 'settlements'));
    }

    public function generate(Request $request): RedirectResponse
    {
        $data = $request->validate(['period' => ['required', 'date_format:Y-m']]);

        return $this->attempt(
            fn () => '정산 '.$this->service->generate($data['period']).'건이 생성/재계산되었습니다.',
            ['period' => $data['period']],
        );
    }

    public function approve(Request $request, Settlement $settlement): RedirectResponse
    {
        return $this->attempt(function () use ($request, $settlement) {
            $this->service->approve($settlement, $request->user());

            return "{$settlement->creator->channel_name} 정산을 승인했습니다.";
        }, ['period' => $settlement->period]);
    }

    public function pay(Settlement $settlement): RedirectResponse
    {
        return $this->attempt(function () use ($settlement) {
            $this->service->markPaid($settlement);

            return "{$settlement->creator->channel_name} 정산을 지급 완료 처리했습니다.";
        }, ['period' => $settlement->period]);
    }

    /** 승인 대기 건 일괄 승인 */
    public function approveAll(Request $request): RedirectResponse
    {
        $data = $request->validate(['period' => ['required', 'date_format:Y-m']]);
        $pending = Settlement::with('creator')->where('period', $data['period'])->where('status', 'pending')->get();

        foreach ($pending as $settlement) {
            $this->service->approve($settlement, $request->user());
        }

        return redirect()->route('settlements.index', ['period' => $data['period']])
            ->with('success', "{$pending->count()}건을 일괄 승인했습니다.");
    }

    private function attempt(callable $action, array $query): RedirectResponse
    {
        try {
            $message = $action();
        } catch (DomainException $e) {
            return redirect()->route('settlements.index', $query)->with('error', $e->getMessage());
        }

        return redirect()->route('settlements.index', $query)->with('success', $message);
    }
}
