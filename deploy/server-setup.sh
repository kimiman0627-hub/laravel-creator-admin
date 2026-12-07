#!/usr/bin/env bash
# =============================================================================
# Creator Admin 데모 — 미니PC 서버 세팅 (sudo 가 필요한 부분만 모음)
# 최초 1회. 여러 번 실행해도 안전하다.
#
# 전제: ~/www/creator-admin-demo 에 코드와 .env 가 있고 composer install 이 끝나 있음
#       (deploy/README.md 1단계 — 로컬에서 deploy/push.sh 로 올리면 된다)
#
# 사용법 (서버, 배포 계정):
#   sudo bash ~/www/creator-admin-demo/deploy/server-setup.sh
#
# 하는 일:
#   1. PostgreSQL creator_admin_app/creator_admin 계정·DB 생성 → .env 의 DB_PASSWORD 채움 (비어 있을 때만)
#   2. PHP-FPM 전용 풀 (/run/php/creator-admin.sock, 배포 계정 권한) + www-data ACL
#   3. Nginx 사이트 (127.0.0.1:8084 — 터널만 통과)
#   4. Cloudflare Tunnel 에 demo.krlived.com → localhost:8084 추가
#   5. storage 쓰기 권한
#   6. 마이그레이션 + 데모 데이터 (빈 DB 일 때만) + 설정 캐시
#   7. 크론 등록 — 1분마다 schedule:run (매일 04:00 데모 데이터 초기화)
#   8. 접속 확인
# =============================================================================
set -euo pipefail

APP_USER="${APP_USER:-${SUDO_USER:-kim}}"
APP_DIR="${APP_DIR:-/home/${APP_USER}/www/creator-admin-demo}"
PORT="${PORT:-8084}"
HOSTNAME_PUBLIC="${HOSTNAME_PUBLIC:-demo.krlived.com}"
CF_CONFIG="/etc/cloudflared/config.yml"
DB_NAME="${DB_NAME:-creator_admin}"
DB_USER="${DB_USER:-creator_admin_app}"
POOL_NAME="creator-admin"
PHP_SOCK="/run/php/${POOL_NAME}.sock"
ENV_FILE="$APP_DIR/.env"

log() { echo -e "\n\033[1;32m==> $*\033[0m"; }
as_app() { sudo -u "$APP_USER" -H bash -lc "cd '$APP_DIR' && $*"; }

[[ $EUID -eq 0 ]] || { echo "sudo 로 실행하세요: sudo bash $0"; exit 1; }
[[ -f "$ENV_FILE" ]] || { echo "$ENV_FILE 가 없습니다. deploy/README.md 1단계를 먼저 하세요."; exit 1; }
[[ -d "$APP_DIR/vendor" ]] || { echo "composer install 이 안 됐습니다. deploy/README.md 1단계를 먼저 하세요."; exit 1; }

# 포트 충돌 방지: 다른 서비스가 이미 쓰고 있으면 중단
if ss -ltn "sport = :${PORT}" | grep -q LISTEN && [[ ! -f /etc/nginx/sites-available/${POOL_NAME} ]]; then
    echo "포트 ${PORT} 를 이미 다른 서비스가 사용 중입니다. PORT=8085 처럼 지정해서 다시 실행하세요."; exit 1
fi

PHP_VER="$(php -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;')"
[[ -d "/etc/php/${PHP_VER}/fpm/pool.d" ]] || { echo "php${PHP_VER}-fpm 이 없습니다."; exit 1; }
php -m | grep -qi '^pdo_pgsql$' || { echo "php${PHP_VER}-pgsql 확장이 없습니다."; exit 1; }

# -----------------------------------------------------------------------------
log "1. PostgreSQL 계정/DB (${DB_USER}/${DB_NAME})"
CUR_PASS="$(grep -E '^DB_PASSWORD=' "$ENV_FILE" | cut -d= -f2- || true)"
if [[ -z "$CUR_PASS" ]]; then
    DB_PASS="$(openssl rand -hex 24)"
    if sudo -u postgres psql -tAc "SELECT 1 FROM pg_roles WHERE rolname='${DB_USER}'" | grep -q 1; then
        sudo -u postgres psql -v ON_ERROR_STOP=1 -c "ALTER ROLE ${DB_USER} WITH LOGIN PASSWORD '${DB_PASS}'" >/dev/null
    else
        sudo -u postgres psql -v ON_ERROR_STOP=1 -c "CREATE ROLE ${DB_USER} LOGIN PASSWORD '${DB_PASS}'" >/dev/null
    fi
    sed -i -E "s|^DB_PASSWORD=.*|DB_PASSWORD=${DB_PASS}|" "$ENV_FILE"
    echo "DB 비밀번호 생성 → .env 에 저장 (화면에 표시하지 않음)"
else
    echo ".env 에 DB_PASSWORD 가 이미 있음 (유지)"
fi

sudo -u postgres psql -tAc "SELECT 1 FROM pg_database WHERE datname='${DB_NAME}'" | grep -q 1 \
    || sudo -u postgres createdb -O "$DB_USER" -E UTF8 "$DB_NAME"

# PostgreSQL 15+ 는 public 스키마 CREATE 권한이 회수돼 있어 소유권을 넘겨야 마이그레이션이 된다
sudo -u postgres psql -d "$DB_NAME" -v ON_ERROR_STOP=1 -c "GRANT ALL ON SCHEMA public TO ${DB_USER}" >/dev/null
sudo -u postgres psql -d "$DB_NAME" -v ON_ERROR_STOP=1 -c "ALTER SCHEMA public OWNER TO ${DB_USER}" >/dev/null

sed -i -E "s|^DB_DATABASE=.*|DB_DATABASE=${DB_NAME}|; s|^DB_USERNAME=.*|DB_USERNAME=${DB_USER}|" "$ENV_FILE"
chmod 640 "$ENV_FILE"

# -----------------------------------------------------------------------------
log "2. PHP-FPM 전용 풀 (${POOL_NAME}, ${APP_USER} 권한)"
cat > "/etc/php/${PHP_VER}/fpm/pool.d/${POOL_NAME}.conf" <<POOL
[${POOL_NAME}]
user = ${APP_USER}
group = ${APP_USER}
listen = ${PHP_SOCK}
listen.owner = www-data
listen.group = www-data
listen.mode = 0660
pm = ondemand
pm.max_children = 6
pm.process_idle_timeout = 30s
pm.max_requests = 500
php_admin_value[memory_limit] = 256M
php_admin_value[max_execution_time] = 60
php_admin_value[upload_max_filesize] = 2M
php_admin_value[post_max_size] = 2M
php_admin_value[date.timezone] = Asia/Seoul
php_admin_value[expose_php] = Off
php_admin_flag[display_errors] = off
php_admin_value[session.use_strict_mode] = 1
POOL
php-fpm${PHP_VER} -t
systemctl reload "php${PHP_VER}-fpm" || systemctl restart "php${PHP_VER}-fpm"

# nginx(www-data)가 public/ 만 읽을 수 있도록 ACL (.env 등 나머지는 못 읽음)
setfacl -m u:www-data:x "/home/${APP_USER}" "$(dirname "$APP_DIR")"
setfacl -m u:www-data:rX "$APP_DIR"
setfacl -R -m u:www-data:rX -m d:u:www-data:rX "$APP_DIR/public"

# -----------------------------------------------------------------------------
log "3. Nginx (127.0.0.1:${PORT})"
sed -e "s|__APP_DIR__|${APP_DIR}|g" -e "s|__PORT__|${PORT}|g" -e "s|__PHP_SOCK__|${PHP_SOCK}|g" \
    "$APP_DIR/deploy/nginx/creator-admin.conf" > "/etc/nginx/sites-available/${POOL_NAME}"
ln -sf "/etc/nginx/sites-available/${POOL_NAME}" "/etc/nginx/sites-enabled/${POOL_NAME}"
nginx -t
systemctl reload nginx

# -----------------------------------------------------------------------------
log "4. Cloudflare Tunnel 에 ${HOSTNAME_PUBLIC} 추가"
[[ -f "$CF_CONFIG" ]] || { echo "$CF_CONFIG 가 없습니다."; exit 1; }
TUNNEL_ID="$(awk '/^tunnel:/ {print $2; exit}' "$CF_CONFIG")"
if grep -qE "hostname: *${HOSTNAME_PUBLIC//./\\.} *$" "$CF_CONFIG"; then
    echo "이미 ingress 에 있음"
else
    cp "$CF_CONFIG" "${CF_CONFIG}.bak-$(date +%Y%m%d%H%M%S)"
    # 마지막 catch-all(http_status:404) 바로 앞에 삽입
    awk -v h="$HOSTNAME_PUBLIC" -v p="$PORT" '
        /^[[:space:]]*- service: http_status:404/ && !done {
            print "  - hostname: " h; print "    service: http://localhost:" p; done=1
        }
        { print }' "$CF_CONFIG" > /tmp/cf-config-creator-admin.yml
    mv /tmp/cf-config-creator-admin.yml "$CF_CONFIG"
    chmod 644 "$CF_CONFIG"
fi
cloudflared tunnel --config "$CF_CONFIG" ingress validate
systemctl restart cloudflared

# DNS 는 대시보드에서 직접 추가한다.
# (`cloudflared tunnel route dns` 는 ~/.cloudflared/cert.pem 의 zone 기준으로 만들어져
#  cert.pem 이 다른 도메인용이면 잘못된 레코드가 생긴다)
echo "Cloudflare 대시보드 → krlived.com → DNS → Add record:"
echo "  Type CNAME / Name ${HOSTNAME_PUBLIC%%.*} / Target ${TUNNEL_ID}.cfargotunnel.com / Proxy 켜기(주황 구름)"

# -----------------------------------------------------------------------------
log "5. storage 쓰기 권한"
chown -R "${APP_USER}:${APP_USER}" "$APP_DIR/storage" "$APP_DIR/bootstrap/cache"
chmod -R ug+rwX "$APP_DIR/storage" "$APP_DIR/bootstrap/cache"

# -----------------------------------------------------------------------------
log "6. 마이그레이션 + 데모 데이터"
as_app "php artisan config:clear"
grep -qE '^APP_KEY=.+' "$ENV_FILE" || as_app "php artisan key:generate --force"
as_app "php artisan migrate --force"
if [[ "$(as_app "php artisan tinker --execute='echo App\\Models\\User::count();'" | tail -1)" == "0" ]]; then
    as_app "php artisan demo:reset"
else
    echo "데이터가 이미 있음 (유지)"
fi
as_app "php artisan optimize"

# -----------------------------------------------------------------------------
log "7. 크론 (1분마다 schedule:run → 매일 04:00 demo:reset)"
CRON_LINE="* * * * * cd ${APP_DIR} && php artisan schedule:run >> /dev/null 2>&1"
if sudo -u "$APP_USER" crontab -l 2>/dev/null | grep -qF "cd ${APP_DIR} && php artisan schedule:run"; then
    echo "이미 등록돼 있음"
else
    { sudo -u "$APP_USER" crontab -l 2>/dev/null || true; echo "$CRON_LINE"; } | sudo -u "$APP_USER" crontab -
    echo "등록: $CRON_LINE"
fi

# -----------------------------------------------------------------------------
log "8. 접속 확인"
sleep 3
echo "  로컬  http://127.0.0.1:${PORT}/login  →  HTTP $(curl -s -o /dev/null -w '%{http_code}' "http://127.0.0.1:${PORT}/login")"
echo "  외부  https://${HOSTNAME_PUBLIC}/login  →  HTTP $(curl -s -o /dev/null -w '%{http_code}' --max-time 20 "https://${HOSTNAME_PUBLIC}/login" || true)"
echo
echo "외부가 000/5xx 면 DNS CNAME 을 아직 안 넣었거나 전파 중이다. 1~2분 뒤 다시:"
echo "  curl -I https://${HOSTNAME_PUBLIC}/login"
