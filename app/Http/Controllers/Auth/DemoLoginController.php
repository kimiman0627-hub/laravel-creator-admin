<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * 포트폴리오 데모용 원클릭 로그인.
 * .env 의 DEMO_MODE=true 일 때만 라우트가 등록된다. (실서비스에서는 절대 켜지 말 것)
 */
class DemoLoginController extends Controller
{
    public function __invoke(Request $request, string $role): RedirectResponse
    {
        Auth::login(User::where('role', $role)->firstOrFail());
        $request->session()->regenerate();

        // 외부 주소로 튕기는 오픈 리다이렉트 방지: 내부 경로만 허용
        $to = $request->query('to', '/');
        if (! is_string($to) || ! str_starts_with($to, '/') || str_starts_with($to, '//')) {
            $to = '/';
        }

        return redirect($to);
    }
}
