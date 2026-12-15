#!/usr/bin/env bash
# ==============================================================================
# YetAnotherPress かんたん自動インストーラー (Ubuntu / Debian / Rocky / Alma)
# デザイナー・個人ブロガー向け：質問に2つ答えるだけで HTTPS ブログが完成します
# ==============================================================================
set -euo pipefail

INSTALL_DIR="${YAP_INSTALL_DIR:-/opt/yetanotherpress}"
IMAGE_NAME="${YAP_IMAGE:-ghcr.io/nl-tech-works/yetanotherpress:latest}"

echo ""
echo "============================================================"
echo "  YetAnotherPress かんたんセットアップウィザード"
echo "  Security-First & No-Code Visual Blog CMS"
echo "============================================================"
echo ""

if [ "$(id -u)" -ne 0 ]; then
    echo "[エラー] root 権限（sudo bash install.sh）で実行してください。"
    exit 1
fi

# 1. 対話式で2項目だけ入力
read -rp "1) ブログのドメイン名を入力してください (例: blog.example.com): " DOMAIN
DOMAIN="$(echo "$DOMAIN" | tr -d '[:space:]')"
if [ -z "$DOMAIN" ]; then
    echo "[エラー] ドメイン名が空です。"
    exit 1
fi

read -rp "2) 管理者メールアドレスを入力してください (例: admin@${DOMAIN}): " ADMIN_EMAIL
ADMIN_EMAIL="$(echo "$ADMIN_EMAIL" | tr -d '[:space:]')"
ADMIN_EMAIL="${ADMIN_EMAIL:-admin@${DOMAIN}}"

# 2. 低メモリ環境なら自動で 2GB Swap を作成
MEM_MB=$(awk '/MemTotal/ {print int($2/1024)}' /proc/meminfo)
if [ "$MEM_MB" -lt 2500 ] && [ ! -f /swapfile ] && [ "$(swapon --show | wc -l)" -eq 0 ]; then
    echo "[1/4] メモリ保護のため 2GB Swap ファイルを作成しています..."
    fallocate -l 2G /swapfile
    chmod 600 /swapfile
    mkswap /swapfile >/dev/null
    swapon /swapfile
    grep -q '/swapfile' /etc/fstab || echo '/swapfile none swap sw 0 0' >> /etc/fstab
fi

# 3. Docker & Docker Compose 自動導入
if ! command -v docker >/dev/null 2>&1; then
    echo "[2/4] Docker Engine & Docker Compose を自動インストールしています..."
    curl -fsSL https://get.docker.com | sh
    systemctl enable --now docker
else
    echo "[2/4] Docker はすでにインストール済みです ($(docker --version))"
fi

# firewalld / ufw が有効なら 80/443 を開放
if command -v firewall-cmd >/dev/null 2>&1 && systemctl is-active --quiet firewalld; then
    firewall-cmd --permanent --add-service=http >/dev/null 2>&1 || true
    firewall-cmd --permanent --add-service=https >/dev/null 2>&1 || true
    firewall-cmd --reload >/dev/null 2>&1 || true
elif command -v ufw >/dev/null 2>&1 && ufw status | grep -q "Status: active"; then
    ufw allow 80/tcp >/dev/null 2>&1 || true
    ufw allow 443/tcp >/dev/null 2>&1 || true
fi

# 4. 強固なランダム認証情報と秘密の管理URLを自動生成
echo "[3/4] 設定ファイルと安全なパスワードを自動生成しています..."
mkdir -p "$INSTALL_DIR"
cd "$INSTALL_DIR"

rand_hex() {
    if command -v openssl >/dev/null 2>&1; then
        openssl rand -hex "$1"
    else
        head -c "$1" /dev/urandom | od -An -tx1 | tr -d ' \n'
    fi
}

DB_ROOT_PASS="$(rand_hex 20)"
DB_PASS="$(rand_hex 20)"
ADMIN_PASS="Yap-$(rand_hex 8)"
ADMIN_PATH="console-$(rand_hex 4)"

cat << EOF > "${INSTALL_DIR}/.env"
DOMAIN=${DOMAIN}
ADMIN_PATH=${ADMIN_PATH}
DB_ROOT_PASSWORD=${DB_ROOT_PASS}
DB_DATABASE=yetanotherpress
DB_USERNAME=yetanotherpress
DB_PASSWORD=${DB_PASS}
INITIAL_ADMIN_EMAIL=${ADMIN_EMAIL}
INITIAL_ADMIN_PASSWORD=${ADMIN_PASS}
EOF
chmod 600 "${INSTALL_DIR}/.env"

cat << EOF > "${INSTALL_DIR}/compose.yaml"
services:
  caddy:
    image: caddy:2-alpine
    container_name: yetanotherpress-caddy
    restart: unless-stopped
    ports:
      - "80:80"
      - "443:443"
      - "443:443/udp"
    command: caddy reverse-proxy --from https://\${DOMAIN} --to http://app:80
    volumes:
      - caddy_data:/data
      - caddy_config:/config
    depends_on:
      - app
    networks:
      - yap-net

  app:
    image: ${IMAGE_NAME}
    container_name: yetanotherpress-app
    restart: unless-stopped
    environment:
      APP_NAME: YetAnotherPress
      APP_ENV: production
      APP_DEBUG: "false"
      APP_URL: https://\${DOMAIN}
      ADMIN_PATH: \${ADMIN_PATH}
      DB_CONNECTION: mysql
      DB_HOST: db
      DB_PORT: 3306
      DB_DATABASE: \${DB_DATABASE}
      DB_USERNAME: \${DB_USERNAME}
      DB_PASSWORD: \${DB_PASSWORD}
      SESSION_DRIVER: database
      SESSION_SECURE_COOKIE: "true"
      SESSION_HTTP_ONLY: "true"
      SESSION_SAME_SITE: lax
      CACHE_STORE: database
      QUEUE_CONNECTION: database
      INITIAL_ADMIN_EMAIL: \${INITIAL_ADMIN_EMAIL}
      INITIAL_ADMIN_PASSWORD: \${INITIAL_ADMIN_PASSWORD}
      TZ: Asia/Tokyo
    volumes:
      - app_storage:/var/www/html/storage/app
    depends_on:
      db:
        condition: service_healthy
    networks:
      - yap-net

  db:
    image: mariadb:11
    container_name: yetanotherpress-db
    restart: unless-stopped
    environment:
      MARIADB_ROOT_PASSWORD: \${DB_ROOT_PASSWORD}
      MARIADB_DATABASE: \${DB_DATABASE}
      MARIADB_USER: \${DB_USERNAME}
      MARIADB_PASSWORD: \${DB_PASSWORD}
      TZ: Asia/Tokyo
    volumes:
      - db_data:/var/lib/mysql
    healthcheck:
      test: ["CMD", "healthcheck.sh", "--connect", "--innodb_initialized"]
      interval: 10s
      timeout: 5s
      retries: 10
    networks:
      - yap-net

volumes:
  caddy_data:
  caddy_config:
  app_storage:
  db_data:

networks:
  yap-net:
    driver: bridge
EOF

# 5. 起動
echo "[4/4] YetAnotherPress を起動しています（初回はイメージ取得に1〜2分かかります）..."
docker compose up -d

echo ""
echo "============================================================"
echo "  セットアップ完了！"
echo "============================================================"
echo "  公開ブログ URL : https://${DOMAIN}/"
echo "  管理画面 URL   : https://${DOMAIN}/${ADMIN_PATH}/login"
echo "  メールアドレス : ${ADMIN_EMAIL}"
echo "  初期パスワード : ${ADMIN_PASS}"
echo "============================================================"
echo "  ※ SSL 証明書（Let's Encrypt）は自動で取得・更新されます。"
echo "  ※ ログイン後、左メニュー「2段階認証 (2FA)」の有効化を推奨します。"
echo "  ※ このログイン情報は必ず安全な場所へ控えてください。"
echo ""
