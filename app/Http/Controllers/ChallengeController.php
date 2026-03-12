<?php

namespace App\Http\Controllers;

use App\Models\Challenge;
use App\Models\Fixture;
use App\Models\Guess;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
        $userId = $request->user()->id;

        // Jogos futuros (NS) com palpite do usuário
        $fixtureId = $request->query('fixture_id');

        // Carrega palpites X1 existentes (pool_id = null) para pré-preencher o formulário
        $guessMap = Guess::where('user_id', $userId)
            ->whereNull('pool_id')
            ->get(['fixture_id', 'home_guess', 'away_guess'])
            ->keyBy('fixture_id');

        $fixtures = Fixture::where('status', 'NS')
            ->where('date', '>', Carbon::now())
            ->orderBy('date')
            ->get()
            ->map(function (Fixture $f) use ($guessMap) {
                $guess = $guessMap->get($f->id);
                return [
                    'id'             => $f->id,
                    'round'          => $f->round,
                    'date'           => $f->date,
                    'home_team_name' => $f->home_team_name,
                    'away_team_name' => $f->away_team_name,
                    'home_team_logo' => $f->home_team_logo,
                    'away_team_logo' => $f->away_team_logo,
                    // pré-preenchimento opcional do palpite X1 anterior (pool_id null)
                    'guess'          => $guess
                        ? ['home_guess' => $guess->home_guess, 'away_guess' => $guess->away_guess]
                        : null,
                ];
            });

        return Inertia::render('Challenges/Create', [
            'fixtures'          => $fixtures,
            'selectedFixtureId' => $fixtureId ? (int) $fixtureId : null,
        ]);
    }

    // ── Store: cria o desafio ────────────────────────────────────────────────────

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'fixture_id'  => ['required', 'integer', 'exists:fixtures,id'],
            'home_guess'  => ['required', 'integer', 'min:0', 'max:99'],
            'away_guess'  => ['required', 'integer', 'min:0', 'max:99'],
            'terms'       => ['nullable', 'string', 'max:255'],
            'is_public'   => ['nullable', 'boolean'],
        ]);

        $fixture = Fixture::findOrFail($data['fixture_id']);

        // Só pode desafiar em jogos futuros
        if ($fixture->status !== 'NS') {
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

        $challenge = Challenge::create([
            'challenger_id'  => $user->id,
            'challenged_id'  => $user->id, // placeholder — adversário definido no aceite
            'fixture_id'     => $fixture->id,
            'pool_id'        => null,
            'status'         => 'pending',
            'terms'          => $data['terms'] ?? null,
            'condition_type' => 'livre',
            'is_public'      => (bool) ($data['is_public'] ?? false),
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

        // Palpite do desafiante (escondido até aceite)
        $challengerGuess = null;
        $challengedGuess = null;

        if ($challenge->isAccepted() || $challenge->isCompleted()) {
            $challengerGuess = Guess::where('user_id', $challenge->challenger_id)
                ->where('fixture_id', $challenge->fixture_id)
                ->first();

            $challengedGuess = Guess::where('user_id', $challenge->challenged_id)
                ->where('fixture_id', $challenge->fixture_id)
                ->first();
        }

        // Palpite do usuário logado para esse jogo (para exibir no formulário de aceite)
        $myGuess = null;
        if ($userId) {
            $myGuess = Guess::where('user_id', $userId)
                ->where('fixture_id', $challenge->fixture_id)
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

        if ($challenge->challenged_id !== $user->id && $challenge->challenged_id !== $challenge->challenger_id) {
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
