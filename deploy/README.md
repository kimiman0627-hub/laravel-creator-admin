# 미니PC 배포 (demo.krlived.com)

구성: Cloudflare Tunnel → nginx `127.0.0.1:8084` → PHP-FPM 전용 풀(배포 계정 권한) → PostgreSQL `creator_admin`

포트 8084는 같은 서버의 다른 서비스와 겹치지 않게 고른 값입니다. (nginx는 127.0.0.1에만 열고, 외부 접속은 Cloudflare Tunnel로만 받음)

## 최초 1회

1. **코드 올리기** (로컬 Git Bash, 프로젝트 루트)
   ```bash
   echo "user@서버IP" > deploy/.server   # 최초 1회, 저장소에는 올라가지 않음
   bash deploy/push.sh
   ```
2. **서버 세팅** (미니PC, sudo 비밀번호 필요)
   ```bash
   sudo bash ~/www/creator-admin-demo/deploy/server-setup.sh
   ```
   DB 계정·비밀번호 생성, PHP-FPM 풀, nginx, 터널 ingress, 마이그레이션·데모 데이터, 크론까지 한 번에 처리합니다.
3. **DNS** — Cloudflare 대시보드 → krlived.com → DNS → Add record
   - Type `CNAME` / Name `demo` / Target `<터널ID>.cfargotunnel.com` / Proxy 켜기(주황 구름)
   - 터널 ID는 2단계 출력에 표시됩니다.
   - `cloudflared tunnel route dns`는 서버의 cert.pem이 다른 도메인용이면 엉뚱한 레코드를 만드니, 대시보드에서 직접 추가하는 게 안전합니다.

## 코드 수정 후 재배포

```bash
bash deploy/push.sh     # 테스트 → 업로드 → composer install → migrate → 캐시 갱신
```

## 운영

- 데모 데이터는 매일 04:00 자동 초기화됩니다 (`demo:reset`, 크론의 `schedule:run`).
- 수동 초기화: `cd ~/www/creator-admin-demo && php artisan demo:reset`
- 로그: `storage/logs/laravel-YYYY-MM-DD.log` (14일 보관)
- 내리기: `/etc/cloudflared/config.yml`에서 demo 항목 삭제 → `sudo systemctl restart cloudflared`
