<script setup>
import { ref, watch, onUnmounted } from 'vue';
import { useForm } from '@inertiajs/vue3';
import InputError from '@/Components/InputError.vue';

const props = defineProps({
    open:             { type: Boolean, default: false },
    initialTab:       { type: String,  default: 'login' },
    canResetPassword: { type: Boolean, default: true },
});

const emit = defineEmits(['close']);

const tab = ref(props.initialTab);

watch(() => props.initialTab, (v) => { tab.value = v; });
watch(() => props.open, (v) => {
    if (v) document.body.classList.add('overflow-hidden');
    else   document.body.classList.remove('overflow-hidden');
});
// Login/cadastro troca de página com o modal ainda aberto: sem isso o body ficava sem rolagem.
onUnmounted(() => document.body.classList.remove('overflow-hidden'));

// ── Login ────────────────────────────────────────────────────────────────────
const loginForm = useForm({ email: '', password: '', remember: false });

const submitLogin = () => {
    loginForm.post(route('login'), {
        onFinish: () => loginForm.reset('password'),
    });
};

// ── Register ─────────────────────────────────────────────────────────────────
const registerForm = useForm({
    name:                  '',
    email:                 '',
    password:              '',
    password_confirmation: '',
});

const submitRegister = () => {
    registerForm.post(route('register'), {
        onFinish: () => registerForm.reset('password', 'password_confirmation'),
    });
};

const close = () => emit('close');
</script>

<template>
    <Teleport to="body">
        <Transition
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition duration-150 ease-in"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="open"
                class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/75 backdrop-blur-sm"
                @click.self="close"
            >
                <Transition
                    enter-active-class="transition duration-200 ease-out"
                    enter-from-class="opacity-0 scale-95 translate-y-2"
                    enter-to-class="opacity-100 scale-100 translate-y-0"
                    leave-active-class="transition duration-150 ease-in"
                    leave-from-class="opacity-100 scale-100"
                    leave-to-class="opacity-0 scale-95"
                >
                    <div
                        v-if="open"
                        class="relative w-full max-w-md bg-petroleo-700 border border-petroleo-400/40 rounded-2xl shadow-2xl overflow-hidden"
                    >
                        <!-- Faixa decorativa canário no topo -->
                        <div class="h-1 w-full bg-gradient-to-r from-canario via-yellow-300 to-canario"></div>

                        <!-- Header do modal -->
                        <div class="flex items-center justify-between px-6 pt-5 pb-2">
                            <div class="flex items-center gap-2">
                                <span class="text-2xl">⚽</span>
                                <span class="font-display font-black text-lg text-white leading-none">
                                    Craque <span class="text-canario">do Bolão</span>
                                </span>
                            </div>
                            <button
                                @click="close"
                                class="text-gray-400 hover:text-white transition-colors p-1 rounded-lg hover:bg-white/10"
                                aria-label="Fechar"
                            >
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                            </button>
                        </div>

                        <!-- Tabs -->
                        <div class="flex mx-6 mt-3 bg-petroleo-800/60 rounded-xl p-1 gap-1">
                            <button
                                @click="tab = 'login'"
                                :class="[
                                    'flex-1 text-sm font-black py-2 rounded-lg transition-all',
                                    tab === 'login'
                                        ? 'bg-canario text-black shadow'
                                        : 'text-gray-300 hover:text-white'
                                ]"
                            >
                                Entrar
                            </button>
                            <button
                                @click="tab = 'register'"
                                :class="[
                                    'flex-1 text-sm font-black py-2 rounded-lg transition-all',
                                    tab === 'register'
                                        ? 'bg-canario text-black shadow'
                                        : 'text-gray-300 hover:text-white'
                                ]"
                            >
                                Criar conta
                            </button>
                        </div>

                        <!-- Conteúdo -->
                        <div class="px-6 pb-6 pt-4">

                            <!-- Google OAuth (ambas as abas) -->
                            <a
                                :href="route('auth.google.redirect')"
                                class="flex w-full items-center justify-center gap-3 bg-white hover:bg-gray-100 text-gray-800 font-bold text-sm px-4 py-3 rounded-xl transition-colors shadow-md"
                            >
                                <svg class="h-5 w-5 flex-shrink-0" viewBox="0 0 24 24">
                                    <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                                    <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                                    <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l3.66-2.84z"/>
                                    <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/>
                                </svg>
                                {{ tab === 'login' ? 'Entrar com Google' : 'Registrar com Google' }}
                            </a>

                            <!-- Divisor -->
                            <div class="flex items-center gap-3 my-4">
                                <div class="flex-1 h-px bg-petroleo-400/40"></div>
                                <span class="text-xs text-gray-400 font-bold uppercase tracking-widest">ou</span>
                                <div class="flex-1 h-px bg-petroleo-400/40"></div>
                            </div>

                            <!-- ── FORM LOGIN ──────────────────────────────── -->
                            <form v-if="tab === 'login'" @submit.prevent="submitLogin" class="space-y-4">
                                <div>
                                    <label class="block text-xs font-black text-gray-300 uppercase tracking-wider mb-1.5">
                                        E-mail
                                    </label>
                                    <input
                                        v-model="loginForm.email"
                                        type="email"
                                        required
                                        autofocus
                                        autocomplete="username"
                                        placeholder="seu@email.com"
                                        class="w-full bg-petroleo-800/60 border border-petroleo-400/40 text-white placeholder-gray-500 rounded-xl px-4 py-3 text-sm focus:outline-none focus:border-canario/60 focus:ring-1 focus:ring-canario/40 transition-colors"
                                    />
                                    <InputError class="mt-1" :message="loginForm.errors.email" />
                                </div>

                                <div>
                                    <div class="flex items-center justify-between mb-1.5">
                                        <label class="block text-xs font-black text-gray-300 uppercase tracking-wider">
                                            Senha
                                        </label>
                                        <a
                                            v-if="canResetPassword"
                                            :href="route('password.request')"
                                            class="text-xs text-canario/80 hover:text-canario transition-colors"
                                        >
                                            Esqueci a senha
                                        </a>
                                    </div>
                                    <input
                                        v-model="loginForm.password"
                                        type="password"
                                        required
                                        autocomplete="current-password"
                                        placeholder="••••••••"
                                        class="w-full bg-petroleo-800/60 border border-petroleo-400/40 text-white placeholder-gray-500 rounded-xl px-4 py-3 text-sm focus:outline-none focus:border-canario/60 focus:ring-1 focus:ring-canario/40 transition-colors"
                                    />
                                    <InputError class="mt-1" :message="loginForm.errors.password" />
                                </div>

                                <label class="flex items-center gap-2 cursor-pointer">
                                    <input
                                        type="checkbox"
                                        v-model="loginForm.remember"
                                        class="rounded border-petroleo-400/40 bg-petroleo-800/60 text-canario focus:ring-canario/40"
                                    />
                                    <span class="text-sm text-gray-400">Lembrar de mim</span>
                                </label>

                                <button
                                    type="submit"
                                    :disabled="loginForm.processing"
                                    class="w-full font-display font-black text-base bg-canario text-black py-3.5 rounded-xl hover:bg-yellow-300 transition-colors uppercase tracking-wide disabled:opacity-50 disabled:cursor-not-allowed shadow-lg shadow-canario/20"
                                >
                                    <span v-if="loginForm.processing">Entrando…</span>
                                    <span v-else>Entrar no Bolão →</span>
                                </button>

                                <p class="text-center text-xs text-gray-500">
                                    Não tem conta?
                                    <button type="button" @click="tab = 'register'" class="text-canario hover:text-yellow-300 font-bold transition-colors">
                                        Crie uma grátis
                                    </button>
                                </p>
                            </form>

                            <!-- ── FORM REGISTER ───────────────────────────── -->
                            <form v-else @submit.prevent="submitRegister" class="space-y-4">
                                <div>
                                    <label class="block text-xs font-black text-gray-300 uppercase tracking-wider mb-1.5">
                                        Seu nome
                                    </label>
                                    <input
                                        v-model="registerForm.name"
                                        type="text"
                                        required
                                        autofocus
                                        autocomplete="name"
                                        placeholder="Como te chamam no bolão?"
                                        class="w-full bg-petroleo-800/60 border border-petroleo-400/40 text-white placeholder-gray-500 rounded-xl px-4 py-3 text-sm focus:outline-none focus:border-canario/60 focus:ring-1 focus:ring-canario/40 transition-colors"
                                    />
                                    <InputError class="mt-1" :message="registerForm.errors.name" />
                                </div>

                                <div>
                                    <label class="block text-xs font-black text-gray-300 uppercase tracking-wider mb-1.5">
                                        E-mail
                                    </label>
                                    <input
                                        v-model="registerForm.email"
                                        type="email"
                                        required
                                        autocomplete="username"
                                        placeholder="seu@email.com"
                                        class="w-full bg-petroleo-800/60 border border-petroleo-400/40 text-white placeholder-gray-500 rounded-xl px-4 py-3 text-sm focus:outline-none focus:border-canario/60 focus:ring-1 focus:ring-canario/40 transition-colors"
                                    />
                                    <InputError class="mt-1" :message="registerForm.errors.email" />
                                </div>

                                <div>
                                    <label class="block text-xs font-black text-gray-300 uppercase tracking-wider mb-1.5">
                                        Senha
                                    </label>
                                    <input
                                        v-model="registerForm.password"
                                        type="password"
                                        required
                                        autocomplete="new-password"
                                        placeholder="Mínimo 8 caracteres"
                                        class="w-full bg-petroleo-800/60 border border-petroleo-400/40 text-white placeholder-gray-500 rounded-xl px-4 py-3 text-sm focus:outline-none focus:border-canario/60 focus:ring-1 focus:ring-canario/40 transition-colors"
                                    />
                                    <InputError class="mt-1" :message="registerForm.errors.password" />
                                </div>

                                <div>
                                    <label class="block text-xs font-black text-gray-300 uppercase tracking-wider mb-1.5">
                                        Confirmar senha
                                    </label>
                                    <input
                                        v-model="registerForm.password_confirmation"
                                        type="password"
                                        required
                                        autocomplete="new-password"
                                        placeholder="Repita a senha"
                                        class="w-full bg-petroleo-800/60 border border-petroleo-400/40 text-white placeholder-gray-500 rounded-xl px-4 py-3 text-sm focus:outline-none focus:border-canario/60 focus:ring-1 focus:ring-canario/40 transition-colors"
                                    />
                                    <InputError class="mt-1" :message="registerForm.errors.password_confirmation" />
                                </div>

                                <button
                                    type="submit"
                                    :disabled="registerForm.processing"
                                    class="w-full font-display font-black text-base bg-canario text-black py-3.5 rounded-xl hover:bg-yellow-300 transition-colors uppercase tracking-wide disabled:opacity-50 disabled:cursor-not-allowed shadow-lg shadow-canario/20"
                                >
                                    <span v-if="registerForm.processing">Criando conta…</span>
                                    <span v-else>Criar Conta Grátis →</span>
                                </button>

                                <p class="text-center text-xs text-gray-500">
                                    Já tem conta?
                                    <button type="button" @click="tab = 'login'" class="text-canario hover:text-yellow-300 font-bold transition-colors">
                                        Entrar agora
                                    </button>
                                </p>
                            </form>

                        </div>
                    </div>
                </Transition>
            </div>
        </Transition>
    </Teleport>
</template>
