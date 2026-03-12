<script setup>
import { ref, onMounted, onUnmounted } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import axios from 'axios';
import AppLayout from '@/Layouts/AppLayout.vue';
import RankingTable from '@/Components/RankingTable.vue';

const props = defineProps({
    pool:          { type: Object, required: true },
    initialRanking: { type: Array,  default: () => [] },
    auth:          { type: Object, default: null },
});

const ranking  = ref(props.initialRanking);
const loading  = ref(false);
const liveMode = ref(false);

let echoChannel = null;

async function refreshRanking() {
    loading.value = true;
    try {
        const { data } = await axios.get(route('rankings.data', props.pool.id));
        ranking.value = data;
    } finally {
        loading.value = false;
    }
}

onMounted(() => {
    // Liga Echo se disponível
    if (window.Echo) {
        liveMode.value = true;
        echoChannel = window.Echo.private(`pool.${props.pool.id}`)
            .listen('.ranking.updated', () => {
                refreshRanking();
            });
    }
});

onUnmounted(() => {
    if (echoChannel) {
        window.Echo.leave(`pool.${props.pool.id}`);
    }
});
</script>

<template>
    <Head :title="`Ranking · ${pool.name}`" />

    <AppLayout :title="`Ranking · ${pool.name}`" :back-href="route('pools.show', pool.id)">

        <template #mobile-header>
            <header class="bg-petroleo shadow-lg">
                <div class="flex items-center gap-3 px-4 py-3">
                    <Link :href="route('pools.show', pool.id)" class="text-gray-300 hover:text-white text-xl">‹</Link>
                    <div class="flex-1 min-w-0">
                        <h1 class="text-white font-bold text-base truncate">Ranking</h1>
                        <p class="text-gray-400 text-xs truncate">{{ pool.name }}</p>
                    </div>
                    <span v-if="liveMode" class="flex items-center gap-1 text-[10px] text-green-400 font-bold">
                        <span class="w-1.5 h-1.5 rounded-full bg-green-400 animate-pulse inline-block"></span> Ao Vivo
                    </span>
                    <button v-else @click="refreshRanking" :disabled="loading"
                        class="text-xs bg-gray-700 text-white px-2 py-1 rounded-lg disabled:opacity-50">{{ loading ? '…' : '↻' }}</button>
                </div>
            </header>
        </template>

        <template #header-right>
            <span v-if="liveMode" class="flex items-center gap-1 text-xs text-green-400 font-bold">
                <span class="w-1.5 h-1.5 rounded-full bg-green-400 animate-pulse inline-block"></span> Ao Vivo
            </span>
            <button v-else @click="refreshRanking" :disabled="loading"
                class="text-sm bg-gray-700 hover:bg-gray-600 text-white px-3 py-1.5 rounded-lg disabled:opacity-50 transition-colors">{{ loading ? '…' : '↻ Atualizar' }}</button>
        </template>

        <div class="max-w-3xl mx-auto px-4 md:px-8 pt-4">

            <!-- Loading overlay -->
            <div v-if="loading && ranking.length === 0"
                class="flex items-center justify-center py-20 text-gray-500">
                Carregando ranking…
            </div>

            <RankingTable
                v-else
                :ranking="ranking"
                :current-user-id="auth?.user?.id"
                :highlight-user="true"
            />

        </div>

    </AppLayout>
</template>
