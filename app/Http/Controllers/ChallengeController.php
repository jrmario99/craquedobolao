<?php

namespace App\Http\Controllers;

use App\Models\Challenge;
use App\Models\Fixture;
use App\Models\Guess;
use App\Models\League;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ChallengeController extends Controller
{
    // ── Index: lista de desafios do usuário ─────────────────────────────────────

    public function index(Request $request): Response
    {
        $userId = $request->user()->id;

        $challenges = Challenge::where(function ($q) use ($userId) {
                $q->where('challenger_id', $userId)
                  ->orWhere('challenged_id', $userId);
            })
            ->with([
                'challenger:id,name',
                'challenged:id,name',
                'fixture:id,home_team_name,away_team_name,home_team_logo,away_team_logo,date,round,status,home_score,away_score',
                'winner:id,name',
            ])
            ->orderByDesc('created_at')
            ->get()
            ->map(fn ($c) => $this->formatChallenge($c, $userId));

        // Desafios públicos abertos de outros usuários (status pending + jogo futuro)
        $publicChallenges = Challenge::where('is_public', true)
            ->where('status', 'pending')
            ->where('challenger_id', '!=', $userId)
            ->whereHas('fixture', fn ($q) => $q->where('status', 'NS'))
            ->with([
                'challenger:id,name,handle',
                'fixture:id,home_team_name,away_team_name,home_team_logo,away_team_logo,date,round,status',
            ])
            ->orderByDesc('created_at')
            ->limit(20)
            ->get()
            ->map(fn ($c) => $this->formatChallenge($c, $userId));

        return Inertia::render('Challenges/Index', [
            'challenges'       => $challenges,
            'publicChallenges' => $publicChallenges,
        ]);
    }

    // ── Create: página de criação de desafio ────────────────────────────────────

    public function create(Request $request): Response
    {
        $leagues = League::where('is_active', true)
            ->get(['id', 'name', 'logo_url', 'current_season']);

        return Inertia::render('Challenges/Create', [
            'leagues'           => $leagues,
            'selectedFixtureId' => $request->query('fixture_id') ? (int) $request->query('fixture_id') : null,
        ]);
    }

    // ── Rodadas de uma liga (AJAX) ───────────────────────────────────────────────

    public function leagueRounds(Request $request, League $league): JsonResponse
    {
        $rounds = Fixture::where('league_id', $league->id)
            ->where('season', $league->current_season)
            ->where('status', 'NS')
            ->select('round', DB::raw('MIN(date) as first_date'))
            ->groupBy('round')
            ->orderBy('first_date')
            ->pluck('round');

        return response()->json($rounds->values());
    }

    // ── Fixtures de uma rodada (AJAX) ────────────────────────────────────────────

    public function roundFixtures(Request $request, League $league, string $round): JsonResponse
    {
        $userId   = $request->user()->id;
        $guessMap = Guess::where('user_id', $userId)
            ->whereNull('pool_id')
            ->get(['fixture_id', 'home_guess', 'away_guess'])
            ->keyBy('fixture_id');

        $fixtures = Fixture::where('league_id', $league->id)
            ->where('season', $league->current_season)
            ->where('round', $round)
            ->where('status', 'NS')
            ->where('date', '>', Carbon::now())
            ->orderBy('date')
            ->get()
            ->map(function (Fixture $f) use ($guessMap) {
                $guess = $guessMap->get($f->id);
                return [
                    'id'             => $f->id,
                    'date'           => $f->date,
                    'home_team_name' => $f->home_team_name,
                    'away_team_name' => $f->away_team_name,
                    'home_team_logo' => $f->home_team_logo,
                    'away_team_logo' => $f->away_team_logo,
                    'guess'          => $guess
                        ? ['home_guess' => $guess->home_guess, 'away_guess' => $guess->away_guess]
                        : null,
                ];
            });

        return response()->json($fixtures->values());
    }

    // ── Store: cria o desafio ────────────────────────────────────────────────────

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'fixture_id'    => ['required', 'integer', 'exists:fixtures,id'],
            'home_guess'    => ['required', 'integer', 'min:0', 'max:99'],
            'away_guess'    => ['required', 'integer', 'min:0', 'max:99'],
            'terms'         => ['nullable', 'string', 'max:1000'],
            'is_public'     => ['nullable', 'boolean'],
            'challenged_id' => ['nullable', 'integer', 'exists:users,id', Rule::notIn([$user->id])],
        ]);

        $fixture = Fixture::findOrFail($data['fixture_id']);

        // Só pode desafiar em jogos futuros (status pode estar atrasado: checa o horário também)
        if ($fixture->status !== 'NS' || $fixture->isLocked()) {
            return back()->withErrors(['fixture_id' => 'Só é possível desafiar em jogos ainda não iniciados.']);
        }

        // Limite de 3 desafios ativos para usuários free
        $activeCount = Challenge::where('challenger_id', $user->id)
            ->whereIn('status', ['pending', 'accepted'])
            ->count();

        if ($activeCount >= 3 && ! $user->is_vip) {
            return back()->withErrors(['limit' => 'Limite de 3 desafios simultâneos atingido. Upgrade para VIP para desafios ilimitados.']);
        }

        // Salva o palpite X1 do desafiante (independente de qualquer bolão — pool_id null)
        Guess::updateOrCreate(
            ['user_id' => $user->id, 'fixture_id' => $fixture->id, 'pool_id' => null],
            ['home_guess' => $data['home_guess'], 'away_guess' => $data['away_guess']]
        );

        // Se challenged_id informado → desafio privado direto; senão → convite aberto
        $challengedId = $data['challenged_id'] ?? $user->id;

        $challenge = Challenge::create([
            'challenger_id'  => $user->id,
            'challenged_id'  => $challengedId,
            'fixture_id'     => $fixture->id,
            'pool_id'        => null,
            'status'         => 'pending',
            'terms'          => $data['terms'] ?? null,
            'condition_type' => 'livre',
            'is_public'      => (bool) ($data['is_public'] ?? true),
        ]);

        $challenge->refresh();

        return redirect()->route('challenges.show.token', $challenge->invite_token)
            ->with('success', 'Desafio criado! Compartilhe o link com seu adversário.');
    }

    // ── Show (PUBLIC): página do desafio via token de convite ───────────────────

    public function showByToken(Request $request, string $token): Response|RedirectResponse
    {
        $challenge = Challenge::where('invite_token', $token)
            ->with([
                'challenger:id,name',
                'challenged:id,name',
                'fixture:id,home_team_name,away_team_name,home_team_logo,away_team_logo,date,round,status,home_score,away_score',
                'winner:id,name',
            ])
            ->firstOrFail();

        $user   = $request->user();
        $userId = $user?->id;

        // Visitante: depois de entrar ou criar conta, volta para este desafio
        if (! $user) {
            redirect()->setIntendedUrl($request->fullUrl());
        }

        // Palpites só aparecem quando o jogo trava: antes disso ainda dá para editar
        // e revelar permitiria copiar/contra-apostar o adversário.
        $challengerGuess = null;
        $challengedGuess = null;

        if (($challenge->isAccepted() || $challenge->isCompleted()) && $challenge->fixture?->isLocked()) {
            $challengerGuess = Guess::where('user_id', $challenge->challenger_id)
                ->where('fixture_id', $challenge->fixture_id)
                ->whereNull('pool_id')
                ->first();

            $challengedGuess = Guess::where('user_id', $challenge->challenged_id)
                ->where('fixture_id', $challenge->fixture_id)
                ->whereNull('pool_id')
                ->first();
        }

        // Palpite do usuário logado para esse jogo (para exibir no formulário de aceite)
        $myGuess = null;
        if ($userId) {
            $myGuess = Guess::where('user_id', $userId)
                ->where('fixture_id', $challenge->fixture_id)
                ->whereNull('pool_id')
                ->first();
        }

        return Inertia::render('Challenges/Show', [
            'challenge'       => $this->formatChallenge($challenge, $userId),
            'challengerGuess' => $challengerGuess
                ? ['home_guess' => $challengerGuess->home_guess, 'away_guess' => $challengerGuess->away_guess]
                : null,
            'challengedGuess' => $challengedGuess
                ? ['home_guess' => $challengedGuess->home_guess, 'away_guess' => $challengedGuess->away_guess]
                : null,
            'myGuess'         => $myGuess
                ? ['home_guess' => $myGuess->home_guess, 'away_guess' => $myGuess->away_guess]
                : null,
            'inviteUrl'       => $challenge->inviteUrl(),
            'isAuth'          => $userId !== null,
        ]);
    }

    // ── Accept: desafiado aceita o desafio ──────────────────────────────────────

    public function accept(Request $request, Challenge $challenge): RedirectResponse
    {
        $user = $request->user();

        // Ninguém pode aceitar o próprio desafio
        if ($user->id === $challenge->challenger_id) {
            return back()->withErrors(['accept' => 'Você não pode aceitar seu próprio desafio.']);
        }

        // Convite aberto (challenged_id = challenger_id) → qualquer usuário autenticado pode aceitar
        $isOpenInvite = $challenge->challenged_id === $challenge->challenger_id;

        // Convite direto → apenas o challenged específico pode aceitar
        if (! $isOpenInvite && $challenge->challenged_id !== $user->id) {
            abort(403, 'Este desafio não é para você.');
        }

        if (! $challenge->canBeAccepted()) {
            return back()->withErrors(['accept' => 'Este desafio não pode mais ser aceito.']);
        }

        // Verifica se o aceitante tem palpite para o jogo
        $data = $request->validate([
            'home_guess' => ['required', 'integer', 'min:0', 'max:99'],
            'away_guess' => ['required', 'integer', 'min:0', 'max:99'],
        ]);

        // Upsert do palpite do desafiado
        Guess::updateOrCreate(
            [
                'user_id'    => $user->id,
                'fixture_id' => $challenge->fixture_id,
                'pool_id'    => null,
            ],
            [
                'home_guess' => $data['home_guess'],
                'away_guess' => $data['away_guess'],
            ]
        );

        $challenge->update([
            'challenged_id' => $user->id,
            'status'        => 'accepted',
            'accepted_at'   => now(),
        ]);

        return redirect()->route('challenges.show.token', $challenge->invite_token)
            ->with('success', 'Desafio aceito! Boa sorte! 🔥');
    }

    // ── Decline ─────────────────────────────────────────────────────────────────

    public function decline(Request $request, Challenge $challenge): RedirectResponse
    {
        $user = $request->user();

        // Convite aberto não tem desafiado: só o desafiante pode encerrá-lo (cancelar).
        $isOpenInvite = $challenge->challenged_id === $challenge->challenger_id;
        if ($isOpenInvite || $challenge->challenged_id !== $user->id) {
            abort(403);
        }

        if (! $challenge->isPending()) {
            return back()->withErrors(['decline' => 'Desafio não pode ser recusado neste estado.']);
        }

        $challenge->update(['status' => 'declined']);

        return redirect()->route('challenges.index')
            ->with('success', 'Desafio recusado.');
    }

    // ── Cancel ──────────────────────────────────────────────────────────────────

    public function cancel(Request $request, Challenge $challenge): RedirectResponse
    {
        $user = $request->user();

        if ($challenge->challenger_id !== $user->id) {
            abort(403, 'Apenas o desafiante pode cancelar.');
        }

        if (! $challenge->isPending()) {
            return back()->withErrors(['cancel' => 'Desafio não pode ser cancelado neste estado.']);
        }

        $challenge->update(['status' => 'cancelled']);

        return redirect()->route('challenges.index')
            ->with('success', 'Desafio cancelado.');
    }

    // ── Helpers ─────────────────────────────────────────────────────────────────

    private function formatChallenge(Challenge $challenge, ?int $userId): array
    {
        $f = $challenge->fixture;

        return [
            'id'              => $challenge->id,
            'invite_token'    => $challenge->invite_token,
            'invite_url'      => $challenge->inviteUrl(),
            'status'          => $challenge->status,
            'is_public'       => (bool) $challenge->is_public,
            'terms'           => $challenge->terms,
            'condition_type'  => $challenge->condition_type,
            'accepted_at'     => $challenge->accepted_at,
            'completed_at'    => $challenge->completed_at,
            'is_mine'         => $userId === $challenge->challenger_id,
            'is_challenger'   => $userId === $challenge->challenger_id,
            'is_challenged'   => $userId === $challenge->challenged_id,
            'challenger'      => $challenge->challenger,
            'challenged'      => $challenge->challenged,
            'winner'          => $challenge->winner,
            'fixture'         => $f ? [
                'id'             => $f->id,
                'round'          => $f->round,
                'date'           => $f->date,
                'status'         => $f->status,
                'home_team_name' => $f->home_team_name,
                'away_team_name' => $f->away_team_name,
                'home_team_logo' => $f->home_team_logo,
                'away_team_logo' => $f->away_team_logo,
                'home_score'     => $f->home_score,
                'away_score'     => $f->away_score,
            ] : null,
        ];
    }
}
