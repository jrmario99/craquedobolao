<script setup>
defineProps({
    isVip: { type: Boolean, default: false },
    probabilities: { type: Object, default: null }, // { home: 72, draw: 18, away: 10 }
});
</script>

<template>
    <div class="flex items-center gap-2">
        <!-- Ícone de fogo -->
        <span class="text-canario text-sm">🔥</span>

        <template v-if="isVip && probabilities">
            <!-- VIP: mostra as probabilidades reais -->
            <div class="flex gap-1 text-[11px] font-bold">
                <span class="bg-petroleo-400 text-canario px-1.5 py-0.5 rounded">
                    C {{ probabilities.home }}%
                </span>
                <span class="bg-gray-700 text-gray-300 px-1.5 py-0.5 rounded">
                    E {{ probabilities.draw }}%
                </span>
                <span class="bg-petroleo-400 text-canario px-1.5 py-0.5 rounded">
                    F {{ probabilities.away }}%
                </span>
            </div>
        </template>

        <template v-else>
            <!-- Free: blur + CTA -->
            <div class="relative flex gap-1 text-[11px] font-bold select-none">
                <span class="bg-petroleo-400 text-canario px-1.5 py-0.5 rounded blur-sm">
                    C 72%
                </span>
                <span class="bg-gray-700 text-gray-300 px-1.5 py-0.5 rounded blur-sm">
                    E 18%
                </span>
                <span class="bg-petroleo-400 text-canario px-1.5 py-0.5 rounded blur-sm">
                    F 10%
                </span>
                <span class="absolute inset-0 flex items-center justify-center text-[10px] text-canario font-black uppercase tracking-tight">
                    VIP 👑
                </span>
            </div>
        </template>
    </div>
</template>
