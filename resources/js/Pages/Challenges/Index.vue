<script setup>
import { ref, computed } from 'vue';
import { router, Head, Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';

const props = defineProps({
    challenges:       { type: Array, default: () => [] },
    publicChallenges: { type: Array, default: () => [] },
});

const activeTab = ref('pending');

const tabs = [
    { key: 'pending',   label: 'Pendentes' },
    { key: 'active',    label: 'Ativos' },
    { key: 'public',    label: '🌍 Públicos' },
    { key: 'history',   label: 'Histórico' },
];

const pendingChallenges = computed(() =>
    props.challenges.filter(c => c.status === 'pending')
);
const activeChallenges = computed(() =>
    props.challenges.filter(c => c.status === 'accepted')
);
const historyChallenges = computed(() =>
    props.challenges.filter(c => ['completed', 'declined', 'cancelled'].includes(c.status))
);

const displayedChallenges = computed(() => ({
    pending: pendingChallenges.value,
    active:  activeChallenges.value,
    public:  props.publicChallenges,
    history: historyChallenges.value,
}[activeTab.value] ?? []));

function statusLabel(c) {
    if (c.status === 'completed') {
        if (!c.winner) return '🤝 Empate';
        return c.is_challenger
            ? (c.winner?.id === c.challenger?.id ? '🏆 Você venceu' : '💀 Você perdeu')
            : (c.winner?.id === c.challenged?.id ? '🏆 Você venceu' : '💀 Você perdeu');
    }
    return ({
        pending:   '⏳ Aguardando adversário',
        accepted:  '🔥 Ativo',
        declined:  '❌ Recusado',
        cancelled: '🚫 Cancelado',
    }[c.status] ?? c.status);
}

function statusColor(c) {
    if (c.status === 'completed') {
        if (!c.winner) return 'text-gray-400';
        const iWon = (c.is_challenger && c.winner?.id === c.challenger?.id) ||
                     (!c.is_challenger && c.winner?.id === c.challenged?.id);
        return iWon ? 'text-canario' : 'text-red-400';
    }
    return ({
        pending:   'text-yellow-400',
        accepted:  'text-green-400',
        declined:  'text-red-400',
        cancelled: 'text-gray-500',
    }[c.status] ?? 'text-gray-400');
}

function formatDate(dateStr) {
    if (!dateStr) return '';
    const d = new Date(dateStr);
    return d.toLocaleDateString('pt-BR', { day: '2-digit', month: '2-digit' })
        + ' ' + d.toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit' });
}

function openChallenge(c) {
    router.get(`/x1/${c.invite_token}`);
}
</script>

<template>
    <Head title="Desafios X1" />
    <AppLayout>
        <div class="w-full px-4 md:px-8 py-6">

            <!-- Cabeçalho -->
            <div class="flex items-center justify-between mb-6">
                <h1 class="text-2xl font-black text-white">⚡ Meus Desafios X1</h1>
                <Link :href="route('challenges.create')"
                    class="px-4 py-2 bg-canario text-black font-black rounded-xl text-sm hover:bg-yellow-400 transition-colors">
                    + Novo Desafio
                </Link>
            </div>

            <!-- Tabs -->
            <div class="flex gap-1 mb-6 bg-gray-800 rounded-xl p-1">
                <button
                    v-for="tab in tabs"
                    :key="tab.key"
                    @click="activeTab = tab.key"
                    :class="[
                        'flex-1 py-2 rounded-lg text-sm font-bold transition-colors',
                        activeTab === tab.key
                            ? 'bg-canario text-black'
                            : 'text-gray-400 hover:text-white'
                    ]"
                >
                    {{ tab.label }}
                    <span v-if="tab.key === 'pending' && pendingChallenges.length > 0"
                        class="ml-1 bg-red-500 text-white text-xs rounded-full px-1.5">
                        {{ pendingChallenges.length }}
                    </span>
                    <span v-if="tab.key === 'public' && publicChallenges.length > 0"
                        class="ml-1 bg-blue-500 text-white text-xs rounded-full px-1.5">
                        {{ publicChallenges.length }}
                    </span>
                </button>
            </div>

            <!-- Lista vazia -->
            <div v-if="displayedChallenges.length === 0"
                class="text-center py-16 text-gray-600">
                <p class="text-4xl mb-3">⚡</p>
                <p class="text-lg font-bold">Nenhum desafio aqui</p>
                <p class="text-sm mt-1">
                    <Link :href="route('challenges.create')" class="text-canario hover:underline">
                        Criar um desafio
                    </Link>
                    e envie para um amigo!
                </p>
            </div>

            <!-- Cards de desafio -->
            <div class="grid gap-3">
                <div
                    v-for="c in displayedChallenges"
                    :key="c.id"
                    @click="openChallenge(c)"
                    class="bg-gray-800 border border-gray-700 hover:border-gray-600 rounded-xl p-4 cursor-pointer transition-colors"
                >
                    <!-- Fixture -->
                    <div class="flex items-center gap-2 mb-2">
                        <img v-if="c.fixture?.home_team_logo" :src="c.fixture.home_team_logo" class="w-6 h-6 object-contain" />
                        <span class="text-white text-sm font-bold">{{ c.fixture?.home_team_name }}</span>
                        <span class="text-gray-500 text-sm">×</span>
                        <span class="text-white text-sm font-bold">{{ c.fixture?.away_team_name }}</span>
                        <img v-if="c.fixture?.away_team_logo" :src="c.fixture.away_team_logo" class="w-6 h-6 object-contain" />
                    </div>

                    <!-- Meta -->
                    <div class="flex items-center justify-between">
                        <div class="text-xs text-gray-500">
                            <span v-if="activeTab === 'public'">
                                Desafio de <span class="text-white font-bold">{{ c.challenger?.name }}</span>
                            </span>
                            <span v-else-if="c.is_challenger">
                                vs {{ c.challenged?.name ?? 'Adversário pendente' }}
                                <span v-if="c.is_public" class="ml-1 text-blue-400">🌍 público</span>
                            </span>
                            <span v-else>
                                Desafio de {{ c.challenger?.name }}
                            </span>
                            <span class="mx-1">·</span>
                            {{ formatDate(c.fixture?.date) }}
                        </div>
                        <span :class="['text-xs font-bold', statusColor(c)]">{{ statusLabel(c) }}</span>
                    </div>

                    <!-- Termos -->
                    <div v-if="c.terms" class="mt-2 text-xs text-gray-500 italic">
                        "{{ c.terms }}"
                    </div>
                </div>
            </div>

        </div>
    </AppLayout>
</template>
