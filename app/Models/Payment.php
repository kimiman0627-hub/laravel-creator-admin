<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    protected $fillable = [
        'order_no', 'member_id', 'creator_id', 'subscription_id', 'amount',
        'method', 'status', 'paid_at', 'refunded_at', 'refund_reason',
    ];

    protected function casts(): array
    {
        return [
            'method' => PaymentMethod::class,
            'status' => PaymentStatus::class,
            'paid_at' => 'datetime',
            'refunded_at' => 'datetime',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(Creator::class);
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    /** 결제 목록 검색 조건 (목록·엑셀 다운로드 공용) */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['q'] ?? null, function (Builder $q, string $keyword) {
                $q->where(function (Builder $q) use ($keyword) {
                    $q->where('order_no', 'like', "%{$keyword}%")
                        ->orWhereHas('member', fn (Builder $m) => $m->where('name', 'like', "%{$keyword}%"));
                });
            })
            ->when($filters['status'] ?? null, fn (Builder $q, string $status) => $q->where('status', $status))
            ->when($filters['method'] ?? null, fn (Builder $q, string $method) => $q->where('method', $method))
            ->when($filters['creator_id'] ?? null, fn (Builder $q, $id) => $q->where('creator_id', $id))
            ->when($filters['from'] ?? null, fn (Builder $q, string $from) => $q->where('paid_at', '>=', $from.' 00:00:00'))
            ->when($filters['to'] ?? null, fn (Builder $q, string $to) => $q->where('paid_at', '<=', $to.' 23:59:59'));
    }
}
