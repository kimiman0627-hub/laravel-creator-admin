<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\ActivityLog;
use App\Models\Creator;
use App\Models\Payment;
use App\Services\PaymentService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaymentController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $this->filters($request);
        $base = Payment::query()->filter($filters);

        // 검색 결과 요약 (한 번의 쿼리로 집계)
        $summary = (clone $base)
            ->selectRaw('COUNT(*) AS cnt')
            ->selectRaw('COALESCE(SUM(CASE WHEN status = ? THEN amount END), 0) AS paid', [PaymentStatus::Paid->value])
            ->selectRaw('COALESCE(SUM(CASE WHEN status = ? THEN amount END), 0) AS refunded', [PaymentStatus::Refunded->value])
            ->toBase()
            ->first();

        return view('payments.index', [
            'payments' => $base->with(['member:id,name', 'creator:id,channel_name'])->latest('paid_at')->paginate(20)->withQueryString(),
            'summary' => $summary,
            'filters' => $filters,
            'statuses' => PaymentStatus::options(),
            'methods' => PaymentMethod::options(),
            'creators' => Creator::orderBy('channel_name')->pluck('channel_name', 'id'),
        ]);
    }

    public function show(Payment $payment): View
    {
        $payment->load(['member', 'creator', 'subscription']);

        return view('payments.show', compact('payment'));
    }

    public function refund(Request $request, Payment $payment, PaymentService $service): RedirectResponse
    {
        $data = $request->validate(
            ['reason' => ['required', 'string', 'max:200']],
            ['reason.required' => '환불 사유를 입력해 주세요.'],
        );

        try {
            $service->refund($payment, $data['reason']);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "주문 {$payment->order_no} 환불 처리되었습니다.");
    }

    /** 검색 조건 그대로 CSV(엑셀) 다운로드 - 대용량도 메모리 부담 없이 스트리밍 */
    public function export(Request $request): StreamedResponse
    {
        $filters = $this->filters($request);
        ActivityLog::record('payment.export', '결제 내역 엑셀 다운로드');

        return response()->streamDownload(function () use ($filters) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // 엑셀 한글 깨짐 방지 BOM
            fputcsv($out, ['주문번호', '결제일시', '회원', '크리에이터', '금액', '결제수단', '상태', '환불일시', '환불사유']);
            $cell = fn ($v) => self::csvSafe($v);

            Payment::query()->filter($filters)
                ->with(['member:id,name', 'creator:id,channel_name'])
                ->latest('paid_at')
                ->lazy(500)
                ->each(fn (Payment $p) => fputcsv($out, array_map($cell, [
                    $p->order_no,
                    $p->paid_at->format('Y-m-d H:i'),
                    $p->member->name,
                    $p->creator->channel_name,
                    $p->amount,
                    $p->method->label(),
                    $p->status->label(),
                    $p->refunded_at?->format('Y-m-d H:i'),
                    $p->refund_reason,
                ])));

            fclose($out);
        }, 'payments_'.now()->format('Ymd_His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** 검색 조건 검증: 허용된 값·형식만 통과 */
    private function filters(Request $request): array
    {
        return $request->validate([
            'q' => ['nullable', 'string', 'max:50'],
            'status' => ['nullable', Rule::enum(PaymentStatus::class)],
            'method' => ['nullable', Rule::enum(PaymentMethod::class)],
            'creator_id' => ['nullable', 'integer', 'min:1'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);
    }

    /**
     * CSV 수식 주입(CSV Injection) 방지.
     * =, +, -, @, 탭, CR 로 시작하는 문자열은 엑셀이 수식으로 실행할 수 있으므로 앞에 ' 를 붙인다.
     */
    public static function csvSafe(mixed $value): mixed
    {
        if (is_string($value) && $value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }
}
