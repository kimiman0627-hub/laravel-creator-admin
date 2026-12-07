<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => '이메일을 입력해 주세요.',
            'email.email' => '이메일 형식이 올바르지 않습니다.',
            'password.required' => '비밀번호를 입력해 주세요.',
        ]);

        // 무차별 대입 공격 방지: 이메일+IP 기준 1분에 5회
        $throttleKey = Str::lower($credentials['email']).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            throw ValidationException::withMessages([
                'email' => '로그인 시도가 너무 많습니다. '.RateLimiter::availableIn($throttleKey).'초 후 다시 시도해 주세요.',
            ]);
        }

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($throttleKey, 60);

            throw ValidationException::withMessages(['email' => '이메일 또는 비밀번호가 올바르지 않습니다.']);
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();
        ActivityLog::record('auth.login', '관리자 로그인');

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
