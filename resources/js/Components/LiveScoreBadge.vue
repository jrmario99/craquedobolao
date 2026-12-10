<script setup>
import { ref, onMounted, onUnmounted } from 'vue';

const props = defineProps({
    status: { type: String, default: 'NS' }, // NS, LIVE, HT, FT, CANC, PST
    elapsedMinutes: { type: Number, default: null },
});

// Exibe o cronômetro incrementando 1 min por minuto para partidas ao vivo
const displayed = ref(props.elapsedMinutes ?? 0);
let timer = null;

onMounted(() => {
    if (props.status === 'LIVE' && props.elapsedMinutes !== null) {
        displayed.value = props.elapsedMinutes;
        timer = setInterval(() => { displayed.value++ }, 60000);
    }
});

onUnmounted(() => {
    if (timer) clearInterval(timer);
});
</script>

<template>
    <!-- Partida ao vivo -->
    <span v-if="status === 'LIVE'"
        class="inline-flex items-center gap-1 bg-red-600 text-white text-[11px] font-black uppercase px-2 py-0.5 rounded-full animate-pulse">
        <span class="w-1.5 h-1.5 bg-white rounded-full"></span>
        Ao Vivo {{ displayed }}'
    </span>

    <!-- Intervalo -->
    <span v-else-if="status === 'HT'"
        class="inline-flex items-center bg-yellow-500 text-black text-[11px] font-black uppercase px-2 py-0.5 rounded-full">
        Intervalo
    </span>

    <!-- Finalizado -->
    <span v-else-if="status === 'FT'"
        class="inline-flex items-center bg-gray-600 text-gray-200 text-[11px] font-bold uppercase px-2 py-0.5 rounded-full">
        Encerrado
    </span>

    <!-- Cancelado -->
    <span v-else-if="status === 'CANC'"
        class="inline-flex items-center bg-red-900 text-red-300 text-[11px] font-bold uppercase px-2 py-0.5 rounded-full">
        Cancelado
    </span>

    <!-- Adiado -->
    <span v-else-if="status === 'PST'"
        class="inline-flex items-center bg-gray-700 text-gray-400 text-[11px] font-bold uppercase px-2 py-0.5 rounded-full">
        Adiado
    </span>
</template>
