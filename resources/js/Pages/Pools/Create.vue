<script setup>
import { watch } from 'vue';
import { Head, useForm, Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';

const props = defineProps({
    leagues: { type: Array, default: () => [] },
});

const form = useForm({
    name:        '',
    description: '',
    league_id:   props.leagues[0]?.id ?? null,
    season:      (props.leagues[0]?.current_season ?? new Date().getFullYear()).toString(),
    game_mode:   'classic',
    max_members: 10,
    scoring: {
        exact_score:      10,
        winner_plus_diff:  7,
        winner_only:       5,
        draw_not_exact:    4,
        wrong:             0,
    },
});

const gameModes = [
    { value: 'classic',      label: 'Clássico',      desc: 'Pontuação padrão sem bônus' },
    { value: 'shooter',      label: 'Atirador',      desc: '+2 pts em jogos com mais de 3 gols' },
    { value: 'retranqueiro', label: 'Retranqueiro',  desc: '+2 pts em jogos com menos de 2 gols' },
];

// Quando trocar de liga, atualiza temporada para a current_season dela
watch(() => form.league_id, (id) => {
    const league = props.leagues.find(l => l.id === id);
    if (league?.current_season) form.season = league.current_season.toString();
});

function submit() {
    form.post(route('pools.store'));
}
</script>

<template>
    <Head title="Criar Bolão" />

    <AppLayout title="Novo Bolão" :back-href="route('pools.index')">

        <template #mobile-header>
            <header class="bg-petroleo shadow-lg">
                <div class="flex items-center gap-3 px-4 py-3">
                    <Link :href="route('pools.index')" class="text-gray-300 hover:text-white">‹</Link>
                    <h1 class="text-white font-display font-bold text-lg">Novo Bolão</h1>
                </div>
            </header>
        </template>

        <form @submit.prevent="submit" class="max-w-2xl mx-auto px-4 md:px-8 pt-5 space-y-5">

            <!-- Nome -->
            <div>
                <label class="text-gray-400 text-xs font-bold uppercase tracking-wider block mb-1">Nome do Bolão</label>
                <input
                    v-model="form.name"
                    type="text"
                    maxlength="60"
                    placeholder="Ex: Bolão do Trampo 2026"
                    class="w-full bg-gray-800 text-white border border-gray-700 rounded-xl px-3 py-2.5 focus:outline-none focus:border-canario"
                />
                <p v-if="form.errors.name" class="text-red-400 text-xs mt-1">{{ form.errors.name }}</p>
            </div>

            <!-- Descrição -->
            <div>
                <label class="text-gray-400 text-xs font-bold uppercase tracking-wider block mb-1">Descrição (opcional)</label>
                <textarea
                    v-model="form.description"
                    maxlength="250"
                    rows="2"
                    placeholder="Regras especiais, premiação, etc."
                    class="w-full bg-gray-800 text-white border border-gray-700 rounded-xl px-3 py-2.5 focus:outline-none focus:border-canario resize-none"
                />
            </div>

            <!-- Liga + Temporada -->
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="text-gray-400 text-xs font-bold uppercase tracking-wider block mb-1">Liga</label>
                    <select
                        v-model="form.league_id"
                        class="w-full bg-gray-800 text-white border border-gray-700 rounded-xl px-3 py-2.5 focus:outline-none focus:border-canario"
                    >
                        <option v-for="league in leagues" :key="league.id" :value="league.id">
                            {{ league.name }}
                        </option>
                    </select>
                </div>
                <div>
                    <label class="text-gray-400 text-xs font-bold uppercase tracking-wider block mb-1">Temporada</label>
                    <input
                        v-model="form.season"
                        type="text"
                        maxlength="10"
                        placeholder="2026"
                        class="w-full bg-gray-800 text-white border border-gray-700 rounded-xl px-3 py-2.5 focus:outline-none focus:border-canario"
                    />
                </div>
            </div>

            <!-- Modo de jogo -->
            <div>
                <label class="text-gray-400 text-xs font-bold uppercase tracking-wider block mb-2">Modo de Jogo</label>
                <div class="space-y-2">
                    <label
                        v-for="mode in gameModes"
                        :key="mode.value"
                        :class="[
                            'flex items-start gap-3 p-3 rounded-xl border cursor-pointer transition-colors',
                            form.game_mode === mode.value
                                ? 'border-canario bg-petroleo/30'
                                : 'border-gray-700 bg-gray-800 hover:border-gray-500'
                        ]"
                    >
                        <input type="radio" v-model="form.game_mode" :value="mode.value" class="mt-0.5 accent-canario" />
                        <div>
                            <p class="text-white font-bold text-sm">{{ mode.label }}</p>
                            <p class="text-gray-400 text-xs">{{ mode.desc }}</p>
                        </div>
                    </label>
                </div>
            </div>

            <!-- Pontuação customizada -->
            <div>
                <label class="text-gray-400 text-xs font-bold uppercase tracking-wider block mb-2">Pontuação</label>
                <div class="bg-gray-800 rounded-xl border border-gray-700 divide-y divide-gray-700">
                    <div v-for="(label, key) in {
                        exact_score: 'Placar Exato',
                        winner_plus_diff: 'Vencedor + Saldo',
                        winner_only: 'Vencedor Seco',
                        draw_not_exact: 'Empate Não Exato',
                        wrong: 'Erro Total'
                    }" :key="key" class="flex items-center justify-between px-4 py-2.5">
                        <span class="text-gray-300 text-sm">{{ label }}</span>
                        <div class="flex items-center gap-2">
                            <input
                                v-model.number="form.scoring[key]"
                                type="number"
                                min="0"
                                max="100"
                                class="w-14 text-center bg-gray-700 text-white rounded-lg py-1 text-sm font-bold border border-gray-600 focus:outline-none focus:border-canario"
                            />
                            <span class="text-gray-500 text-xs">pts</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Botão submit -->
            <button
                type="submit"
                :disabled="form.processing"
                class="btn-primary w-full py-3 text-base disabled:opacity-50"
            >
                {{ form.processing ? 'Criando…' : '🏆 Criar Bolão' }}
            </button>

        </form>

    </AppLayout>
</template>
