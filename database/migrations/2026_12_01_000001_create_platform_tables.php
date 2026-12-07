<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 크리에이터 (정산 대상)
        Schema::create('creators', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50);
            $table->string('channel_name', 100);
            $table->string('category', 30);
            $table->string('email')->unique();
            $table->decimal('fee_rate', 5, 2)->default(20.00)->comment('플랫폼 수수료율(%)');
            $table->string('bank_name', 30)->nullable();
            $table->string('status', 20)->default('active');
            $table->timestamps();
        });

        // 플랫폼 회원 (구독자)
        Schema::create('members', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50);
            $table->string('email')->unique();
            $table->string('phone', 20)->nullable();
            $table->string('status', 20)->default('active');
            $table->timestamp('last_login_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });

        // 구독
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->foreignId('creator_id')->constrained()->cascadeOnDelete();
            $table->string('plan', 20);
            $table->unsignedInteger('price');
            $table->string('status', 20)->default('active');
            $table->timestamp('started_at');
            $table->timestamp('next_billing_at')->nullable();
            $table->timestamp('canceled_at')->nullable();
            $table->timestamps();

            $table->index(['creator_id', 'status']);
            $table->index(['member_id', 'status']);
        });

        // 결제
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->string('order_no', 30)->unique();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->foreignId('creator_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subscription_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('amount');
            $table->string('method', 20);
            $table->string('status', 20);
            $table->timestamp('paid_at');
            $table->timestamp('refunded_at')->nullable();
            $table->string('refund_reason')->nullable();
            $table->timestamps();

            // 대시보드·정산 집계 쿼리용 인덱스
            $table->index(['status', 'paid_at']);
            $table->index(['creator_id', 'paid_at']);
        });

        // 월별 정산
        Schema::create('settlements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('creator_id')->constrained()->cascadeOnDelete();
            $table->char('period', 7)->comment('YYYY-MM');
            $table->unsignedBigInteger('gross_amount')->default(0);
            $table->unsignedBigInteger('refund_amount')->default(0);
            $table->decimal('fee_rate', 5, 2);
            $table->unsignedBigInteger('fee_amount')->default(0);
            $table->unsignedBigInteger('net_amount')->default(0);
            $table->string('status', 20)->default('pending');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->unique(['creator_id', 'period']);
            $table->index(['period', 'status']);
        });

        // 관리자 작업 로그
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 50);
            $table->nullableMorphs('subject');
            $table->string('description');
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('settlements');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('subscriptions');
        Schema::dropIfExists('members');
        Schema::dropIfExists('creators');
    }
};
