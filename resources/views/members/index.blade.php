@extends('layouts.app')

@section('title', '회원 관리')
@section('crumb', '회원 · 총 '.number_format($members->total()).'명')

@section('content')
    <form class="filter-bar row g-2 align-items-end mb-3" method="GET">
        <div class="col-md-5">
            <label class="form-label small muted mb-1">검색</label>
            <input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="이름, 이메일, 전화번호">
        </div>
        <div class="col-md-3">
            <label class="form-label small muted mb-1">상태</label>
            <select name="status" class="form-select">
                <option value="">전체</option>
                @foreach ($statuses as $value => $label)
                    <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-4 d-flex gap-2">
            <button class="btn btn-primary"><i class="bi bi-search"></i> 검색</button>
            <a href="{{ route('members.index') }}" class="btn btn-light">초기화</a>
        </div>
    </form>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                <tr><th>회원</th><th>연락처</th><th>상태</th><th class="num">구독중</th><th class="num">누적 결제</th><th>가입일</th><th>최근 접속</th></tr>
                </thead>
                <tbody>
                @forelse ($members as $member)
                    <tr>
                        <td>
                            <a href="{{ route('members.show', $member) }}" class="d-flex align-items-center gap-2 text-decoration-none text-reset">
                                <span class="avatar">{{ mb_substr($member->name, 0, 1) }}</span>
                                <span><span class="fw-semibold">{{ $member->name }}</span><br><span class="muted small">{{ $member->email }}</span></span>
                            </a>
                        </td>
                        <td class="muted">{{ $member->masked_phone }}</td>
                        <td><span class="badge text-bg-{{ $member->status->color() }}">{{ $member->status->label() }}</span></td>
                        <td class="num">{{ $member->active_subscriptions }}</td>
                        <td class="num">{{ number_format($member->paid_total ?? 0) }}원</td>
                        <td class="muted small">{{ $member->created_at->format('Y.m.d') }}</td>
                        <td class="muted small">{{ $member->last_login_at?->diffForHumans() ?? '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center muted py-5">검색 결과가 없습니다.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($members->hasPages())
            <div class="card-footer bg-white d-flex justify-content-center py-3">{{ $members->links() }}</div>
        @endif
    </div>
@endsection
