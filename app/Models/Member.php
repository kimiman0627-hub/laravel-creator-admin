<?php

namespace App\Models;

use App\Enums\MemberStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** 플랫폼 회원 (구독자) */
class Member extends Model
{
    protected $fillable = ['name', 'email', 'phone', 'status', 'last_login_at'];

    protected function casts(): array
    {
        return [
            'status' => MemberStatus::class,
            'last_login_at' => 'datetime',
        ];
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /** 이름·이메일·전화번호 검색 */
    public function scopeSearch(Builder $query, ?string $keyword): Builder
    {
        if (blank($keyword)) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($keyword) {
            $q->where('name', 'like', "%{$keyword}%")
                ->orWhere('email', 'like', "%{$keyword}%")
                ->orWhere('phone', 'like', "%{$keyword}%");
        });
    }

    /** 화면 표시용 마스킹된 연락처 (개인정보 보호) */
    public function getMaskedPhoneAttribute(): ?string
    {
        return $this->phone ? preg_replace('/(\d{3})-(\d{2})\d{2}-(\d{2})\d{2}/', '$1-$2**-$3**', $this->phone) : null;
    }
}
