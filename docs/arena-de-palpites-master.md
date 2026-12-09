# Craque do Bolão — Documento Mestre do Projeto
> **Versão:** 1.1 | **Domínio:** craquedobolao.com.br | **Status:** Pronto para Desenvolvimento | **Stack:** Laravel 11 + Vue.js 3 + Inertia.js + PWA

---

## Índice
1. [Visão Geral e Missão](#1-visão-geral-e-missão)
2. [Stack Tecnológico](#2-stack-tecnológico)
3. [Arquitetura do Sistema](#3-arquitetura-do-sistema)
4. [Schema do Banco de Dados](#4-schema-do-banco-de-dados)
5. [Regras de Negócio](#5-regras-de-negócio)
6. [Estratégia de API (Smart Sync)](#6-estratégia-de-api-smart-sync)
7. [Histórias de Usuário](#7-histórias-de-usuário)
8. [Backlog Completo](#8-backlog-completo)
9. [Roadmap de Sprints](#9-roadmap-de-sprints)
10. [Critérios de Aceite Globais](#10-critérios-de-aceite-globais)
11. [Variáveis de Ambiente e Configuração](#11-variáveis-de-ambiente-e-configuração)

---

## 1. Visão Geral e Missão

### 1.1 Declaração de Missão
O **Craque do Bolão** é uma plataforma SaaS mobile-first (PWA) projetada para democratizar e automatizar a gestão de bolões de futebol e duelos diretos (X1). **Não é uma plataforma de apostas com dinheiro real.** O foco é competição social entre amigos, com automação total de resultados via integração com a API-Football v3.

### 1.2 Proposta de Valor
- **Baixo Custo Operacional:** Gestão rigorosa de chamadas de API (limite de 100/dia) com estratégia de cache em 3 camadas.
- **Alta Retenção:** Gamificação via rankings em tempo real, notificações push, duelos X1 e histórico de rivalidade H2H.
- **Monetização Escalável:** Modelo Freemium com plano VIP via Stripe (Laravel Cashier).
- **Performance iGaming:** Carregamento < 1.5s em conexões 4G via cache Redis e JSON estático.

### 1.3 Público-Alvo
- Torcedores engajados e grupos de amigos
- Organizadores de bolões corporativos
- Comunidades de apostadores casuais (sem dinheiro real)

### 1.4 Diferenciais Competitivos
- Automação total — zero curadoria manual de resultados
- Sistema de Duelos X1 com histórico Head-to-Head
- Modos de Jogo configuráveis (Clássico, Atirador, Retranqueiro)
- Mecânica Coringa (dobra pontos 1x por rodada)
- Palpites de longo prazo com Trava de 25%
- PWA com instalação nativa e notificações push

### 1.5 Ligas Suportadas no MVP
O sistema é multi-liga por arquitetura. O MVP suportará qualquer liga disponível na API-Football v3, incluindo mas não se limitando a:
- Brasileirão Série A (ID: 71)
- Brasileirão Série B (ID: 72)
- Copa do Brasil (ID: 73)
- Libertadores (ID: 13)
- Champions League (ID: 2)
- Premier League (ID: 39)
- La Liga (ID: 140)
- Série A Italiana (ID: 135)
- Ligue 1 (ID: 61)

> **Nota de Implementação:** A seleção de ligas ativas é feita via painel admin, não hardcoded. O `league_id` vem da API-Football.

---

## 2. Stack Tecnológico

### 2.1 Tabela de Stack

| Camada | Tecnologia | Versão | Papel |
|--------|-----------|--------|-------|
| Backend | Laravel | 11.x | API core, Jobs, Scheduler, Billing |
| Frontend | Vue.js | 3.x | Reatividade e componentes UI |
| Bridge SPA | Inertia.js | 1.x | SPA sem API REST desacoplada |
| Real-time | Laravel Reverb | 1.x | WebSockets nativos para live scores |
| Banco de Dados | PostgreSQL | 16.x | Armazenamento relacional + JSONB |
| Cache | Redis | 7.x | Rankings, sessões, rodadas cacheadas |
| CSS | Tailwind CSS | 3.x | Utility-first, Mobile-First |
| Mobile | PWA | — | Service Workers + Manifest |
| Pagamentos | Laravel Cashier (Stripe) | 15.x | Assinaturas VIP |
| Auth Social | Laravel Socialite | 5.x | Login Google e Facebook |
| Filas | Laravel Queues + Redis | — | Processamento assíncrono de pontos |

### 2.2 Justificativa das Escolhas

**Laravel + Inertia.js (Monolito SPA):** Um único projeto, um único deploy. O Inertia.js elimina a necessidade de gerenciar autenticação via tokens JWT e CORS entre projetos separados. O Laravel controla rotas e estado, o Vue 3 cuida da reatividade — máxima produtividade para quem conhece ambos.

**PostgreSQL sobre MySQL:** O campo `probabilities (JSONB)` será indexado com GIN para consultas rápidas. O PostgreSQL oferece suporte nativo a operadores JSONB superiores ao MySQL para este caso de uso.

**PWA sobre Capacitor:** Para MVP, o PWA entrega 90% da experiência nativa (instalação, notificações push, modo offline) sem burocracia de App Store. Capacitor pode ser adicionado na v2 se necessário.

**Redis como Source of Truth para Rankings:** O Reverb lê rankings do Redis, não do banco relacional. Isso evita sobrecarga do PostgreSQL durante picos de tráfego (gols, apito final).

---

## 3. Arquitetura do Sistema

### 3.1 Diagrama de Fluxo Geral

```
┌─────────────────────────────────────────────────────────┐
│                    CLIENTE (PWA)                        │
│  Vue.js 3 + Inertia.js + Tailwind CSS                   │
│  Service Worker (cache offline) + Web Push API          │
└───────────────┬─────────────────────────────────────────┘
                │ HTTPS + WebSockets
┌───────────────▼─────────────────────────────────────────┐
│                  BACKEND (Laravel 11)                    │
│                                                         │
│  ┌─────────────┐  ┌──────────────┐  ┌───────────────┐  │
│  │  Controllers │  │  Jobs/Queues │  │   Scheduler   │  │
│  │  (Inertia)  │  │  (Redis Bus) │  │  (Sync API)   │  │
│  └─────────────┘  └──────────────┘  └───────────────┘  │
│                                                         │
│  ┌─────────────────────────────────────────────────┐    │
│  │            Laravel Reverb (WebSockets)           │    │
│  │  Channels: fixture.{id}, pool.{id}, ranking.{id}│    │
│  └─────────────────────────────────────────────────┘    │
└───────────┬──────────────────┬──────────────────────────┘
            │                  │
┌───────────▼──────┐  ┌────────▼────────┐
│   PostgreSQL 16  │  │     Redis 7     │
│  (Source of Truth│  │  (Rankings,     │
│   para dados     │  │   Sessions,     │
│   históricos)    │  │   Job Queue,    │
│                  │  │   Round Cache)  │
└──────────────────┘  └────────────────-┘
            │
┌───────────▼──────────────────────────────────────────────┐
│              API-Football v3 (Externa)                    │
│  /fixtures | /predictions | /leagues | /standings         │
│  Limite: 100 chamadas/dia — gerenciado pelo Smart Sync    │
└──────────────────────────────────────────────────────────┘
```

### 3.2 Estrutura de Diretórios do Projeto

```
craque-do-bolao/
├── app/
│   ├── Console/
│   │   └── Commands/
│   │       ├── SyncSeasonFixtures.php      # Setup semestral
│   │       ├── SyncDailyPredictions.php    # Probabilidades VIP
│   │       └── SyncMatchResults.php        # Resultados FT (30min)
│   ├── Events/
│   │   ├── MatchFinished.php
│   │   ├── RankingUpdated.php
│   │   └── GuessLocked.php
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Auth/
│   │   │   │   └── SocialiteController.php
│   │   │   ├── DashboardController.php
│   │   │   ├── FixtureController.php
│   │   │   ├── GuessController.php
│   │   │   ├── PoolController.php
│   │   │   ├── ChallengeController.php
│   │   │   ├── RankingController.php
│   │   │   └── VipController.php
│   │   └── Middleware/
│   │       ├── RequireTeamSelection.php
│   │       └── EnsureGuessIsNotLocked.php
│   ├── Jobs/
│   │   ├── CalculatePointsJob.php
│   │   ├── UpdateRankingCacheJob.php
│   │   └── SendPushNotificationJob.php
│   ├── Listeners/
│   │   └── CalculatePoints.php
│   ├── Models/
│   │   ├── User.php
│   │   ├── Fixture.php
│   │   ├── League.php
│   │   ├── Team.php
│   │   ├── Guess.php
│   │   ├── Pool.php
│   │   ├── PoolMember.php
│   │   └── Challenge.php
│   └── Services/
│       ├── ApiFootballService.php          # Wrapper da API-Football
│       ├── PointsCalculatorService.php     # Motor de pontuação
│       ├── RankingService.php              # Gestão de rankings Redis
│       └── SmartSyncService.php            # Orquestrador das 3 camadas
├── database/
│   └── migrations/
│       ├── create_leagues_table.php
│       ├── create_teams_table.php
│       ├── create_fixtures_table.php
│       ├── add_fields_to_users_table.php
│       ├── create_guesses_table.php
│       ├── create_pools_table.php
│       ├── create_pool_members_table.php
│       └── create_challenges_table.php
├── resources/
│   └── js/
│       ├── Pages/
│       │   ├── Auth/
│       │   │   └── Login.vue
│       │   ├── Onboarding/
│       │   │   └── TeamSelection.vue
│       │   ├── Dashboard/
│       │   │   └── Index.vue
│       │   ├── Pools/
│       │   │   ├── Index.vue
│       │   │   ├── Show.vue
│       │   │   └── Create.vue
│       │   ├── Rankings/
│       │   │   └── Show.vue
│       │   ├── Challenges/
│       │   │   ├── Index.vue
│       │   │   └── Show.vue
│       │   └── Profile/
│       │       └── Show.vue
│       └── Components/
│           ├── MatchCard.vue               # Card de jogo com autosave
│           ├── HotTipBadge.vue             # Selo VIP
│           ├── RankingTable.vue            # Ranking com tendências
│           ├── LiveScoreBadge.vue          # Placar ao vivo
│           ├── BottomNav.vue               # Navegação mobile
│           └── ToastNotification.vue
└── routes/
    ├── web.php
    └── channels.php                        # Canais Reverb
```

### 3.3 Canais WebSocket (Laravel Reverb)

```php
// routes/channels.php

// Canal de placar ao vivo por partida
Broadcast::channel('fixture.{fixtureId}', function ($user, $fixtureId) {
    return true; // público para leitura
});

// Canal de ranking por bolão
Broadcast::channel('pool.{poolId}', function ($user, $poolId) {
    return PoolMember::where('pool_id', $poolId)
                     ->where('user_id', $user->id)
                     ->exists();
});

// Canal de notificações pessoais
Broadcast::channel('user.{userId}', function ($user, $userId) {
    return (int) $user->id === (int) $userId;
});
```

---

## 4. Schema do Banco de Dados

### 4.1 Migrations Completas

#### leagues
```php
Schema::create('leagues', function (Blueprint $table) {
    $table->id();
    $table->integer('api_id')->unique();
    $table->string('name');
    $table->string('country')->nullable();
    $table->string('logo_url')->nullable();
    $table->string('type')->default('League'); // League ou Cup
    $table->boolean('is_active')->default(false);
    $table->integer('current_season')->nullable();
    $table->timestamps();
});
```

#### teams
```php
Schema::create('teams', function (Blueprint $table) {
    $table->id();
    $table->integer('api_id')->unique();
    $table->string('name');
    $table->string('logo_url')->nullable();
    $table->string('country')->nullable();
    $table->timestamps();
});
```

#### fixtures
```php
Schema::create('fixtures', function (Blueprint $table) {
    $table->id();
    $table->integer('api_id')->unique();       // ID da API-Football
    $table->foreignId('league_id')->constrained();
    $table->string('season');                   // Ex: "2025"
    $table->string('round');                    // Ex: "Regular Season - 15"
    $table->dateTime('date');
    $table->string('timezone')->default('UTC');

    // Times (desnormalizado para performance — evita JOINs)
    $table->integer('home_team_api_id');
    $table->string('home_team_name');
    $table->string('home_team_logo')->nullable();
    $table->integer('away_team_api_id');
    $table->string('away_team_name');
    $table->string('away_team_logo')->nullable();

    // Placar
    $table->integer('home_score')->nullable();
    $table->integer('away_score')->nullable();
    $table->integer('home_score_ht')->nullable(); // Intervalo
    $table->integer('away_score_ht')->nullable();

    // Status: NS (Not Started), LIVE, HT, FT, CANC, PST (Postponed)
    $table->string('status')->default('NS');
    $table->integer('elapsed_minutes')->nullable(); // Minuto do jogo ao vivo

    // Inteligência VIP
    $table->boolean('is_hot')->default(false);
    $table->jsonb('probabilities')->nullable();
    // Ex: {"home": 72, "draw": 18, "away": 10}

    // Controle de processamento
    $table->boolean('points_processed')->default(false);
    $table->timestamp('points_processed_at')->nullable();

    $table->timestamps();

    // Índices para performance
    $table->index(['league_id', 'round']);
    $table->index(['status', 'date']);
    $table->index('date');
});
```

#### users (extensão da migration padrão do Laravel)
```php
Schema::table('users', function (Blueprint $table) {
    $table->string('handle')->unique()->nullable(); // @joao_palpites
    $table->string('provider')->nullable();         // google, facebook
    $table->string('provider_id')->nullable();
    $table->string('avatar_url')->nullable();
    $table->foreignId('favorite_team_id')
          ->nullable()
          ->constrained('teams');
    $table->boolean('is_vip')->default(false);
    $table->timestamp('vip_expires_at')->nullable();

    // Stats X1 (desnormalizado para exibição rápida no perfil)
    $table->integer('x1_wins')->default(0);
    $table->integer('x1_losses')->default(0);
    $table->integer('x1_draws')->default(0);
    $table->integer('x1_streak')->default(0);  // Sequência atual de vitórias

    // Push Notifications
    $table->text('push_subscription')->nullable(); // JSON do Web Push
});
```

#### guesses
```php
Schema::create('guesses', function (Blueprint $table) {
    $table->id();
    $table->foreignId('user_id')->constrained()->cascadeOnDelete();
    $table->foreignId('fixture_id')->constrained()->cascadeOnDelete();
    $table->foreignId('pool_id')->nullable()->constrained()->nullOnDelete();

    $table->integer('home_guess');
    $table->integer('away_guess');
    $table->integer('points_earned')->default(0);

    // Transparência do cálculo
    $table->jsonb('points_breakdown')->nullable();
    // Ex: {"base": 7, "joker_multiplier": 2, "round_weight": 1.5, "total": 21}

    $table->boolean('is_joker')->default(false); // Coringa ativado?
    $table->boolean('is_locked')->default(false); // Travado (5min antes)

    $table->timestamp('locked_at')->nullable();
    $table->timestamps();

    // Unicidade: 1 palpite por usuário por partida por bolão
    $table->unique(['user_id', 'fixture_id', 'pool_id']);
    $table->index(['fixture_id', 'pool_id']);
});
```

#### pools
```php
Schema::create('pools', function (Blueprint $table) {
    $table->id();
    $table->string('name');
    $table->text('description')->nullable();
    $table->foreignId('owner_id')->constrained('users');
    $table->foreignId('league_id')->constrained();
    $table->string('season');

    // Configuração JSON — permite regras customizadas por bolão
    $table->jsonb('settings');
    /*
    Exemplo de settings:
    {
        "scoring": {
            "exact_score": 10,
            "winner_plus_diff": 7,
            "winner_only": 5,
            "draw_not_exact": 4,
            "wrong": 0
        },
        "game_mode": "classic",     // classic | shooter | retranqueiro
        "max_members": 10,           // null = ilimitado (VIP)
        "joker_enabled": true,
        "long_term_bets_enabled": false,
        "round_weight_enabled": false,
        "round_weight_start": 30,   // A partir de qual rodada aplica peso
        "round_weight_multiplier": 1.5
    }
    */

    $table->string('invite_code')->unique();
    $table->boolean('is_public')->default(false);
    $table->boolean('is_active')->default(true);
    $table->timestamps();
});
```

#### pool_members
```php
Schema::create('pool_members', function (Blueprint $table) {
    $table->id();
    $table->foreignId('pool_id')->constrained()->cascadeOnDelete();
    $table->foreignId('user_id')->constrained()->cascadeOnDelete();
    $table->integer('total_points')->default(0);
    $table->integer('previous_rank')->nullable();  // Para indicadores ⬆️⬇️
    $table->integer('current_rank')->nullable();
    $table->timestamp('joined_at')->useCurrent();
    $table->timestamps();

    $table->unique(['pool_id', 'user_id']);
    $table->index(['pool_id', 'total_points']); // Para ranking rápido
});
```

#### challenges
```php
Schema::create('challenges', function (Blueprint $table) {
    $table->id();
    $table->foreignId('challenger_id')->constrained('users');
    $table->foreignId('challenged_id')->constrained('users');
    $table->foreignId('fixture_id')->constrained();
    $table->foreignId('pool_id')->nullable()->constrained();

    // Status: pending | accepted | declined | completed | cancelled
    $table->string('status')->default('pending');
    $table->string('terms')->nullable();  // "Vale uma cerveja"

    $table->foreignId('winner_id')->nullable()->constrained('users');
    $table->timestamp('accepted_at')->nullable();
    $table->timestamp('completed_at')->nullable();
    $table->timestamps();

    // Índice para histórico H2H
    $table->index(['challenger_id', 'challenged_id']);
});
```

### 4.2 Relacionamentos Eloquent (Resumo)

```
User
  hasMany → Guesses
  hasMany → Pools (owner)
  belongsToMany → Pools (via pool_members)
  hasMany → Challenges (challenger / challenged)
  belongsTo → Team (favorite_team)

Fixture
  belongsTo → League
  hasMany → Guesses
  hasMany → Challenges

Pool
  belongsTo → User (owner)
  belongsTo → League
  belongsToMany → Users (via pool_members)
  hasMany → Guesses

Guess
  belongsTo → User
  belongsTo → Fixture
  belongsTo → Pool (nullable)
```

---

## 5. Regras de Negócio

### 5.1 Motor de Pontuação

O motor é **configurável por bolão** via campo `settings.scoring` na tabela `pools`. A tabela abaixo representa os valores padrão:

| Resultado | Pontos | Critério |
|-----------|--------|----------|
| Placar Exato | 10 pts | Acertou home e away exatamente (ex: apostou 2x1, final 2x1) |
| Vencedor + Saldo | 7 pts | Acertou o vencedor E a diferença de gols (ex: apostou 3x1, final 2x0) |
| Vencedor Seco | 5 pts | Acertou apenas o vencedor (ex: apostou 1x0, final 3x0) |
| Empate Não Exato | 4 pts | Acertou o empate mas errou o placar (ex: apostou 1x1, final 0x0) |
| Erro Total / CANC | 0 pts | Errou vencedor e saldo, ou jogo cancelado |

### 5.2 Pipeline de Cálculo de Pontos

O processamento sempre segue esta sequência obrigatória:

```
1. CÁLCULO BASE
   └── Compara guess vs. resultado real
   └── Aplica tabela de pontuação configurada no pool

2. MULTIPLICADOR CORINGA (se is_joker = true)
   └── Dobra os pontos base
   └── Ex: Placar Exato + Coringa = 10 × 2 = 20 pts

3. MODO DE JOGO (se configurado no pool)
   └── Atirador: +2 pts se total de gols > 3
   └── Retranqueiro: +2 pts se total de gols < 2 ou clean sheet visitante

4. PESO DE RODADA (se round_weight_enabled = true)
   └── Aplica multiplicador nas últimas rodadas
   └── Ex: Rodadas 30-38 recebem ×1.5
   └── Ex: Placar Exato (rodada 35) = 10 × 1.5 = 15 pts

5. RESULTADO FINAL
   └── Persiste points_earned e points_breakdown na tabela guesses
   └── Atualiza total_points em pool_members
   └── Atualiza cache Redis do ranking
   └── Dispara evento RankingUpdated via Reverb
```

### 5.3 Modos de Jogo

**Clássico:** Pontuação padrão sem bônus adicionais.

**Atirador:** Bônus de +2 pontos para acertos em jogos com mais de 3 gols no total (home + away > 3). Incentiva apostas ofensivas.

**Retranqueiro:** Bônus de +2 pontos para acertos em jogos com menos de 2 gols no total (home + away < 2) ou quando o time visitante não marca (away_score = 0). Incentiva apostas defensivas.

### 5.4 Mecânica Coringa

- Cada usuário pode ativar **1 Coringa por rodada**
- O Coringa dobra **todos os pontos** daquela fixture
- Não pode ser ativado após o bloqueio de 5 minutos
- Não é transferível entre rodadas

### 5.5 Palpites de Longo Prazo (Trava de 25%)

Para previsões estruturais (Campeão da Liga, Artilheiro, Rebaixados):
- Os palpites devem ser registrados **antes que a competição atinja 25% de progresso**
- Ex: Numa liga de 38 rodadas, a trava ocorre após a 9ª rodada
- Cálculo: `fixtures_completed / total_fixtures_in_league >= 0.25`

### 5.6 Bloqueio de Palpites (Trava de Segurança)

- Palpites são travados **exatamente 5 minutos antes** do horário oficial de início da fixture
- O bloqueio é executado **no servidor** (backend), ignorando horário do cliente
- O campo `is_locked = true` é definido pelo Scheduler do Laravel
- O middleware `EnsureGuessIsNotLocked` verifica antes de qualquer operação de guess
- O frontend reflete o status visualmente (input desabilitado + ícone de cadeado)

### 5.7 Idempotência do Motor de Pontuação

- Cada fixture tem o campo `points_processed (boolean)`
- O motor verifica esta flag antes de processar
- Se `points_processed = true`, o job é rejeitado sem processamento
- Para reprocessamento (correção de placar): existe um comando artisan `artisan arena:reprocess-fixture {id} --force`

### 5.8 Plano Free vs. VIP

| Recurso | Free | VIP |
|---------|------|-----|
| Bolões ativos | 1 | Ilimitados |
| Membros por bolão | 10 | Ilimitados |
| Probabilidades IA | Bloqueadas (blur) | Acesso total (%) |
| Selo "Hot Tip" | Não visível | Visível |
| Anúncios | Sim | Não |
| Badge no ranking | Padrão | Badge VIP dourado |
| Avatar personalizado | Padrão | Moldura VIP |
| Desafios X1 | 3 simultâneos | Ilimitados |

---

## 6. Estratégia de API (Smart Sync)

### 6.1 Visão Geral

O maior desafio técnico é manter dados precisos operando com **limite de 100 chamadas/dia** da API-Football. A solução é a estratégia **Smart Sync** em 3 camadas:

```
┌─────────────────────────────────────────────────────────┐
│              SMART SYNC — 3 CAMADAS                     │
│                                                         │
│  CAMADA 1: SETUP (Semestral)                            │
│  └── ~5 chamadas | Baixa toda estrutura da temporada    │
│                                                         │
│  CAMADA 2: INTELIGÊNCIA (Diária - Madrugada)            │
│  └── ~3 chamadas | Predictions dos próximos 3 dias      │
│                                                         │
│  CAMADA 3: RESULTADOS (A cada 30min em dia de jogo)     │
│  └── ~10-15 chamadas/dia | Apenas status FT             │
│                                                         │
│  TOTAL DIÁRIO ESTIMADO: ~18-20 chamadas                 │
│  MARGEM DE SEGURANÇA: ~80 chamadas livres               │
└─────────────────────────────────────────────────────────┘
```

### 6.2 Camada 1 — Setup da Temporada

**Comando:** `php artisan arena:sync-season {league_id} {season}`

**Frequência:** Semestral ou ao ativar uma nova liga

**Dados coletados:**
- Todos os fixtures da liga/temporada (IDs, times, datas, rodadas)
- Logos dos times
- Metadata da liga

**Endpoints usados:** `/fixtures?league={id}&season={year}`

**Resultado:** Todas as partidas ficam persistidas localmente, permitindo que usuários naveguem por qualquer rodada futura sem novas chamadas de API.

### 6.3 Camada 2 — Inteligência VIP (Diária)

**Comando:** `php artisan arena:sync-predictions`

**Frequência:** 1x por dia (cron: `0 3 * * *` — 3h da manhã)

**Dados coletados:**
- Probabilidades (`/predictions`) para fixtures dos próximos 3 dias
- Se `home > 60% OR draw > 60% OR away > 60%` → `is_hot = true`

**Cuidado com a cota:** Processar por lote de fixtures agrupadas por liga para minimizar chamadas.

### 6.4 Camada 3 — Resultados (Real-time)

**Comando:** `php artisan arena:sync-results`

**Frequência:** A cada 30 minutos em janelas de jogos (`*/30 * * * *`)

**Lógica:**
1. Busca fixtures com `status IN ('NS', 'LIVE', 'HT')` e `date <= now()`
2. Consulta API apenas para ligas com jogos ativos no dia
3. Para cada fixture com `status = FT`:
   - Atualiza `home_score`, `away_score`, `status`
   - Se `points_processed = false`, dispara `MatchFinished` event
4. Status `CANC` → pontuação 0, devolução de tokens se aplicável

**Fallback:** Se a API estiver offline, o sistema continua operando com dados em cache. Fixtures existentes são navegáveis normalmente.

### 6.5 Controle de Cota

```php
// App\Services\ApiFootballService.php
// Implementar rate limiter com Redis

Redis::incr('api_football:calls_today');
Redis::expireAt('api_football:calls_today', Carbon::tomorrow()->timestamp);

if (Redis::get('api_football:calls_today') >= 95) {
    // Alerta de cota — notificar admin e pausar syncs não-críticos
    Log::critical('API-Football quota crítica!');
}
```

---

## 7. Histórias de Usuário

### Épico 1: Motor de Dados e Automação

**H1 — Sincronização Estrutural**
> Como **sistema**, quero importar e armazenar localmente todas as fixtures de uma liga/temporada, para que os usuários possam navegar por qualquer rodada sem novas chamadas de API.

**Critérios de aceite:**
- [ ] Setup importa todos os jogos de uma liga em uma única execução
- [ ] Dados persistidos: `api_id`, times, logos, datas, rodadas, `status = NS`
- [ ] Jogos agrupáveis por `round` para navegação
- [ ] Idempotente: re-executar não duplica registros (upsert por `api_id`)

---

**H2 — Motor de Pontuação Automática**
> Como **sistema**, quero processar automaticamente os placares e atribuir pontos assim que uma partida encerrar (status FT), sem intervenção humana.

**Critérios de aceite:**
- [ ] Processamento via Queue (ShouldQueue) em chunks de 100 guesses
- [ ] Pipeline: Base → Coringa → Modo de Jogo → Peso de Rodada
- [ ] Campo `points_breakdown` preenchido com detalhamento do cálculo
- [ ] `points_processed = true` após conclusão (idempotência)
- [ ] Ranking atualizado no Redis após processamento
- [ ] Notificação push enviada: "Você ganhou X pontos no bolão Y!"
- [ ] Status CANC atribui 0 pts automaticamente

---

**H3 — Inteligência VIP (Hot Tips)**
> Como **sistema**, quero consultar as probabilidades da API-Football diariamente e marcar fixtures com `is_hot = true` quando a probabilidade de um resultado ultrapassar 60%, para oferecer vantagem informacional aos assinantes VIP.

**Critérios de aceite:**
- [ ] Job diário às 3h da manhã
- [ ] Apenas fixtures dos próximos 3 dias são consultadas
- [ ] Threshold: probabilidade > 60% em qualquer resultado
- [ ] `probabilities` JSONB atualizado com valores exatos
- [ ] Usuários Free veem o badge mas com probabilidades em blur

---

### Épico 2: Onboarding e Dashboard

**H4 — Autenticação Social**
> Como **torcedor**, quero me cadastrar via Google ou Facebook em menos de 10 segundos, para começar a palpitar sem preencher formulários longos.

**Critérios de aceite:**
- [ ] Login via Google OAuth2 (Socialite)
- [ ] Login via Facebook OAuth2 (Socialite)
- [ ] Usuário novo redirecionado para seleção de Time do Coração
- [ ] Usuário existente redirecionado para Dashboard
- [ ] `@handle` único gerado automaticamente (editável depois)

---

**H5 — Seleção de Time do Coração**
> Como **novo usuário**, quero escolher meu time do coração obrigatoriamente no primeiro acesso, para personalizar minha experiência e receber alertas sobre meu clube.

**Critérios de aceite:**
- [ ] Middleware bloqueia acesso ao Dashboard enquanto `favorite_team_id = null`
- [ ] Busca autocomplete de times (nome ou cidade)
- [ ] Avatar padrão do usuário recebe o logo do time escolhido
- [ ] Prompt PWA exibido após seleção: "Instale o app para receber alertas do seu time!"

---

**H6 — Dashboard Mobile (Game Center)**
> Como **usuário**, quero um dashboard mobile com cards de jogos onde posso palpitar rapidamente com autosave, para não perder tempo clicando em "Salvar".

**Critérios de aceite:**
- [ ] Carrossel de "Hot Tips" no topo (VIP: probabilidades visíveis; Free: blur)
- [ ] Lista de jogos agrupados por rodada com navegação por tabs
- [ ] Input de palpite com debounce de 500ms (lodash.debounce)
- [ ] Autosave via `router.post` do Inertia sem recarregar página
- [ ] Card muda para borda verde ao salvar com sucesso
- [ ] Toast Notification: "Palpite salvo!" com ícone do time
- [ ] Badge "LIVE" em partidas em andamento com cronômetro
- [ ] Placar ao vivo via WebSocket (Reverb)
- [ ] Palpites travados 5min antes do kick-off (input desabilitado + cadeado)

---

**H7 — PWA e Notificações Push**
> Como **usuário mobile**, quero instalar o app na minha tela inicial e receber notificações de gol e fim de jogo, sem precisar baixar da App Store.

**Critérios de aceite:**
- [ ] Manifest PWA configurado (nome, ícones, cor tema verde `#00C853`)
- [ ] Service Worker com cache offline de rodadas já carregadas
- [ ] Banner "Adicionar à Tela de Início" exibido após onboarding
- [ ] Push notification para: gol ao vivo, fim de jogo, pontos calculados, convite X1

---

### Épico 3: Bolões Sociais

**H8 — Criação de Bolão**
> Como **organizador**, quero criar um bolão privado com regras customizadas e compartilhá-lo via WhatsApp, para competir com meu grupo de amigos.

**Critérios de aceite:**
- [ ] Free: máximo 1 bolão ativo e 10 membros
- [ ] VIP: ilimitados
- [ ] Escolha de liga, temporada e modo de jogo (Clássico/Atirador/Retranqueiro)
- [ ] Geração de link de convite único: `app.arenakpalpites.com/join/{invite_code}`
- [ ] Botão "Compartilhar no WhatsApp" com link pré-formatado
- [ ] Pontuação customizável (padrão pré-preenchido, editável)

---

**H9 — Participação em Bolão**
> Como **torcedor**, quero entrar em um bolão pelo link de convite para competir com meus amigos.

**Critérios de aceite:**
- [ ] Link de convite redireciona para login (se não autenticado) e depois para o bolão
- [ ] Convite salvo na sessão durante o fluxo de autenticação
- [ ] Confirmação de entrada com exibição das regras do bolão
- [ ] Redirecionamento automático para o dashboard do bolão após entrada

---

**H10 — Rankings com Tendências**
> Como **participante**, quero ver o ranking do meu bolão em tempo real com indicadores de subida e descida de posição, para acompanhar meu desempenho após cada rodada.

**Critérios de aceite:**
- [ ] Ranking armazenado e servido via Redis (não query ao banco por leitura)
- [ ] Indicadores ⬆️ / ⬇️ baseados em `previous_rank` vs `current_rank`
- [ ] Atualização em tempo real via WebSocket (canal `pool.{id}`)
- [ ] Filtro por rodada (ranking geral e ranking da rodada)
- [ ] Posição do usuário logado sempre visível (fixada no bottom da tela)

---

### Épico 4: Desafios Diretos (X1)

> **Nota de Arquitetura X1:** O desafio X1 pode ocorrer **dentro ou fora de um bolão**.
> - O desafiante faz seu palpite primeiro e então desafia outro usuário naquela fixture
> - O X1 pode acontecer em qualquer jogo — inclusive no jogo do time do coração de ambos
> - Quando fora de bolão, o palpite é avulso (`pool_id = null`) — o fluxo de aceite redireciona o desafiado para palpitar na fixture
> - O desafiante define as **condições da aposta simbólica** (ver H11)
> - O desafiado pode aceitar, recusar ou **contrapropor condições diferentes**
> - Detalhes completos do fluxo a definir no início do Sprint 4

**H11 — Criar Desafio X1**
> Como **usuário competitivo**, quero palpitar em uma partida, desafiar um amigo para um duelo nela e definir as condições do X1, para aumentar a emoção do jogo.

**Critérios de aceite:**
- [ ] O desafiante faz o palpite antes de enviar o desafio
- [ ] Seleção de: adversário (handle ou busca) e fixture
- [ ] Definição das condições pelo desafiante: placar exato / vitória ou derrota / empate (ninguém ganha) / etc.
- [ ] Desafiado recebe notificação push: "Você recebeu um desafio de @handle!"
- [ ] Desafiado pode: aceitar | recusar | contrapropor outras condições
- [ ] Se contraposta, desafiante pode aceitar ou cancelar
- [ ] Ciclo de status: `pending → accepted/declined/countered → completed`
- [ ] Free: máximo 3 desafios simultâneos; VIP: ilimitados
- [ ] Liquidação automática junto com o motor de pontuação
- [ ] Fluxo detalhado a definir na reunião de início do Sprint 4

---

**H12 — Histórico H2H e Streak**
> Como **usuário**, quero ver meu histórico de confrontos diretos contra rivais e minha sequência de vitórias em X1, para ostentar autoridade na comunidade.

**Critérios de aceite:**
- [ ] Perfil exibe: V/E/D contra cada rival (Head-to-Head)
- [ ] Streak atual de vitórias consecutivas em X1 (campo `x1_streak`)
- [ ] Top 3 rivais mais frequentes exibidos no perfil
- [ ] "Card de Glória" gerado ao vencer um X1 para compartilhamento em Stories/WhatsApp

---

### Épico 5: Monetização VIP

**H13 — Assinatura VIP**
> Como **power user**, quero assinar o plano VIP para ter acesso ilimitado a bolões, probabilidades de IA e remover anúncios.

**Critérios de aceite:**
- [ ] Integração com Stripe via Laravel Cashier
- [ ] Página de upgrade com comparativo Free vs. VIP
- [ ] Webhook Stripe atualiza `is_vip = true` e `vip_expires_at`
- [ ] Cancelamento via portal do cliente Stripe
- [ ] Acesso revogado automaticamente após expiração
- [ ] Badge VIP dourado exibido em rankings e perfil

---

## 8. Backlog Completo

### Priorização: MoSCoW

**Must Have (MVP):**
- Setup de temporada e sync de resultados
- Motor de pontuação (5 níveis)
- Autenticação social (Google/Facebook)
- Dashboard mobile com autosave e debounce
- Criação e participação em bolões
- Rankings em tempo real
- Bloqueio de palpites 5min antes
- PWA básico (manifest + service worker)

**Should Have (v1.1):**
- Desafios X1 com notificações push
- Hot Tips VIP com probabilidades
- Modos de jogo (Atirador/Retranqueiro)
- Coringa
- Histórico H2H no perfil
- Card de Glória para compartilhamento

**Could Have (v1.2):**
- Palpites de longo prazo (campeão/artilheiro)
- Trava de 25%
- Peso de rodada configurável
- Leaderboard global (entre bolões)
- Estatísticas avançadas de performance

**Won't Have (por ora):**
- App nativo via Capacitor (somente após validação de mercado)
- Apostas com dinheiro real
- Sistema de moedas/tokens virtuais
- Torneios eliminatórios

---

## 9. Roadmap de Sprints

### Visão Geral das Sprints

```
Sprint 1: Fundação & Motor de Dados        (Semana 1-2)
Sprint 2: Auth, Onboarding & Dashboard     (Semana 3-4)
Sprint 3: Bolões, Rankings & Reverb        (Semana 5-6)
Sprint 4: X1, Social & PWA                (Semana 7-8)
Sprint 5: VIP, Stripe & Polimento         (Semana 9-10)
```

---

### Sprint 1 — Fundação & Motor de Dados
**Objetivo:** Ter o backend funcionando com banco de dados, integração com API-Football e motor de pontuação operacional.

**Contexto para o Claude:** *"Iniciar projeto Laravel 11. Não há nada criado ainda. Implementar estrutura base, migrations, integração com API-Football e motor de pontuação."*

#### Tarefas de Setup
- [ ] **[DEV]** Criar projeto Laravel 11 com Breeze + Inertia + Vue 3
  ```bash
  composer create-project laravel/laravel craque-do-bolao
  composer require laravel/breeze
  php artisan breeze:install vue --ssr=false
  ```
- [ ] **[DEV]** Instalar dependências: `laravel/reverb`, `predis/predis`, `laravel/cashier`, `laravel/socialite`
- [ ] **[DEV]** Configurar `.env`: PostgreSQL, Redis, Mail, API-Football key
- [ ] **[DEV]** Instalar Tailwind CSS e configurar tema (cor primária: `#00C853`)

#### Tarefas de Banco de Dados
- [ ] **[DB]** Migration: `create_leagues_table`
- [ ] **[DB]** Migration: `create_teams_table`
- [ ] **[DB]** Migration: `create_fixtures_table` (com campos JSONB e índices)
- [ ] **[DB]** Migration: `add_fields_to_users_table` (handle, provider, avatar, favorite_team, is_vip, x1_stats, push_subscription)
- [ ] **[DB]** Migration: `create_guesses_table` (com unique constraint e JSONB breakdown)
- [ ] **[DB]** Migration: `create_pools_table` (com settings JSONB)
- [ ] **[DB]** Migration: `create_pool_members_table` (com índice em total_points)
- [ ] **[DB]** Migration: `create_challenges_table`
- [ ] **[DB]** Criar todos os Models com relacionamentos Eloquent

#### Tarefas de Integração API
- [ ] **[API]** Criar `ApiFootballService` com método base, autenticação header `x-apisports-key` e controle de cota Redis
- [ ] **[API]** Implementar `SyncSeasonFixtures` Command (Camada 1)
- [ ] **[API]** Implementar `SyncDailyPredictions` Command (Camada 2) — com flag `is_hot`
- [ ] **[API]** Implementar `SyncMatchResults` Command (Camada 3) — busca status FT
- [ ] **[API]** Configurar Scheduler no `Console/Kernel.php`:
  - Predictions: diário às 3h
  - Results: a cada 30min
- [ ] **[API]** Implementar tratamento de status `CANC` (pontuação zero)

#### Tarefas do Motor de Pontuação
- [ ] **[ENGINE]** Criar `MatchFinished` Event
- [ ] **[ENGINE]** Criar `CalculatePoints` Listener (implements ShouldQueue)
- [ ] **[ENGINE]** Criar `PointsCalculatorService` com pipeline completo (Base → Coringa → Modo → Peso)
- [ ] **[ENGINE]** Criar `UpdateRankingCacheJob` para atualizar Redis após pontuação
- [ ] **[ENGINE]** Implementar idempotência: verificar `points_processed` antes de processar
- [ ] **[ENGINE]** Criar comando `arena:reprocess-fixture {id} --force`
- [ ] **[TEST]** Testes unitários do `PointsCalculatorService` (todos os 5 cenários + coringa + modos)

**Entregável do Sprint 1:** Backend funcional. É possível rodar `php artisan arena:sync-season 71 2025` e ter todos os jogos no banco. O motor processa pontos quando um fixture é marcado como FT manualmente (via tinker).

---

### Sprint 2 — Autenticação, Onboarding & Dashboard
**Objetivo:** Ter o fluxo completo de entrada do usuário e o dashboard principal funcionando com palpites e autosave.

**Contexto para o Claude:** *"Sprint 1 concluído. Banco populado com fixtures. Implementar autenticação social, onboarding e dashboard mobile com autosave."*

#### Autenticação Social
- [ ] **[AUTH]** Configurar `SocialiteController` para Google OAuth2
- [ ] **[AUTH]** Configurar `SocialiteController` para Facebook OAuth2
- [ ] **[AUTH]** Lógica de upsert de usuário: criar se novo, atualizar se existente
- [ ] **[AUTH]** Geração automática de `@handle` único no primeiro login
- [ ] **[AUTH]** Middleware `RequireTeamSelection` — bloqueia rotas até `favorite_team_id` definido

#### Onboarding
- [ ] **[UI]** Página `Onboarding/TeamSelection.vue` — busca autocomplete de times
- [ ] **[UI]** Após seleção, definir `avatar_url` como logo do time
- [ ] **[UI]** Exibir banner/prompt PWA: "Instale o Craque do Bolão!"

#### Dashboard
- [ ] **[UI]** Layout mobile base com `BottomNav.vue` (Dashboard, Bolões, Rankings, Perfil)
- [ ] **[UI]** Componente `MatchCard.vue`:
  - Input de palpite home e away
  - Lógica de debounce (500ms via `lodash.debounce`)
  - Autosave via `router.post` Inertia (silencioso, sem reload)
  - Borda verde ao confirmar salvamento
  - `ToastNotification.vue` ao salvar
  - Estado travado (input desabilitado + ícone de cadeado) quando `is_locked = true` ou dentro de 5min do kick-off
- [ ] **[UI]** `HotTipBadge.vue` — VIP: mostra %, Free: blur com CTA "Assine o VIP"
- [ ] **[UI]** `LiveScoreBadge.vue` — badge "LIVE" com cronômetro
- [ ] **[UI]** Navegação por rodadas (tabs ou select)
- [ ] **[BE]** `DashboardController` — retorna fixtures da rodada atual com guesses do usuário
- [ ] **[BE]** `GuessController@upsert` — cria ou atualiza palpite (com validação de lock)
- [ ] **[BE]** Middleware `EnsureGuessIsNotLocked` — verifica 5min antes no servidor
- [ ] **[BE]** Scheduler: job para setar `is_locked = true` nas fixtures 5min antes

**Entregável do Sprint 2:** Usuário consegue fazer login com Google, escolher time, acessar o dashboard e palpitar com autosave funcionando.

---

### Sprint 3 — Bolões, Rankings & Real-time
**Objetivo:** Sistema completo de bolões com rankings em tempo real via WebSocket.

**Contexto para o Claude:** *"Sprint 2 concluído. Auth e dashboard funcionando. Implementar sistema de bolões, rankings com Redis e WebSockets com Laravel Reverb."*

#### Sistema de Bolões
- [ ] **[BE]** `PoolController` — CRUD completo de bolões
- [ ] **[BE]** Geração de `invite_code` único (UUID ou nanoid)
- [ ] **[BE]** Validação de limites Free (1 bolão, 10 membros) via middleware
- [ ] **[BE]** Rota pública: `GET /join/{invite_code}` — entrada no bolão
- [ ] **[BE]** Lógica de salvar convite na sessão durante fluxo de autenticação
- [ ] **[UI]** `Pools/Create.vue` — formulário de criação com seletor de liga, modo de jogo e pontuação customizável
- [ ] **[UI]** `Pools/Show.vue` — dashboard do bolão com lista de membros e ranking
- [ ] **[UI]** Botão "Compartilhar no WhatsApp" com link pré-formatado

#### Rankings
- [ ] **[BE]** `RankingService` — lê/escreve rankings no Redis (Sorted Sets)
- [ ] **[BE]** Após `UpdateRankingCacheJob`, calcular `previous_rank` vs `current_rank` e atualizar `pool_members`
- [ ] **[BE]** `RankingController` — serve dados do Redis (não do banco para leituras)
- [ ] **[UI]** `RankingTable.vue` — exibe posição, pontos, indicadores ⬆️⬇️
- [ ] **[UI]** Posição do usuário logado fixada no rodapé da tabela

#### Real-time com Laravel Reverb
- [ ] **[WS]** Instalar e configurar `laravel/reverb`
- [ ] **[WS]** Configurar `channels.php` — canais `fixture.{id}`, `pool.{id}`, `user.{id}`
- [ ] **[WS]** `RankingUpdated` Event — disparado após atualização do Redis
- [ ] **[WS]** Integrar Echo no frontend Vue para escutar canal `pool.{poolId}`
- [ ] **[WS]** Atualização ao vivo do placar no `MatchCard.vue` via canal `fixture.{id}`
- [ ] **[WS]** Atualização em tempo real da tabela de ranking

**Entregável do Sprint 3:** Bolões funcionando. Rankings atualizam automaticamente em tempo real quando um placar é processado.

---

### Sprint 4 — Desafios X1, Social & PWA
**Objetivo:** Sistema de duelos diretos, notificações push e comportamento de app nativo via PWA.

**Contexto para o Claude:** *"Sprint 3 concluído. Bolões e rankings funcionando. Implementar sistema X1, notificações push PWA e card de glória compartilhável."*

#### Sistema X1 ✅ Implementado
- [x] **[DB]** Migration: `add_invite_token_to_challenges_table` — UUID único para convite por WhatsApp
- [x] **[BE]** `Challenge` model atualizado — `invite_token` fillable, `boot()` auto-gera UUID, helpers `isPending()`, `isAccepted()`, `canBeAccepted()`, `inviteUrl()`
- [x] **[BE]** `ChallengeService` — `liquidate($challenge)`: compara pontos via `PointsCalculatorService`, define vencedor ou empate, WO se o adversário não palpitou
- [x] **[BE]** `LiquidateChallengesJob` — disparado automaticamente pelo `CalculatePointsJob` após processar os pontos de um jogo
- [x] **[BE]** `ChallengeController` — `index`, `create`, `store`, `showByToken` (pública), `accept`, `decline`, `cancel`
  - Convite por link público: `GET /x1/{token}` (sem auth obrigatória)
  - Convite aberto: `challenged_id = challenger_id` como placeholder até aceite
  - **Palpite do X1 é independente do bolão** — salvo com `pool_id = null`; o usuário digita o palpite direto na tela de criar desafio (não precisa ter palpitado no bolão)
  - **Todos os jogos NS são válidos** — não limitado à rodada atual
  - Limite Free: 3 desafios simultâneos (`pending | accepted`)
- [x] **[UI]** `Challenges/Create.vue` — picker de jogos NS com palpites, campo de termos opcional, botão criar
- [x] **[UI]** `Challenges/Show.vue` — página pública: info do jogo, status, botão WhatsApp, formulário de aceite com inputs de palpite, exibe palpites após aceite, resultado ao completar
- [x] **[UI]** `Challenges/Index.vue` — tabs Pendentes / Ativos / Histórico
- [x] **[UI]** `MatchCard.vue` — botão ⚡ X1 aparece em qualquer fixture `isNS && !isLocked` (sem necessidade de palpite prévio)
- [x] **[UI]** `AppLayout.vue` — item "X1" adicionado na navegação (ícone lightning bolt)
- [ ] **[BE]** Atualização de `x1_wins`, `x1_losses`, `x1_draws`, `x1_streak` no User após liquidação
- [ ] **[UI]** H2H stats na página de desafio entre dois usuários recorrentes

#### Notificações Push (PWA)
- [ ] **[PWA]** Implementar Web Push API no Service Worker
- [ ] **[PWA]** Salvar `push_subscription` (JSON) no User após permissão
- [ ] **[BE]** `SendPushNotificationJob` — envio de notificações para:
  - Convite X1 recebido
  - X1 aceito pelo desafiado
  - Gol ao vivo no time favorito
  - Jogo encerrado + pontos calculados
  - Lembrete: "Seu time joga em 1 hora!"

#### PWA Completo
- [ ] **[PWA]** `manifest.json` — nome, ícones (192x192, 512x512), `theme_color: #00C853`, `background_color: #121212`, `display: standalone`
- [ ] **[PWA]** Service Worker com estratégia `Cache First` para assets e `Network First` para dados de API
- [ ] **[PWA]** Página offline fallback
- [ ] **[PWA]** Teste Lighthouse PWA score ≥ 90

#### Card de Glória
- [ ] **[UI]** Geração de imagem compartilhável após vitória em X1 (Canvas API ou biblioteca `html2canvas`)
- [ ] **[UI]** Botão "Compartilhar nos Stories" e "Compartilhar no WhatsApp"

**Entregável do Sprint 4:** App instalável no celular. Notificações push funcionando. X1 operacional com histórico H2H.

---

### Sprint 5 — Monetização VIP, Stripe & Polimento
**Objetivo:** Sistema de assinaturas VIP completo e polimento final para lançamento.

**Contexto para o Claude:** *"Sprint 4 concluído. App funcionando com X1 e PWA. Implementar assinaturas VIP com Stripe e polimento final."*

#### Monetização VIP
- [ ] **[BE]** Instalar e configurar `laravel/cashier`
- [ ] **[BE]** Criar produto e plano no Stripe Dashboard
- [ ] **[BE]** `VipController` — rota de upgrade, checkout session e portal
- [ ] **[BE]** Webhook Stripe — eventos `customer.subscription.created`, `customer.subscription.deleted`
- [ ] **[BE]** Atualizar `is_vip` e `vip_expires_at` via webhook
- [ ] **[UI]** Página de upgrade com comparativo Free vs VIP
- [ ] **[UI]** Badge VIP dourado em rankings e perfil
- [ ] **[UI]** Remover blur das probabilidades para VIPs
- [ ] **[UI]** Remover banners de anúncio para VIPs

#### Polimento e Performance
- [ ] **[PERF]** Confirmar carregamento do dashboard < 1.5s (Lighthouse)
- [ ] **[PERF]** Confirmar troca de rodadas < 1.0s via cache Redis
- [ ] **[PERF]** Otimizar queries N+1 com `eager loading` no dashboard
- [ ] **[PERF]** Implementar paginação no ranking (lazy load ao scroll)
- [ ] **[SEC]** Rate limiting em rotas de criação de palpites e bolões
- [ ] **[SEC]** Proteção CSRF em todas as mutations via Inertia
- [ ] **[SEC]** Validação server-side de unicidade de `@handle`
- [ ] **[TEST]** Testes de integração: fluxo completo de bolão (criar → convidar → palpitar → processar → ranking)
- [ ] **[DEPLOY]** Configurar variáveis de ambiente de produção
- [ ] **[DEPLOY]** Configurar queue workers e scheduler em produção

**Entregável do Sprint 5:** Produto pronto para lançamento. VIP funcionando com Stripe. Performance validada.

---

## 10. Critérios de Aceite Globais

### Performance
- [ ] Carregamento inicial do Dashboard: < 1.5s em 4G
- [ ] Troca de rodadas: < 1.0s (via cache Redis)
- [ ] Processamento do motor de pontuação: < 30s para uma rodada completa
- [ ] Lighthouse PWA score: ≥ 90
- [ ] Lighthouse Performance score: ≥ 85 mobile

### Segurança
- [ ] Bloqueio de palpites executado no servidor (nunca confiar no cliente)
- [ ] Idempotência garantida no motor de pontuação
- [ ] Rate limiting em endpoints críticos
- [ ] Unicidade de `@handle` com constraint no banco E validação no controller
- [ ] WebSockets com autorização de canal (usuário só entra em canais de bolões dos quais participa)

### Confiabilidade
- [ ] App 100% navegável se API-Football estiver offline (fallback para cache)
- [ ] Motor de pontuação capaz de reprocessar rodada inteira sem duplicar pontos
- [ ] Logs de todas as chamadas à API-Football (para auditoria de cota)
- [ ] Dead letter queue para jobs que falharam 3x

### Mobile/PWA
- [ ] Funciona no iOS Safari e Android Chrome
- [ ] Instalável via "Adicionar à Tela de Início"
- [ ] Notificações push funcionando em Android (Web Push)
- [ ] Funciona em tela pequena (320px width mínimo)

---

## 11. Variáveis de Ambiente e Configuração

### .env Completo

```env
APP_NAME="Craque do Bolão"
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://localhost

# Banco de Dados
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=arena_palpites
DB_USERNAME=postgres
DB_PASSWORD=

# Redis
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379

# Queue
QUEUE_CONNECTION=redis

# Sessões e Cache via Redis
SESSION_DRIVER=redis
CACHE_STORE=redis

# Laravel Reverb (WebSockets)
REVERB_APP_ID=arena-palpites
REVERB_APP_KEY=
REVERB_APP_SECRET=
REVERB_HOST=localhost
REVERB_PORT=8080
REVERB_SCHEME=http

VITE_REVERB_APP_KEY="${REVERB_APP_KEY}"
VITE_REVERB_HOST="${REVERB_HOST}"
VITE_REVERB_PORT="${REVERB_PORT}"
VITE_REVERB_SCHEME="${REVERB_SCHEME}"

# API-Football v3
API_FOOTBALL_KEY=sua_chave_aqui
API_FOOTBALL_BASE_URL=https://v3.football.api-sports.io
API_FOOTBALL_DAILY_LIMIT=100

# Laravel Socialite
GOOGLE_CLIENT_ID=
GOOGLE_CLIENT_SECRET=
GOOGLE_REDIRECT_URL="${APP_URL}/auth/google/callback"

FACEBOOK_CLIENT_ID=
FACEBOOK_CLIENT_SECRET=
FACEBOOK_REDIRECT_URL="${APP_URL}/auth/facebook/callback"

# Stripe (Laravel Cashier)
STRIPE_KEY=pk_test_
STRIPE_SECRET=sk_test_
STRIPE_WEBHOOK_SECRET=whsec_
CASHIER_CURRENCY=brl

# Web Push Notifications (VAPID keys)
VAPID_PUBLIC_KEY=
VAPID_PRIVATE_KEY=

# Mail (para notificações de erro)
MAIL_MAILER=smtp
MAIL_HOST=
MAIL_PORT=587
MAIL_USERNAME=
MAIL_PASSWORD=
MAIL_FROM_ADDRESS=noreply@craquedobolao.com.br
MAIL_FROM_NAME="${APP_NAME}"
```

### Scheduler (app/Console/Kernel.php)

```php
protected function schedule(Schedule $schedule): void
{
    // Camada 2: Probabilidades VIP — todo dia às 3h da manhã
    $schedule->command('arena:sync-predictions')
             ->dailyAt('03:00')
             ->withoutOverlapping()
             ->runInBackground();

    // Camada 3: Resultados — a cada 30 minutos
    $schedule->command('arena:sync-results')
             ->everyThirtyMinutes()
             ->withoutOverlapping()
             ->runInBackground();

    // Travamento de palpites — a cada minuto (verifica fixtures que vão iniciar em 5min)
    $schedule->command('arena:lock-upcoming-guesses')
             ->everyMinute()
             ->withoutOverlapping();
}
```

---

## Processo de Desenvolvimento — Regra de Sprint

**Antes de codar qualquer sprint**, o Claude deve obrigatoriamente:
1. Apresentar o que será feito naquela sprint (escopo, tarefas, entregável)
2. Listar todas as regras de negócio, decisões de arquitetura e ambiguidades que precisam ser alinhadas antes de começar
3. Aguardar confirmação/decisão do Mario antes de escrever qualquer código

Detalhes específicos de cada sprint (especialmente X1 no Sprint 4) serão definidos na conversa de abertura daquele sprint.

---

## Notas Finais para o Desenvolvedor

### Ordem de Execução no Primeiro Setup
1. `composer install && npm install`
2. `php artisan key:generate`
3. `php artisan migrate`
4. `php artisan db:seed` (times e ligas base)
5. `php artisan arena:sync-season 71 2025` (Brasileirão Série A)
6. `php artisan reverb:start` (WebSockets)
7. `php artisan queue:work --queue=points,rankings,notifications,default` (Jobs)
8. `php artisan serve`

### Dicas de Desenvolvimento
- Sempre testar endpoints da API-Football no **dashboard da API** antes de implementar no código, para preservar a cota de 100 chamadas/dia
- Usar `php artisan tinker` para disparar o evento `MatchFinished` manualmente durante o desenvolvimento
- O campo `probabilities` é `JSONB` no PostgreSQL — usar operadores `->` e `->>` nas queries
- Para testar WebSockets localmente, usar o Reverb em modo `--debug`

### Comando de Teste do Motor de Pontuação
```php
// No Tinker, para testar o motor manualmente:
$fixture = Fixture::find(1);
$fixture->update(['home_score' => 2, 'away_score' => 1, 'status' => 'FT']);
event(new \App\Events\MatchFinished($fixture));
```

---

*Documento gerado em: Março 2026 | Próxima revisão: Após Sprint 2*
