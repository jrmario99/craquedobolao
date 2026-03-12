<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';

const props = defineProps({
    myPools:           { type: Array,   default: () => [] },
    totalPoints:       { type: Number,  default: 0 },
    bestRank:          { type: Number,  default: null },
    guessCount:        { type: Number,  default: 0 },
    pendingChallenges: { type: Array,   default: () => [] },
    activeChallenges:  { type: Array,   default: () => [] },
    nextFixtures:      { type: Array,   default: () => [] },
    isVip:             { type: Boolean, default: false },
});

const user = computed(() => usePage().props.auth.user);

function formatDate(iso) {
    if (!iso) return '';
    return new Date(iso).toLocaleDateString('pt-BR', {
        weekday: 'short', day: '2-digit', month: '2-digit',
        hour: '2-digit', minute: '2-digit',
    });
}

function roundLabel(round) {
    const m = round?.match(/\d+$/);
    return m ? `Rodada ${m[0]}` : round;
}

const fixtureStatusLabel = { FT: 'Encerrado', LIVE: '🔴 Ao Vivo', HT: '⏸ Intervalo', NS: 'Em breve' };
</script>

<template>
    <Head title="Dashboard" />

    <AppLayout title="Dashboard">

        <template #mobile-header>
            <header class="bg-petroleo shadow-lg">
                <div class="flex items-center justify-between px-4 py-3">
                    <div>
                        <p class="text-gray-400 text-[11px]">Olá,</p>
                        <p class="text-white font-display font-bold text-base leading-tight">{{ user.name }}</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <span v-if="isVip" class="text-[10px] bg-canario text-black font-black uppercase px-2 py-0.5 rounded-full">👑 VIP</span>
                        <Link :href="route('profile.edit')">
                            <div class="w-9 h-9 rounded-full bg-petroleo-400 ring-2 ring-canario/30 flex items-center justify-center text-white font-bold text-sm">
                                {{ user.name?.charAt(0)?.toUpperCase() }}
                            </div>
                        </Link>
                    </div>
                </div>
            </header>
        </template>

        <div class="w-full px-4 md:px-8 pt-4 pb-8 space-y-6">

            <!-- ═══ Boas-vindas + stats ═══════════════════════════════════════ -->
            <div>
                <p class="text-gray-400 text-sm mb-3">Bem-vindo de volta, <span class="text-white font-bold">{{ user.name }}</span> 👋</p>

                <div class="grid grid-cols-3 gap-3">
                    <div class="bg-gray-800 border border-gray-700 rounded-xl p-3 text-center">
                        <p class="text-canario text-2xl font-black leading-none">{{ totalPoints }}</p>
                        <p class="text-gray-500 text-[10px] mt-1 uppercase tracking-wide">Pontos</p>
                    </div>
                    <div class="bg-gray-800 border border-gray-700 rounded-xl p-3 text-center">
                        <p class="text-white text-2xl font-black leading-none">{{ bestRank ? `${bestRank}º` : '–' }}</p>
                        <p class="text-gray-500 text-[10px] mt-1 uppercase tracking-wide">Melhor pos.</p>
                    </div>
                    <div class="bg-gray-800 border border-gray-700 rounded-xl p-3 text-center">
                        <p class="text-white text-2xl font-black leading-none">{{ guessCount }}</p>
                        <p class="text-gray-500 text-[10px] mt-1 uppercase tracking-wide">Palpites</p>
                    </div>
                </div>
            </div>

            <!-- ═══ Alertas X1 pendentes ══════════════════════════════════════ -->
            <div v-if="pendingChallenges.length > 0" class="space-y-2">
                <h2 class="text-gray-400 text-xs font-bold uppercase tracking-widest">⚡ Desafios Pendentes</h2>
                <div v-for="c in pendingChallenges" :key="c.id"
                    class="bg-red-900/20 border border-red-700/50 rounded-xl p-3 flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-white text-sm font-bold leading-tight">{{ c.challenger_name }} te desafiou</p>
                        <p v-if="c.fixture_label" class="text-gray-400 text-xs mt-0.5 truncate">⚽ {{ c.fixture_label }}</p>
                    </div>
                    <Link :href="route('challenges.index')"
                        class="shrink-0 bg-canario text-petroleo font-black text-xs px-3 py-1.5 rounded-lg hover:bg-yellow-300 transition-colors">
                        Responder
                    </Link>
                </div>
            </div>

            <!-- ═══ Meus Bolões ════════════════════════════════════════════════ -->
            <div>
                <div class="flex items-center justify-between mb-3">
                    <h2 class="text-gray-400 text-xs font-bold uppercase tracking-widest">🏆 Meus Bolões</h2>
                    <Link :href="route('pools.index')" class="text-canario text-xs font-bold hover:underline">Ver todos →</Link>
                </div>

                <div v-if="myPools.length > 0" class="space-y-2">
                    <Link v-for="pool in myPools" :key="pool.id"
                        :href="route('pools.show', pool.id)"
                        class="flex items-center gap-3 bg-gray-800 border border-gray-700 hover:border-gray-500 rounded-xl p-3 transition-colors block">
                        <div class="w-9 h-9 rounded-lg bg-gray-700 flex items-center justify-center shrink-0 overflow-hidden">
                            <img v-if="pool.league_logo" :src="pool.league_logo" class="w-7 h-7 object-contain" />
                            <span v-else>⚽</span>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-white text-sm font-bold truncate leading-tight">{{ pool.name }}</p>
                            <p class="text-gray-500 text-[11px]">{{ pool.league_name }} · {{ pool.season }} · {{ pool.member_count }} membros</p>
                        </div>
                        <div class="text-right shrink-0">
                            <p class="text-canario font-black text-base leading-none">{{ pool.my_points }} pts</p>
                            <p v-if="pool.my_rank" class="text-gray-500 text-[11px] mt-0.5">{{ pool.my_rank }}º lugar</p>
                        </div>
                    </Link>
                </div>

                <div v-else class="bg-gray-800 border border-dashed border-gray-700 rounded-xl p-6 text-center">
                    <p class="text-gray-500 text-sm">Você não está em nenhum bolão.</p>
                    <Link :href="route('pools.create')"
                        class="inline-block mt-3 bg-canario text-petroleo font-black text-xs px-4 py-2 rounded-xl hover:bg-yellow-300 transition-colors">
                        Criar Bolão
                    </Link>
                </div>
            </div>

            <!-- ═══ X1 Ativos ══════════════════════════════════════════════════ -->
            <div v-if="activeChallenges.length > 0">
                <div class="flex items-center justify-between mb-3">
                    <h2 class="text-gray-400 text-xs font-bold uppercase tracking-widest">⚡ X1 em andamento</h2>
                    <Link :href="route('challenges.index')" class="text-canario text-xs font-bold hover:underline">Ver todos →</Link>
                </div>
                <div class="space-y-2">
                    <div v-for="c in activeChallenges" :key="c.id"
                        class="bg-gray-800 border border-gray-700 rounded-xl p-3 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-white text-sm font-bold truncate">
                                {{ c.is_challenger ? 'Você' : c.challenger_name }}
                                <span class="text-gray-500 font-normal">vs</span>
                                {{ c.is_challenger ? c.opponent_name : 'Você' }}
                            </p>
                            <p v-if="c.fixture_label" class="text-gray-500 text-xs mt-0.5">⚽ {{ c.fixture_label }}</p>
                        </div>
                        <span :class="[
                            'shrink-0 text-[10px] font-bold px-2 py-0.5 rounded-full',
                            c.fixture_status === 'LIVE' ? 'bg-red-900/60 text-red-400 animate-pulse' : 'bg-gray-700 text-gray-400'
                        ]">
                            {{ fixtureStatusLabel[c.fixture_status] ?? c.fixture_status }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- ═══ Próximos jogos sem palpite ════════════════════════════════ -->
            <div v-if="nextFixtures.length > 0">
                <div class="flex items-center justify-between mb-3">
                    <h2 class="text-gray-400 text-xs font-bold uppercase tracking-widest">📝 Palpite pendente</h2>
                    <Link :href="route('palpites.index')" class="text-canario text-xs font-bold hover:underline">Palpitar →</Link>
                </div>
                <div class="space-y-2">
                    <div v-for="f in nextFixtures" :key="f.id"
                        class="bg-gray-800 border border-gray-700 rounded-xl px-4 py-3 flex items-center gap-3">
                        <!-- Casa -->
                        <div class="flex items-center gap-2 flex-1 min-w-0">
                            <div class="w-7 h-7 flex items-center justify-center shrink-0">
                                <img v-if="f.home_team_logo" :src="f.home_team_logo" class="w-6 h-6 object-contain" />
                                <span v-else class="text-sm">🏠</span>
                            </div>
                            <span class="text-white text-xs font-bold truncate">{{ f.home_team_name }}</span>
                        </div>
                        <!-- Meta -->
                        <div class="shrink-0 text-center">
                            <p class="text-gray-500 text-[10px] font-bold">vs</p>
                            <p class="text-gray-600 text-[9px] uppercase mt-0.5">{{ roundLabel(f.round) }}</p>
                        </div>
                        <!-- Visitante -->
                        <div class="flex items-center gap-2 flex-1 min-w-0 justify-end">
                            <span class="text-white text-xs font-bold truncate text-right">{{ f.away_team_name }}</span>
                            <div class="w-7 h-7 flex items-center justify-center shrink-0">
                                <img v-if="f.away_team_logo" :src="f.away_team_logo" class="w-6 h-6 object-contain" />
                                <span v-else class="text-sm">✈️</span>
                            </div>
                        </div>
                        <!-- Data -->
                        <div class="shrink-0 text-right hidden sm:block">
                            <p class="text-gray-600 text-[10px]">{{ formatDate(f.date) }}</p>
                        </div>
                    </div>
                </div>
                <Link :href="route('palpites.index')"
                    class="mt-3 w-full flex items-center justify-center gap-2 bg-gray-800 border border-gray-700 hover:border-canario text-gray-400 hover:text-canario text-sm font-bold py-2.5 rounded-xl transition-colors">
                    📝 Ir para Palpites
                </Link>
            </div>

            <!-- ═══ Ações rápidas ══════════════════════════════════════════════ -->
            <div>
                <h2 class="text-gray-400 text-xs font-bold uppercase tracking-widest mb-3">Ações Rápidas</h2>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                    <Link :href="route('palpites.index')"
                        class="bg-gray-800 border border-gray-700 hover:border-canario rounded-xl p-4 text-center transition-colors group">
                        <div class="text-3xl mb-2">📝</div>
                        <p class="text-white text-sm font-bold group-hover:text-canario transition-colors">Palpites</p>
                        <p class="text-gray-600 text-[11px] mt-0.5">Dar palpites</p>
                    </Link>
                    <Link :href="route('pools.index')"
                        class="bg-gray-800 border border-gray-700 hover:border-canario rounded-xl p-4 text-center transition-colors group">
                        <div class="text-3xl mb-2">🏆</div>
                        <p class="text-white text-sm font-bold group-hover:text-canario transition-colors">Bolões</p>
                        <p class="text-gray-600 text-[11px] mt-0.5">Meus bolões</p>
                    </Link>
                    <Link :href="route('challenges.index')"
                        class="bg-gray-800 border border-gray-700 hover:border-canario rounded-xl p-4 text-center transition-colors group">
                        <div class="text-3xl mb-2">⚡</div>
                        <p class="text-white text-sm font-bold group-hover:text-canario transition-colors">X1</p>
                        <p class="text-gray-600 text-[11px] mt-0.5">Desafios</p>
                    </Link>
                    <Link :href="route('profile.edit')"
                        class="bg-gray-800 border border-gray-700 hover:border-canario rounded-xl p-4 text-center transition-colors group">
                        <div class="text-3xl mb-2">👤</div>
                        <p class="text-white text-sm font-bold group-hover:text-canario transition-colors">Perfil</p>
                        <p class="text-gray-600 text-[11px] mt-0.5">Minha conta</p>
                    </Link>
                </div>
            </div>

        </div>
    </AppLayout>
</template>
