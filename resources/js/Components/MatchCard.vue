<script setup>
import { ref, watch, computed, onMounted, onUnmounted } from 'vue';
import { router } from '@inertiajs/vue3';
import axios from 'axios';
import debounce from 'lodash/debounce';
import LiveScoreBadge from '@/Components/LiveScoreBadge.vue';
import HotTipBadge from '@/Components/HotTipBadge.vue';

const props = defineProps({
    fixture:          { type: Object,  required: true },
    isVip:            { type: Boolean, default: false },
    isJokerActive:    { type: Boolean, default: false }, // controlado pelo pai: este card tem o Coringa da rodada?
    poolId:           { type: Number,  default: null },  // null = palpite livre / X1; number = palpite do bolão
    broadcastPoolIds: { type: Array,   default: () => [] }, // pool_ids extras para copiar o palpite silenciosamente
    consensus:        { type: Object,  default: null },  // { home, draw, away, total }
});

const emit = defineEmits(['saved', 'error', 'joker-changed']);

// Estado do palpite
const homeGuess = ref(props.fixture.guess?.home_guess ?? null);
const awayGuess = ref(props.fixture.guess?.away_guess ?? null);
// isJoker é controlado pelo pai via isJokerActive; não usa fixture.guess.is_joker
// para evitar inconsistência quando o banco tem múltiplos jokers na mesma rodada
const isJoker   = ref(props.isJokerActive);

// Sincroniza com o pai (quando outro card da rodada ganhar o Coringa, este perde)
watch(() => props.isJokerActive, (val) => {
    isJoker.value = val;
}, { immediate: true });

// Estado visual
const saving     = ref(false);
const saved      = ref(false);
const hasError   = ref(false);
const errorMsg   = ref('');
const jokerError = ref('');
const hasGuess   = ref(!!props.fixture.guess); // vira true após o 1º autosave (o prop só muda ao recarregar)

// Estado reativo do placar ao vivo (atualizado via WebSocket)
const liveHomeScore = ref(props.fixture.home_score ?? null);
const liveAwayScore = ref(props.fixture.away_score ?? null);
const liveStatus    = ref(props.fixture.status);
const liveElapsed   = ref(props.fixture.elapsed_minutes ?? null);

const isLocked  = computed(() => props.fixture.is_locked);
const isLive    = computed(() => ['LIVE', 'HT'].includes(liveStatus.value));
const isFinished= computed(() => liveStatus.value === 'FT');
const isNS      = computed(() => liveStatus.value === 'NS');

// Data formatada
const matchDate = computed(() => {
    const d = new Date(props.fixture.date);
    return d.toLocaleDateString('pt-BR', { weekday: 'short', day: '2-digit', month: '2-digit' })
        + ' ' + d.toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit' });
});

// Salva o palpite com debounce de 500ms via axios (autosave silencioso)
const isEmpty = (v) => v === null || v === '' || Number.isNaN(v);

const saveGuess = debounce(async (attempt = 1) => {
    // Campo apagado para corrigir: espera o novo número em vez de enviar vazio (gerava erro falso)
    if (isEmpty(homeGuess.value) || isEmpty(awayGuess.value)) return;
    if (isLocked.value) return;

    saving.value   = true;
    saved.value    = false;
    hasError.value = false;

    try {
        await axios.post(route('guesses.upsert'), {
            fixture_id: props.fixture.id,
            home_guess:  homeGuess.value,
            away_guess:  awayGuess.value,
            is_joker:    isJoker.value,
            pool_id:     props.poolId,
        });
        hasGuess.value = true;

        // Cópia silenciosa para bolões adicionais selecionados
        for (const pid of props.broadcastPoolIds) {
            if (pid === props.poolId) continue;
            try {
                await axios.post(route('guesses.upsert'), {
                    fixture_id: props.fixture.id,
                    home_guess:  homeGuess.value,
                    away_guess:  awayGuess.value,
                    pool_id:     pid, // sem is_joker: mantém o Coringa que já existe naquele bolão
                });
            } catch { /* silencia erros de broadcast */ }
        }

        saving.value = false;
        saved.value  = true;
        const poolCount = props.broadcastPoolIds.length;
        const poolMsg   = poolCount > 0 ? ` (${poolCount} bolão${poolCount > 1 ? 'ões' : ''})` : '';
        emit('saved', `Palpite salvo! ${homeGuess.value} × ${awayGuess.value}${poolMsg}`);
        setTimeout(() => { saved.value = false; }, 3000);
    } catch (err) {
        saving.value = false;
        // Sem resposta (rede caiu): tenta de novo antes de desistir
        if (!err.response && attempt < 3) {
            setTimeout(() => saveGuess(attempt + 1), 2000 * attempt);
            return;
        }
        hasError.value = true;
        errorMsg.value = err.response?.data?.message
            || (err.response ? 'Erro ao salvar palpite.' : 'Sem conexão. Seu palpite não foi salvo.');
        emit('error', errorMsg.value);
    }
}, 500);

watch([homeGuess, awayGuess], () => {
    hasError.value = false;
    if (!isLocked.value) saveGuess();
});

async function toggleJoker() {
    if (isLocked.value) return;

    jokerError.value = '';

    // Exige palpite antes de usar o Coringa
    if (homeGuess.value === null || awayGuess.value === null) {
        jokerError.value = 'Dê um palpite antes de usar o Coringa.';
        emit('error', jokerError.value);
        setTimeout(() => { jokerError.value = ''; }, 3000);
        return;
    }

    const desiredJoker = !isJoker.value;

    saving.value   = true;
    saved.value    = false;
    hasError.value = false;
    saveGuess.cancel();

    try {
        const { data } = await axios.post(route('guesses.upsert'), {
            fixture_id: props.fixture.id,
            home_guess: homeGuess.value,
            away_guess: awayGuess.value,
            is_joker:   desiredJoker,
            pool_id:    props.poolId,
        });

        // Só atualiza estado local APÓS confirmação do backend
        isJoker.value = data.guess.is_joker;

        // Cópia silenciosa para bolões adicionais
        for (const pid of props.broadcastPoolIds) {
            if (pid === props.poolId) continue;
            try {
                await axios.post(route('guesses.upsert'), {
                    fixture_id: props.fixture.id,
                    home_guess: homeGuess.value,
                    away_guess: awayGuess.value,
                    is_joker:   desiredJoker,
                    pool_id:    pid,
                });
            } catch { /* silencia */ }
        }

        saving.value = false;
        saved.value  = true;
        emit('joker-changed', {
            fixtureId:        props.fixture.id,
            round:            props.fixture.round,
            isJoker:          isJoker.value,
            clearedFixtureId: data.cleared_fixture_id ?? null,
        });
        emit('saved', isJoker.value ? '🃏 Coringa ativado!' : 'Coringa removido.');
        setTimeout(() => { saved.value = false; }, 3000);
    } catch (err) {
        // Não altera estado local — mantém o que estava antes
        saving.value     = false;
        hasError.value   = true;
        jokerError.value = err.response?.data?.message || 'Erro ao alterar Coringa.';
        emit('error', jokerError.value);
        setTimeout(() => { hasError.value = false; jokerError.value = ''; }, 4000);
    }
}

// Cores do card
const cardBorder = computed(() => {
    if (hasError.value) return 'border-red-500';
    if (saved.value)    return 'border-canario';
    if (isLive.value)   return 'border-red-500';
    return 'border-transparent';
});

// Navega para criar desafio X1 para este jogo
function goToChallenge() {
    router.get(route('challenges.create'), { fixture_id: props.fixture.id });
}

// ── WebSocket: placar ao vivo ─────────────────────────────────────────────
function applyLiveUpdate(data) {
    liveHomeScore.value = data.home_score;
    liveAwayScore.value = data.away_score;
    liveStatus.value    = data.status;
    liveElapsed.value   = data.elapsed_minutes;
}

onMounted(() => {
    if (! window.Echo) return;
    window.Echo.channel(`fixture.${props.fixture.id}`)
        .listen('.match.updated',  applyLiveUpdate)
        .listen('.match.finished', applyLiveUpdate);
});

onUnmounted(() => {
    if (! window.Echo) return;
    window.Echo.leaveChannel(`fixture.${props.fixture.id}`);
});
</script>

<template>
    <div :class="['bg-gray-800 rounded-xl border-2 transition-colors duration-500 overflow-hidden', cardBorder]">

        <!-- Cabeçalho: data + status -->
        <div class="flex items-center justify-between px-3 py-1.5 bg-gray-900 border-b border-gray-700">
            <span class="text-gray-400 text-[11px] truncate">{{ matchDate }}</span>
            <div class="flex items-center gap-1 shrink-0 ml-1">
                <LiveScoreBadge v-if="['LIVE','HT','FT','CANC','PST'].includes(fixture.status)"
                    :status="fixture.status" :elapsed-minutes="fixture.elapsed_minutes" />
                <span v-if="isLocked && isNS" class="text-yellow-400 text-[10px] flex items-center gap-0.5">
                    🔒
                </span>
            </div>
        </div>

        <!-- Hot Tip: linha acima do placar -->
        <div v-if="fixture.is_hot_visible" class="px-4 pt-2">
            <HotTipBadge :is-vip="isVip" :probabilities="fixture.probabilities" />
        </div>

        <!-- Placar: times + inputs -->
        <div class="px-3 py-3">
            <div class="flex items-center justify-between gap-1">

                <!-- Time da Casa -->
                <div class="flex flex-col items-center gap-1 flex-1 min-w-0">
                    <img v-if="fixture.home_team_logo"
                        :src="fixture.home_team_logo"
                        :alt="fixture.home_team_name"
                        class="w-8 h-8 object-contain"
                        loading="lazy"
                    />
                    <span v-else class="w-8 h-8 bg-gray-700 rounded-full flex items-center justify-center text-gray-400 text-[10px]">⚽</span>
                    <span class="text-white text-[11px] font-bold text-center leading-tight w-full truncate px-0.5">
                        {{ fixture.home_team_name }}
                    </span>
                </div>

                <!-- Placar real / Input de palpite -->
                <div class="flex items-center gap-1 shrink-0">
                    <!-- Jogo finalizado ou ao vivo: mostra placar real (reativo via WebSocket) -->
                    <template v-if="isFinished || isLive">
                        <div class="flex flex-col items-center gap-0.5">
                            <div class="flex items-center gap-1 bg-gray-900 rounded-lg px-2 py-1">
                                <span class="text-white text-lg font-black tabular-nums">
                                    {{ liveHomeScore ?? '?' }}
                                </span>
                                <span class="text-gray-500 text-base font-bold">×</span>
                                <span class="text-white text-lg font-black tabular-nums">
                                    {{ liveAwayScore ?? '?' }}
                                </span>
                            </div>
                            <span v-if="liveElapsed" class="text-red-400 text-[10px] font-bold">
                                {{ liveElapsed }}'
                            </span>
                        </div>
                    </template>

                    <!-- Jogo não iniciado: inputs de palpite -->
                    <template v-else>
                        <input
                            v-model.number="homeGuess"
                            type="number"
                            inputmode="numeric"
                            pattern="[0-9]*"
                            min="0"
                            max="99"
                            :disabled="isLocked"
                            class="w-11 h-11 text-center text-xl font-black rounded-lg bg-gray-900 text-white border-2 transition-colors
                                   focus:outline-none focus:border-canario
                                   disabled:opacity-50 disabled:cursor-not-allowed
                                   [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none"
                            :class="saved ? 'border-canario' : 'border-gray-600'"
                            placeholder="–"
                            :aria-label="`Gols do ${fixture.home_team_name}`"
                        />
                        <span class="text-gray-500 text-base font-bold">×</span>
                        <input
                            v-model.number="awayGuess"
                            type="number"
                            inputmode="numeric"
                            pattern="[0-9]*"
                            min="0"
                            max="99"
                            :disabled="isLocked"
                            class="w-11 h-11 text-center text-xl font-black rounded-lg bg-gray-900 text-white border-2 transition-colors
                                   focus:outline-none focus:border-canario
                                   disabled:opacity-50 disabled:cursor-not-allowed
                                   [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none"
                            :class="saved ? 'border-canario' : 'border-gray-600'"
                            placeholder="–"
                            :aria-label="`Gols do ${fixture.away_team_name}`"
                        />
                    </template>
                </div>

                <!-- Time Visitante -->
                <div class="flex flex-col items-center gap-1 flex-1 min-w-0">
                    <img v-if="fixture.away_team_logo"
                        :src="fixture.away_team_logo"
                        :alt="fixture.away_team_name"
                        class="w-8 h-8 object-contain"
                        loading="lazy"
                    />
                    <span v-else class="w-8 h-8 bg-gray-700 rounded-full flex items-center justify-center text-gray-400 text-[10px]">⚽</span>
                    <span class="text-white text-[11px] font-bold text-center leading-tight w-full truncate px-0.5">
                        {{ fixture.away_team_name }}
                    </span>
                </div>

            </div>
        </div>

        <!-- Consenso do Bolão -->
        <div v-if="consensus && consensus.total > 0" class="px-3 pb-2">
            <div class="flex text-[10px] text-gray-400 justify-between mb-1">
                <span>🏠{{ consensus.home }}%</span>
                <span class="text-gray-600">{{ consensus.total }}</span>
                <span>{{ consensus.away }}%🚌</span>
            </div>
            <div class="flex h-1.5 rounded-full overflow-hidden">
                <div class="bg-green-500 transition-all duration-500" :style="{ width: consensus.home + '%' }" />
                <div class="bg-gray-500 transition-all duration-500" :style="{ width: consensus.draw + '%' }" />
                <div class="bg-blue-500 transition-all duration-500"  :style="{ width: consensus.away + '%' }" />
            </div>
        </div>

        <!-- Rodapé: palpite salvo + coringa -->
        <div class="flex items-center justify-between px-3 py-2 bg-gray-900 border-t border-gray-700">

            <!-- Feedback de salvamento -->
            <div class="text-[11px] min-w-0 truncate">
                <span v-if="saving"  class="text-gray-400">Salvando…</span>
                <span v-else-if="saved" class="text-canario font-bold">✓ Salvo</span>
                <button v-else-if="hasError" type="button" @click="saveGuess()" class="text-red-400 underline">
                    {{ errorMsg || 'Erro' }} · tentar de novo
                </button>
                <span v-else-if="fixture.guess && isFinished" class="text-gray-400">
                    {{ fixture.guess.home_guess }}×{{ fixture.guess.away_guess }}
                    <span v-if="fixture.guess.points_earned > 0" class="text-canario font-bold">
                        +{{ fixture.guess.points_earned }}pts
                    </span>
                </span>
                <span v-else-if="!hasGuess" class="text-gray-400">Sem palpite</span>
            </div>

            <!-- Botões: Desafiar + Coringa -->
            <div class="flex items-center gap-1 shrink-0">
                <!-- Desafiar X1 -->
                <button
                    v-if="isNS && !isLocked"
                    @click="goToChallenge"
                    class="flex items-center min-h-9 text-xs font-bold px-3 py-2 rounded-lg border border-gray-600 bg-transparent text-gray-300 hover:border-yellow-500 hover:text-yellow-400 transition-colors"
                    title="Desafiar alguém neste jogo (X1)"
                    aria-label="Desafiar alguém neste jogo (X1)"
                >
                    ⚡ X1
                </button>

                <!-- Botão Coringa -->
                <button
                    v-if="!isFinished && !isLocked"
                    @click="toggleJoker"
                    :class="[
                        'flex items-center min-h-9 text-xs font-bold px-3 py-2 rounded-lg border transition-colors',
                        isJoker
                            ? 'bg-canario text-black border-canario'
                            : 'bg-transparent text-gray-300 border-gray-600 hover:border-canario hover:text-canario'
                    ]"
                    title="Ativar Coringa — dobra seus pontos neste jogo"
                    :aria-pressed="isJoker"
                >
                    🃏 Coringa
                </button>
                <span v-else-if="isJoker && (isFinished || isLocked)"
                    class="text-[11px] text-canario font-bold">🃏</span>
            </div>
        </div>

    </div>
</template>
