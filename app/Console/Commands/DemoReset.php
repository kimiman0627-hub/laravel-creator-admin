<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

/**
 * 공개 데모 데이터 초기화.
 * 누구나 최고관리자로 체험할 수 있으므로, 방문자가 바꾼 데이터(환불·정산 승인 등)를
 * 매일 새벽 샘플 데이터로 되돌린다. (routes/console.php 스케줄)
 */
class DemoReset extends Command
{
    protected $signature = 'demo:reset';

    protected $description = '데모 DB를 샘플 데이터로 초기화 (DEMO_MODE=true 일 때만)';

    public function handle(): int
    {
        if (! config('app.demo')) {
            $this->error('DEMO_MODE=true 일 때만 실행할 수 있습니다. (실서비스 데이터 보호)');

            return self::FAILURE;
        }

        $this->call('migrate:fresh', ['--seed' => true, '--force' => true]);
        $this->info('데모 데이터 초기화 완료: '.now()->format('Y-m-d H:i'));

        return self::SUCCESS;
    }
}
