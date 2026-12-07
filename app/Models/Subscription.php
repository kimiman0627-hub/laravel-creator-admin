<?php

namespace App\Models;

use App\Enums\SubscriptionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Subscription extends Model
{
    public const PLANS = [
        'basic' => ['label' => '베이직', 'price' => 4900],
        'premium' => ['label' => '프리미엄', 'price' => 9900],
        'vip' => ['label' => 'VIP', 'price' => 19900],
    ];

    protected $fillable = ['member_id', 'creator_id', 'plan', 'price', 'status', 'started_at', 'next_billing_at', 'canceled_at'];

    protected function casts(): array
    {
        return [
            'status' => SubscriptionStatus::class,
            'started_at' => 'datetime',
            'next_billing_at' => 'datetime',
            'canceled_at' => 'datetime',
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

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function getPlanLabelAttribute(): string
    {
        return self::PLANS[$this->plan]['label'] ?? $this->plan;
    }
}
