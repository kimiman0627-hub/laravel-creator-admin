@extends('layouts.app')

@section('title', '작업 로그')
@section('crumb', '관리자 작업 이력 (감사 추적)')

@section('content')
    @php
        $types = ['' => '전체', 'auth' => '로그인', 'payment' => '결제·환불', 'settlement' => '정산'];
        $icons = ['auth' => 'box-arrow-in-right', 'payment' => 'credit-card', 'settlement' => 'cash-coin'];
    @endphp

    <div class="mb-3 d-flex flex-wrap gap-2">
        @foreach ($types as $value => $label)
            <a href="{{ route('logs.index', array_filter(['action' => $value])) }}"
               @class(['btn btn-sm', 'btn-primary' => request('action', '') === $value, 'btn-light' => request('action', '') !== $value])>{{ $label }}</a>
        @endforeach
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table align-middle">
                <thead><tr><th>일시</th><th>관리자</th><th>구분</th><th>내용</th><th>IP</th></tr></thead>
                <tbody>
                @forelse ($logs as $log)
                    @php $group = explode('.', $log->action)[0]; @endphp
                    <tr>
                        <td class="muted small text-nowrap">{{ $log->created_at->format('Y.m.d H:i:s') }}</td>
                        <td class="fw-semibold">{{ $log->user?->name ?? '시스템' }}</td>
                        <td><span class="badge text-bg-light"><i class="bi bi-{{ $icons[$group] ?? 'dot' }}"></i> {{ $log->action }}</span></td>
                        <td>{{ $log->description }}</td>
                        <td class="muted small font-monospace">{{ $log->ip }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center muted py-5">기록이 없습니다.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($logs->hasPages())
            <div class="card-footer bg-white d-flex justify-content-center py-3">{{ $logs->links() }}</div>
        @endif
    </div>
@endsection
