<script setup>
import { ref, computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import MatchCard from '@/Components/MatchCard.vue';
import RankingTable from '@/Components/RankingTable.vue';
import ToastNotification from '@/Components/ToastNotification.vue';
import ForecastTab from '@/Pages/Pools/Partials/ForecastTab.vue';
import { useJokerMap } from '@/composables/useJokerMap';

const props = defineProps({
    pool:          { type: Object, required: true },
    ranking:       { type: Array,  default: () => [] },
    palpites:      { type: Array,  default: () => [] },
    rounds:        { type: Array,  default: () => [] },
    roundsRanking: { type: Array,  default: () => [] },
    standings:     { type: Array,  default: () => [] },
    currentRound:  { type: String, default: null },
    currentUserId: { type: Number, default: null },
});

// ── Tabs ─────────────────────────────────────────────────────────────────────
const activeTab = ref('ranking');
const tabs = computed(() => {
    const base = [
        { id: 'ranking',  label: '🏅 Ranking'  },
        { id: 'palpites', label: '📝 Palpites' },
        { id: 'tabela',   label: '📊 Tabela'   },
        { id: 'regras',   label: '📋 Regras'   },
    ];
    if (props.pool.forecast_enabled) {
        base.splice(2, 0, { id: 'forecast', label: '🔮 Prognóstico' });
    }
    return base;
});

// ── Zona de classificação (Brasileirão Série A padrão) ─────────────────────
function zoneClass(pos, total) {
    if (pos <= 4)                  return 'border-l-2 border-green-500';
    if (pos === 5)                 return 'border-l-2 border-green-700';
    if (pos >= 6 && pos <= 12)    return 'border-l-2 border-blue-600';
    if (pos >= total - 3 && total >= 10) return 'border-l-2 border-red-600';
    return 'border-l-2 border-transparent';
}

// ── Convite ──────────────────────────────────────────────────────────────────
const toast  = ref(null);
const copied = ref(false);

async function copyInviteLink() {
    try {
        await navigator.clipboard.writeText(props.pool.invite_url);
        copied.value = true;
        toast.value?.show('Link copiado!', 'success');
        setTimeout(() => (copied.value = false), 2500);
    } catch {
        toast.value?.show('Não foi possível copiar.', 'error');
    }
}

function whatsappShare() {
    const text = encodeURIComponent(`🏆 Participe do bolão "${props.pool.name}"!\n${props.pool.invite_url}`);
    window.open(`https://wa.me/?text=${text}`, '_blank');
}

function leavePool() {
    if (!confirm('Tem certeza que quer sair do bolão?')) return;
    router.delete(route('pools.destroy', props.pool.id));
}

// ── Helpers ──────────────────────────────────────────────────────────────────
const modeLabels = { classic: 'Clássico', shooter: 'Atirador', retranqueiro: 'Retranqueiro' };

function roundLabel(round) {
    const m = round?.match(/\d+$/);
    return m ? `Rodada ${m[0]}` : round;
}


// ── Seletor de rodada no ranking ─────────────────────────────────────────────
const selectedRound = ref(null); // null = Geral

const activeRoundData = computed(() => {
    if (!selectedRound.value) return null;
    return props.roundsRanking.find(r => r.round === selectedRound.value) ?? null;
});

const visibleRanking = computed(() => {
    if (!selectedRound.value || !activeRoundData.value) return props.ranking;
    return activeRoundData.value.entries ?? [];
});

const isRoundView   = computed(() => !!selectedRound.value);
const roundChampion = computed(() => activeRoundData.value?.entries?.find(e => e.is_champion) ?? null);

// Minha posição no ranking
const myRankEntry = computed(() => props.ranking.find(r => r.user_id === props.currentUserId));

// Jogos com palpite meu vs sem
const guessedCount  = computed(() => props.palpites.filter(f => f.guess).length);
const pendingCount  = computed(() => props.palpites.filter(f => !f.guess && !f.is_locked).length);

// ── Joker state (por rodada) ──────────────────────────────────────────────
const { onJokerChanged, isJokerActiveFor } = useJokerMap(() => props.palpites);

// ── Navegação de rodada (palpites) ────────────────────────────────────────
function goToPalpitesRound(round) {
    router.get(route('pools.show', props.pool.id), { round }, { preserveState: true, only: ['palpites', 'currentRound'] });
}

function onGuessSaved(msg) { toast.value?.show(msg, 'success'); }
function onGuessError(msg)  { toast.value?.show(msg, 'error'); }
</script>

<template>
    <Head :title="pool.name" />

    <AppLayout :title="pool.name" :back-href="route('pools.index')">

        <template #mobile-header>
            <header class="bg-petroleo shadow-lg">
                <div class="flex items-center gap-3 px-4 py-3">
                    <Link :href="route('pools.index')" class="text-gray-300 hover:text-white text-xl shrink-0">‹</Link>
                    <div class="flex items-center gap-2 min-w-0 flex-1">
                        <div class="w-7 h-7 rounded-lg bg-gray-700 flex items-center justify-center shrink-0 overflow-hidden">
                            <img v-if="pool.league?.logo_url" :src="pool.league.logo_url" class="w-5 h-5 object-contain" />
                            <span v-else class="text-sm">⚽</span>
                        </div>
                        <div class="min-w-0">
                            <h1 class="text-white font-display font-bold text-sm truncate leading-tight">{{ pool.name }}</h1>
                            <p class="text-gray-400 text-[10px]">{{ pool.league?.name }} · {{ pool.season }}</p>
                        </div>
                    </div>
                    <span v-if="pool.is_owner" class="text-[9px] bg-canario/20 text-canario font-black px-2 py-0.5 rounded-full uppercase shrink-0">dono</span>
                </div>
            </header>
        </template>

        <div class="w-full px-4 md:px-8 pt-4 pb-2 max-w-4xl mx-auto">

            <!-- ═══ HERO CARD ════════════════════════════════════════════════ -->
            <div class="bg-gray-800 border border-gray-700 rounded-2xl p-4 mb-4">

                <!-- Cabeçalho do bolão -->
                <div class="flex items-center gap-3 mb-4">
                    <div class="w-12 h-12 rounded-xl bg-gray-700 flex items-center justify-center shrink-0 overflow-hidden">
                        <img v-if="pool.league?.logo_url" :src="pool.league.logo_url" class="w-10 h-10 object-contain" />
                        <span v-else class="text-2xl">⚽</span>
                    </div>
                    <div class="flex-1 min-w-0">
                        <h2 class="text-white font-display font-black text-lg truncate leading-tight">{{ pool.name }}</h2>
                        <p class="text-gray-400 text-xs">{{ pool.league?.name }} · Temporada {{ pool.season }}</p>
                    </div>
                    <span v-if="pool.is_owner" class="text-[9px] bg-canario/20 text-canario border border-canario/30 font-black px-2 py-0.5 rounded-full uppercase shrink-0">dono</span>
                </div>

                <!-- Stats row -->
                <div class="grid grid-cols-3 gap-2 mb-4">
                    <div class="bg-gray-900 rounded-xl p-2.5 text-center">
                        <p class="text-canario text-lg font-black leading-none">{{ pool.member_count }}</p>
                        <p class="text-gray-500 text-[10px] mt-0.5 uppercase tracking-wide">Membros</p>
                    </div>
                    <div class="bg-gray-900 rounded-xl p-2.5 text-center">
                        <p class="text-white text-lg font-black leading-none">{{ myRankEntry ? `${myRankEntry.current_rank}º` : '–' }}</p>
                        <p class="text-gray-500 text-[10px] mt-0.5 uppercase tracking-wide">Minha pos.</p>
                    </div>
                    <div class="bg-gray-900 rounded-xl p-2.5 text-center">
                        <p class="text-white text-sm font-black leading-none pt-0.5">{{ modeLabels[pool.game_mode] ?? pool.game_mode }}</p>
                        <p class="text-gray-500 text-[10px] mt-0.5 uppercase tracking-wide">Modo</p>
                    </div>
                </div>

                <!-- Botões de compartilhar -->
                <div class="flex gap-2">
                    <button @click="whatsappShare"
                        class="flex-1 bg-green-700 hover:bg-green-600 text-white font-bold text-sm py-2.5 rounded-xl transition-colors flex items-center justify-center gap-2">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347z"/>
                            <path d="M12 0C5.373 0 0 5.373 0 12c0 2.117.554 4.103 1.524 5.83L.057 23.999l6.305-1.654A11.954 11.954 0 0012 24c6.627 0 12-5.373 12-12S18.627 0 12 0zm0 21.818a9.818 9.818 0 01-5.006-1.372l-.359-.213-3.723.977.994-3.634-.234-.374A9.818 9.818 0 1112 21.818z"/>
                        </svg>
                        WhatsApp
                    </button>
                    <button @click="copyInviteLink"
                        :class="['flex-1 text-sm font-bold py-2.5 rounded-xl transition-colors flex items-center justify-center gap-2',
                            copied ? 'bg-green-800/50 text-green-400 border border-green-700' : 'bg-gray-700 hover:bg-gray-600 text-white']">
                        <span>{{ copied ? '✓' : '🔗' }}</span>
                        {{ copied ? 'Copiado!' : 'Copiar Link' }}
                    </button>
                </div>

            </div>

            <!-- ═══ TABS SELECTOR ════════════════════════════════════════════ -->
            <div class="flex gap-1 bg-gray-900 rounded-xl p-1 mb-4">
                <button v-for="tab in tabs" :key="tab.id" @click="activeTab = tab.id"
                    :class="[
                        'flex-1 py-2 text-xs font-bold rounded-lg transition-all duration-200',
                        activeTab === tab.id
                            ? 'bg-canario text-petroleo shadow-sm'
                            : 'text-gray-400 hover:text-white'
                    ]">
                    {{ tab.label }}
                </button>
            </div>

            <!-- ═══ TAB: RANKING ═════════════════════════════════════════════ -->
            <div v-show="activeTab === 'ranking'">

                <!-- Minha posição destaque (apenas ranking geral) -->
                <div v-if="myRankEntry && !isRoundView" class="bg-petroleo/30 border border-canario/20 rounded-xl p-4 mb-4 flex items-center gap-4">
                    <div :class="[
                        'w-10 h-10 rounded-full flex items-center justify-center text-lg font-black shrink-0',
                        myRankEntry.current_rank === 1 ? 'bg-yellow-400 text-yellow-900' :
                        myRankEntry.current_rank === 2 ? 'bg-gray-400 text-gray-900' :
                        myRankEntry.current_rank === 3 ? 'bg-orange-600 text-white' :
                        'bg-gray-700 text-white'
                    ]">
                        {{ myRankEntry.current_rank }}º
                    </div>
                    <div class="flex-1">
                        <p class="text-canario text-xs font-bold uppercase tracking-wide mb-0.5">Minha posição</p>
                        <p class="text-white font-black text-base leading-none">{{ myRankEntry.name }}</p>
                        <p v-if="myRankEntry.handle" class="text-gray-500 text-[11px] mt-0.5">@{{ myRankEntry.handle }}</p>
                    </div>
                    <div class="text-right">
                        <p class="text-canario font-black text-2xl leading-none">{{ myRankEntry.total_points }}</p>
                        <p class="text-gray-500 text-[11px] mt-0.5">pontos</p>
                    </div>
                </div>

                <!-- Campeão da rodada banner (apenas na view de rodada) -->
                <div v-if="isRoundView && roundChampion"
                    class="bg-yellow-900/30 border border-yellow-600/40 rounded-xl px-4 py-3 mb-4 flex items-center gap-3">
                    <span class="text-2xl shrink-0">🏆</span>
                    <div>
                        <p class="text-yellow-400 text-[10px] font-black uppercase tracking-wider">Campeão · {{ roundLabel(selectedRound) }}</p>
                        <p class="text-white font-black text-sm leading-tight">{{ roundChampion.name }}</p>
                        <p class="text-yellow-500 font-bold text-xs">{{ roundChampion.points }} pts nessa rodada</p>
                    </div>
                </div>

                <!-- Seletor de rodada: pills horizontais -->
                <div v-if="roundsRanking.length > 0"
                    class="-mx-4 md:mx-0 overflow-x-auto scrollbar-hide mb-4">
                    <div class="flex gap-1.5 px-4 md:px-0 pb-1" style="width: max-content; min-width: 100%;">
                        <!-- Pill: Geral -->
                        <button
                            @click="selectedRound = null"
                            :class="[
                                'shrink-0 text-xs font-bold px-3 py-1.5 rounded-full transition-all border',
                                !isRoundView
                                    ? 'bg-canario text-petroleo border-canario shadow'
                                    : 'border-gray-600 text-gray-400 hover:text-white hover:border-gray-400'
                            ]">
                            Geral
                        </button>
                        <!-- Pills de cada rodada -->
                        <button
                            v-for="rd in roundsRanking" :key="rd.round"
                            @click="selectedRound = rd.round"
                            :class="[
                                'shrink-0 text-xs font-bold px-3 py-1.5 rounded-full transition-all border whitespace-nowrap',
                                selectedRound === rd.round
                                    ? 'bg-canario text-petroleo border-canario shadow'
                                    : 'border-gray-600 text-gray-400 hover:text-white hover:border-gray-400'
                            ]">
                            {{ roundLabel(rd.round) }}
                        </button>
                    </div>
                </div>

                <!-- Tabela de ranking -->
                <RankingTable
                    v-if="visibleRanking.length > 0"
                    :ranking="visibleRanking"
                    :current-user-id="currentUserId"
                    :is-round-view="isRoundView"
                    :points-key="isRoundView ? 'points' : 'total_points'"
                />
                <div v-else class="bg-gray-800 border border-dashed border-gray-700 rounded-xl p-8 text-center">
                    <div class="text-4xl mb-2">🏆</div>
                    <p class="text-gray-400 text-sm font-semibold">Ranking ainda não disponível</p>
                    <p class="text-gray-600 text-xs mt-1">Dê os primeiros palpites para começar!</p>
                </div>
            </div>

            <!-- ═══ TAB: PALPITES ════════════════════════════════════════════ -->
            <div v-show="activeTab === 'palpites'">

                <!-- Resumo da rodada -->
                <div v-if="currentRound" class="flex items-center justify-between mb-3">
                    <h3 class="text-white font-bold text-sm">{{ roundLabel(currentRound) }}</h3>
                    <div class="flex gap-2 text-xs">
                        <span class="bg-green-900/50 text-green-400 font-bold px-2 py-0.5 rounded-lg">
                            ✓ {{ guessedCount }}/{{ palpites.length }} palpitados
                        </span>
                        <span v-if="pendingCount > 0" class="bg-red-900/50 text-red-400 font-bold px-2 py-0.5 rounded-lg">
                            {{ pendingCount }} pendente{{ pendingCount > 1 ? 's' : '' }}
                        </span>
                    </div>
                </div>

                <!-- Seletor de rodada -->
                <div v-if="rounds.length > 1" class="-mx-4 md:mx-0 overflow-x-auto scrollbar-hide mb-4">
                    <div class="flex gap-1.5 px-4 md:px-0 pb-1" style="width: max-content; min-width: 100%;">
                        <button
                            v-for="r in rounds" :key="r"
                            @click="goToPalpitesRound(r)"
                            :class="[
                                'shrink-0 text-xs font-bold px-3 py-1.5 rounded-full transition-all border whitespace-nowrap',
                                r === currentRound
                                    ? 'bg-canario text-petroleo border-canario shadow'
                                    : 'border-gray-600 text-gray-400 hover:text-white hover:border-gray-400'
                            ]">
                            {{ roundLabel(r) }}
                        </button>
                    </div>
                </div>

                <!-- MatchCards interativos -->
                <div v-if="palpites.length > 0" class="space-y-3">
                    <MatchCard
                        v-for="f in palpites" :key="f.id"
                        :fixture="f"
                        :is-vip="pool.settings?.is_vip ?? false"
                        :pool-id="pool.id"
                        :is-joker-active="isJokerActiveFor(f)"
                        :consensus="f.consensus ?? null"
                        @saved="onGuessSaved"
                        @error="onGuessError"
                        @joker-changed="onJokerChanged"
                    />
                </div>

                <!-- Sem jogos -->
                <div v-else class="bg-gray-800 border border-dashed border-gray-700 rounded-xl p-8 text-center">
                    <div class="text-4xl mb-2">📅</div>
                    <p class="text-gray-400 text-sm font-semibold">Nenhuma rodada ativa</p>
                    <p class="text-gray-600 text-xs mt-1">Os jogos aparecerão aqui quando a rodada começar</p>
                </div>
            </div>

            <!-- ═══ TAB: TABELA ═══════════════════════════════════════════ -->
            <div v-show="activeTab === 'tabela'">

                <div v-if="standings.length === 0" class="bg-gray-800 border border-dashed border-gray-700 rounded-xl p-8 text-center">
                    <div class="text-4xl mb-2">📊</div>
                    <p class="text-gray-400 text-sm font-semibold">Nenhum jogo finalizado ainda</p>
                    <p class="text-gray-600 text-xs mt-1">A tabela será calculada assim que houver resultados</p>
                </div>

                <div v-else class="overflow-hidden rounded-xl border border-gray-700 bg-gray-900">

                    <!-- Legenda das zonas -->
                    <div class="flex flex-wrap gap-x-4 gap-y-1 px-3 py-2 bg-gray-800 border-b border-gray-700 text-[10px] text-gray-500">
                        <span class="flex items-center gap-1"><span class="w-1.5 h-1.5 rounded-full bg-green-500 inline-block"></span>Libertadores</span>
                        <span class="flex items-center gap-1"><span class="w-1.5 h-1.5 rounded-full bg-blue-500 inline-block"></span>Sul-Americana</span>
                        <span class="flex items-center gap-1"><span class="w-1.5 h-1.5 rounded-full bg-red-500 inline-block"></span>Rebaixamento</span>
                    </div>

                    <!-- Cabeçalho -->
                    <div class="hidden sm:grid grid-cols-[2rem_1fr_2rem_2rem_2rem_2rem_2.5rem_2.5rem_2.5rem_2.5rem] gap-1 items-center px-2 py-1.5 bg-gray-800/60 border-b border-gray-700 text-[10px] font-bold uppercase tracking-wider text-gray-500">
                        <span class="text-center">#</span>
                        <span class="pl-8">Clube</span>
                        <span class="text-center">PJ</span>
                        <span class="text-center">V</span>
                        <span class="text-center">E</span>
                        <span class="text-center">D</span>
                        <span class="text-center">GP</span>
                        <span class="text-center">GC</span>
                        <span class="text-center">SG</span>
                        <span class="text-center text-canario">PTS</span>
                    </div>

                    <!-- Linha de cada time -->
                    <div
                        v-for="(team, idx) in standings"
                        :key="team.name"
                        :class="[
                            'flex sm:grid sm:grid-cols-[2rem_1fr_2rem_2rem_2rem_2rem_2.5rem_2.5rem_2.5rem_2.5rem] gap-1 items-center px-2 py-2 border-t border-gray-700/40',
                            zoneClass(team.pos, standings.length),
                            idx % 2 === 0 ? 'bg-gray-900' : 'bg-gray-900/60',
                        ]">

                        <!-- Posição -->
                        <span class="hidden sm:block text-center text-xs font-black text-gray-500 w-6 shrink-0">{{ team.pos }}</span>

                        <!-- Clube -->
                        <div class="flex items-center gap-2 flex-1 min-w-0">
                            <span class="sm:hidden text-[10px] font-black text-gray-600 w-5 shrink-0">{{ team.pos }}</span>
                            <div class="w-6 h-6 rounded-full bg-gray-700 shrink-0 flex items-center justify-center overflow-hidden">
                                <img v-if="team.logo" :src="team.logo" :alt="team.name" class="w-5 h-5 object-contain" />
                                <span v-else class="text-[10px]">⚽</span>
                            </div>
                            <span class="text-white text-xs font-bold truncate leading-tight">{{ team.name }}</span>
                        </div>

                        <!-- PJ -->
                        <span class="text-center text-xs text-gray-400 tabular-nums">{{ team.pj }}</span>

                        <!-- V -->
                        <span class="text-center text-xs text-green-400 font-bold tabular-nums">{{ team.v }}</span>

                        <!-- E -->
                        <span class="text-center text-xs text-gray-400 tabular-nums">{{ team.e }}</span>

                        <!-- D -->
                        <span class="text-center text-xs text-red-400 tabular-nums">{{ team.d }}</span>

                        <!-- GP -->
                        <span class="hidden sm:block text-center text-xs text-gray-400 tabular-nums">{{ team.gp }}</span>

                        <!-- GC -->
                        <span class="hidden sm:block text-center text-xs text-gray-400 tabular-nums">{{ team.gc }}</span>

                        <!-- SG -->
                        <span :class="['hidden sm:block text-center text-xs font-bold tabular-nums', team.sg > 0 ? 'text-green-400' : team.sg < 0 ? 'text-red-400' : 'text-gray-400']">{{ team.sg > 0 ? '+' : '' }}{{ team.sg }}</span>

                        <!-- Pts -->
                        <span class="text-center text-canario text-xs font-black tabular-nums">{{ team.pts }}</span>

                    </div>

                    <!-- Legenda mobile (apenas GP/GC/SG ocultos) -->
                    <div class="sm:hidden px-3 py-2 border-t border-gray-700/50 text-[10px] text-gray-600">
                        PJ = jogos · V = vitórias · E = empates · D = derrotas · PTS = pontos
                    </div>

                </div>

            </div>

            <!-- ═══ TAB: PROGNÓSTICO ════════════════════════════════════════ -->
            <div v-if="pool.forecast_enabled" v-show="activeTab === 'forecast'">
                <ForecastTab
                    :pool="pool"
                    :current-user-id="currentUserId"
                    :active="activeTab === 'forecast'"
                />
            </div>

            <!-- ═══ TAB: REGRAS ══════════════════════════════════════════════ -->
            <div v-show="activeTab === 'regras'" class="space-y-4">

                <!-- Descrição -->
                <div v-if="pool.description" class="bg-gray-800 border border-gray-700 rounded-xl p-4">
                    <h3 class="text-gray-400 text-xs font-bold uppercase tracking-wide mb-2">Sobre o Bolão</h3>
                    <p class="text-gray-300 text-sm leading-relaxed">{{ pool.description }}</p>
                </div>

                <!-- Modo de jogo + limites -->
                <div class="bg-gray-800 border border-gray-700 rounded-xl p-4">
                    <h3 class="text-gray-400 text-xs font-bold uppercase tracking-wide mb-3">Configurações</h3>
                    <div class="space-y-2 text-sm">
                        <div class="flex justify-between">
                            <span class="text-gray-400">Modo de jogo</span>
                            <span class="text-white font-bold">{{ modeLabels[pool.game_mode] ?? pool.game_mode }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-400">Máx. membros</span>
                            <span class="text-white font-bold">{{ pool.max_members ?? '∞ Ilimitado' }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-400">Liga</span>
                            <span class="text-white font-bold">{{ pool.league?.name }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-400">Temporada</span>
                            <span class="text-white font-bold">{{ pool.season }}</span>
                        </div>
                    </div>
                </div>

                <!-- Tabela de Pontuação -->
                <div class="bg-gray-800 border border-gray-700 rounded-xl p-4">
                    <h3 class="text-gray-400 text-xs font-bold uppercase tracking-wide mb-3">Tabela de Pontuação</h3>
                    <div class="space-y-0 divide-y divide-gray-700/50">
                        <div v-for="(pts, key) in {
                            '🎯 Placar Exato':       pool.scoring?.exact_score,
                            '✅ Vencedor + Saldo':   pool.scoring?.winner_plus_diff,
                            '👍 Vencedor Certo':     pool.scoring?.winner_only,
                            '🤝 Empate (não exato)': pool.scoring?.draw_not_exact,
                            '❌ Errou Tudo':          pool.scoring?.wrong ?? 0,
                        }" :key="key"
                        class="flex justify-between items-center py-2.5">
                            <span class="text-gray-300 text-sm">{{ key }}</span>
                            <span :class="['font-black text-sm', pts > 0 ? 'text-canario' : 'text-gray-600']">
                                {{ pts }} pts
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Membros -->
                <div class="bg-gray-800 border border-gray-700 rounded-xl overflow-hidden">
                    <div class="px-4 py-3 border-b border-gray-700 flex items-center justify-between">
                        <h3 class="text-gray-400 text-xs font-bold uppercase tracking-wide">Membros</h3>
                        <span class="text-gray-600 text-xs">{{ ranking.length }}</span>
                    </div>
                    <div class="divide-y divide-gray-700/30">
                        <div v-for="member in ranking" :key="member.user_id"
                            class="flex items-center gap-3 px-4 py-3">
                            <div class="relative shrink-0">
                                <img v-if="member.avatar_url" :src="member.avatar_url"
                                    class="w-8 h-8 rounded-full object-cover" />
                                <div v-else
                                    class="w-8 h-8 rounded-full bg-petroleo-400 flex items-center justify-center text-white font-bold text-xs">
                                    {{ member.name?.charAt(0)?.toUpperCase() }}
                                </div>
                                <span v-if="member.is_vip"
                                    class="absolute -top-1 -right-1 text-[8px] bg-canario text-black rounded-full w-3.5 h-3.5 flex items-center justify-center">
                                    👑
                                </span>
                            </div>
                            <div class="flex-1 min-w-0">
                                <p :class="['text-sm font-bold truncate', member.user_id === currentUserId ? 'text-canario' : 'text-white']">
                                    {{ member.name }}
                                    <span v-if="member.user_id === currentUserId" class="text-[9px] font-normal text-gray-500 ml-1">(você)</span>
                                </p>
                                <p v-if="member.handle" class="text-gray-500 text-[10px]">@{{ member.handle }}</p>
                            </div>
                            <span class="text-canario text-sm font-black shrink-0">{{ member.total_points }} pts</span>
                        </div>
                    </div>
                </div>

                <!-- Código do bolão -->
                <div class="bg-gray-800 border border-gray-700 rounded-xl p-4">
                    <h3 class="text-gray-400 text-xs font-bold uppercase tracking-wide mb-2">Código do Bolão</h3>
                    <div class="flex items-center gap-2">
                        <code class="flex-1 bg-gray-900 text-canario font-mono text-sm px-3 py-2 rounded-lg border border-gray-600 truncate">
                            {{ pool.invite_code }}
                        </code>
                        <button @click="copyInviteLink"
                            :class="['px-3 py-2 rounded-lg text-xs font-bold transition-colors shrink-0',
                                copied ? 'bg-green-700 text-white' : 'bg-gray-600 hover:bg-gray-500 text-white']">
                            {{ copied ? '✓' : 'Copiar link' }}
                        </button>
                    </div>
                </div>

                <!-- Perigo: Sair / Encerrar -->
                <div class="space-y-2 pt-1 pb-4">
                    <button v-if="!pool.is_owner" @click="leavePool"
                        class="w-full border border-red-800/60 text-red-400 hover:bg-red-950/50 text-sm font-bold py-3 rounded-xl transition-colors">
                        🚪 Sair do Bolão
                    </button>
                    <button v-if="pool.is_owner" @click="leavePool"
                        class="w-full border border-red-800/60 text-red-400 hover:bg-red-950/50 text-sm font-bold py-3 rounded-xl transition-colors">
                        🗑️ Encerrar Bolão
                    </button>
                </div>

            </div>

        </div>

        <ToastNotification ref="toast" />
    </AppLayout>
</template>
