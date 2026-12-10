#!/usr/bin/env bash
# Craque do Bolão — atualiza a produção. Rodar na VPS como devuser (dono do código), SEM sudo:
#   cd /var/www/craquedobolao && bash deploy/deploy.sh
# Para pular a confirmação das migrations: bash deploy/deploy.sh --yes
set -euo pipefail

APP_DIR=/var/www/craquedobolao
BRANCH="${DEPLOY_BRANCH:-main}"
cd "$APP_DIR"

echo "==> Código ($BRANCH)"
git fetch --prune origin
git checkout "$BRANCH"
git pull --ff-only origin "$BRANCH"

echo "==> Dependências"
composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction
npm ci --no-audit --no-fund
npm run build

echo "==> Migrations pendentes"
PENDING=$(php artisan migrate:status --pending 2>/dev/null | grep -c "Pending" || true)
if [ "$PENDING" -gt 0 ]; then
    php artisan migrate:status --pending
    if [ "${1:-}" != "--yes" ]; then
        read -r -p "Aplicar $PENDING migration(s)? Faça backup antes (deploy/backup.sh). [s/N] " ok
        [ "$ok" = "s" ] || { echo "Migrations não aplicadas. Deploy interrompido."; exit 1; }
    fi
    php artisan migrate --force
else
    echo "nenhuma"
fi

echo "==> Caches"
php artisan optimize:clear
php artisan optimize          # config, rotas, eventos e views
php artisan storage:link 2>/dev/null || true

echo "==> Reinicia fila e WebSocket (pegam o código novo)"
php artisan queue:restart
php artisan reverb:restart || true

echo "==> Saúde"
curl -fsS -o /dev/null -w "GET /up -> %{http_code}\n" -H "Host: craquedobolao.com.br" http://127.0.0.1/up || echo "AVISO: /up não respondeu 200"
echo "Deploy concluído."
