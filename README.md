# Craque do Bolão

Plataforma SaaS mobile-first (PWA) de bolão de futebol social entre amigos.
Automação total de resultados via API-Football v3. **Não é aposta com dinheiro real.**

> Documentação completa do produto em [`docs/arena-de-palpites-master.md`](docs/arena-de-palpites-master.md). Deploy em produção: [`docs/DEPLOY.md`](docs/DEPLOY.md).

---

## Stack

| Camada | Tecnologia |
| ------ | ---------- |
| Backend | Laravel 12 + PHP 8.2+ |
| Frontend | Vue.js 3 + Inertia.js |
| Real-time | Laravel Reverb (WebSockets) |
| Banco | PostgreSQL 16 |
| Cache/Filas | Redis 7 |
| CSS | Tailwind CSS 4 |
| Pagamentos | Laravel Cashier + Stripe |
| Auth social | Laravel Socialite (Google + Facebook) |

---

## Pré-requisitos

Certifique-se de ter instalado:

- **PHP** >= 8.2 com extensões: `pdo_pgsql`, `pgsql`, `redis`, `pcntl`, `bcmath`, `gd`
- **Composer** >= 2.x
- **Node.js** >= 20.x + npm >= 10.x
- **PostgreSQL** >= 16
- **Redis** >= 7
- Conta na [API-Football](https://www.api-football.com/) (plano gratuito tem 100 calls/dia)
- (Opcional para pagamentos) Conta no [Stripe](https://stripe.com)

---

## Instalação

### 1. Clonar o repositório

```bash
git clone <url-do-repo> craque-do-bolao
cd craque-do-bolao
```

### 2. Instalar dependências PHP

```bash
composer install
```

### 3. Instalar dependências Node

```bash
npm install
```

### 4. Configurar variáveis de ambiente

```bash
cp .env.example .env
php artisan key:generate
```

Abra o `.env` e preencha as seguintes seções:

```dotenv
APP_NAME="Craque do Bolão"
APP_URL=http://localhost:8000

# Banco de dados (PostgreSQL)
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=craque_do_bolao
DB_USERNAME=postgres
DB_PASSWORD=sua_senha

# Redis
REDIS_HOST=127.0.0.1
REDIS_PORT=6379

# API-Football (https://www.api-football.com/)
API_FOOTBALL_KEY=sua_chave_aqui
API_FOOTBALL_HOST=v3.football.api-sports.io

# Laravel Reverb (WebSockets)
REVERB_APP_ID=seu_app_id
REVERB_APP_KEY=sua_app_key
REVERB_APP_SECRET=seu_app_secret
REVERB_HOST=localhost
REVERB_PORT=8080
REVERB_SCHEME=http

VITE_REVERB_APP_KEY="${REVERB_APP_KEY}"
VITE_REVERB_HOST="${REVERB_HOST}"
VITE_REVERB_PORT="${REVERB_PORT}"
VITE_REVERB_SCHEME="${REVERB_SCHEME}"

# Auth social (opcional)
GOOGLE_CLIENT_ID=
GOOGLE_CLIENT_SECRET=
FACEBOOK_CLIENT_ID=
FACEBOOK_CLIENT_SECRET=

# Stripe (opcional, necessário para plano VIP)
STRIPE_KEY=
STRIPE_SECRET=
STRIPE_WEBHOOK_SECRET=
```

### 5. Criar o banco de dados

```bash
sudo -u postgres createdb craque_do_bolao
```

> Se seu usuário PostgreSQL não usa autenticação por peer/trust, pode ser necessário ajustar o `pg_hba.conf` para usar `md5` ou `scram-sha-256`.

### 6. Executar migrations

```bash
php artisan migrate
```

### 7. Criar link de storage público

```bash
php artisan storage:link
```

---

## Rodando em desenvolvimento

Você precisa de **4 processos** rodando em paralelo (use abas separadas do terminal ou um gerenciador como `tmux`):

**Terminal 1 — Servidor Laravel:**

```bash
php artisan serve
```

**Terminal 2 — Vite (frontend hot-reload):**

```bash
npm run dev
```

**Terminal 3 — Worker de filas:**

```bash
php artisan queue:work --queue=points,rankings,notifications,default
```

**Terminal 4 — Servidor WebSocket (Reverb):**

```bash
php artisan reverb:start
```

Acesse em: [http://localhost:8000](http://localhost:8000)

---

## Sincronização de dados com API-Football

O projeto usa um sistema de Smart Sync em 3 camadas para economizar a cota diária (100 calls/dia).

**Camada 1 — Setup de temporada** (rodar uma vez por temporada/liga):

```bash
# Exemplo: Brasileirão Série A (id 71), temporada 2025
php artisan arena:sync-season 71 2025
```

**Camada 2 — Previsões diárias** (automático via scheduler às 3h, ou manualmente):

```bash
php artisan arena:sync-predictions
```

**Camada 3 — Resultados** (automático a cada 2 min via scheduler; sem jogo em andamento não chama a API):

```bash
php artisan arena:sync-results
```

**IDs das ligas disponíveis:**

| Liga | ID |
| ---- | -- |
| Brasileirão Série A | 71 |
| Brasileirão Série B | 72 |
| Copa do Brasil | 73 |
| Libertadores | 13 |
| Champions League | 2 |
| Premier League | 39 |
| La Liga | 140 |

---

## Testes

Os testes usam um banco PostgreSQL separado, `craque_do_bolao_test` (definido no `phpunit.xml`), que é **apagado e recriado a cada execução**. Crie-o uma vez:

```bash
sudo -u postgres createdb craque_do_bolao_test
```

```bash
# Rodar todos os testes
php artisan test

# Ou com Pest diretamente
./vendor/bin/pest

# Com cobertura
./vendor/bin/pest --coverage
```

---

## Build para produção

```bash
npm run build
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

---

## Scheduler (produção)

Adicione uma entrada no crontab do servidor:

```cron
* * * * * cd /caminho/para/o/projeto && php artisan schedule:run >> /dev/null 2>&1
```

O scheduler executa automaticamente:

- `arena:sync-season` (sem argumentos) — todo dia às 4h (UTC), todas as ligas ativas: datas, remarcações, jogos perdidos
- `arena:sync-predictions` — todo dia às 3h
- `arena:sync-results` — a cada 2 minutos
- `arena:lock-upcoming-guesses` — a cada minuto

---

## Estrutura de pastas relevante

```text
app/
  Console/Commands/     # Commands arena:sync-*, arena:reprocess-*, etc.
  Events/               # MatchFinished, RankingUpdated, GuessLocked
  Http/Controllers/     # Controllers de Pool, Challenge, Ranking, etc.
  Jobs/                 # CalculatePointsJob, UpdateRankingCacheJob, etc.
  Models/               # Eloquent models (Fixture, Pool, Guess, Challenge...)
  Services/
    ApiFootballService.php      # Wrapper da API + controle de cota Redis
    PointsCalculatorService.php # Motor de pontuação configurável
    RankingService.php          # Rankings via Redis Sorted Sets
docs/
  arena-de-palpites-master.md  # Documento mestre do produto
  identidade-visual.md         # Guia de identidade visual
  backlog.md                   # Backlog e roadmap
resources/
  js/Pages/             # Componentes Vue (Inertia pages)
routes/
  web.php               # Rotas web
  channels.php          # Canais Reverb (WebSocket)
  console.php           # Scheduler
```

---

## Variáveis de ambiente obrigatórias

| Variável | Descrição |
| -------- | --------- |
| `DB_DATABASE` | Nome do banco PostgreSQL |
| `DB_USERNAME` / `DB_PASSWORD` | Credenciais do banco |
| `REDIS_HOST` | Endereço do Redis |
| `API_FOOTBALL_KEY` | Chave da API-Football v3 |
| `REVERB_APP_ID/KEY/SECRET` | Credenciais do Reverb (WebSocket) |

---

## Problemas comuns

**Erro de conexão com PostgreSQL:**
Verifique se o serviço está rodando: `sudo systemctl status postgresql`

**Redis não conecta:**
Verifique: `redis-cli ping` — deve retornar `PONG`

**WebSockets não funcionam:**
Confirme que o `php artisan reverb:start` está rodando e que `VITE_REVERB_*` no `.env` batem com as configurações do Reverb.

**Limite de cota da API-Football atingido:**
Verifique o contador no Redis: `redis-cli get api_football:calls_today`
