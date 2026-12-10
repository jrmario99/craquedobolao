<script setup>
import { ref } from 'vue';

defineProps({
    h2h: { type: Array, default: () => [] },
});

const expanded = ref(null);

function toggle(opponentId) {
    expanded.value = expanded.value === opponentId ? null : opponentId;
}

function resultColor(result) {
    if (result === 'win')  return 'text-green-400';
    if (result === 'loss') return 'text-red-400';
    return 'text-gray-400';
}

function resultLabel(result) {
    if (result === 'win')  return 'V';
    if (result === 'loss') return 'D';
    return 'E';
}
</script>

<template>
    <section>
        <h2 class="text-white font-bold text-base mb-4">⚡ H2H — Duelos por Adversário</h2>

        <div v-if="h2h.length === 0" class="text-center py-8">
            <p class="text-gray-600 text-sm">Nenhum duelo X1 concluído ainda.</p>
        </div>

        <div v-else class="space-y-2">
            <div v-for="row in h2h" :key="row.opponent_id"
                class="bg-gray-700/50 rounded-xl overflow-hidden">

                <!-- Linha do adversário -->
                <button
                    @click="toggle(row.opponent_id)"
                    class="w-full flex items-center gap-3 px-4 py-3 hover:bg-gray-700 transition-colors text-left"
                >
                    <!-- Avatar inicial -->
                    <div class="w-8 h-8 rounded-full bg-petroleo flex items-center justify-center text-white text-xs font-black shrink-0">
                        {{ row.opponent_name.charAt(0).toUpperCase() }}
                    </div>

                    <!-- Nome + totais -->
                    <div class="flex-1 min-w-0">
                        <p class="text-white text-sm font-bold truncate">{{ row.opponent_name }}</p>
                        <p class="text-gray-500 text-[11px]">{{ row.total }} duel{{ row.total === 1 ? 'o' : 'os' }}</p>
                    </div>

                    <!-- V / E / D -->
                    <div class="flex items-center gap-3 shrink-0 text-sm font-black tabular-nums">
                        <span class="text-green-400">{{ row.wins }}V</span>
                        <span class="text-gray-500">{{ row.draws }}E</span>
                        <span class="text-red-400">{{ row.losses }}D</span>
                    </div>

                    <!-- Seta -->
                    <span class="text-gray-600 text-xs ml-1 shrink-0 transition-transform duration-200"
                        :class="expanded === row.opponent_id ? 'rotate-180' : ''">▼</span>
                </button>

                <!-- Barra W/E/D -->
                <div v-if="row.total > 0" class="h-1 flex">
                    <div class="bg-green-500 transition-all duration-500"
                        :style="{ width: (row.wins / row.total * 100) + '%' }" />
                    <div class="bg-gray-500 transition-all duration-500"
                        :style="{ width: (row.draws / row.total * 100) + '%' }" />
                    <div class="bg-red-500 transition-all duration-500"
                        :style="{ width: (row.losses / row.total * 100) + '%' }" />
                </div>

                <!-- Últimos duelos (expansível) -->
                <div v-if="expanded === row.opponent_id" class="border-t border-gray-700 px-4 py-3 space-y-2">
                    <p class="text-gray-500 text-[10px] uppercase tracking-widest font-bold mb-2">Últimos duelos</p>
                    <div v-for="(duel, i) in row.last_duels" :key="i"
                        class="flex items-center justify-between text-xs">
                        <span class="text-gray-400 truncate flex-1">{{ duel.fixture_label ?? '—' }}</span>
                        <span class="text-gray-600 mx-2 shrink-0">{{ duel.completed_at }}</span>
                        <span :class="['font-black w-5 text-center shrink-0', resultColor(duel.result)]">
                            {{ resultLabel(duel.result) }}
                        </span>
                    </div>
                </div>

            </div>
        </div>
    </section>
</template>
