<script setup>
defineProps({
    stats: { type: Object, required: true },
});
</script>

<template>
    <section>
        <h2 class="text-white font-bold text-base mb-4">Estatísticas</h2>

        <!-- Stats gerais -->
        <div class="grid grid-cols-3 gap-2 mb-4">
            <div class="bg-gray-700/50 rounded-xl p-3 text-center">
                <p class="text-canario text-xl font-black leading-none">{{ stats.total_points }}</p>
                <p class="text-gray-500 text-[10px] mt-1 uppercase tracking-wide">Pontos</p>
            </div>
            <div class="bg-gray-700/50 rounded-xl p-3 text-center">
                <p class="text-white text-xl font-black leading-none">{{ stats.guess_count }}</p>
                <p class="text-gray-500 text-[10px] mt-1 uppercase tracking-wide">Palpites</p>
            </div>
            <div class="bg-gray-700/50 rounded-xl p-3 text-center">
                <p class="text-white text-xl font-black leading-none">{{ stats.best_rank ? `${stats.best_rank}º` : '–' }}</p>
                <p class="text-gray-500 text-[10px] mt-1 uppercase tracking-wide">Melhor pos.</p>
            </div>
        </div>

        <!-- Stats X1 -->
        <div class="border-t border-gray-700 pt-4">
            <p class="text-gray-400 text-xs font-bold uppercase tracking-widest mb-3">⚡ Histórico X1</p>
            <div class="grid grid-cols-4 gap-2">
                <div class="bg-gray-700/50 rounded-xl p-3 text-center">
                    <p class="text-green-400 text-xl font-black leading-none">{{ stats.x1_wins }}</p>
                    <p class="text-gray-500 text-[10px] mt-1 uppercase tracking-wide">Vitórias</p>
                </div>
                <div class="bg-gray-700/50 rounded-xl p-3 text-center">
                    <p class="text-red-400 text-xl font-black leading-none">{{ stats.x1_losses }}</p>
                    <p class="text-gray-500 text-[10px] mt-1 uppercase tracking-wide">Derrotas</p>
                </div>
                <div class="bg-gray-700/50 rounded-xl p-3 text-center">
                    <p class="text-gray-400 text-xl font-black leading-none">{{ stats.x1_draws }}</p>
                    <p class="text-gray-500 text-[10px] mt-1 uppercase tracking-wide">Empates</p>
                </div>
                <div class="bg-gray-700/50 rounded-xl p-3 text-center">
                    <p class="text-canario text-xl font-black leading-none">
                        {{ stats.x1_streak > 0 ? `+${stats.x1_streak}` : stats.x1_streak }}
                    </p>
                    <p class="text-gray-500 text-[10px] mt-1 uppercase tracking-wide">Sequência</p>
                </div>
            </div>
        </div>
    </section>
</template>
