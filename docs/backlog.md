# Craque do Bolão — Backlog

> `✅ Pronto` `🔲 Pendente` `⚠️ Requer ação manual`

---

## Sprint 1 — Fundação & Motor de Dados ✅ COMPLETO

### Setup

| # | Tarefa | Status |
|---|--------|--------|
| 1.1 | Laravel 12 + Breeze + Inertia + Vue 3 | ✅ |
| 1.2 | Deps: reverb, predis, cashier, socialite | ✅ |
| 1.3 | `.env` configurado (PostgreSQL, Redis, football-data.org) | ✅ |
| 1.4 | Tailwind CSS v4 com tema customizado (petróleo/canário) | ✅ |

### Banco de Dados

| # | Tarefa | Status |
|---|--------|--------|
| 1.5 | Migration: `leagues` (`api_id` varchar para suportar códigos como "BSA") | ✅ |
| 1.6 | Migration: `teams` | ✅ |
| 1.7 | Migration: `fixtures` (JSONB + índices) | ✅ |
| 1.8 | Migration: `users` (handle, vip, x1_stats, push) | ✅ |
| 1.9 | Migration: `guesses` (unique `user_id+fixture_id+pool_id` + breakdown JSONB) | ✅ |
| 1.10 | Migration: `pools` (settings JSONB) | ✅ |
| 1.11 | Migration: `pool_members` | ✅ |
| 1.12 | Migration: `challenges` + `invite_token` UUID | ✅ |
| 1.13 | Models com relacionamentos Eloquent (todos os 8) | ✅ |

### Integração football-data.org

| # | Tarefa | Status |
|---|--------|--------|
| 1.14 | `FootballDataService` (normalização → formato interno) | ✅ |
| 1.15 | `ImportLeague` — importa liga + 380 fixtures (BSA 2026) | ✅ |
| 1.16 | `SyncSeasonFixtures` — sync temporada via football-data.org | ✅ |
| 1.17 | `SyncMatchResults` — sync resultados por data + dispatch `MatchUpdated` para LIVE | ✅ |
| 1.18 | `SyncDailyPredictions` — stub (não disponível na API gratuita) | ✅ |
| 1.19 | `LockUpcomingGuesses` — trava palpites 5min antes + push "jogo começando" | ✅ |
| 1.20 | `TestApiConnection` — diagnóstico da API | ✅ |
| 1.21 | Scheduler configurado (`console.php`) | ✅ |

### Motor de Pontuação

| # | Tarefa | Status |
|---|--------|--------|
| 1.22 | Events: `MatchFinished`, `RankingUpdated`, `GuessLocked`, `MatchUpdated` (ShouldBroadcast) | ✅ |
| 1.23 | `CalculatePoints` Listener (ShouldQueue) → dispatch `CalculatePointsJob` | ✅ |
| 1.24 | `PointsCalculatorService` (Base → Coringa → Modo → Peso) | ✅ |
| 1.25 | `CalculatePointsJob` (chunks 100) + push por palpite pontuado | ✅ |
| 1.26 | `UpdateRankingCacheJob`, `SendPushNotificationJob`, `LiquidateChallengesJob` | ✅ |
| 1.27 | `RankingService` (Redis Sorted Sets) | ✅ |
| 1.28 | Testes unitários `PointsCalculatorService` (5 cenários + coringa + modos) | 🔲 |

---

## Sprint 2 — Auth, Onboarding & Dashboard ✅ COMPLETO

### Autenticação Social

| # | Tarefa | Status |
|---|--------|--------|
| 2.1 | `SocialAuthController` — Google OAuth2 (redirect + callback) | ✅ |
| 2.2 | Facebook OAuth2 | ❌ Descartado |
| 2.3 | Upsert de usuário por e-mail + geração automática de `@handle` | ✅ |
| 2.4 | Redirecionamento para onboarding se `favorite_team_id` for null | ✅ |

> ⚠️ **Ação necessária:** Criar credenciais OAuth no Google Cloud Console e adicionar ao `.env`.
>
> ```env
> GOOGLE_CLIENT_ID=...
> GOOGLE_CLIENT_SECRET=...
> GOOGLE_REDIRECT_URI=https://seudominio.com/auth/google/callback
> ```
>
> Em desenvolvimento sem domínio: usar `http://localhost/auth/google/callback` e habilitar no Console.

### Onboarding

| # | Tarefa | Status |
|---|--------|--------|
| 2.5 | `Onboarding.vue` — seleção de time favorito com busca e logos | ✅ |
| 2.6 | `OnboardingController` — busca times da BSA via `FootballDataService` | ✅ |
| 2.7 | `@handle` auto-gerado no registro normal (Breeze) e OAuth | ✅ |
| 2.8 | Banner prompt PWA após onboarding | 🔲 |

### Dashboard & Palpites

| # | Tarefa | Status |
|---|--------|--------|
| 2.9  | `DashboardController` — stats, bolões, X1 pendentes, próximos jogos | ✅ |
| 2.10 | `GuessController@upsert` + regra 1 Coringa por rodada (auto-troca) | ✅ |
| 2.11 | Middleware `EnsureGuessIsNotLocked` | ✅ |
| 2.12 | `AppLayout.vue` — top nav desktop + bottom nav mobile | ✅ |
| 2.13 | `MatchCard.vue` (autosave, cadeado, Coringa, consenso, placar ao vivo) | ✅ |
| 2.14 | `HotTipBadge.vue` (VIP: %, Free: blur) | ✅ |
| 2.15 | `LiveScoreBadge.vue` (badge LIVE + cronômetro) | ✅ |
| 2.16 | `ToastNotification.vue` | ✅ |
| 2.17 | `Palpites/Index.vue` — seletor de liga, rodadas, jokerRoundMap, chips de bolões | ✅ |
| 2.18 | `Dashboard.vue` — saudação, stats globais, alertas X1, bolões, próximos jogos | ✅ |
| 2.19 | `Welcome.vue` — landing page completa (Hero, Como Funciona, Features, Pontuação, CTA) | ✅ |
| 2.20 | SEO: meta description, OG tags, PWA manifest.json, robots.txt, theme-color | ✅ |

### Perfil

| # | Tarefa | Status |
|---|--------|--------|
| 2.21 | Campo `@handle` editável no perfil (único, validado no backend) | ✅ |
| 2.22 | Avatar: iniciais + cor determinística + suporte a `avatar_url` do Google | ✅ |
| 2.23 | Card de stats: pontos, palpites, melhor posição | ✅ |
| 2.24 | Card de stats X1: vitórias / derrotas / empates / sequência | ✅ |
| 2.25 | Bloco de plano: Free/VIP + botão "Fazer Upgrade" | ✅ |
| 2.26 | Toggle de notificações push no perfil | ✅ |
| 2.27 | Contas conectadas: exibir Google vinculado | 🔲 |

---

## Sprint 3 — Bolões, Rankings & Real-time ✅ COMPLETO

### Bolões

| # | Tarefa | Status |
|---|--------|--------|
| 3.1 | `PoolController` CRUD completo | ✅ |
| 3.2 | Geração de `invite_code` único | ✅ |
| 3.3 | Rota pública `GET /join/{invite_code}` | ✅ |
| 3.4 | Validação de limites Free (1 bolão / 10 membros) | ✅ |
| 3.5 | `Pools/Create.vue` (liga, modo de jogo, pontuação) | ✅ |
| 3.6 | `Pools/Show.vue` — abas: Ranking, Palpites, Tabela, Regras, Prognóstico | ✅ |
| 3.7 | Botão "Compartilhar no WhatsApp" | ✅ |
| 3.8 | `Pools/Index.vue` — cards inline, botão Criar | ✅ |
| 3.9 | Palpites por bolão independentes (`pool_id` na guess) | ✅ |
| 3.10 | Broadcast de palpite para múltiplos bolões | ✅ |

### Rankings

| # | Tarefa | Status |
|---|--------|--------|
| 3.11 | `RankingController` (Redis + fallback DB) | ✅ |
| 3.12 | Cálculo `previous_rank` vs `current_rank` + tendência | ✅ |
| 3.13 | `RankingTable.vue` — colunas: #, Jogador, Tend., PTS, 🎯, ✔, 🏆 | ✅ |
| 3.14 | Ranking por rodada (seletor + campeão da rodada) | ✅ |
| 3.15 | Tabela do campeonato (PJ/V/E/D/GP/GC/SG/Pts + zonas coloridas) | ✅ |

### WebSockets (Reverb)

| # | Tarefa | Status |
|---|--------|--------|
| 3.16 | `channels.php` — canais `fixture.{id}`, `pool.{id}`, `user.{id}` | ✅ |
| 3.17 | Echo + pusher-js configurados em `bootstrap.js` | ✅ |
| 3.18 | `Pools/Show.vue` escuta `pool.{id}` via Echo | ✅ |
| 3.19 | Placar ao vivo no `MatchCard.vue` via WebSocket (`MatchUpdated` event) | ✅ |

### Consenso do Bolão

| # | Tarefa | Status |
|---|--------|--------|
| 3.20 | Calcular `consensus` (home%/draw%/away%) no `PoolController` | ✅ |
| 3.21 | Passar `consensus` como prop para `MatchCard.vue` | ✅ |
| 3.22 | UI no `MatchCard.vue`: barra de distribuição abaixo do placar | ✅ |

---

## Sprint 4 — Desafios X1, Social & PWA ✅ COMPLETO

### Desafios X1

| # | Tarefa | Status |
|---|--------|--------|
| 4.1 | Migration `challenges` + `is_public` boolean | ✅ |
| 4.2 | `ChallengeController` — CRUD + accept/decline/cancel | ✅ |
| 4.3 | `ChallengeService@liquidate` — define vencedor após FT | ✅ |
| 4.4 | `ChallengeService@updateX1Stats` — atualiza wins/losses/draws/streak | ✅ |
| 4.5 | `LiquidateChallengesJob` — disparado após resultado | ✅ |
| 4.6 | `Challenges/Create.vue` — seleciona jogo, termos, toggle público/privado | ✅ |
| 4.7 | `Challenges/Show.vue` — link de convite, aceitar/recusar | ✅ |
| 4.8 | `Challenges/Index.vue` — abas Pendentes / Ativos / Públicos / Histórico | ✅ |
| 4.9 | Desafios públicos: qualquer usuário pode aceitar | ✅ |
| 4.10 | Botão ⚡ X1 no `MatchCard.vue` | ✅ |
| 4.11 | Histórico H2H no perfil (duelos por adversário, V/E/D + barra visual + últimos duelos expansível) | ✅ |

### PWA

| # | Tarefa | Status |
|---|--------|--------|
| 4.12 | `public/manifest.json` + meta tags PWA no blade | ✅ |
| 4.13 | `public/icons/` (todos os tamanhos) | ✅ |
| 4.14 | `public/offline.html` — página offline com identidade visual | ✅ |
| 4.15 | `public/sw.js` — cache inteligente (Cache-First assets, Network-First nav) | ✅ |
| 4.16 | Registro do Service Worker em `app.blade.php` | ✅ |

### Notificações Push

| # | Tarefa | Status |
|---|--------|--------|
| 4.17 | `minishlink/web-push` instalado | ✅ |
| 4.18 | `config/services.php` com bloco VAPID | ✅ |
| 4.19 | `GenerateVapidKeys` artisan command (`php artisan vapid:generate`) | ✅ |
| 4.20 | `SendPushNotificationJob` — Web Push real com auto-remoção de subs expiradas | ✅ |
| 4.21 | Push disparado em: placar pontuado, jogo começando, X1 recebido | ✅ |
| 4.22 | `ProfileController@updatePushSubscription` — salva/remove subscription | ✅ |
| 4.23 | Toggle de push no perfil (Subscribe/Unsubscribe via Web Push API) | ✅ |
| 4.24 | Meta tag `vapid-public-key` exposta no blade | ✅ |

> ⚠️ **Ação necessária:** Gerar chaves VAPID e adicionar ao `.env`.
>
> ```bash
> php artisan vapid:generate
> ```
>
> ```env
> VAPID_PUBLIC_KEY=...
> VAPID_PRIVATE_KEY=...
> VAPID_SUBJECT=mailto:contato@craquedobolao.com.br
> ```

---

## Sprint 5 — VIP & Deploy 🔲 PENDENTE

### VIP com Stripe

| # | Tarefa | Status |
|---|--------|--------|
| 5.1 | Tela de upgrade VIP (planos, preço, benefícios) | 🔲 |
| 5.2 | `SubscriptionController` — Stripe Checkout Session | 🔲 |
| 5.3 | Webhook Stripe → ativa `is_vip` + data de expiração | 🔲 |
| 5.4 | Cancelamento de assinatura | 🔲 |
| 5.5 | Gate `vip` no backend (blur em probabilidades, limites Free) | 🔲 |

### Testes Pest

| # | Tarefa | Status |
|---|--------|--------|
| 5.6 | Testes unitários `PointsCalculatorService` (todos os cenários) | 🔲 |
| 5.7 | Testes de feature: autenticação, palpites, bolões | 🔲 |
| 5.8 | Testes X1: fluxo completo (create → accept → liquidate) | 🔲 |

### Deploy & Performance

| # | Tarefa | Status |
|---|--------|--------|
| 5.9 | Configurar servidor (Forge / Envoyer / VPS) | 🔲 |
| 5.10 | CI/CD pipeline (GitHub Actions) | 🔲 |
| 5.11 | Migrar banco em produção + popular fixtures BSA 2026 | 🔲 |
| 5.12 | Configurar Redis em produção + queue workers | 🔲 |
| 5.13 | Configurar Laravel Reverb em produção (WebSocket) | 🔲 |
| 5.14 | Lighthouse PWA ≥ 90, Performance mobile ≥ 85 | 🔲 |

> ⚠️ **Ações necessárias antes do deploy:**
>
> - Gerar chaves VAPID: `php artisan vapid:generate`
> - Criar credenciais Google OAuth no [Google Cloud Console](https://console.cloud.google.com) (seção APIs > Credentials)
> - Configurar Stripe (chaves publ/secreta + webhook)
> - Criar banco: `sudo -u postgres createdb craque_do_bolao`
> - Rodar migrations: `php artisan migrate`
> - Importar temporada: `php artisan arena:import-league BSA 2026`

---

## Sprint 6 — Prognóstico de Temporada ✅ COMPLETO

| # | Tarefa | Status |
|---|--------|--------|
| 6.1 | Migration `season_forecasts` | ✅ |
| 6.2 | Model `SeasonForecast` (tipos, labels, relations) | ✅ |
| 6.3 | `SeasonForecastController` — index + store (upsert com prazo) | ✅ |
| 6.4 | `Pool` model: forecast settings, relation, `forecastDeadlinePassed()` | ✅ |
| 6.5 | `PoolController` — validação e props de forecast no `show()` | ✅ |
| 6.6 | `FootballDataService::getStandings()` — busca tabela final | ✅ |
| 6.7 | `arena:resolve-forecasts {competition} {season}` command | ✅ |
| 6.8 | `ForecastTab.vue` — form por tipo, read-only após prazo, comparativo | ✅ |
| 6.9 | Aba "🔮 Prognóstico" em `Pools/Show.vue` (condicional) | ✅ |

---

## Itens Futuros / Backlog Técnico

| # | Tarefa |
| --- | --- |
| F.1 | Card de Glória (compartilhamento de resultado no WhatsApp/Stories) |
| F.2 | Histórico H2H no perfil (desafios contra cada adversário) |
| F.3 | Contas conectadas no perfil (exibir Google vinculado) |
| F.4 | Banner prompt de instalação PWA após onboarding |
| F.5 | Multi-liga completo (Libertadores, Champions, PL — via painel admin) |
| F.6 | Anúncios para usuários Free (AdSense / MoPub) |
| F.7 | Notificação push para X1 aceito (quando challenged_id preenchido) |
