# Deploy — Craque do Bolão

VPS pessoal (Ubuntu 24.04, compartilhada com outros sites). Já tem tudo instalado:
PHP 8.4-FPM (com pdo_pgsql, redis, pcntl, bcmath, gd, intl), nginx, PostgreSQL, Redis, Supervisor,
certbot, Node 24, Composer. **Nada novo precisa ser instalado.**

Segue o padrão dos outros sites da VPS: código em `/var/www/<site>` com dono `devuser`,
`storage/` com grupo `www-data`, fila e WebSocket no Supervisor como `www-data`, scheduler no cron do `devuser`.

Passos marcados com 🔑 usam `sudo` (você digita a senha). Os demais rodam como `devuser`.

| Peça | Onde |
| --- | --- |
| Código | `/var/www/craquedobolao` (clone do GitHub, branch `main`) |
| Banco | Postgres local, banco e usuário `craquedobolao` (só dono do próprio banco) |
| Redis | DBs 4 e 5, prefixo `craquedobolao_` (outros sites usam 0 e 1) |
| WebSocket | Reverb em `127.0.0.1:8080`, exposto pelo nginx em `wss://craquedobolao.com.br/app` |
| Fila | `queue:work redis --queue=points,rankings,notifications,default` |
| Scheduler | cron do `devuser`, `schedule:run` a cada minuto |
| Backup | `pg_dump` diário às 05:00, 14 dias, em `~/backups/craquedobolao` |

---

## 1. Antes de começar

- [ ] **Revogar a chave antiga da API-Football** (vazou no histórico público).
- [ ] Mesclar o branch `fix/bloqueadores-nucleo` em `main` e enviar ao GitHub (o servidor clona de lá).
- [ ] Token da football-data.org em mãos.
- [ ] (Opcional) Credenciais OAuth do Google e SMTP para "Esqueci a senha".

## 2. DNS no Cloudflare

- `A  craquedobolao.com.br  →  <IP da VPS>` (nuvem laranja/proxy ligada)
- `CNAME  www  →  craquedobolao.com.br` (proxy ligado). Hoje o `www` aponta para um estacionamento de domínio.
- SSL/TLS → modo **Full (strict)**. WebSockets: ligado (padrão).
- Para o certbot emitir o certificado na primeira vez, deixe **"Always Use HTTPS" desligado** até o passo 6
  (ou ponha o registro em "DNS only" só durante a emissão).

## 3. 🔑 Banco de dados

```bash
sudo -u postgres psql <<'SQL'
CREATE ROLE craquedobolao LOGIN PASSWORD 'SENHA_FORTE_AQUI';
CREATE DATABASE craquedobolao OWNER craquedobolao;
REVOKE ALL ON DATABASE craquedobolao FROM PUBLIC;
SQL
```

Guarde a senha só no `.env` e no `~/.pgpass` (passo 8). Não precisa de superusuário.

## 4. Código e configuração (devuser)

```bash
cd /var/www
git clone https://github.com/jrmario99/craquedobolao.git craquedobolao
cd craquedobolao
cp deploy/env.production.example .env
nano .env                                   # preencher senha do banco, token, Reverb etc.
chmod 640 .env
php artisan key:generate
php artisan vapid:generate                  # chaves do push; copie para o .env se o comando só exibir
composer install --no-dev --prefer-dist --optimize-autoloader
npm ci && npm run build
```

Para as chaves do Reverb, gere valores aleatórios (ex.: `openssl rand -hex 16`).

## 5. 🔑 Permissões

```bash
sudo chgrp -R www-data /var/www/craquedobolao/storage /var/www/craquedobolao/bootstrap/cache /var/www/craquedobolao/.env
sudo chmod -R 2775 /var/www/craquedobolao/storage /var/www/craquedobolao/bootstrap/cache
```

## 6. 🔑 nginx + HTTPS

```bash
sudo cp deploy/nginx/craquedobolao.conf /etc/nginx/sites-available/craquedobolao
sudo ln -s /etc/nginx/sites-available/craquedobolao /etc/nginx/sites-enabled/
sudo nginx -t && sudo systemctl reload nginx
sudo certbot --nginx -d craquedobolao.com.br -d www.craquedobolao.com.br
```

Depois do certificado, pode ligar "Always Use HTTPS" no Cloudflare.

## 7. Banco e dados iniciais (devuser)

```bash
php artisan migrate --force
php artisan arena:import-league BSA 2026     # Brasileirão (grátis na football-data)
# outras ligas do plano grátis: PL, PD, SA, BL1, FL1, CL...
php artisan optimize
php artisan storage:link
```

## 8. 🔑 Fila, WebSocket, cron e backup

```bash
sudo cp deploy/supervisor/craquedobolao-*.conf /etc/supervisor/conf.d/
sudo supervisorctl reread && sudo supervisorctl update
sudo supervisorctl status | grep craquedobolao
```

Cron do devuser (`crontab -e`), sem sudo:

```cron
* * * * * cd /var/www/craquedobolao && /usr/bin/php artisan schedule:run >> /dev/null 2>&1
0 5 * * * bash /var/www/craquedobolao/deploy/backup.sh >> /var/www/craquedobolao/storage/logs/backup.log 2>&1
```

`~/.pgpass` do devuser (para o backup), com `chmod 600`:

```text
127.0.0.1:5432:craquedobolao:craquedobolao:SENHA_DO_BANCO
```

## 9. Conferir

- [ ] `https://craquedobolao.com.br/up` responde 200.
- [ ] Cadastro, onboarding e escolha de time funcionam.
- [ ] `/palpites` mostra os jogos do Brasileirão.
- [ ] Console do navegador sem erro de WebSocket (`wss://craquedobolao.com.br/app/...`).
- [ ] `php artisan schedule:list` mostra os 4 agendamentos.
- [ ] `bash deploy/backup.sh` gera um arquivo em `~/backups/craquedobolao`.
- [ ] Link compartilhado no WhatsApp mostra a imagem (og-image).
- [ ] Login com Google (se configurado): URI de redirecionamento cadastrada no Google Cloud.

## Atualizações seguintes

```bash
cd /var/www/craquedobolao && bash deploy/backup.sh && bash deploy/deploy.sh
```

O script puxa `main`, instala dependências, compila o front, **pede confirmação antes de aplicar migrations**,
recria os caches e reinicia fila e WebSocket.

## Problemas comuns

- **502 no site:** `sudo systemctl status php8.4-fpm`; permissões de `storage/` (passo 5).
- **Placar ao vivo não atualiza:** `sudo supervisorctl status craquedobolao-reverb`; `VITE_REVERB_*` no `.env`
  exige `npm run build` de novo.
- **Pontos não calculam:** `sudo supervisorctl status craquedobolao-worker` e `storage/logs/worker.log`.
- **Resultados não chegam:** `php artisan arena:sync-results` na mão; ver `storage/logs/laravel-*.log` (429 = cota).
