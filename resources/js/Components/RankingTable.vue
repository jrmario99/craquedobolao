<script setup>
const props = defineProps({
    ranking:       { type: Array,   default: () => [] },
    currentUserId: { type: Number,  default: null },
    highlightUser: { type: Boolean, default: true },
    pointsKey:     { type: String,  default: 'total_points' },
    // isRoundView: quando true, esconde colunas de stats gerais
    isRoundView:   { type: Boolean, default: false },
});

function getPoints(entry) {
    return entry[props.pointsKey] ?? 0;
}

// Tendência: diferença entre posição anterior e atual
function trend(entry) {
    if (entry.previous_rank == null || entry.current_rank == null) {
        return { icon: null, diff: null, cls: 'text-gray-600' };
    }
    const diff = entry.previous_rank - entry.current_rank; // positivo = subiu
    if (diff > 0) return { icon: 'up',   diff,  cls: 'text-emerald-400' };
    if (diff < 0) return { icon: 'down', diff: Math.abs(diff), cls: 'text-red-400' };
    return { icon: 'eq', diff: null, cls: 'text-gray-500' };
}

function medalBg(rank) {
    if (rank === 1) return 'bg-yellow-400 text-yellow-900 shadow shadow-yellow-400/30';
    if (rank === 2) return 'bg-gray-400  text-gray-900  shadow shadow-gray-400/20';
    if (rank === 3) return 'bg-amber-600 text-white     shadow shadow-amber-600/20';
    return 'bg-gray-800 text-gray-400 border border-gray-700';
}
</script>

<template>
    <div class="overflow-hidden rounded-xl border border-gray-700 bg-gray-900">

        <!-- ── Cabeçalho ─────────────────────────────────────────────────── -->
        <div class="grid items-center px-2 py-2 bg-gray-800/80 border-b border-gray-700
                    text-[10px] font-black uppercase tracking-widest text-gray-500
                    grid-cols-[2rem_1fr_2.5rem_3.5rem]
                    sm:grid-cols-[2rem_1fr_3.5rem_4.5rem_3rem_3rem_3rem]">
            <span class="text-center">#</span>
            <span class="pl-9">Jogador</span>
            <span class="text-center">Tend.</span>
            <span class="text-center text-canario">PTS</span>
            <!-- coluna oculta no round view -->
            <span :class="['hidden sm:block text-center', isRoundView ? 'opacity-0' : '']" title="Acerto no alvo (placar exato)">🎯</span>
            <span :class="['hidden sm:block text-center', isRoundView ? 'opacity-0' : '']" title="Nº de acertos (vencedor certo)">✔</span>
            <span :class="['hidden sm:block text-center', isRoundView ? 'opacity-0' : '']" title="Campeão de rodada">🏆</span>
        </div>

        <!-- ── Vazio ──────────────────────────────────────────────────────── -->
        <div v-if="ranking.length === 0" class="py-10 text-center text-gray-400 text-sm">
            Nenhum participante ainda.
        </div>

        <!-- ── Linhas ─────────────────────────────────────────────────────── -->
        <div
            v-for="(entry, index) in ranking"
            :key="entry.user_id ?? index"
            :class="[
                'grid items-center px-2 py-2 border-t border-gray-700/40 transition-colors',
                'grid-cols-[2rem_1fr_2.5rem_3.5rem]',
                'sm:grid-cols-[2rem_1fr_3.5rem_4.5rem_3rem_3rem_3rem]',
                highlightUser && entry.user_id === currentUserId
                    ? 'bg-petroleo/25 ring-1 ring-inset ring-canario/30'
                    : (index % 2 === 0 ? 'bg-gray-900' : 'bg-gray-900/50'),
            ]"
        >
            <!-- # posição -->
            <div class="flex items-center justify-center">
                <span :class="['w-6 h-6 rounded-full text-[11px] font-black flex items-center justify-center leading-none', medalBg(entry.rank ?? index + 1)]">
                    {{ entry.rank ?? index + 1 }}
                </span>
            </div>

            <!-- Avatar + Nome -->
            <div class="flex items-center gap-2 min-w-0 pl-1">
                <div class="relative shrink-0">
                    <img v-if="entry.avatar_url" :src="entry.avatar_url" :alt="entry.name"
                        class="w-8 h-8 rounded-full object-cover ring-1 ring-gray-700" />
                    <div v-else
                        class="w-8 h-8 rounded-full bg-gray-700 flex items-center justify-center text-white font-black text-xs ring-1 ring-gray-600">
                        {{ entry.name?.charAt(0)?.toUpperCase() }}
                    </div>
                    <span v-if="entry.is_vip"
                        class="absolute -top-0.5 -right-0.5 w-3.5 h-3.5 bg-canario text-black text-[8px] rounded-full flex items-center justify-center leading-none">
                        👑
                    </span>
                </div>
                <div class="min-w-0">
                    <p :class="['text-xs font-bold truncate leading-tight', entry.user_id === currentUserId ? 'text-canario' : 'text-white']">
                        {{ entry.name }}
                        <span v-if="entry.user_id === currentUserId" class="text-[10px] font-normal text-gray-400 ml-0.5">você</span>
                    </p>
                    <p v-if="entry.is_champion" class="text-[9px] text-yellow-400 font-bold leading-none mt-0.5">🏆 campeão da rodada</p>
                    <p v-else-if="entry.handle" class="text-gray-400 text-[11px] leading-none mt-0.5 truncate">@{{ entry.handle }}</p>
                </div>
            </div>

            <!-- Tendência -->
            <div class="flex flex-col items-center justify-center gap-0">
                <template v-if="trend(entry).icon === 'up'">
                    <svg :class="['w-3 h-3', trend(entry).cls]" viewBox="0 0 10 10" fill="currentColor">
                        <polygon points="5,1 9,9 1,9"/>
                    </svg>
                    <span :class="['text-[9px] font-black leading-none', trend(entry).cls]">{{ trend(entry).diff }}</span>
                </template>
                <template v-else-if="trend(entry).icon === 'down'">
                    <span :class="['text-[9px] font-black leading-none', trend(entry).cls]">{{ trend(entry).diff }}</span>
                    <svg :class="['w-3 h-3', trend(entry).cls]" viewBox="0 0 10 10" fill="currentColor">
                        <polygon points="5,9 9,1 1,1"/>
                    </svg>
                </template>
                <span v-else-if="trend(entry).icon === 'eq'" class="text-gray-600 text-sm font-black leading-none">–</span>
                <span v-else class="text-[9px] text-gray-700 font-bold">novo</span>
            </div>

            <!-- Pontos -->
            <div class="text-center">
                <span class="text-canario font-black tabular-nums leading-none"
                    :class="isRoundView ? 'text-sm' : 'text-base'">
                    {{ getPoints(entry) }}
                </span>
            </div>

            <!-- 🎯 Acerto no alvo (placar exato) -->
            <div :class="['hidden sm:block text-center', isRoundView ? 'opacity-0 pointer-events-none' : '']">
                <span :class="[
                    'inline-flex items-center justify-center w-6 h-6 rounded-full text-xs font-black tabular-nums',
                    (entry.exact_count ?? 0) > 0 ? 'bg-green-900/60 text-green-400 ring-1 ring-green-700/50' : 'text-gray-700'
                ]">{{ isRoundView ? '' : (entry.exact_count ?? 0) }}</span>
            </div>

            <!-- ✔ Nº de acertos (vencedor certo) -->
            <div :class="['hidden sm:block text-center', isRoundView ? 'opacity-0 pointer-events-none' : '']">
                <span :class="[
                    'inline-flex items-center justify-center w-6 h-6 rounded-full text-xs font-black tabular-nums',
                    (entry.winner_count ?? 0) > 0 ? 'bg-blue-900/60 text-blue-300 ring-1 ring-blue-700/50' : 'text-gray-700'
                ]">{{ isRoundView ? '' : (entry.winner_count ?? 0) }}</span>
            </div>

            <!-- 🏆 Campeão de rodada -->
            <div :class="['hidden sm:block text-center', isRoundView ? 'opacity-0 pointer-events-none' : '']">
                <span :class="[
                    'inline-flex items-center justify-center w-6 h-6 rounded-full text-xs font-black tabular-nums',
                    (entry.round_wins ?? 0) > 0 ? 'bg-yellow-900/60 text-yellow-400 ring-1 ring-yellow-700/50' : 'text-gray-700'
                ]">{{ isRoundView ? '' : (entry.round_wins ?? 0) }}</span>
            </div>

        </div>

    </div>
</template>
