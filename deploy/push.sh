#!/usr/bin/env bash
# =============================================================================
# 로컬(Windows Git Bash) → 미니PC 코드 배포
#
# 사용법 (프로젝트 루트에서):  bash deploy/push.sh
#
# - git 저장소 없이 tar 로 묶어 SSH 로 올린다 (.env, vendor, DB 파일, 로그는 제외)
# - 서버에 .env 가 없으면 deploy/env.production 을 복사하고 APP_KEY 를 만든다
# - composer install --no-dev 후, 이미 세팅된 서버면 migrate + 캐시 갱신까지 한다
# - 최초 1회는 이 스크립트 다음에 서버에서 sudo bash deploy/server-setup.sh 실행
# =============================================================================
set -euo pipefail

cd "$(dirname "$0")/.."
# 접속 대상은 저장소에 올리지 않는 deploy/.server 파일(예: user@192.168.0.10) 또는 SERVER 환경변수로 지정
if [[ -z "${SERVER:-}" && -f deploy/.server ]]; then SERVER="$(tr -d '[:space:]' < deploy/.server)"; fi
SERVER="${SERVER:?deploy/.server 파일에 user@host 를 적거나 SERVER=user@host 로 지정하세요}"
REMOTE_DIR="${REMOTE_DIR:-/home/${SERVER%%@*}/www/creator-admin-demo}"

echo "==> 테스트"
php artisan test --compact

echo "==> 업로드 → ${SERVER}:${REMOTE_DIR}"
tar --exclude=./vendor --exclude=./node_modules --exclude=./.env --exclude=./.git \
    --exclude='./database/*.sqlite' --exclude='./storage/logs/*' --exclude='./storage/framework/sessions/*' \
    --exclude='./storage/framework/views/*' --exclude='./storage/framework/cache/data/*' \
    --exclude='./bootstrap/cache/*.php' --exclude=./.claude \
    -czf - . | ssh "$SERVER" "mkdir -p '$REMOTE_DIR' && tar -xzf - -C '$REMOTE_DIR' --no-same-owner"

echo "==> 서버: 의존성 설치 · 설정"
ssh "$SERVER" bash -s -- "$REMOTE_DIR" <<'REMOTE'
set -euo pipefail
cd "$1"
if [[ ! -f .env ]]; then
    cp deploy/env.production .env
    chmod 640 .env
    echo ".env 생성 (deploy/env.production)"
fi
composer install --no-dev --optimize-autoloader --no-interaction --no-progress 2>&1 | tail -2
grep -qE '^APP_KEY=.+' .env || php artisan key:generate --force
chmod -R ug+rwX storage bootstrap/cache

# server-setup.sh 가 끝난(DB 비밀번호가 있는) 서버면 바로 반영
if grep -qE '^DB_PASSWORD=.+' .env; then
    php artisan migrate --force
    php artisan optimize
    echo "배포 반영 완료"
else
    echo "최초 세팅이 필요합니다:  sudo bash $1/deploy/server-setup.sh"
fi
REMOTE
