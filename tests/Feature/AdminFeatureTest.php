<?php

namespace Tests\Feature;

use App\Enums\PaymentStatus;
use App\Enums\Role;
use App\Enums\SettlementStatus;
use App\Models\Creator;
use App\Models\Member;
use App\Models\Payment;
use App\Models\Settlement;
use App\Models\User;
use App\Services\SettlementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AdminFeatureTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $manager;

    private Creator $creator;

    private Member $member;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-15 12:00:00');

        $this->admin = User::create(['name' => '관리자', 'email' => 'admin@test.com', 'password' => 'secret123', 'role' => Role::Admin]);
        $this->manager = User::create(['name' => '운영자', 'email' => 'manager@test.com', 'password' => 'secret123', 'role' => Role::Manager]);
        $this->creator = Creator::create(['name' => '홍길동', 'channel_name' => '테스트 채널', 'category' => 'IT', 'email' => 'c@test.com', 'fee_rate' => 20]);
        $this->member = Member::create(['name' => '김회원', 'email' => 'm@test.com', 'status' => 'active']);
    }

    private function payment(string $paidAt, int $amount = 10000, PaymentStatus $status = PaymentStatus::Paid): Payment
    {
        static $seq = 0;

        return Payment::create([
            'order_no' => 'T'.(++$seq),
            'member_id' => $this->member->id,
            'creator_id' => $this->creator->id,
            'amount' => $amount,
            'method' => 'card',
            'status' => $status,
            'paid_at' => $paidAt,
        ]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/')->assertRedirect('/login');
    }

    public function test_login_is_throttled_after_five_failures(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'admin@test.com', 'password' => 'wrong']);
        }

        $this->post('/login', ['email' => 'admin@test.com', 'password' => 'secret123'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_all_pages_render_for_admin(): void
    {
        $payment = $this->payment('2026-12-01 10:00:00');

        foreach (['/', '/members', "/members/{$this->member->id}", '/creators', '/payments', "/payments/{$payment->id}", '/settlements', '/activity-logs'] as $url) {
            $this->actingAs($this->admin)->get($url)->assertOk();
        }
    }

    public function test_manager_cannot_access_admin_only_features(): void
    {
        $this->actingAs($this->manager)->get('/activity-logs')->assertForbidden();
        $this->actingAs($this->manager)->post('/settlements/generate', ['period' => '2026-11'])->assertForbidden();
    }

    public function test_settlement_amount_is_calculated_with_refunds_and_fee(): void
    {
        $this->payment('2026-11-03 10:00:00', 10000);
        $this->payment('2026-11-10 10:00:00', 20000);
        $this->payment('2026-11-20 10:00:00', 5000, PaymentStatus::Refunded);
        $this->payment('2026-11-21 10:00:00', 9999, PaymentStatus::Failed); // 실패 건은 제외
        $this->payment('2026-12-01 10:00:00', 7000);                        // 다른 달은 제외

        $this->actingAs($this->admin)->post('/settlements/generate', ['period' => '2026-11'])->assertRedirect();

        $s = Settlement::firstOrFail();
        $this->assertSame(35000, (int) $s->gross_amount);
        $this->assertSame(5000, (int) $s->refund_amount);
        $this->assertSame(6000, (int) $s->fee_amount);   // (35,000 - 5,000) x 20%
        $this->assertSame(24000, (int) $s->net_amount);
        $this->assertSame(SettlementStatus::Pending, $s->status);
    }

    public function test_settlement_cannot_be_generated_for_current_month(): void
    {
        $this->expectException(\DomainException::class);
        app(SettlementService::class)->generate('2026-12');
    }

    public function test_settlement_workflow_pending_approved_paid(): void
    {
        $this->payment('2026-11-03 10:00:00');
        app(SettlementService::class)->generate('2026-11');
        $s = Settlement::firstOrFail();

        // 승인 전에 지급 처리 불가
        $this->actingAs($this->admin)->post("/settlements/{$s->id}/pay")->assertSessionHas('error');
        $this->assertSame(SettlementStatus::Pending, $s->fresh()->status);

        $this->actingAs($this->admin)->post("/settlements/{$s->id}/approve")->assertSessionHas('success');
        $this->assertSame(SettlementStatus::Approved, $s->fresh()->status);
        $this->assertSame($this->admin->id, $s->fresh()->approved_by);

        $this->actingAs($this->admin)->post("/settlements/{$s->id}/pay")->assertSessionHas('success');
        $this->assertSame(SettlementStatus::Paid, $s->fresh()->status);
    }

    public function test_refund_is_blocked_after_settlement_is_approved(): void
    {
        $payment = $this->payment('2026-11-03 10:00:00');
        app(SettlementService::class)->generate('2026-11');
        Settlement::query()->update(['status' => SettlementStatus::Approved->value]);

        $this->actingAs($this->manager)->post("/payments/{$payment->id}/refund", ['reason' => '단순 변심'])
            ->assertSessionHas('error');

        $this->assertSame(PaymentStatus::Paid, $payment->fresh()->status);
    }

    public function test_refund_succeeds_and_is_logged(): void
    {
        $payment = $this->payment('2026-12-01 10:00:00');

        $this->actingAs($this->manager)->post("/payments/{$payment->id}/refund", ['reason' => '중복 결제'])
            ->assertSessionHas('success');

        $this->assertSame(PaymentStatus::Refunded, $payment->fresh()->status);
        $this->assertDatabaseHas('activity_logs', ['action' => 'payment.refund', 'user_id' => $this->manager->id]);

        // 같은 건을 두 번 환불할 수 없음
        $this->actingAs($this->manager)->post("/payments/{$payment->id}/refund", ['reason' => '중복 결제'])
            ->assertSessionHas('error');
    }

    public function test_security_headers_are_sent(): void
    {
        $response = $this->get('/login');

        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString("frame-ancestors 'none'", $response->headers->get('Content-Security-Policy'));
        $this->assertStringContainsString("'nonce-", $response->headers->get('Content-Security-Policy'));
        $this->assertFalse($response->headers->has('X-Powered-By'));
    }

    public function test_csv_export_neutralizes_formula_injection(): void
    {
        $this->member->update(['name' => '=HYPERLINK("http://evil.test","클릭")']);
        $this->payment('2026-12-01 10:00:00');

        $csv = $this->actingAs($this->admin)->get('/payments/export')->streamedContent();

        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringNotContainsString(',=HYPERLINK', $csv);
        $this->assertStringNotContainsString(',"=HYPERLINK', $csv);
    }

    public function test_invalid_payment_filters_are_rejected(): void
    {
        $this->actingAs($this->admin)->get('/payments?status=hacked&from=2026-13-99')
            ->assertSessionHasErrors(['status', 'from']);
    }

    public function test_demo_login_blocks_external_redirect(): void
    {
        if (! config('app.demo')) {
            $this->markTestSkipped('DEMO_MODE=false');
        }

        $this->get('/demo/admin?to=//evil.test')->assertRedirect('/');
    }

    public function test_payments_export_returns_csv(): void
    {
        $this->payment('2026-12-01 10:00:00');

        $response = $this->actingAs($this->admin)->get('/payments/export');
        $response->assertOk();
        $this->assertStringContainsString('주문번호', $response->streamedContent());
    }
}
