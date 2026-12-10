<script setup>
import { ref, computed } from 'vue';
import { router, Head, Link, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';

const props = defineProps({
    challenge:       { type: Object, required: true },
    challengerGuess: { type: Object, default: null },
    challengedGuess: { type: Object, default: null },
    myGuess:         { type: Object, default: null },
    inviteUrl:       { type: String, required: true },
    isAuth:          { type: Boolean, default: false },
});

const page = usePage();
const currentUser = computed(() => page.props.auth?.user ?? null);

// Formulário de aceite
const homeGuess = ref(props.myGuess?.home_guess ?? null);
const awayGuess = ref(props.myGuess?.away_guess ?? null);
const accepting = ref(false);
const declining = ref(false);
const errors    = ref({});

const fixture  = computed(() => props.challenge.fixture);
const status   = computed(() => props.challenge.status);

const statusLabel = computed(() => ({
    pending:   '⏳ Aguardando adversário',
    accepted:  '🔥 Ativo — Aguardando resultado',
    completed: props.challenge.winner ? `🏆 Vencedor: ${props.challenge.winner.name}` : '🤝 Empate!',
    declined:  '❌ Recusado',
    cancelled: '🚫 Cancelado',
}[status.value] ?? status.value));

const statusColor = computed(() => ({
    pending:   'text-yellow-400',
    accepted:  'text-green-400',
    completed: 'text-canario',
    declined:  'text-red-400',
    cancelled: 'text-gray-500',
}[status.value] ?? 'text-gray-400'));

// Pode aceitar? Prazo aberto (NS) + pending + não é o próprio desafiante (ou é convite aberto)
const canAccept = computed(() => {
    if (!props.isAuth) return false;
    if (status.value !== 'pending') return false;
    if (fixture.value?.status !== 'NS') return false;
    if (currentUser.value?.id === props.challenge.challenger?.id) {
        // Desafiante nunca aceita o próprio desafio, a menos que seja o placeholder (open invite)
        return false;
    }
    return true;
});

const isMyChallenge = computed(() =>
    props.isAuth && currentUser.value?.id === props.challenge.challenger?.id
);

// Format date
function formatDate(dateStr) {
    if (!dateStr) return '';
    const d = new Date(dateStr);
    return d.toLocaleDateString('pt-BR', { weekday: 'long', day: '2-digit', month: 'long' })
        + ' às ' + d.toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit' });
}

// Share via WhatsApp
function shareWhatsApp() {
    const msg = encodeURIComponent(
        `🔥 Desafio X1 — ${fixture.value?.home_team_name} × ${fixture.value?.away_team_name}\n` +
        `Você aceita o meu desafio? Meu palpite está selado! Clique para aceitar:\n${props.inviteUrl}`
    );
    window.open(`https://wa.me/?text=${msg}`, '_blank');
}

const copied = ref(false);
async function copyLink() {
    try {
        await navigator.clipboard.writeText(props.inviteUrl);
        copied.value = true;
        setTimeout(() => (copied.value = false), 2500);
    } catch {
        window.prompt('Copie o link do desafio:', props.inviteUrl);
    }
}

function accept() {
    if (!canAccept.value) return;
    accepting.value = true;
    errors.value = {};
    router.post(route('challenges.accept', props.challenge.id), {
        home_guess: homeGuess.value,
        away_guess: awayGuess.value,
    }, {
        onError: (e) => { errors.value = e; accepting.value = false; },
        onFinish: () => { accepting.value = false; },
    });
}

function decline() {
    if (!props.isAuth) return;
    declining.value = true;
    router.post(route('challenges.decline', props.challenge.id), {}, {
        onFinish: () => { declining.value = false; },
    });
}

function cancel() {
    if (!isMyChallenge.value) return;
    router.post(route('challenges.cancel', props.challenge.id));
}
</script>

<template>
    <Head :title="`Desafio X1 — ${fixture?.home_team_name} × ${fixture?.away_team_name}`" />
    <AppLayout>
        <div class="w-full max-w-2xl mx-auto px-4 md:px-8 py-6">

            <!-- Título -->
            <div class="flex items-center justify-between mb-6">
                <h1 class="text-2xl font-black text-white">⚡ Desafio X1</h1>
                <Link :href="route('challenges.index')"
                    class="text-gray-500 text-sm hover:text-gray-300 transition-colors"
                    v-if="isAuth">
                    Meus desafios →
                </Link>
            </div>

            <!-- Status -->
            <div :class="['text-lg font-bold mb-4', statusColor]">{{ statusLabel }}</div>

            <!-- Card do jogo -->
            <div v-if="fixture" class="bg-gray-800 rounded-xl border border-gray-700 p-5 mb-5">
                <p class="text-gray-400 text-xs mb-3">{{ fixture.round }} — {{ formatDate(fixture.date) }}</p>

                <div class="flex items-center justify-between gap-4">
                    <!-- Casa -->
                    <div class="flex flex-col items-center gap-1 flex-1">
                        <img v-if="fixture.home_team_logo" :src="fixture.home_team_logo" class="w-12 h-12 object-contain" />
                        <span class="text-white font-bold text-sm text-center">{{ fixture.home_team_name }}</span>
                    </div>

                    <!-- Placar real (se FT) -->
                    <div class="text-center">
                        <template v-if="fixture.status === 'FT'">
                            <div class="text-white text-3xl font-black tabular-nums">
                                {{ fixture.home_score }} × {{ fixture.away_score }}
                            </div>
                            <span class="text-gray-500 text-xs">Resultado final</span>
                        </template>
                        <template v-else>
                            <div class="text-gray-600 text-2xl font-black">× </div>
                            <span class="text-gray-500 text-xs">{{ fixture.status }}</span>
                        </template>
                    </div>

                    <!-- Visitante -->
                    <div class="flex flex-col items-center gap-1 flex-1">
                        <img v-if="fixture.away_team_logo" :src="fixture.away_team_logo" class="w-12 h-12 object-contain" />
                        <span class="text-white font-bold text-sm text-center">{{ fixture.away_team_name }}</span>
                    </div>
                </div>
            </div>

            <!-- Termos -->
            <div v-if="challenge.terms" class="bg-gray-800/50 border border-gray-700 rounded-xl p-4 mb-5">
                <p class="text-gray-400 text-xs mb-1">Termos do desafio</p>
                <p class="text-white text-sm">{{ challenge.terms }}</p>
            </div>

            <!-- Palpites (revelados quando o jogo trava, 5 min antes do início) -->
            <div v-if="['accepted','completed'].includes(status)"
                class="grid grid-cols-2 gap-3 mb-5">
                <!-- Desafiante -->
                <div class="bg-gray-800 border border-gray-700 rounded-xl p-4 text-center">
                    <p class="text-gray-500 text-xs mb-1">{{ challenge.challenger?.name }}</p>
                    <p class="text-canario text-2xl font-black tabular-nums" v-if="challengerGuess">
                        {{ challengerGuess.home_guess }} × {{ challengerGuess.away_guess }}
                    </p>
                    <p class="text-gray-500 text-xs" v-else>{{ status === 'accepted' ? '🔒 Revelado no início do jogo' : '—' }}</p>
                    <p v-if="status === 'completed' && challenge.winner?.id === challenge.challenger?.id"
                        class="text-canario text-xs font-bold mt-1">🏆 Vencedor</p>
                </div>
                <!-- Desafiado -->
                <div class="bg-gray-800 border border-gray-700 rounded-xl p-4 text-center">
                    <p class="text-gray-500 text-xs mb-1">{{ challenge.challenged?.name }}</p>
                    <p class="text-canario text-2xl font-black tabular-nums" v-if="challengedGuess">
                        {{ challengedGuess.home_guess }} × {{ challengedGuess.away_guess }}
                    </p>
                    <p class="text-gray-500 text-xs" v-else>{{ status === 'accepted' ? '🔒 Revelado no início do jogo' : '—' }}</p>
                    <p v-if="status === 'completed' && challenge.winner?.id === challenge.challenged?.id"
                        class="text-canario text-xs font-bold mt-1">🏆 Vencedor</p>
                </div>
            </div>

            <!-- Área de Aceite (desafiado autenticado) -->
            <div v-if="canAccept"
                class="bg-gray-800 border border-canario/40 rounded-xl p-5 mb-5">
                <h2 class="text-white font-black mb-3">Aceitar Desafio</h2>
                <p class="text-gray-400 text-sm mb-4">
                    <strong class="text-white">{{ challenge.challenger?.name }}</strong> te desafia!
                    Qual é o seu palpite para este jogo?
                </p>

                <!-- Palpite do desafiado -->
                <div class="flex items-center justify-center gap-4 mb-4">
                    <div class="flex flex-col items-center gap-1">
                        <span class="text-gray-400 text-xs">{{ fixture?.home_team_name }}</span>
                        <input
                            v-model.number="homeGuess"
                            type="number" min="0" max="99"
                            class="w-16 h-16 text-center text-2xl font-black bg-gray-900 text-white border-2 border-gray-600 rounded-lg focus:border-canario focus:outline-none [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none"
                            placeholder="0"
                        />
                    </div>
                    <span class="text-gray-500 text-2xl font-bold">×</span>
                    <div class="flex flex-col items-center gap-1">
                        <span class="text-gray-400 text-xs">{{ fixture?.away_team_name }}</span>
                        <input
                            v-model.number="awayGuess"
                            type="number" min="0" max="99"
                            class="w-16 h-16 text-center text-2xl font-black bg-gray-900 text-white border-2 border-gray-600 rounded-lg focus:border-canario focus:outline-none [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none"
                            placeholder="0"
                        />
                    </div>
                </div>

                <p v-if="errors.home_guess || errors.away_guess" class="text-red-400 text-xs mb-3 text-center">
                    {{ errors.home_guess || errors.away_guess }}
                </p>

                <div class="flex gap-2">
                    <button @click="accept" :disabled="accepting || homeGuess === null || awayGuess === null"
                        class="flex-1 py-3 rounded-xl font-black text-black bg-canario hover:bg-yellow-400 transition-colors disabled:opacity-40">
                        <span v-if="accepting">Aceitando…</span>
                        <span v-else>🔥 Aceitar Desafio</span>
                    </button>
                    <button @click="decline" :disabled="declining"
                        class="px-4 py-3 rounded-xl border border-gray-700 text-gray-400 hover:text-red-400 hover:border-red-700 transition-colors">
                        Recusar
                    </button>
                </div>
            </div>

            <!-- Guest: não logado -->
            <div v-else-if="!isAuth"
                class="bg-gray-800 border border-canario/40 rounded-xl p-5 mb-5 text-center">
                <p class="text-white font-bold mb-2">Recebeu um desafio?</p>
                <p class="text-gray-400 text-sm mb-4">Faça login ou cadastre-se para aceitar!</p>
                <div class="flex gap-2 justify-center">
                    <a :href="`/login?redirect=/x1/${challenge.invite_token}`"
                        class="px-6 py-2 rounded-xl bg-canario text-black font-black hover:bg-yellow-400 transition-colors">
                        Entrar
                    </a>
                    <a href="/register"
                        class="px-6 py-2 rounded-xl border border-gray-600 text-gray-300 hover:border-gray-400 transition-colors">
                        Cadastrar
                    </a>
                </div>
            </div>

            <!-- Desafiante: compartilhamento -->
            <div v-if="isMyChallenge && status === 'pending'"
                class="bg-gray-800 border border-gray-700 rounded-xl p-5 mb-5">
                <h2 class="text-white font-bold mb-3">Compartilhe com seu adversário</h2>
                <div class="flex gap-2 mb-3">
                    <input :value="inviteUrl" readonly
                        class="flex-1 bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-gray-300 text-sm focus:outline-none select-all" />
                    <button @click="copyLink"
                        class="px-3 py-2 bg-gray-700 rounded-lg text-gray-300 text-sm hover:bg-gray-600 transition-colors">
                        {{ copied ? '✓ Copiado' : 'Copiar' }}
                    </button>
                </div>
                <button @click="shareWhatsApp"
                    class="w-full py-3 rounded-xl bg-green-600 hover:bg-green-500 text-white font-black transition-colors">
                    📱 Compartilhar no WhatsApp
                </button>
                <button @click="cancel"
                    class="w-full mt-2 py-2 rounded-xl border border-gray-700 text-gray-500 text-sm hover:text-red-400 hover:border-red-700 transition-colors">
                    Cancelar desafio
                </button>
            </div>

        </div>
    </AppLayout>
</template>
