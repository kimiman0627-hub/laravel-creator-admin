<?php

use Illuminate\Support\Facades\Schedule;

// 공개 데모: 매일 새벽 4시 샘플 데이터로 초기화 (DEMO_MODE=true 일 때만)
Schedule::command('demo:reset')
    ->dailyAt('04:00')
    ->when(fn () => config('app.demo'))
    ->withoutOverlapping();
