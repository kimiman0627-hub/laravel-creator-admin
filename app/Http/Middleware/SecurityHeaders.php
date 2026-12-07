<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * 보안 응답 헤더
 * - CSP: 요청마다 nonce를 발급해 허용된 스크립트/스타일만 실행 (XSS 피해 최소화)
 * - 클릭재킹·MIME 스니핑 방지, Referrer 최소화, 서버 버전 노출 제거
 */
class SecurityHeaders
{
    private const CDN = 'https://cdn.jsdelivr.net';

    public function handle(Request $request, Closure $next): Response
    {
        $nonce = base64_encode(random_bytes(16));
        View::share('cspNonce', $nonce);

        $response = $next($request);

        $response->headers->set('Content-Security-Policy', implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'nonce-{$nonce}' ".self::CDN,
            "style-src 'self' 'nonce-{$nonce}' ".self::CDN,
            "style-src-attr 'unsafe-inline'", // style="" 속성(진행바 너비 등)만 허용
            "font-src 'self' ".self::CDN,
            "img-src 'self' data:",
            "connect-src 'self'",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'none'",
        ]));
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        // php.ini expose_php=On 이어도 PHP 버전이 응답에 드러나지 않도록
        $response->headers->remove('X-Powered-By');
        header_remove('X-Powered-By');

        return $response;
    }
}
