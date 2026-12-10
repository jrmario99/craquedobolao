<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';

const props = defineProps({
    myPools:           { type: Array,   default: () => [] },
    pendingChallenges: { type: Array,   default: () => [] },
    pendingGuesses:    { type: Array,   default: () => [] },
    x1Wins:            { type: Number,  default: 0 },
    recentX1Wins:      { type: Array,   default: () => [] },
    poolRankings:      { type: Array,   default: () => [] },
    isVip:             { type: Boolean, default: false },
});

const user = computed(() => usePage().props.auth.user);

function roundLabel(round) {
    const m = round?.match(/\d+$/);
    return m ? `Rodada ${m[0]}` : round;
}

function timeAgo(iso) {
    if (!iso) return '';
    const diff = Date.now() - new Date(iso).getTime();
    const days = Math.floor(diff / 86400000);
    if (days === 0) return 'hoje';
    if (days === 1) return 'ontem';
    return `há ${days} dias`;
}

const totalPendingGuesses = computed(() =>
    props.pendingGuesses.reduce((acc, p) => acc + p.fixtures.length, 0)
);
</script>

<template>
    <Head title="Início" />

    <AppLayout title="Início">

        <template #mobile-header>
            <header class="bg-petroleo shadow-lg">
                <div class="flex items-center justify-between px-4 py-3">
                    <div>
                        <p class="text-gray-400 text-[11px]">Bem-vindo,</p>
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

            <!-- ═══ Alertas: X1 pendentes ════════════════════════════════════ -->
            <div v-if="pendingChallenges.length > 0" class="space-y-2">
                <h2 class="text-gray-400 text-xs font-bold uppercase tracking-widest">⚡ Desafios aguardando resposta</h2>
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

            <!-- ═══ Palpites pendentes por bolão ══════════════════════════════ -->
            <div v-if="pendingGuesses.length > 0">
                <div class="flex items-center justify-between mb-3">
                    <h2 class="text-gray-400 text-xs font-bold uppercase tracking-widest">
                        📝 Palpites pendentes
                        <span class="ml-1 bg-canario text-black text-[10px] font-black px-1.5 py-0.5 rounded-full">
                            {{ totalPendingGuesses }}
                        </span>
                    </h2>
                    <Link :href="route('palpites.index')" class="text-canario text-xs font-bold hover:underline">Palpitar →</Link>
                </div>

                <div class="space-y-3">
                    <div v-for="pool in pendingGuesses" :key="pool.pool_id"
                        class="bg-gray-800 border border-gray-700 rounded-xl overflow-hidden">
                        <!-- cabeçalho do bolão -->
                        <div class="flex items-center justify-between px-3 py-2 bg-gray-900 border-b border-gray-700">
                            <span class="text-gray-300 text-xs font-bold truncate">🏆 {{ pool.pool_name }}</span>
                            <span class="text-gray-500 text-[10px] shrink-0 ml-2">{{ roundLabel(pool.round) }}</span>
                        </div>
                        <!-- jogos sem palpite -->
                        <div class="divide-y divide-gray-700/50">
                            <div v-for="f in pool.fixtures" :key="f.id"
                                class="flex items-center gap-2 px-3 py-2.5">
                                <img v-if="f.home_team_logo" :src="f.home_team_logo" class="w-5 h-5 object-contain shrink-0" />
                                <span class="text-white text-xs font-bold truncate flex-1">{{ f.home_team_name }}</span>
                                <span class="text-gray-600 text-[10px] font-bold shrink-0">vs</span>
                                <span class="text-white text-xs font-bold truncate flex-1 text-right">{{ f.away_team_name }}</span>
                                <img v-if="f.away_team_logo" :src="f.away_team_logo" class="w-5 h-5 object-contain shrink-0" />
                            </div>
                        </div>
                    </div>
                </div>

                <Link :href="route('palpites.index')"
                    class="mt-3 w-full flex items-center justify-center gap-2 bg-canario text-black font-black text-sm py-3 rounded-xl hover:bg-yellow-300 transition-colors">
                    Dar palpites agora →
                </Link>
            </div>

            <!-- ═══ Meus Bolões + Classificação (lado a lado no desktop) ══════ -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-start">

                <!-- Meus Bolões -->
                <div>
                    <div class="flex items-center justify-between mb-3">
                        <h2 class="text-gray-400 text-xs font-bold uppercase tracking-widest">🏆 Meus Bolões</h2>
                        <Link :href="route('pools.index')" class="text-canario text-xs font-bold hover:underline">Ver todos →</Link>
                    </div>

                    <div v-if="myPools.length > 0" class="space-y-2">
                        <Link v-for="pool in myPools" :key="pool.id"
                            :href="route('pools.show', pool.id)"
                            class="flex items-center gap-3 bg-gray-800 border border-gray-700 hover:border-canario/40 rounded-xl p-3 transition-colors block">
                            <div class="w-9 h-9 rounded-lg bg-gray-700 flex items-center justify-center shrink-0 overflow-hidden">
                                <img v-if="pool.league_logo" :src="pool.league_logo" class="w-7 h-7 object-contain" />
                                <span v-else class="text-lg">⚽</span>
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="text-white text-sm font-bold truncate leading-tight">{{ pool.name }}</p>
                                <p class="text-gray-500 text-[11px]">{{ pool.league_name }} · {{ pool.member_count }} membros</p>
                            </div>
                            <div class="text-right shrink-0">
                                <p class="text-canario font-black text-base leading-none">{{ pool.my_points }} pts</p>
                                <p v-if="pool.my_rank" class="text-gray-500 text-[11px] mt-0.5">{{ pool.my_rank }}º lugar</p>
                            </div>
                        </Link>
                    </div>

                    <div v-else class="bg-gray-800 border border-dashed border-gray-700 rounded-xl p-6 text-center">
                        <p class="text-gray-500 text-sm mb-3">Você não está em nenhum bolão ainda.</p>
                        <Link :href="route('pools.create')"
                            class="inline-block bg-canario text-petroleo font-black text-xs px-4 py-2 rounded-xl hover:bg-yellow-300 transition-colors">
                            Criar Bolão
                        </Link>
                    </div>
                </div>

                <!-- Classificação por bolão -->
                <div v-if="poolRankings.length > 0">
                    <h2 class="text-gray-400 text-xs font-bold uppercase tracking-widest mb-3">📊 Classificação</h2>
                    <div class="space-y-3">
                        <div v-for="ranking in poolRankings" :key="ranking.pool_id"
                            class="bg-gray-800 border border-gray-700 rounded-xl overflow-hidden">
                            <div class="flex items-center justify-between px-3 py-2 bg-gray-900 border-b border-gray-700">
                                <span class="text-gray-300 text-xs font-bold truncate">{{ ranking.pool_name }}</span>
                                <Link :href="route('pools.show', ranking.pool_id)"
                                    class="text-canario text-[11px] font-bold hover:underline shrink-0 ml-2">
                                    Ver tudo →
                                </Link>
                            </div>
                            <div class="divide-y divide-gray-700/50">
                                <div v-for="(m, i) in ranking.members" :key="i"
                                    :class="['flex items-center gap-2 px-3 py-2', m.is_me ? 'bg-canario/5 border-l-2 border-canario' : '']">
                                    <span :class="[
                                        'w-5 text-center text-xs font-black shrink-0',
                                        i === 0 ? 'text-canario' : i === 1 ? 'text-gray-300' : i === 2 ? 'text-amber-600' : 'text-gray-600'
                                    ]">{{ i + 1 }}º</span>
                                    <span :class="['flex-1 text-xs truncate', m.is_me ? 'text-canario font-black' : 'text-gray-300']">
                                        {{ m.user_name }}{{ m.is_me ? ' (você)' : '' }}
                                    </span>
                                    <span :class="['font-black text-xs shrink-0', m.is_me ? 'text-canario' : 'text-gray-400']">
                                        {{ m.total_points }}pts
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>

            <!-- ═══ X1 — Vitórias ══════════════════════════════════════════════ -->
            <div>
                <div class="flex items-center justify-between mb-3">
                    <h2 class="text-gray-400 text-xs font-bold uppercase tracking-widest">⚡ Duelos X1</h2>
                    <Link :href="route('challenges.index')" class="text-canario text-xs font-bold hover:underline">Ver todos →</Link>
                </div>

                <!-- Contador de vitórias -->
                <div class="bg-gray-800 border border-gray-700 rounded-xl p-4 flex items-center gap-4 mb-3">
                    <div class="w-14 h-14 rounded-full bg-canario/10 border-2 border-canario/40 flex items-center justify-center shrink-0">
                        <span class="text-canario font-black text-2xl leading-none">{{ x1Wins }}</span>
                    </div>
                    <div>
                        <p class="text-white font-bold text-sm">{{ x1Wins === 1 ? 'vitória' : 'vitórias' }} no X1</p>
                        <p class="text-gray-500 text-xs mt-0.5">
                            {{ x1Wins === 0 ? 'Ainda não ganhou nenhum duelo.' : 'Humilhações confirmadas ⚽' }}
                        </p>
                    </div>
                    <Link :href="route('challenges.create')"
                        class="ml-auto shrink-0 bg-gray-700 hover:bg-gray-600 text-white text-xs font-bold px-3 py-2 rounded-lg transition-colors">
                        + Desafiar
                    </Link>
                </div>

                <!-- Lista dos últimos ganhos -->
                <div v-if="recentX1Wins.length > 0" class="bg-gray-800 border border-gray-700 rounded-xl overflow-hidden">
                    <div class="px-3 py-2 bg-gray-900 border-b border-gray-700">
                        <span class="text-gray-400 text-[11px] font-bold uppercase tracking-wider">Últimas vítimas</span>
                    </div>
                    <div class="divide-y divide-gray-700/50">
                        <div v-for="w in recentX1Wins" :key="w.id"
                            class="flex items-center gap-3 px-3 py-2.5">
                            <span class="text-green-400 text-sm shrink-0">✓</span>
                            <div class="flex-1 min-w-0">
                                <p class="text-white text-xs font-bold truncate">{{ w.loser_name }}</p>
                                <p v-if="w.fixture_label" class="text-gray-600 text-[10px] truncate">{{ w.fixture_label }}</p>
                            </div>
                            <span class="text-gray-600 text-[10px] shrink-0">{{ timeAgo(w.completed_at) }}</span>
                        </div>
                    </div>
                </div>

                <div v-else-if="x1Wins === 0" class="text-center py-2">
                    <Link :href="route('challenges.create')"
                        class="inline-block bg-canario text-black font-black text-xs px-5 py-2.5 rounded-xl hover:bg-yellow-300 transition-colors">
                        ⚡ Criar primeiro desafio
                    </Link>
                </div>
            </div>

        </div>
    </AppLayout>
</template>
