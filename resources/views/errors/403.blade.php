@extends('layouts.app')

@section('title', '접근 권한 없음')

@section('content')
    <div class="card text-center py-5">
        <div class="card-body">
            <i class="bi bi-shield-lock fs-1 text-danger"></i>
            <h2 class="h4 fw-bold mt-3">403 · 접근 권한이 없습니다</h2>
            <p class="muted">{{ $exception->getMessage() ?: '이 메뉴는 최고관리자만 사용할 수 있습니다.' }}</p>
            <a href="{{ route('dashboard') }}" class="btn btn-primary">대시보드로 이동</a>
        </div>
    </div>
@endsection
