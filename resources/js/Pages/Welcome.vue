<script setup>
import { ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import AuthModal from '@/Components/AuthModal.vue';

defineProps({
    canLogin:    { type: Boolean, default: false },
    canRegister: { type: Boolean, default: false },
});

const modalOpen = ref(false);
const modalTab  = ref('login');

const openLogin    = () => { modalTab.value = 'login';    modalOpen.value = true; };
const openRegister = () => { modalTab.value = 'register'; modalOpen.value = true; };

const features = [
    { icon: '🎯', title: 'Placar Exato', desc: 'Acerte o placar certo e ganhe 10 pontos de uma vez.' },
    { icon: '🃏', title: 'Coringa', desc: 'Use 1x por rodada para dobrar sua pontuação.' },
    { icon: '⚔️', title: 'Duelos X1', desc: 'Desafie um amigo num jogo específico e humilhe de vez.' },
    { icon: '🏆', title: 'Ranking ao Vivo', desc: 'Veja a tabela atualizar em tempo real enquanto os jogos acontecem.' },
    { icon: '📊', title: 'Tabela da Liga', desc: 'Acompanhe a classificação do campeonato direto no app.' },
    { icon: '📲', title: 'Instala no Celular', desc: 'App leve, rápido e funciona offline. Sem loja de aplicativos.' },
];

const howItWorks = [
    { step: '1', title: 'Crie ou entre num bolão', desc: 'Em segundos, com link de convite ou código.' },
    { step: '2', title: 'Dê seus palpites', desc: 'Antes dos jogos começarem, informe o placar que você acha que vai acontecer.' },
    { step: '3', title: 'Acompanhe ao vivo', desc: 'O ranking atualiza automaticamente conforme os jogos terminam.' },
];
</script>

<template>
    <Head title="Bolão de Futebol com Amigos" />

    <div class="min-h-screen bg-gray-950 font-sans text-white">

        <!-- ── HEADER ────────────────────────────────────────────────────── -->
        <header class="bg-petroleo border-b border-petroleo-400/40 sticky top-0 z-50">
            <div class="max-w-5xl mx-auto px-4 h-14 flex items-center justify-between">
                <div class="flex items-center">
                    <img src="/images/logo-transparent.png" alt="Craque do Bolão" class="h-9 w-auto" />
                </div>
                <nav v-if="canLogin" class="flex items-center gap-2">
                    <button @click="openLogin"
                        class="text-sm font-bold text-gray-300 hover:text-white px-3 py-1.5 rounded-lg transition-colors">
                        Entrar
                    </button>
                    <button v-if="canRegister" @click="openRegister"
                        class="text-sm font-black bg-canario text-black px-4 py-1.5 rounded-lg hover:bg-yellow-300 transition-colors">
                        Criar conta
                    </button>
                </nav>
            </div>
        </header>

        <!-- ── HERO ──────────────────────────────────────────────────────── -->
        <section class="relative overflow-hidden">
            <!-- fundo com gradiente + textura sutil -->
            <div class="absolute inset-0 bg-gradient-to-br from-petroleo-700 via-petroleo to-gray-900 opacity-90"></div>
            <div class="absolute inset-0 opacity-[0.04]"
                style="background-image: repeating-linear-gradient(0deg, transparent, transparent 60px, rgba(255,255,255,.1) 60px, rgba(255,255,255,.1) 61px), repeating-linear-gradient(90deg, transparent, transparent 60px, rgba(255,255,255,.1) 60px, rgba(255,255,255,.1) 61px);">
            </div>

            <div class="relative max-w-5xl mx-auto px-4 py-20 md:py-32 text-center">
                <div class="inline-flex items-center gap-2 bg-canario/10 border border-canario/30 text-canario text-xs font-black uppercase tracking-widest px-4 py-1.5 rounded-full mb-6">
                    ⚽ Bolão de Futebol Social — 100% Grátis
                </div>

                <h1 class="font-display font-black text-4xl md:text-6xl leading-tight mb-4">
                    O bolão que<br>
                    <span class="text-canario italic">seus amigos</span> vão odiar<br>
                    quando você ganhar
                </h1>

                <p class="text-gray-300 text-lg md:text-xl max-w-xl mx-auto mb-8 leading-relaxed">
                    Palpite nos placares, acumule pontos, suba no ranking e desafie quem você quiser num X1. É sério, mas é pra rir muito.
                </p>

                <div class="flex flex-col sm:flex-row items-center justify-center gap-3">
                    <button v-if="canRegister" @click="openRegister"
                        class="w-full sm:w-auto font-display font-black text-lg bg-canario text-black px-8 py-4 rounded-xl hover:bg-yellow-300 transition-colors uppercase tracking-wide shadow-lg shadow-canario/20">
                        Quero Jogar Grátis →
                    </button>
                    <button v-if="canLogin" @click="openLogin"
                        class="w-full sm:w-auto font-bold text-sm text-gray-400 hover:text-white px-6 py-4 transition-colors">
                        Já tenho conta
                    </button>
                </div>

                <p class="text-gray-600 text-xs mt-4">Sem cartão. Sem aposta real. Só futebol e zueira.</p>
            </div>
        </section>

        <!-- ── COMO FUNCIONA ─────────────────────────────────────────────── -->
        <section class="max-w-5xl mx-auto px-4 py-16">
            <h2 class="font-display font-black text-2xl md:text-3xl text-center mb-10">
                Como funciona?
            </h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div v-for="item in howItWorks" :key="item.step"
                    class="bg-gray-900 border border-gray-800 rounded-2xl p-6 relative">
                    <div class="w-10 h-10 rounded-full bg-canario text-black font-black text-lg flex items-center justify-center mb-4">
                        {{ item.step }}
                    </div>
                    <h3 class="font-bold text-white text-base mb-1">{{ item.title }}</h3>
                    <p class="text-gray-400 text-sm leading-relaxed">{{ item.desc }}</p>
                </div>
            </div>
        </section>

        <!-- ── FEATURES ──────────────────────────────────────────────────── -->
        <section class="bg-gray-900 border-y border-gray-800">
            <div class="max-w-5xl mx-auto px-4 py-16">
                <h2 class="font-display font-black text-2xl md:text-3xl text-center mb-10">
                    Tudo que você precisa num bolão
                </h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4">
                    <div v-for="f in features" :key="f.title"
                        class="bg-gray-800 border border-gray-700 hover:border-canario/30 rounded-xl p-5 transition-colors">
                        <div class="text-3xl mb-3">{{ f.icon }}</div>
                        <h3 class="font-bold text-white text-sm mb-1">{{ f.title }}</h3>
                        <p class="text-gray-400 text-xs leading-relaxed">{{ f.desc }}</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- ── PONTUAÇÃO ─────────────────────────────────────────────────── -->
        <section class="max-w-5xl mx-auto px-4 py-16">
            <h2 class="font-display font-black text-2xl md:text-3xl text-center mb-3">
                Sistema de Pontuação
            </h2>
            <p class="text-gray-500 text-sm text-center mb-8">Cada acerto tem seu valor. O coringa dobra tudo.</p>

            <div class="max-w-sm mx-auto bg-gray-900 border border-gray-800 rounded-2xl overflow-hidden">
                <div v-for="(row, i) in [
                    { label: '🎯 Placar Exato',       pts: 10, cls: 'text-canario' },
                    { label: '✅ Vencedor + Saldo',   pts: 7,  cls: 'text-green-400' },
                    { label: '👍 Vencedor Certo',     pts: 5,  cls: 'text-green-600' },
                    { label: '🤝 Empate Não Exato',   pts: 4,  cls: 'text-blue-400' },
                    { label: '❌ Errou Tudo',          pts: 0,  cls: 'text-gray-600' },
                ]" :key="row.label"
                    :class="['flex justify-between items-center px-5 py-3', i > 0 ? 'border-t border-gray-800' : '']">
                    <span class="text-gray-300 text-sm">{{ row.label }}</span>
                    <span :class="['font-black text-base', row.cls]">{{ row.pts }} pts</span>
                </div>
                <div class="bg-petroleo/30 border-t border-canario/20 px-5 py-3 flex justify-between items-center">
                    <span class="text-canario text-sm font-bold">🃏 Coringa</span>
                    <span class="text-canario font-black">× 2 tudo</span>
                </div>
            </div>
        </section>

        <!-- ── CTA FINAL ─────────────────────────────────────────────────── -->
        <section class="bg-gradient-to-r from-petroleo-700 to-petroleo border-t border-petroleo-400/30">
            <div class="max-w-5xl mx-auto px-4 py-16 text-center">
                <h2 class="font-display font-black text-3xl md:text-4xl mb-3">
                    Pronto pra <span class="text-canario">virar craque?</span>
                </h2>
                <p class="text-gray-300 mb-8">Crie sua conta gratuita agora e comece a palpitar.</p>
                <button v-if="canRegister" @click="openRegister"
                    class="inline-block font-display font-black text-lg bg-canario text-black px-10 py-4 rounded-xl hover:bg-yellow-300 transition-colors uppercase tracking-wide shadow-xl shadow-black/30">
                    Criar Conta Grátis →
                </button>
            </div>
        </section>

        <!-- ── FOOTER ────────────────────────────────────────────────────── -->
        <footer class="bg-gray-950 border-t border-gray-800 px-4 py-6 text-center text-gray-700 text-xs">
            © {{ new Date().getFullYear() }} Craque do Bolão · Nenhuma aposta real envolvida.
        </footer>
    </div>

    <!-- Modal de autenticação -->
    <AuthModal
        :open="modalOpen"
        :initial-tab="modalTab"
        @close="modalOpen = false"
    />
</template>
