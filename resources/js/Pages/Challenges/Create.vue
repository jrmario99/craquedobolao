<script setup>
import { ref, computed, watch } from 'vue';
import { router, Head } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import axios from 'axios';
import debounce from 'lodash/debounce';

const props = defineProps({
    leagues:           { type: Array,  default: () => [] },
    selectedFixtureId: { type: Number, default: null },
});

// ── 1. Busca de amigo ─────────────────────────────────────────────────────────
const friendQuery    = ref('');
const friendResults  = ref([]);
const friendSearching = ref(false);
const selectedFriend = ref(null);   // { id, name, handle } | null
const noFriendMode   = ref(false);  // "não achei meu amigo"

const searchFriends = debounce(async (q) => {
    if (q.length < 2) { friendResults.value = []; return; }
    friendSearching.value = true;
    try {
        const { data } = await axios.get(route('users.search'), { params: { q } });
        friendResults.value = data;
    } finally {
        friendSearching.value = false;
    }
}, 300);

watch(friendQuery, (q) => {
    if (selectedFriend.value && q === selectedFriend.value.name) return; // texto preenchido pelo selectFriend
    selectedFriend.value = null;
    noFriendMode.value   = false;
    searchFriends(q);
});

function selectFriend(user) {
    selectedFriend.value = user;
    friendResults.value  = [];
    friendQuery.value    = user.name;
    noFriendMode.value   = false;
}

function markNoFriend() {
    noFriendMode.value   = true;
    selectedFriend.value = null;
    friendResults.value  = [];
}

const friendChosen = computed(() => selectedFriend.value !== null || noFriendMode.value);

// ── 2. Liga ───────────────────────────────────────────────────────────────────
const selectedLeagueId = ref(props.leagues[0]?.id ?? null);

// ── 3. Rodadas (carregadas via AJAX quando a liga muda) ───────────────────────
const rounds         = ref([]);
const loadingRounds  = ref(false);
const selectedRound  = ref(null);

// ── 4. Fixtures (declaradas antes de loadRounds para evitar temporal dead zone) ─
const fixtures        = ref([]);
const loadingFixtures = ref(false);
const selectedFixture = ref(null);

async function loadRounds(leagueId) {
    if (!leagueId) return;
    loadingRounds.value   = true;
    selectedRound.value   = null;
    fixtures.value        = [];
    selectedFixture.value = null;
    try {
        const { data } = await axios.get(route('leagues.rounds', leagueId));
        rounds.value = data;
        if (data.length > 0) selectedRound.value = data[0];
    } finally {
        loadingRounds.value = false;
    }
}

watch(selectedLeagueId, loadRounds, { immediate: true });

function roundLabel(round) {
    const m = round?.match(/\d+$/);
    return m ? `Rodada ${m[0]}` : round;
}

async function loadFixtures(leagueId, round) {
    if (!leagueId || !round) return;
    loadingFixtures.value  = true;
    selectedFixture.value  = null;
    homeGuess.value        = null;
    awayGuess.value        = null;
    try {
        const { data } = await axios.get(route('leagues.round.fixtures', { league: leagueId, round }));
        fixtures.value = data;
    } finally {
        loadingFixtures.value = false;
    }
}

watch([selectedLeagueId, selectedRound], ([leagueId, round]) => {
    loadFixtures(leagueId, round);
});

function selectFixture(f) {
    selectedFixture.value = f;
    if (f.guess) {
        homeGuess.value = f.guess.home_guess;
        awayGuess.value = f.guess.away_guess;
    } else {
        homeGuess.value = null;
        awayGuess.value = null;
    }
}

function formatDate(dateStr) {
    const d = new Date(dateStr);
    return d.toLocaleDateString('pt-BR', { weekday: 'short', day: '2-digit', month: '2-digit' })
        + ' ' + d.toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit' });
}

// ── 5. Palpite + termos + visibilidade ────────────────────────────────────────
const homeGuess  = ref(null);
const awayGuess  = ref(null);
const terms      = ref('');
const isPublic   = ref(true);   // público por padrão
const submitting = ref(false);
const errors     = ref({});

const canSubmit = computed(() =>
    friendChosen.value &&
    selectedFixture.value !== null &&
    homeGuess.value !== null &&
    awayGuess.value !== null
);

function submit() {
    if (!canSubmit.value) return;
    submitting.value = true;
    errors.value = {};

    router.post(route('challenges.store'), {
        fixture_id:    selectedFixture.value.id,
        home_guess:    homeGuess.value,
        away_guess:    awayGuess.value,
        terms:         terms.value || null,
        is_public:     isPublic.value,
        challenged_id: selectedFriend.value?.id ?? null,
    }, {
        onError:  (e) => { errors.value = e; submitting.value = false; },
        onFinish: () => { submitting.value = false; },
    });
}
</script>

<template>
    <Head title="Novo Desafio X1" />
    <AppLayout>
        <div class="w-full max-w-xl mx-auto px-4 md:px-6 py-6 space-y-6">

            <h1 class="text-2xl font-black text-white">⚡ Novo Desafio X1</h1>

            <p v-if="errors.limit" class="text-red-400 text-sm bg-red-900/20 border border-red-700/40 rounded-xl px-4 py-3">
                {{ errors.limit }}
            </p>

            <!-- ── 1. Escolher amigo ──────────────────────────────────────────── -->
            <div class="bg-gray-800 border border-gray-700 rounded-2xl p-4 space-y-3">
                <h2 class="text-white font-black text-sm uppercase tracking-wider">
                    1. Quem você quer desafiar?
                </h2>

                <!-- Campo de busca -->
                <div class="relative">
                    <input
                        v-model="friendQuery"
                        type="text"
                        placeholder="Buscar por nome ou @handle…"
                        :disabled="friendChosen"
                        class="w-full bg-gray-900 border border-gray-700 text-white placeholder-gray-500 rounded-xl px-4 py-3 text-sm focus:outline-none focus:border-canario/60 transition-colors disabled:opacity-50"
                    />
                    <span v-if="friendSearching" class="absolute right-3 top-3.5 text-gray-500 text-xs">Buscando…</span>
                </div>

                <!-- Resultados -->
                <div v-if="friendResults.length > 0 && !friendChosen" class="space-y-1">
                    <button
                        v-for="u in friendResults" :key="u.id"
                        @click="selectFriend(u)"
                        class="w-full flex items-center gap-3 px-3 py-2.5 rounded-xl bg-gray-900 hover:bg-gray-700 transition-colors text-left"
                    >
                        <div class="w-8 h-8 rounded-full bg-petroleo flex items-center justify-center text-white text-xs font-black shrink-0">
                            {{ u.initials }}
                        </div>
                        <div>
                            <p class="text-white text-sm font-bold">{{ u.name }}</p>
                            <p v-if="u.handle" class="text-gray-500 text-xs">{{ u.handle }}</p>
                        </div>
                    </button>

                    <!-- Não achei -->
                    <button @click="markNoFriend"
                        class="w-full text-left px-3 py-2.5 rounded-xl text-gray-500 hover:text-gray-300 text-sm transition-colors hover:bg-gray-700">
                        Não achei meu amigo →
                    </button>
                </div>

                <!-- Sem resultados -->
                <div v-if="friendQuery.length >= 2 && !friendSearching && friendResults.length === 0 && !friendChosen"
                    class="space-y-2">
                    <p class="text-gray-500 text-sm">Nenhum usuário encontrado.</p>
                    <button @click="markNoFriend"
                        class="text-canario text-sm font-bold hover:underline">
                        Não se preocupe, enviar convite por link →
                    </button>
                </div>

                <!-- Amigo selecionado -->
                <div v-if="selectedFriend"
                    class="flex items-center gap-3 bg-canario/10 border border-canario/30 rounded-xl px-3 py-2.5">
                    <div class="w-8 h-8 rounded-full bg-petroleo flex items-center justify-center text-white text-xs font-black shrink-0">
                        {{ selectedFriend.initials }}
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-canario font-black text-sm">{{ selectedFriend.name }}</p>
                        <p v-if="selectedFriend.handle" class="text-gray-400 text-xs">{{ selectedFriend.handle }}</p>
                    </div>
                    <button @click="selectedFriend = null; friendQuery = ''; noFriendMode = false"
                        class="text-gray-500 hover:text-white text-xs transition-colors">
                        Trocar
                    </button>
                </div>

                <!-- Modo sem amigo -->
                <div v-if="noFriendMode"
                    class="bg-gray-900 border border-gray-700 rounded-xl px-4 py-3 space-y-1">
                    <p class="text-white text-sm font-bold">📨 Tudo certo!</p>
                    <p class="text-gray-400 text-xs leading-relaxed">
                        Não se preocupe — depois de criar o desafio você receberá um link para enviar pelo WhatsApp ou e-mail. Seu amigo não precisa estar cadastrado para aceitar; ele poderá criar a conta na hora.
                    </p>
                    <button @click="noFriendMode = false; friendQuery = ''"
                        class="text-canario text-xs font-bold hover:underline mt-1">
                        Tentar buscar novamente
                    </button>
                </div>
            </div>

            <!-- ── 2. Liga + 3. Rodada ───────────────────────────────────────── -->
            <div class="bg-gray-800 border border-gray-700 rounded-2xl p-4 space-y-3">
                <h2 class="text-white font-black text-sm uppercase tracking-wider">2. Liga &amp; Rodada</h2>

                <div class="space-y-3">
                    <!-- Liga -->
                    <div class="space-y-1">
                        <label class="text-gray-400 text-xs font-bold uppercase tracking-wider">Liga</label>
                        <select
                            v-model="selectedLeagueId"
                            class="w-full bg-gray-900 border border-gray-700 text-white rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:border-canario/60 transition-colors"
                        >
                            <option v-for="league in leagues" :key="league.id" :value="league.id">
                                {{ league.name }}
                            </option>
                        </select>
                    </div>

                    <!-- Rodada -->
                    <div class="space-y-1">
                        <label class="text-gray-400 text-xs font-bold uppercase tracking-wider">Rodada</label>
                        <div v-if="loadingRounds" class="bg-gray-900 border border-gray-700 rounded-xl px-3 py-2.5 text-gray-500 text-sm">
                            Carregando…
                        </div>
                        <select
                            v-else
                            v-model="selectedRound"
                            :disabled="rounds.length === 0"
                            class="w-full bg-gray-900 border border-gray-700 text-white rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:border-canario/60 transition-colors disabled:opacity-50"
                        >
                            <option v-if="rounds.length === 0" value="">Nenhuma rodada com jogos abertos</option>
                            <option v-for="round in rounds" :key="round" :value="round">
                                {{ roundLabel(round) }}
                            </option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- ── 4. Jogo ────────────────────────────────────────────────────── -->
            <div class="bg-gray-800 border border-gray-700 rounded-2xl p-4 space-y-3">
                <h2 class="text-white font-black text-sm uppercase tracking-wider">3. Jogo</h2>

                <div v-if="loadingFixtures" class="text-gray-500 text-sm">Carregando jogos…</div>

                <div v-else-if="!selectedRound" class="text-gray-600 text-sm">
                    Selecione uma rodada acima.
                </div>

                <div v-else-if="fixtures.length === 0" class="text-gray-600 text-sm">
                    Nenhum jogo disponível nesta rodada.
                </div>

                <div v-else class="space-y-2">
                    <button
                        v-for="f in fixtures" :key="f.id"
                        @click="selectFixture(f)"
                        :class="[
                            'w-full flex items-center gap-3 px-4 py-3 rounded-xl border-2 transition-colors text-left',
                            selectedFixture?.id === f.id
                                ? 'border-canario bg-canario/10'
                                : 'border-gray-700 hover:border-gray-500'
                        ]"
                    >
                        <img v-if="f.home_team_logo" :src="f.home_team_logo" class="w-7 h-7 object-contain shrink-0" />
                        <div class="flex-1 min-w-0">
                            <p class="text-white text-sm font-bold truncate">
                                {{ f.home_team_name }} × {{ f.away_team_name }}
                            </p>
                            <p class="text-gray-500 text-xs">{{ formatDate(f.date) }}</p>
                        </div>
                        <span v-if="f.guess" class="text-canario text-xs font-black shrink-0 tabular-nums">
                            {{ f.guess.home_guess }}×{{ f.guess.away_guess }}
                        </span>
                        <img v-if="f.away_team_logo" :src="f.away_team_logo" class="w-7 h-7 object-contain shrink-0" />
                    </button>
                </div>
            </div>

            <!-- ── 5. Palpite X1 ──────────────────────────────────────────────── -->
            <div v-if="selectedFixture" class="bg-gray-800 border border-gray-700 rounded-2xl p-4 space-y-3">
                <h2 class="text-white font-black text-sm uppercase tracking-wider">4. Seu palpite</h2>

                <div class="flex items-center justify-center gap-4">
                    <div class="flex flex-col items-center gap-2">
                        <img v-if="selectedFixture.home_team_logo" :src="selectedFixture.home_team_logo" class="w-10 h-10 object-contain" />
                        <span class="text-white text-xs font-bold text-center max-w-[80px] leading-tight">
                            {{ selectedFixture.home_team_name }}
                        </span>
                        <input
                            v-model.number="homeGuess"
                            type="number" min="0" max="99"
                            class="w-16 h-16 text-center text-2xl font-black bg-gray-900 text-white border-2 border-gray-600 rounded-lg focus:border-canario focus:outline-none [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none"
                            placeholder="0"
                        />
                    </div>
                    <span class="text-gray-500 text-2xl font-bold pb-2">×</span>
                    <div class="flex flex-col items-center gap-2">
                        <img v-if="selectedFixture.away_team_logo" :src="selectedFixture.away_team_logo" class="w-10 h-10 object-contain" />
                        <span class="text-white text-xs font-bold text-center max-w-[80px] leading-tight">
                            {{ selectedFixture.away_team_name }}
                        </span>
                        <input
                            v-model.number="awayGuess"
                            type="number" min="0" max="99"
                            class="w-16 h-16 text-center text-2xl font-black bg-gray-900 text-white border-2 border-gray-600 rounded-lg focus:border-canario focus:outline-none [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none"
                            placeholder="0"
                        />
                    </div>
                </div>
                <p v-if="errors.home_guess || errors.away_guess"
                    class="text-red-400 text-xs text-center">
                    {{ errors.home_guess || errors.away_guess }}
                </p>
            </div>

            <!-- ── 6. Termos + Visibilidade ───────────────────────────────────── -->
            <div class="bg-gray-800 border border-gray-700 rounded-2xl p-4 space-y-4">
                <h2 class="text-white font-black text-sm uppercase tracking-wider">5. Detalhes</h2>

                <!-- Termos -->
                <div>
                    <label class="block text-gray-400 text-xs font-bold uppercase tracking-wider mb-2">
                        Provocação / Termos <span class="text-gray-600 font-normal normal-case">(opcional)</span>
                    </label>
                    <textarea
                        v-model="terms"
                        maxlength="1000"
                        rows="3"
                        placeholder="Ex: Perdedor paga o almoço 🍕&#10;Ou só para se vangloriar depois..."
                        class="w-full bg-gray-900 border border-gray-700 text-white placeholder-gray-500 rounded-xl px-4 py-3 text-sm focus:outline-none focus:border-canario/60 transition-colors resize-none"
                    />
                    <p class="text-gray-700 text-[11px] text-right mt-1">{{ terms.length }}/1000</p>
                </div>

                <!-- Visibilidade -->
                <div>
                    <label class="block text-gray-400 text-xs font-bold uppercase tracking-wider mb-2">
                        Visibilidade
                    </label>
                    <div class="grid grid-cols-2 gap-2">
                        <button
                            type="button"
                            @click="isPublic = true"
                            :class="[
                                'flex flex-col items-center gap-1 px-3 py-3 rounded-xl border-2 transition-colors text-center',
                                isPublic ? 'border-canario bg-canario/10' : 'border-gray-600 hover:border-gray-400'
                            ]"
                        >
                            <span class="text-lg">🌍</span>
                            <span :class="['text-sm font-black', isPublic ? 'text-canario' : 'text-gray-300']">Público</span>
                            <span class="text-gray-500 text-[10px] leading-tight">Todos podem ver na página de desafios</span>
                        </button>
                        <button
                            type="button"
                            @click="isPublic = false"
                            :class="[
                                'flex flex-col items-center gap-1 px-3 py-3 rounded-xl border-2 transition-colors text-center',
                                !isPublic ? 'border-canario bg-canario/10' : 'border-gray-600 hover:border-gray-400'
                            ]"
                        >
                            <span class="text-lg">🔒</span>
                            <span :class="['text-sm font-black', !isPublic ? 'text-canario' : 'text-gray-300']">Privado</span>
                            <span class="text-gray-500 text-[10px] leading-tight">Só você e o adversário veem</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- ── Botão final ────────────────────────────────────────────────── -->
            <button
                @click="submit"
                :disabled="!canSubmit || submitting"
                class="w-full py-4 rounded-2xl font-black text-black text-base bg-canario disabled:opacity-40 disabled:cursor-not-allowed hover:bg-yellow-400 transition-colors shadow-lg shadow-canario/20"
            >
                <span v-if="submitting">Criando desafio…</span>
                <span v-else>⚡ Criar Desafio</span>
            </button>

        </div>
    </AppLayout>
</template>
