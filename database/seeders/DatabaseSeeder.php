<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Enums\SettlementStatus;
use App\Models\Creator;
use App\Models\Member;
use App\Models\Settlement;
use App\Models\Subscription;
use App\Models\User;
use App\Services\SettlementService;
use Faker\Factory as FakerFactory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * 데모용 샘플 데이터: 크리에이터 12명, 회원 1,000명, 약 14개월치 구독·결제, 최근 6개월 정산
 * 실행: php artisan migrate:fresh --seed
 */
class DatabaseSeeder extends Seeder
{
    private const CREATORS = [
        ['요리하는 민지', '요리'], ['개발자 노트', 'IT'], ['홈트 with 준', '운동'], ['여행가 수아', '여행'],
        ['재테크 연구소', '경제'], ['그림 그리는 하루', '미술'], ['캠핑 브이로그', '취미'], ['영어 한 스푼', '교육'],
        ['고양이 일기', '반려동물'], ['게임 공략왕', '게임'], ['뷰티 랩', '뷰티'], ['책 읽는 밤', '도서'],
    ];

    private const BANKS = ['국민은행', '신한은행', '우리은행', '하나은행', '카카오뱅크', '토스뱅크', '농협은행'];

    private const REFUND_REASONS = ['고객 단순 변심', '중복 결제', '콘텐츠 미제공', '결제 오류'];

    public function run(): void
    {
        $faker = FakerFactory::create('ko_KR');
        $faker->seed(2026);
        mt_srand(2026);
        $now = now();

        $admin = User::create(['name' => '김관리', 'email' => 'admin@demo.test', 'password' => 'password', 'role' => Role::Admin]);
        User::create(['name' => '이운영', 'email' => 'manager@demo.test', 'password' => 'password', 'role' => Role::Manager]);
        Auth::setUser($admin); // 작업 로그 작성자

        // 크리에이터
        $creators = collect(self::CREATORS)->map(fn ($c, $i) => Creator::create([
            'name' => $faker->name(),
            'channel_name' => $c[0],
            'category' => $c[1],
            'email' => 'creator'.($i + 1).'@example.com',
            'fee_rate' => $faker->randomElement([15, 18, 20, 20, 22, 25]),
            'bank_name' => $faker->randomElement(self::BANKS),
        ]));
        // 인기도 가중치 (상위 채널에 구독이 몰리도록)
        $weights = $creators->mapWithKeys(fn ($c, $i) => [$c->id => max(1, 14 - $i) + mt_rand(0, 4)])->all();

        // 회원
        $memberRows = [];
        for ($i = 1; $i <= 1000; $i++) {
            $joined = Carbon::instance($faker->dateTimeBetween('-14 months', 'now'));
            $memberRows[] = [
                'name' => $faker->name(),
                'email' => 'user'.str_pad($i, 4, '0', STR_PAD_LEFT).'@example.com',
                'phone' => '010-'.$faker->numerify('####').'-'.$faker->numerify('####'),
                'status' => $this->weighted(['active' => 85, 'dormant' => 11, 'withdrawn' => 4]),
                'last_login_at' => Carbon::instance($faker->dateTimeBetween($joined, 'now')),
                'created_at' => $joined,
                'updated_at' => $joined,
            ];
        }
        Member::insert($memberRows);
        $members = Member::all(['id', 'created_at']);

        // 구독 + 월 정기결제
        $seq = 0;
        $payments = [];
        foreach ($members as $member) {
            $count = $this->weighted([0 => 20, 1 => 50, 2 => 22, 3 => 8]);
            $picked = [];
            for ($k = 0; $k < $count; $k++) {
                $creatorId = (int) $this->weighted($weights);
                if (isset($picked[$creatorId])) {
                    continue;
                }
                $picked[$creatorId] = true;

                $plan = $this->weighted(['basic' => 50, 'premium' => 38, 'vip' => 12]);
                $price = Subscription::PLANS[$plan]['price'];
                $start = Carbon::instance($faker->dateTimeBetween($member->created_at, 'now'))->setTime(mt_rand(0, 23), mt_rand(0, 59));
                if ($start->gt($now)) { // 오늘 날짜에 미래 시각이 나오지 않도록 현재 이전 시각으로
                    $start = $now->copy()->subMinutes(mt_rand(1, max(1, $now->hour * 60 + $now->minute)));
                }
                $status = $this->weighted(['active' => 70, 'canceled' => 25, 'expired' => 5]);
                $canceledAt = $status === 'active' ? null : Carbon::instance($faker->dateTimeBetween($start, 'now'));
                $end = $canceledAt ?? $now;

                $subscription = Subscription::create([
                    'member_id' => $member->id,
                    'creator_id' => $creatorId,
                    'plan' => $plan,
                    'price' => $price,
                    'status' => $status,
                    'started_at' => $start,
                    'next_billing_at' => $status === 'active' ? $this->nextBilling($start, $now) : null,
                    'canceled_at' => $canceledAt,
                ]);

                for ($n = 0; ($billing = $start->copy()->addMonthsNoOverflow($n))->lte($end); $n++) {
                    $result = $this->weighted(['paid' => 94, 'failed' => 3, 'refunded' => 3]);
                    $refundedAt = $result === 'refunded' ? $billing->copy()->addDays(mt_rand(0, 3))->addHours(mt_rand(1, 8)) : null;
                    if ($refundedAt?->gt($now)) {
                        $refundedAt = $now->copy();
                    }
                    $payments[] = [
                        'order_no' => 'ORD'.$billing->format('ymd').str_pad(++$seq, 6, '0', STR_PAD_LEFT),
                        'member_id' => $member->id,
                        'creator_id' => $creatorId,
                        'subscription_id' => $subscription->id,
                        'amount' => $price,
                        'method' => $this->weighted(['card' => 50, 'kakaopay' => 25, 'naverpay' => 15, 'transfer' => 10]),
                        'status' => $result,
                        'paid_at' => $billing->copy(),
                        'refunded_at' => $refundedAt,
                        'refund_reason' => $refundedAt ? self::REFUND_REASONS[array_rand(self::REFUND_REASONS)] : null,
                        'created_at' => $billing->copy(),
                        'updated_at' => $refundedAt ?? $billing->copy(),
                    ];
                }
            }
        }

        foreach (array_chunk($payments, 500) as $chunk) {
            DB::table('payments')->insert($chunk);
        }

        // 최근 6개월 정산: 오래된 달은 지급완료, 2달 전은 승인완료, 지난달은 정산대기
        $service = app(SettlementService::class);
        for ($i = 6; $i >= 1; $i--) {
            $period = $now->copy()->startOfMonth()->subMonths($i)->format('Y-m');
            $service->generate($period);

            if ($i >= 2) {
                $approvedAt = $now->copy()->startOfMonth()->subMonths($i - 1)->addDays(4)->setTime(10, 0);
                Settlement::where('period', $period)->update([
                    'status' => ($i >= 3 ? SettlementStatus::Paid : SettlementStatus::Approved)->value,
                    'approved_by' => $admin->id,
                    'approved_at' => $approvedAt,
                    'paid_at' => $i >= 3 ? $approvedAt->copy()->addDays(5) : null,
                ]);
            }
        }

        Auth::forgetUser();
        $this->command?->info('데모 데이터: 회원 1,000명, 결제 '.count($payments).'건 생성 완료');
    }

    /** 가중치 랜덤 선택 */
    private function weighted(array $weights): string|int
    {
        $rand = mt_rand(1, array_sum($weights));
        foreach ($weights as $value => $weight) {
            if (($rand -= $weight) <= 0) {
                return $value;
            }
        }

        return array_key_first($weights);
    }

    private function nextBilling(Carbon $start, Carbon $now): Carbon
    {
        $months = (int) floor($start->diffInMonths($now)) + 1;

        return $start->copy()->addMonthsNoOverflow($months);
    }
}
