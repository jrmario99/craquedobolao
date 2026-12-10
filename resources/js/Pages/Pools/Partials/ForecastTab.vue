<script setup>
import { ref, computed, watch } from 'vue';
import { router } from '@inertiajs/vue3';

const props = defineProps({
    pool:          { type: Object,  required: true },
    currentUserId: { type: Number,  required: true },
    active:        { type: Boolean, default: false },
});

// ── Estado ────────────────────────────────────────────────────────────────────
const loading    = ref(true);
const saving     = ref(false);
const data       = ref([]);       // [{ user, forecasts[] }]
const types      = ref([]);       // ['champion','top4',...]
const deadlineAt = ref(null);
const fPoints    = ref({});
const teams      = ref([]);
const loaded     = ref(false);
const flashMsg   = ref(null);

// Seleções do formulário
// Tipos multi-posição (top4, relegated) → array[4] de team_ids
// Tipos simples → team_id
const mySelections = ref({});

// ── Labels e config ───────────────────────────────────────────────────────────
const LABELS = {
    champion:        'Campeão',
    top4:            'Top 4 (em ordem)',
    relegated:       'Rebaixados',
    top_scorer_team: 'Time do Artilheiro',
    best_attack:     'Melhor Ataque',
    best_defense:    'Melhor Defesa',
    finalist:        'Finalista',
};

const MULTI_POSITION_TYPES = ['top4', 'relegated'];

// ── Computed ──────────────────────────────────────────────────────────────────
const deadlinePassed = computed(() => {
    if (!deadlineAt.value) return false;
    return new Date() > new Date(deadlineAt.value);
});

const deadlineFormatted = computed(() => {
    if (!deadlineAt.value) return null;
    return new Date(deadlineAt.value).toLocaleDateString('pt-BR', {
        day: '2-digit', month: 'short', year: 'numeric',
    });
});

const myGroupData = computed(() => data.value.find(d => d.user.id === props.currentUserId));

// Verifica se eu já palpitei em todos os tipos
const myForecastCount = computed(() => myGroupData.value?.forecasts?.length ?? 0);

// ── Carregamento ──────────────────────────────────────────────────────────────
async function load() {
    loading.value = true;
    try {
        const res = await fetch(route('pools.forecasts.index', props.pool.id), {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        });
        const json = await res.json();

        data.value       = json.data          ?? [];
        types.value      = json.forecast_types ?? [];
        deadlineAt.value = json.deadline_at;
        fPoints.value    = json.forecast_points ?? {};
        teams.value      = json.teams          ?? [];

        initForm();
        loaded.value = true;
    } finally {
        loading.value = false;
    }
}

function initForm() {
    const sel = {};
    const my  = myGroupData.value;

    types.value.forEach(type => {
        if (MULTI_POSITION_TYPES.includes(type)) {
            sel[type] = [null, null, null, null];
            if (my) {
                my.forecasts
                    .filter(f => f.type === type)
                    .forEach(f => {
                        const idx = (f.position ?? 1) - 1;
                        if (idx >= 0 && idx < 4) sel[type][idx] = f.team?.id ?? null;
                    });
            }
        } else {
            sel[type] = my?.forecasts.find(f => f.type === type)?.team?.id ?? null;
        }
    });

    mySelections.value = sel;
}

// Carrega quando a aba fica ativa pela primeira vez
watch(() => props.active, (val) => {
    if (val && !loaded.value) load();
}, { immediate: true });

// ── Submissão ─────────────────────────────────────────────────────────────────
function submit() {
    const forecasts = [];

    types.value.forEach(type => {
        if (MULTI_POSITION_TYPES.includes(type)) {
            (mySelections.value[type] ?? []).forEach((teamId, idx) => {
                if (teamId) forecasts.push({ type, team_id: teamId, position: idx + 1 });
            });
        } else {
            const teamId = mySelections.value[type];
            if (teamId) forecasts.push({ type, team_id: teamId });
        }
    });

    if (!forecasts.length) {
        flashMsg.value = { text: 'Selecione ao menos um time.', type: 'error' };
        return;
    }

    saving.value = true;

    router.post(route('pools.forecasts.store', props.pool.id), { forecasts }, {
        preserveScroll: true,
        onSuccess: (page) => {
            // O servidor responde com redirect mesmo quando recusa (prazo encerrado etc.)
            if (page.props.flash?.error) {
                flashMsg.value = { text: page.props.flash.error, type: 'error' };
                return;
            }
            flashMsg.value = { text: 'Prognóstico salvo! 🎉', type: 'success' };
            load();
        },
        onError: (errors) => {
            flashMsg.value = { text: Object.values(errors)[0] ?? 'Erro ao salvar.', type: 'error' };
        },
        onFinish: () => { saving.value = false; },
    });
}

// ── Helpers ───────────────────────────────────────────────────────────────────
function getPickForUser(userData, type, position = null) {
    if (!userData) return null;
    return userData.forecasts.find(f =>
        f.type === type && (position === null || f.position === position)
    ) ?? null;
}

const posLabels = ['1º', '2º', '3º', '4º'];
</script>

<template>
    <!-- Loading skeleton -->
    <div v-if="loading" class="space-y-3">
        <div v-for="i in 4" :key="i" class="bg-gray-800 rounded-xl p-4 animate-pulse">
            <div class="h-3 bg-gray-700 rounded w-1/3 mb-3"></div>
            <div class="h-8 bg-gray-700 rounded"></div>
        </div>
    </div>

    <div v-else class="space-y-4">

        <!-- Prazo banner -->
        <div v-if="deadlineAt"
            :class="[
                'rounded-xl px-4 py-3 flex items-center gap-3 text-sm',
                deadlinePassed
                    ? 'bg-red-950/60 border border-red-800/40'
                    : 'bg-blue-950/60 border border-blue-700/40',
            ]">
            <span class="text-xl shrink-0">{{ deadlinePassed ? '🔒' : '⏰' }}</span>
            <div>
                <p :class="['font-bold text-xs', deadlinePassed ? 'text-red-400' : 'text-blue-300']">
                    {{ deadlinePassed ? 'Prazo encerrado' : 'Prazo para apostas' }}
                </p>
                <p class="text-gray-400 text-xs">{{ deadlineFormatted }}</p>
            </div>
        </div>

        <!-- Flash message -->
        <div v-if="flashMsg"
            :class="[
                'rounded-xl px-4 py-3 text-sm font-bold flex items-center justify-between',
                flashMsg.type === 'success'
                    ? 'bg-green-900/50 border border-green-700 text-green-300'
                    : 'bg-red-900/50 border border-red-700 text-red-300',
            ]">
            <span>{{ flashMsg.text }}</span>
            <button @click="flashMsg = null" class="text-gray-400 hover:text-white ml-3">✕</button>
        </div>

        <!-- ═══ MEU PROGNÓSTICO (formulário) ═══════════════════════════════ -->
        <div class="bg-gray-800 border border-gray-700 rounded-2xl overflow-hidden">

            <div class="px-4 py-3 border-b border-gray-700 flex items-center justify-between">
                <h3 class="text-white font-bold text-sm">Meu Prognóstico</h3>
                <span v-if="myForecastCount > 0"
                    class="text-[10px] bg-green-900/50 text-green-400 font-bold px-2 py-0.5 rounded-full border border-green-700/40">
                    ✓ Salvo
                </span>
            </div>

            <!-- Formulário (prazo aberto) -->
            <div v-if="!deadlinePassed" class="p-4 space-y-5">

                <div v-for="type in types" :key="type">
                    <div class="flex items-center justify-between mb-2">
                        <label class="text-gray-300 text-xs font-bold uppercase tracking-wide">
                            {{ LABELS[type] ?? type }}
                        </label>
                        <span v-if="fPoints[type]"
                            class="text-[10px] text-canario font-black bg-canario/10 px-2 py-0.5 rounded-full">
                            +{{ fPoints[type] }} pts
                        </span>
                    </div>

                    <!-- Multi-posição (top4 / relegated) -->
                    <div v-if="MULTI_POSITION_TYPES.includes(type)" class="space-y-2">
                        <div v-for="(_, idx) in 4" :key="idx" class="flex items-center gap-2">
                            <span class="text-gray-600 text-xs font-black w-5 text-right shrink-0">
                                {{ posLabels[idx] }}
                            </span>
                            <select
                                v-model="mySelections[type][idx]"
                                class="flex-1 bg-gray-900 border border-gray-600 text-white text-xs rounded-lg px-2 py-2 focus:border-canario focus:outline-none">
                                <option :value="null">— Selecionar —</option>
                                <option
                                    v-for="team in teams" :key="team.id"
                                    :value="team.id">
                                    {{ team.name }}
                                </option>
                            </select>
                        </div>
                    </div>

                    <!-- Simples (campeão, artilheiro, etc.) -->
                    <select
                        v-else
                        v-model="mySelections[type]"
                        class="w-full bg-gray-900 border border-gray-600 text-white text-xs rounded-lg px-3 py-2.5 focus:border-canario focus:outline-none">
                        <option :value="null">— Selecionar time —</option>
                        <option
                            v-for="team in teams" :key="team.id"
                            :value="team.id">
                            {{ team.name }}
                        </option>
                    </select>
                </div>

                <!-- Botão salvar -->
                <button
                    @click="submit"
                    :disabled="saving"
                    class="w-full bg-canario text-petroleo font-black text-sm py-3 rounded-xl hover:bg-yellow-300 disabled:opacity-50 transition-colors">
                    {{ saving ? 'Salvando...' : '💾 Salvar Prognóstico' }}
                </button>
            </div>

            <!-- Read-only (prazo encerrado) -->
            <div v-else class="p-4 space-y-3">
                <div v-if="myGroupData">
                    <div v-for="type in types" :key="type" class="py-2 border-b border-gray-700/40 last:border-0">
                        <p class="text-gray-500 text-[10px] uppercase tracking-wide mb-1">{{ LABELS[type] ?? type }}</p>

                        <!-- Multi-posição -->
                        <div v-if="MULTI_POSITION_TYPES.includes(type)" class="space-y-1">
                            <div v-for="pos in 4" :key="pos" class="flex items-center gap-2">
                                <span class="text-gray-600 text-[10px] w-4 text-right">{{ posLabels[pos - 1] }}</span>
                                <template v-for="pick in [getPickForUser(myGroupData, type, pos)]" :key="`mp-${pos}`">
                                    <template v-if="pick">
                                        <img v-if="pick.team?.logo_url" :src="pick.team.logo_url"
                                            class="w-4 h-4 object-contain rounded-full" />
                                        <span class="text-white text-xs font-bold">{{ pick.team?.name ?? '—' }}</span>
                                        <span v-if="pick.points_awarded !== null"
                                            :class="['text-[10px] font-black ml-auto', pick.points_awarded > 0 ? 'text-green-400' : 'text-gray-600']">
                                            +{{ pick.points_awarded }}
                                        </span>
                                    </template>
                                    <span v-else class="text-gray-600 text-xs">—</span>
                                </template>
                            </div>
                        </div>

                        <!-- Simples -->
                        <template v-else>
                            <template v-for="pick in [getPickForUser(myGroupData, type)]" :key="`s-${type}`">
                                <div v-if="pick" class="flex items-center gap-2">
                                    <img v-if="pick.team?.logo_url" :src="pick.team.logo_url"
                                        class="w-5 h-5 object-contain" />
                                    <span class="text-white text-sm font-bold">{{ pick.team?.name ?? '—' }}</span>
                                    <span v-if="pick.points_awarded !== null"
                                        :class="['text-xs font-black ml-auto', pick.points_awarded > 0 ? 'text-green-400' : 'text-gray-600']">
                                        +{{ pick.points_awarded }} pts
                                    </span>
                                </div>
                                <p v-else class="text-gray-600 text-xs">Não apostado</p>
                            </template>
                        </template>
                    </div>
                </div>
                <p v-else class="text-gray-500 text-sm text-center py-2">Você não apostou neste prognóstico.</p>
            </div>
        </div>

        <!-- ═══ COMPARATIVO: PALPITES DE TODOS ═════════════════════════════ -->
        <div v-if="data.length > 0" class="bg-gray-800 border border-gray-700 rounded-2xl overflow-hidden">

            <div class="px-4 py-3 border-b border-gray-700">
                <h3 class="text-white font-bold text-sm">Comparativo do Bolão</h3>
                <p class="text-gray-500 text-xs mt-0.5">{{ data.length }} participante{{ data.length !== 1 ? 's' : '' }}</p>
            </div>

            <!-- Por tipo -->
            <div v-for="type in types" :key="type"
                class="border-b border-gray-700/40 last:border-0">

                <!-- Cabeçalho do tipo -->
                <div class="flex items-center justify-between px-4 py-2.5 bg-gray-900/40">
                    <span class="text-gray-400 text-xs font-bold uppercase tracking-wide">
                        {{ LABELS[type] ?? type }}
                    </span>
                    <span class="text-[10px] text-canario font-black">
                        +{{ fPoints[type] ?? 0 }} pts
                    </span>
                </div>

                <!-- Picks de cada membro -->
                <div class="divide-y divide-gray-700/20">
                    <div v-for="member in data" :key="member.user.id"
                        :class="[
                            'flex items-start gap-3 px-4 py-3',
                            member.user.id === currentUserId ? 'bg-canario/5' : '',
                        ]">

                        <!-- Avatar -->
                        <div class="shrink-0 mt-0.5">
                            <img v-if="member.user.avatar_url" :src="member.user.avatar_url"
                                class="w-6 h-6 rounded-full object-cover" />
                            <div v-else
                                class="w-6 h-6 rounded-full bg-gray-600 flex items-center justify-center text-[10px] font-bold text-white">
                                {{ member.user.name?.charAt(0)?.toUpperCase() }}
                            </div>
                        </div>

                        <!-- Nome + picks -->
                        <div class="flex-1 min-w-0">
                            <p :class="['text-xs font-bold truncate mb-1', member.user.id === currentUserId ? 'text-canario' : 'text-gray-300']">
                                {{ member.user.name }}
                                <span v-if="member.user.id === currentUserId" class="text-gray-500 font-normal"> (você)</span>
                            </p>

                            <!-- Multi-posição -->
                            <div v-if="MULTI_POSITION_TYPES.includes(type)" class="flex flex-wrap gap-1">
                                <template v-for="pos in 4" :key="pos">
                                    <template v-for="pick in [getPickForUser(member, type, pos)]" :key="`cmp-${pos}`">
                                        <div v-if="pick" class="flex items-center gap-1 bg-gray-700/50 rounded-lg px-2 py-0.5">
                                            <span class="text-gray-500 text-[9px]">{{ posLabels[pos - 1] }}</span>
                                            <img v-if="pick.team?.logo_url" :src="pick.team.logo_url"
                                                class="w-3 h-3 object-contain" />
                                            <span class="text-white text-[10px] font-bold">{{ pick.team?.name ?? '?' }}</span>
                                            <span v-if="pick.points_awarded !== null"
                                                :class="['text-[9px] font-black', pick.points_awarded > 0 ? 'text-green-400' : 'text-gray-600']">
                                                +{{ pick.points_awarded }}
                                            </span>
                                        </div>
                                    </template>
                                </template>
                                <span v-if="!member.forecasts.some(f => f.type === type)"
                                    class="text-gray-600 text-[10px]">Não apostou</span>
                            </div>

                            <!-- Simples -->
                            <template v-else>
                                <template v-for="pick in [getPickForUser(member, type)]" :key="`cms-${type}`">
                                    <div v-if="pick" class="flex items-center gap-1.5">
                                        <img v-if="pick.team?.logo_url" :src="pick.team.logo_url"
                                            class="w-4 h-4 object-contain" />
                                        <span class="text-white text-xs font-bold">{{ pick.team?.name ?? '?' }}</span>
                                        <span v-if="pick.points_awarded !== null"
                                            :class="['text-[10px] font-black ml-1', pick.points_awarded > 0 ? 'text-green-400' : 'text-gray-600']">
                                            +{{ pick.points_awarded }} pts
                                        </span>
                                    </div>
                                    <span v-else class="text-gray-600 text-[10px]">Não apostou</span>
                                </template>
                            </template>
                        </div>

                        <!-- Pontos totais do prognóstico (apenas se resolvido) -->
                        <div class="shrink-0 text-right" v-if="member.forecasts.some(f => f.points_awarded !== null)">
                            <p class="text-canario font-black text-xs leading-none">
                                {{ member.forecasts.reduce((s, f) => s + (f.points_awarded ?? 0), 0) }}
                            </p>
                            <p class="text-gray-600 text-[9px]">pts</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sem dados ainda -->
        <div v-else-if="!loading && data.length === 0"
            class="bg-gray-800 border border-dashed border-gray-700 rounded-xl p-8 text-center">
            <div class="text-4xl mb-2">🔮</div>
            <p class="text-gray-400 text-sm font-semibold">Nenhum prognóstico ainda</p>
            <p class="text-gray-600 text-xs mt-1">Seja o primeiro a apostar!</p>
        </div>

    </div>
</template>
