<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref, computed } from 'vue';

const props = defineProps({
    teams: {
        type: Array,
        default: () => [],
    },
});

const search = ref('');
const selected = ref(null);

const filteredTeams = computed(() => {
    if (!search.value) return props.teams;
    return props.teams.filter(t =>
        t.name.toLowerCase().includes(search.value.toLowerCase())
    );
});

const form = useForm({
    team_id: null,
    team_name: '',
    team_logo: '',
});

function selectTeam(team) {
    selected.value = team;
    form.team_id   = team.id;
    form.team_name = team.name;
    form.team_logo = team.logo ?? '';
}

function submit() {
    form.post(route('onboarding.update'));
}

function skip() {
    router.post(route('onboarding.skip'));
}
</script>

<template>
    <GuestLayout>
        <Head title="Escolha seu time" />

        <div class="text-center mb-6">
            <div class="text-4xl mb-2">⚽</div>
            <h1 class="text-2xl font-black text-white" style="font-family: 'Archivo Black', sans-serif;">
                Qual é o seu time?
            </h1>
            <p class="text-sm text-gray-300 mt-1">Personalize sua experiência. Você pode mudar depois.</p>
        </div>

        <!-- Busca -->
        <div class="mb-4">
            <input
                v-model="search"
                type="search"
                placeholder="Buscar time..."
                aria-label="Buscar time"
                class="w-full rounded-lg border border-gray-600 bg-gray-900 text-white placeholder-gray-500 px-4 py-3 text-base focus:outline-none focus:ring-2 focus:ring-canario"
            />
        </div>

        <!-- Lista de times -->
        <div class="max-h-72 overflow-y-auto rounded-lg border border-gray-700 divide-y divide-gray-800 mb-4">
            <div v-if="filteredTeams.length === 0" class="p-4 text-center text-sm text-gray-300">
                Nenhum time encontrado.
            </div>
            <button
                v-for="team in filteredTeams"
                :key="team.id"
                type="button"
                @click="selectTeam(team)"
                class="flex w-full items-center gap-3 px-4 py-3 text-left transition-colors hover:bg-white/5"
                :class="selected?.id === team.id ? 'bg-canario/10 border-l-4 border-canario' : 'border-l-4 border-transparent'"
                :aria-pressed="selected?.id === team.id"
            >
                <img
                    v-if="team.logo"
                    :src="team.logo"
                    :alt="team.name"
                    class="h-8 w-8 object-contain"
                />
                <div v-else class="h-8 w-8 rounded-full bg-gray-700 flex items-center justify-center text-xs">
                    ⚽
                </div>
                <span class="text-sm font-medium text-gray-100">{{ team.name }}</span>
                <span v-if="selected?.id === team.id" class="ml-auto text-canario font-bold">✓</span>
            </button>
        </div>

        <!-- Ações -->
        <div class="flex gap-3">
            <button
                type="button"
                @click="skip"
                class="flex-1 rounded-lg border border-gray-600 px-4 py-3 text-sm text-gray-300 hover:bg-white/5 transition-colors"
            >
                Pular por agora
            </button>
            <button
                type="button"
                @click="submit"
                :disabled="!selected || form.processing"
                class="flex-1 rounded-lg bg-canario px-4 py-3 text-sm font-bold text-black transition-opacity hover:opacity-90 disabled:opacity-40"
                :class="{ 'opacity-40 cursor-not-allowed': !selected || form.processing }"
            >
                Confirmar
            </button>
        </div>

        <div v-if="form.errors.team_id" class="mt-2 text-sm text-red-400 text-center">
            {{ form.errors.team_id }}
        </div>
    </GuestLayout>
</template>
