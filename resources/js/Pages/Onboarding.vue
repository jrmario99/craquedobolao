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
            <h1 class="text-2xl font-black text-petroleo" style="font-family: 'Archivo Black', sans-serif;">
                Qual é o seu time?
            </h1>
            <p class="text-sm text-gray-500 mt-1">Personalize sua experiência. Você pode mudar depois.</p>
        </div>

        <!-- Busca -->
        <div class="mb-4">
            <input
                v-model="search"
                type="text"
                placeholder="Buscar time..."
                class="w-full rounded-lg border border-gray-300 px-4 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-petroleo"
            />
        </div>

        <!-- Lista de times -->
        <div class="max-h-64 overflow-y-auto rounded-lg border border-gray-200 mb-4">
            <div v-if="filteredTeams.length === 0" class="p-4 text-center text-sm text-gray-400">
                Nenhum time encontrado.
            </div>
            <button
                v-for="team in filteredTeams"
                :key="team.id"
                type="button"
                @click="selectTeam(team)"
                class="flex w-full items-center gap-3 px-4 py-3 text-left transition-colors hover:bg-gray-50"
                :class="selected?.id === team.id ? 'bg-petroleo/10 border-l-4 border-petroleo' : 'border-l-4 border-transparent'"
            >
                <img
                    v-if="team.logo"
                    :src="team.logo"
                    :alt="team.name"
                    class="h-8 w-8 object-contain"
                />
                <div v-else class="h-8 w-8 rounded-full bg-gray-200 flex items-center justify-center text-xs text-gray-500">
                    ⚽
                </div>
                <span class="text-sm font-medium text-gray-800">{{ team.name }}</span>
                <span v-if="selected?.id === team.id" class="ml-auto text-petroleo">✓</span>
            </button>
        </div>

        <!-- Ações -->
        <div class="flex gap-3">
            <button
                type="button"
                @click="skip"
                class="flex-1 rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-500 hover:bg-gray-50 transition-colors"
            >
                Pular por agora
            </button>
            <button
                type="button"
                @click="submit"
                :disabled="!selected || form.processing"
                class="flex-1 rounded-lg bg-canario px-4 py-2 text-sm font-bold text-black transition-opacity hover:opacity-90 disabled:opacity-40"
                :class="{ 'opacity-40 cursor-not-allowed': !selected || form.processing }"
            >
                Confirmar
            </button>
        </div>

        <div v-if="form.errors.team_id" class="mt-2 text-xs text-red-500 text-center">
            {{ form.errors.team_id }}
        </div>
    </GuestLayout>
</template>
