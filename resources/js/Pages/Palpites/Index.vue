<script setup>
import { ref, computed, watch, nextTick } from 'vue';
import { router, usePage, Head, Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import MatchCard from '@/Components/MatchCard.vue';
import ToastNotification from '@/Components/ToastNotification.vue';
import { useJokerMap } from '@/composables/useJokerMap';

const props = defineProps({
    leagues:      { type: Array,  default: () => [] },
    leagueId:     { type: Number, default: null },
    season:       { type: String, default: '' },
    rounds:       { type: Array,  default: () => [] },
    currentRound: { type: String, default: '' },
    fixtures:     { type: Array,  default: () => [] },
    isVip:        { type: Boolean, default: false },
    myPools:      { type: Array,  default: () => [] },
});

const user = computed(() => usePage().props.auth.user);

// ── Bolões para broadcast ────────────────────────────────────────────────────
// IDs dos bolões que devem receber cópia do palpite (padrão: todos)
const selectedPoolIds = ref([]);

watch(() => props.myPools, (pools) => {
    selectedPoolIds.value = pools.map(p => p.id);
}, { immediate: true });

function togglePool(id) {
    const idx = selectedPoolIds.value.indexOf(id);
    if (idx === -1) selectedPoolIds.value.push(id);
    else selectedPoolIds.value.splice(idx, 1);
}
function toggleAllPools() {
    if (selectedPoolIds.value.length === props.myPools.length) {
        selectedPoolIds.value = [];
    } else {
        selectedPoolIds.value = props.myPools.map(p => p.id);
    }
}

function goToRound(round) {
    router.get(route('palpites.index'), { league_id: props.leagueId, season: props.season, round },
        { preserveScroll: true, preserveState: true });
}
function changeLeague(leagueId) {
    router.get(route('palpites.index'), { league_id: leagueId }, { preserveScroll: false });
}

const toastMessage = ref('');
const toastType    = ref('success');
const toastVisible = ref(false);

const { onJokerChanged, isJokerActiveFor } = useJokerMap(() => props.fixtures);

function showToast(msg, type = 'success') {
    toastMessage.value = msg; toastType.value = type; toastVisible.value = true;
}
function onGuessSaved(msg) { showToast(msg, 'success'); }
function onGuessError(msg)  { showToast(msg, 'error'); }

const currentRoundIndex = computed(() => props.rounds.indexOf(props.currentRound));
const hasPrev = computed(() => currentRoundIndex.value > 0);
const hasNext = computed(() => currentRoundIndex.value < props.rounds.length - 1);
function prevRound() { if (hasPrev.value) goToRound(props.rounds[currentRoundIndex.value - 1]); }
function nextRound() { if (hasNext.value) goToRound(props.rounds[currentRoundIndex.value + 1]); }

function roundLabel(round) {
    const m = round.match(/\d+$/);
    return m ? `Rodada ${m[0]}` : round;
}

// ── Auto-scroll para a rodada ativa ─────────────────────────────────────────
const roundsScrollRef = ref(null);

function scrollToActiveRound() {
    nextTick(() => {
        if (!roundsScrollRef.value) return;
        const active = roundsScrollRef.value.querySelector('[data-active="true"]');
        if (!active) return;
        const container = roundsScrollRef.value;
        const offset = active.offsetLeft - container.offsetWidth / 2 + active.offsetWidth / 2;
        container.scrollTo({ left: offset, behavior: 'smooth' });
    });
}

watch(() => props.currentRound, scrollToActiveRound, { immediate: true });
watch(() => props.leagueId, scrollToActiveRound);
</script>

<template>
    <Head title="Palpites" />

    <AppLayout title="Palpites">

        <!-- Header mobile -->
        <template #mobile-header>
            <header class="bg-petroleo shadow-lg">
                <div class="flex items-center justify-between px-4 py-3">
                    <div class="flex items-center gap-2">
                        <span class="text-canario text-xl">⚽</span>
                        <span class="text-white font-display font-bold text-lg leading-none">Palpites</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span v-if="isVip" class="text-[10px] bg-canario text-black font-black uppercase px-2 py-0.5 rounded-full">👑 VIP</span>
                        <Link :href="route('profile.edit')">
                            <div class="w-8 h-8 rounded-full bg-petroleo-400 ring-2 ring-canario/30 flex items-center justify-center text-white font-bold text-sm">
                                {{ user.name?.charAt(0)?.toUpperCase() }}
                            </div>
                        </Link>
                    </div>
                </div>
            </header>
        </template>

        <template #header-right>
            <span v-if="isVip" class="text-[10px] bg-canario text-black font-black uppercase px-2 py-0.5 rounded-full">👑 VIP</span>
        </template>

        <div class="w-full px-2 sm:px-4 md:px-8 pt-4">

            <!-- Seletor de Liga -->
            <div v-if="leagues.length > 1" class="mb-4">
                <select :value="leagueId" @change="changeLeague($event.target.value)"
                    class="w-full md:w-72 bg-gray-800 text-white border border-gray-700 rounded-xl px-3 py-2 text-sm focus:outline-none focus:border-canario">
                    <option v-for="league in leagues" :key="league.id" :value="league.id">{{ league.name }}</option>
                </select>
            </div>

            <!-- Bolões para receber o palpite -->
            <div v-if="myPools.length > 0" class="mb-4 p-3 bg-gray-800/60 border border-gray-700 rounded-xl">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-gray-400 text-xs font-bold uppercase tracking-wide">Copiar palpite para os bolões:</span>
                    <button @click="toggleAllPools"
                        class="text-[11px] text-canario font-bold hover:underline">
                        {{ selectedPoolIds.length === myPools.length ? 'Desmarcar todos' : 'Marcar todos' }}
                    </button>
                </div>
                <div class="flex flex-wrap gap-2">
                    <button
                        v-for="pool in myPools" :key="pool.id"
                        @click="togglePool(pool.id)"
                        :class="[
                            'flex items-center gap-1.5 text-xs font-bold px-3 py-1.5 rounded-full border transition-colors',
                            selectedPoolIds.includes(pool.id)
                                ? 'bg-canario/20 border-canario text-canario'
                                : 'bg-gray-700/50 border-gray-600 text-gray-500 hover:border-gray-400 hover:text-gray-300'
                        ]">
                        <span>{{ selectedPoolIds.includes(pool.id) ? '✓' : '+' }}</span>
                        {{ pool.name }}
                    </button>
                </div>
                <p v-if="selectedPoolIds.length === 0" class="text-gray-600 text-[11px] mt-2 italic">
                    Nenhum bolão selecionado — o palpite não contará pontos.
                </p>
            </div>

            <!-- Vazio: sem ligas -->
            <div v-if="leagues.length === 0" class="mt-16 text-center">
                <div class="text-6xl mb-4">⚽</div>
                <p class="text-gray-400 text-lg font-bold">Nenhuma liga ativa</p>
                <p class="text-gray-600 text-sm mt-1">Execute <code class="bg-gray-800 px-1 py-0.5 rounded text-canario">php artisan arena:import-league 71 2024</code> para importar jogos.</p>
            </div>

            <template v-else>
                <!-- Navegação de Rodadas -->
                <div class="flex items-center gap-2 mb-4">
                    <button @click="prevRound" :disabled="!hasPrev"
                        class="w-9 h-9 flex items-center justify-center rounded-lg bg-gray-800 text-gray-400 hover:text-white hover:bg-gray-700 disabled:opacity-30 transition-colors shrink-0">‹</button>
                    <div ref="roundsScrollRef" class="flex-1 overflow-x-auto no-scrollbar">
                        <div class="flex gap-1 min-w-max">
                            <button v-for="round in rounds" :key="round" @click="goToRound(round)"
                                :data-active="round === currentRound ? 'true' : 'false'"
                                :class="['px-3 py-1.5 rounded-lg text-xs font-bold whitespace-nowrap transition-colors',
                                    round === currentRound ? 'bg-canario text-black' : 'bg-gray-800 text-gray-400 hover:bg-gray-700 hover:text-white']">
                                {{ roundLabel(round) }}
                            </button>
                        </div>
                    </div>
                    <button @click="nextRound" :disabled="!hasNext"
                        class="w-9 h-9 flex items-center justify-center rounded-lg bg-gray-800 text-gray-400 hover:text-white hover:bg-gray-700 disabled:opacity-30 transition-colors shrink-0">›</button>
                </div>

                <!-- Layout 3 colunas: anúncio | jogos | anúncio -->
                <div class="flex gap-3">

                    <!-- Espaço lateral esquerdo (desktop only) -->
                    <aside class="hidden lg:block w-[160px] shrink-0"></aside>

                    <!-- Coluna Central: título + jogos -->
                    <div class="flex-1 min-w-0">

                        <!-- Título da rodada -->
                        <div class="mb-4 flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <h2 class="text-white font-display font-bold text-base uppercase tracking-wide">
                                    {{ currentRound ? roundLabel(currentRound) : 'Selecione uma rodada' }}
                                </h2>
                                <span v-if="fixtures.some(f => f.status === 'NS' && !f.is_locked)"
                                    class="text-[10px] font-black uppercase tracking-wider bg-canario/20 text-canario border border-canario/40 px-2 py-0.5 rounded-full">
                                    Próxima
                                </span>
                                <span v-else-if="fixtures.some(f => ['LIVE','HT'].includes(f.status))"
                                    class="text-[10px] font-black uppercase tracking-wider bg-red-500/20 text-red-400 border border-red-500/40 px-2 py-0.5 rounded-full animate-pulse">
                                    Ao Vivo
                                </span>
                            </div>
                            <span class="text-gray-500 text-xs">{{ season }}</span>
                        </div>

                        <!-- Grid de partidas -->
                        <div v-if="fixtures.length > 0" class="grid grid-cols-1 sm:grid-cols-2 gap-2 md:gap-3">
                            <MatchCard v-for="fixture in fixtures" :key="fixture.id"
                                :fixture="fixture" :is-vip="isVip"
                                :is-joker-active="isJokerActiveFor(fixture)"
                                :broadcast-pool-ids="selectedPoolIds"
                                @saved="onGuessSaved" @error="onGuessError" @joker-changed="onJokerChanged" />
                        </div>

                    </div>

                    <!-- Espaço lateral direito (desktop only) -->
                    <aside class="hidden lg:block w-[160px] shrink-0"></aside>

                </div>

                <div v-if="fixtures.length === 0" class="mt-12 text-center">
                    <div class="text-5xl mb-3">📅</div>
                    <p class="text-gray-500 text-sm">Nenhum jogo nesta rodada.</p>
                </div>
            </template>
        </div>

        <ToastNotification :message="toastMessage" :type="toastType" :visible="toastVisible" @close="toastVisible = false" />
    </AppLayout>
</template>

<style scoped>
.no-scrollbar::-webkit-scrollbar { display: none; }
.no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
</style>
