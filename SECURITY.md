# 보안 점검 기록

점검일: 2026-12-07

## 1. 런타임·프레임워크 취약점 점검

| 항목 | 현재 | 결과 |
|---|---|---|
| Laravel Framework | 13.45.0 | ✅ 최신 보안 패치 반영. 11~12월 공개 advisory(JSON DoS, 숫자 검증 DoS, IP 스푸핑, distinct 검증 우회 등) 패치 버전 이상 |
| Composer 의존성 (`composer audit`) | — | ✅ 알려진 취약점 없음 |
| PHP (개발 PC) | 8.4.24 → **8.4.28** | ✅ 2026-12-07 업데이트 완료. 아래 보안 수정 모두 반영 |

### PHP 8.4.25 ~ 8.4.28 보안 수정 중 주요 항목 (업데이트로 해결)

| CVE | 영역 | 내용 | 이 프로젝트 영향 |
|---|---|---|---|
| CVE-2026-115560 | Session | 세션 직렬화 방식 불일치로 RCE 가능 | 낮음: Laravel은 PHP 기본 세션이 아닌 자체 세션(DB 드라이버)을 사용. 단, PHP 업데이트 필요 |
| CVE-2026-126714 | Session | 일부 덮어쓴 세션 파일로 RCE 가능 | 낮음 (동일 사유) |
| CVE-2026-129481 | Session | 세션 종료 중단 시 use-after-free | 낮음 |
| CVE-2026-129496 | Date | 타임존 캐시 use-after-free → RCE 가능 | **있음**: 날짜 처리 전반에서 사용 |
| CVE-2026-129501 | DOM | XML 직렬화 double free | 낮음 (DOM 미사용) |
| CVE-2026-129289 / 129291 / 129292 | PHP-FPM | 요청 스머글링, 권한 상승, 상태 페이지 XSS | 운영 서버(FPM) 배포 시 해당 |
| CVE-2026-128090 | Phar | 서명 검증 우회 | Composer 실행 시 영향 가능 |
| CVE-2026-17545 | Windows | 예약 장치명(CON, NUL 등) 미차단 | **있음**: Windows 개발 환경 |
| CVE-2026-91767 / 91769 | OpenSSL | 와일드카드 매칭 오버플로, 호스트명 검증 우회 | HTTPS 외부 호출 시 해당 |

> 출처: php.net ChangeLog-8, GitHub laravel/framework Security Advisories

## 2. 애플리케이션 보안 조치

| 위협 | 조치 | 위치 |
|---|---|---|
| XSS | Blade 자동 이스케이프(`{!! !!}` 미사용) + **CSP nonce** (허용된 스크립트만 실행, 인라인 이벤트 핸들러 제거) | `SecurityHeaders`, 레이아웃 |
| CDN 변조(공급망) | 모든 CDN 리소스 버전 고정 + **SRI(integrity) 해시** 적용 | 레이아웃 |
| 클릭재킹 | `X-Frame-Options: DENY`, `frame-ancestors 'none'` | `SecurityHeaders` |
| MIME 스니핑 / 정보 노출 | `nosniff`, `X-Powered-By` 제거, 화면의 PHP·Laravel 버전 표시 제거 | `SecurityHeaders` |
| 무차별 대입 로그인 | 계정+IP 1분 5회 제한 + IP 단위 1분 20회 제한 | `LoginController`, 라우트 |
| 세션 고정·탈취 | 로그인 시 세션 재생성, 로그아웃 시 무효화, **세션 암호화**, HTTPS 배포 시 Secure 쿠키 | `.env` |
| CSRF | 모든 POST 폼 `@csrf` | 뷰 |
| SQL 인젝션 | 쿼리 빌더 바인딩만 사용, 검색 조건 **화이트리스트 검증**(Enum·날짜 형식) | `PaymentController::filters()` |
| CSV 수식 주입 | `=`, `+`, `-`, `@` 등으로 시작하는 셀 앞에 `'` 추가 | `PaymentController::csvSafe()` |
| 오픈 리다이렉트 | 데모 로그인 `to` 파라미터는 내부 경로만 허용 | `DemoLoginController` |
| 권한 상승 | 역할 미들웨어로 라우트 단위 차단 (운영자는 정산 승인 불가) | `EnsureRole` |
| 대량 할당 | 모델별 `$fillable` 명시 | 모델 |
| 중복 환불·경쟁 조건 | 트랜잭션 + 행 잠금 + 상태 재확인 | `PaymentService` |
| 감사 추적 | 로그인·환불·정산·엑셀 다운로드 기록 (IP 포함) | `ActivityLog` |
| 개인정보 | 목록에서 연락처 마스킹 | `Member::masked_phone` |

모든 조치는 `tests/Feature/AdminFeatureTest.php`에서 자동 테스트합니다.

## 3. 운영 배포 체크리스트

- [ ] PHP **8.4.28 이상** (또는 8.5.13 이상)
- [ ] `APP_ENV=production`, `APP_DEBUG=false`
- [ ] `DEMO_MODE=false` (공개 데모로 운영할 때만 true + DB 주기적 초기화)
- [ ] HTTPS 적용 후 `SESSION_SECURE_COOKIE=true`
- [ ] 로드밸런서/Cloudflare 뒤라면 `TrustProxies`에 신뢰할 프록시만 지정 (IP 스푸핑 방지)
- [ ] `php.ini`: `expose_php=Off`, `display_errors=Off`, `session.use_strict_mode=1`
- [ ] PHP-FPM 상태 페이지(`pm.status_path`) 외부 비공개
- [ ] `CACHE_STORE=redis`, `php artisan config:cache route:cache view:cache`
- [ ] 정기 점검: `composer audit`, PHP 보안 릴리스 확인
