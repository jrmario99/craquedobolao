<script setup>
import { ref, computed, watch } from 'vue';
import { router, Head } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';

const props = defineProps({
    fixtures:          { type: Array,  default: () => [] },
    selectedFixtureId: { type: Number, default: null },
});

const selectedId = ref(props.selectedFixtureId);
const homeGuess  = ref(null);
const awayGuess  = ref(null);
const terms      = ref('');
const isPublic   = ref(false);
const submitting = ref(false);
const errors     = ref({});

const selectedFixture = computed(
    () => props.fixtures.find(f => f.id === selectedId.value) ?? null
);

// Pré-preenche com palpite X1 anterior (se existir) ao selecionar jogo
watch(selectedFixture, (fixture) => {
    if (fixture?.guess) {
        homeGuess.value = fixture.guess.home_guess;
        awayGuess.value = fixture.guess.away_guess;
    } else {
        homeGuess.value = null;
        awayGuess.value = null;
    }
}, { immediate: true });

const canSubmit = computed(
    () => selectedId.value !== null && homeGuess.value !== null && awayGuess.value !== null
);

function formatDate(dateStr) {
    const d = new Date(dateStr);
    return d.toLocaleDateString('pt-BR', { weekday: 'short', day: '2-digit', month: '2-digit' })
        + ' ' + d.toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit' });
}

function submit() {
    if (!canSubmit.value) return;
    submitting.value = true;
    errors.value = {};

    router.post(route('challenges.store'), {
        fixture_id: selectedId.value,
        home_guess: homeGuess.value,
        away_guess: awayGuess.value,
        terms:      terms.value || null,
        is_public:  isPublic.value,
    }, {
        onError: (e) => {
            errors.value = e;
            submitting.value = false;
        },
        onFinish: () => { submitting.value = false; },
    });
}
</script>

<template>
    <Head title="Novo Desafio X1" />
    <AppLayout>
        <div class="w-full max-w-2xl mx-auto px-4 md:px-8 py-6">
            <h1 class="text-2xl font-black text-white mb-6">⚡ Novo Desafio X1</h1>

            <!-- Aviso -->
            <div class="bg-yellow-900/30 border border-yellow-700 rounded-xl p-4 mb-6 text-yellow-300 text-sm">
                Escolha um jogo, registre seu palpite e envie o link para seu adversário. O palpite do X1 é independente do bolão.
            </div>

            <!-- Erro de limite -->
            <p v-if="errors.limit" class="text-red-400 mb-4 text-sm">{{ errors.limit }}</p>

            <!-- Seletor de jogo -->
            <div class="mb-5">
                <label class="block text-gray-400 text-sm mb-2">Jogo</label>

                <div v-if="fixtures.length === 0" class="text-gray-500 text-sm p-4 bg-gray-800 rounded-xl">
                    Nenhum jogo disponível.
                </div>

                <div v-else class="grid gap-2 max-h-[360px] overflow-y-auto pr-1">
                    <button
                        v-for="f in fixtures"
                        :key="f.id"
                        @click="selectedId = f.id"
                        :class="[
                            'flex items-center justify-between px-4 py-3 rounded-xl border-2 transition-colors text-left w-full',
                            selectedId === f.id
                                ? 'border-canario bg-canario/10 text-white'
                                : 'border-gray-700 bg-gray-800 text-gray-300 hover:border-gray-500 cursor-pointer',
                        ]"
                    >
                        <div class="flex flex-col gap-0.5">
                            <span class="font-bold text-sm">
                                {{ f.home_team_name }} × {{ f.away_team_name }}
                            </span>
                            <span class="text-xs text-gray-500">{{ formatDate(f.date) }} — {{ f.round }}</span>
                        </div>

                        <!-- Indica palpite X1 já registrado -->
                        <span v-if="f.guess"
                            :class="selectedId === f.id ? 'text-canario' : 'text-gray-600'"
                            class="text-xs tabular-nums">
                            {{ f.guess.home_guess }} × {{ f.guess.away_guess }}
                        </span>
                    </button>
                </div>
                <p v-if="errors.fixture_id" class="text-red-400 text-xs mt-1">{{ errors.fixture_id }}</p>
            </div>

            <!-- Inputs de palpite X1 (aparecem ao selecionar o jogo) -->
            <div v-if="selectedFixture" class="mb-5">
                <label class="block text-gray-400 text-sm mb-2">Seu palpite para este X1</label>
                <div class="flex items-center justify-center gap-4 bg-gray-800 border border-gray-700 rounded-xl p-5">

                    <!-- Casa -->
                    <div class="flex flex-col items-center gap-2">
                        <img v-if="selectedFixture.home_team_logo"
                            :src="selectedFixture.home_team_logo"
                            class="w-10 h-10 object-contain" />
                        <span class="text-white text-xs font-bold text-center max-w-[80px] leading-tight">
                            {{ selectedFixture.home_team_name }}
                        </span>
                        <input
                            v-model.number="homeGuess"
                            type="number" min="0" max="99"
                            class="w-16 h-16 text-center text-2xl font-black bg-gray-900 text-white border-2 border-gray-600 rounded-lg focus:border-canario focus:outline-none [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none"
                            placeholder="0"
                        />
                    </div>

                    <span class="text-gray-500 text-2xl font-bold pb-2">×</span>

                    <!-- Visitante -->
                    <div class="flex flex-col items-center gap-2">
                        <img v-if="selectedFixture.away_team_logo"
                            :src="selectedFixture.away_team_logo"
                            class="w-10 h-10 object-contain" />
                        <span class="text-white text-xs font-bold text-center max-w-[80px] leading-tight">
                            {{ selectedFixture.away_team_name }}
                        </span>
                        <input
                            v-model.number="awayGuess"
                            type="number" min="0" max="99"
                            class="w-16 h-16 text-center text-2xl font-black bg-gray-900 text-white border-2 border-gray-600 rounded-lg focus:border-canario focus:outline-none [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none"
                            placeholder="0"
                        />
                    </div>
                </div>
                <p v-if="errors.home_guess || errors.away_guess" class="text-red-400 text-xs mt-1 text-center">
                    {{ errors.home_guess || errors.away_guess }}
                </p>
            </div>

            <!-- Termos (opcional) -->
            <div class="mb-6">
                <label class="block text-gray-400 text-sm mb-2">Termos / Mensagem (opcional)</label>
                <input
                    v-model="terms"
                    type="text"
                    maxlength="255"
                    placeholder="Ex: Perdedor paga o café ☕"
                    class="w-full bg-gray-800 border border-gray-700 rounded-xl px-4 py-3 text-white text-sm focus:outline-none focus:border-canario"
                />
            </div>

            <!-- Desafio público -->
            <div class="mb-6 flex items-center justify-between bg-gray-800 border border-gray-700 rounded-xl px-4 py-3">
                <div>
                    <p class="text-white text-sm font-bold">Desafio público</p>
                    <p class="text-gray-500 text-xs mt-0.5">Qualquer usuário pode aceitar seu desafio</p>
                </div>
                <button
                    type="button"
                    @click="isPublic = !isPublic"
                    :class="[
                        'relative w-11 h-6 rounded-full transition-colors duration-200',
                        isPublic ? 'bg-canario' : 'bg-gray-600'
                    ]"
                >
                    <span :class="[
                        'absolute top-0.5 left-0.5 w-5 h-5 rounded-full bg-white shadow transition-transform duration-200',
                        isPublic ? 'translate-x-5' : 'translate-x-0'
                    ]" />
                </button>
            </div>

            <!-- Botão de envio -->
            <button
                @click="submit"
                :disabled="!canSubmit || submitting"
                class="w-full py-3 rounded-xl font-black text-black bg-canario disabled:opacity-40 disabled:cursor-not-allowed hover:bg-yellow-400 transition-colors"
            >
                <span v-if="submitting">Criando desafio…</span>
                <span v-else>⚡ Criar Desafio</span>
            </button>
        </div>
    </AppLayout>
</template>
