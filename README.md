# Creator Admin — 크리에이터 구독 플랫폼 관리자

Laravel 13 / PHP 8.4로 만든 **구독 결제 · 정산 관리자 시스템** 포트폴리오 데모입니다.
크리에이터 구독 서비스를 운영할 때 필요한 회원·결제·환불·월별 정산·권한·감사 로그를 하나의 관리자 화면에서 처리합니다.

**라이브 데모: https://demo.krlived.com** (로그인 화면의 "최고관리자로 체험" 클릭 · 데이터는 매일 04:00 초기화)

![대시보드](docs/screenshots/02-dashboard.png)

## 주요 기능

| 메뉴 | 기능 |
|---|---|
| **대시보드** | 이번 달 매출(전월 같은 기간 대비 증감률), 오늘 결제, 활성 구독, 정산 예정 금액 · 12개월 매출 추이 차트 · 결제수단 비중 · 매출 TOP 5 크리에이터 · 최근 결제 |
| **회원 관리** | 이름/이메일/전화번호 검색, 상태 필터, 회원별 구독·결제 이력, 연락처 마스킹 |
| **크리에이터** | 활성 구독자 수, 이번 달/누적 매출, 수수료율 |
| **결제 내역** | 주문번호·회원·크리에이터·상태·결제수단·기간 복합 검색, 검색 결과 합계, **엑셀(CSV) 다운로드**, 환불 처리 |
| **정산 관리** | 월별 정산 생성/재계산, 정산대기 → 승인 → 지급완료 워크플로우, 일괄 승인 |
| **작업 로그** | 로그인·환불·정산 승인 등 관리자 행위 감사 추적 (IP 포함) |
| **반응형** | PC·태블릿·휴대폰 지원 — 992px 미만에서 사이드바가 서랍 메뉴(☰)로 바뀌고, 표는 가로 스크롤 |

## 설계 포인트

- **비즈니스 규칙을 서비스 계층에** — `SettlementService`, `PaymentService`, `DashboardService`로 컨트롤러와 분리
- **정산 계산** — 정산금 = (결제 − 환불) − 수수료, 원 단위 반올림. 이미 승인/지급된 정산은 재계산해도 바뀌지 않음
- **정합성 보호**
  - 환불 시 트랜잭션 + 행 잠금(`lockForUpdate`)으로 중복 환불 방지
  - 해당 월 정산이 승인된 결제는 환불 차단 (정산 금액이 틀어지지 않도록)
  - 상태 전이 검증 (승인 전 지급 불가 등)
- **권한 분리** — 최고관리자 / 운영자 역할, `role` 미들웨어로 라우트 단위 제어
- **보안** — CSP nonce · SRI · 보안 헤더, 로그인 시도 제한, 세션 암호화·재생성, CSV 수식 주입 방지, 검색 조건 화이트리스트 검증, 오픈 리다이렉트 방지, 개인정보 마스킹 → 상세: [SECURITY.md](SECURITY.md)
- **성능**
  - 대시보드 집계 10분 캐싱 + 데이터 변경 시 캐시 무효화 (운영 시 Redis)
  - 집계 쿼리용 복합 인덱스 (`status, paid_at`, `creator_id, paid_at`)
  - `withSum`/`withCount`로 N+1 제거, 개발 환경에서 `preventLazyLoading`으로 N+1 즉시 감지
  - CSV 다운로드는 `lazy()` 스트리밍으로 대용량도 메모리 부담 없음
- **DB 독립성** — 월별 집계 SQL을 MySQL / PostgreSQL / SQLite별로 분기 (`App\Support\Sql`)
- **PHP 8 기능** — Backed Enum(상태·라벨·배지 색상), readonly 프로모티드 프로퍼티, match 표현식
- **테스트** — 정산 계산, 정산 워크플로우, 환불 차단 규칙, 권한, 로그인 제한 등 Feature 테스트

## 기술 스택

- **Backend**: PHP 8.4 (8.4.28+ 권장), Laravel 13
- **DB**: SQLite(데모) — MySQL / PostgreSQL 그대로 사용 가능
- **Frontend**: Blade, Bootstrap 5, Chart.js, Pretendard
- **Test**: PHPUnit

## 실행 방법

```bash
composer install
cp .env.example .env          # 체험 버튼을 쓰려면 DEMO_MODE=true
php artisan key:generate
php artisan migrate:fresh --seed   # 회원 1,000명 · 약 4,000건 결제 · 6개월 정산 샘플 생성
php artisan serve
```

http://localhost:8000 접속 후 아래 데모 계정으로 로그인합니다. (비밀번호 `password`)

| 계정 | 역할 | 권한 |
|---|---|---|
| admin@demo.test | 최고관리자 | 전체 + 정산 생성·승인·지급, 작업 로그 |
| manager@demo.test | 운영자 | 조회, 환불 |

테스트 실행:

```bash
php artisan test
```

## 화면

| | |
|---|---|
| ![결제 내역](docs/screenshots/03-payments.png) | ![정산 관리](docs/screenshots/04-settlements.png) |
| ![회원 관리](docs/screenshots/05-members.png) | ![회원 상세](docs/screenshots/06-member-detail.png) |
| ![크리에이터](docs/screenshots/07-creators.png) | ![권한 없음](docs/screenshots/08-forbidden-manager.png) |

**모바일** (로그인 · 대시보드 · 메뉴 · 결제 내역 · 정산 관리)

![모바일 화면](docs/screenshots/09-mobile.png)

## 폴더 구조

```
app/
├── Enums/            상태 Enum (결제·정산·구독·회원·역할)
├── Http/
│   ├── Controllers/  화면별 컨트롤러
│   └── Middleware/   EnsureRole (역할 권한)
├── Models/
├── Services/         정산 · 환불 · 대시보드 집계 로직
└── Support/Sql.php   DB별 SQL 분기
database/seeders/     데모 데이터 생성
tests/Feature/        기능 테스트
```

> 이 프로젝트의 모든 회원·크리에이터·결제 데이터는 시더가 생성한 가상의 데이터입니다.
