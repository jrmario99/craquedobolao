<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const form = useForm({
    name:                  '',
    email:                 '',
    password:              '',
    password_confirmation: '',
});

const submit = () => {
    form.post(route('register'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Criar Conta" />

        <h2 class="font-display font-black text-xl text-white mb-1">Criar conta grátis</h2>
        <p class="text-gray-400 text-sm mb-5">Entre para o bolão em segundos.</p>

        <!-- Google -->
        <a
            :href="route('auth.google.redirect')"
            class="flex w-full items-center justify-center gap-3 bg-white hover:bg-gray-100 text-gray-800 font-bold text-sm px-4 py-3 rounded-xl transition-colors shadow-md mb-4"
        >
            <svg class="h-5 w-5 flex-shrink-0" viewBox="0 0 24 24">
                <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l3.66-2.84z"/>
                <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/>
            </svg>
            Registrar com Google
        </a>

        <div class="flex items-center gap-3 mb-4">
            <div class="flex-1 h-px bg-petroleo-400/40"></div>
            <span class="text-xs text-gray-400 font-bold uppercase tracking-widest">ou</span>
            <div class="flex-1 h-px bg-petroleo-400/40"></div>
        </div>

        <form @submit.prevent="submit" class="space-y-4">
            <div>
                <label class="block text-xs font-black text-gray-300 uppercase tracking-wider mb-1.5">Seu nome</label>
                <input
                    v-model="form.name"
                    type="text"
                    required
                    autofocus
                    autocomplete="name"
                    placeholder="Como te chamam no bolão?"
                    class="w-full bg-petroleo-800/60 border border-petroleo-400/40 text-white placeholder-gray-500 rounded-xl px-4 py-3 text-sm focus:outline-none focus:border-canario/60 focus:ring-1 focus:ring-canario/40 transition-colors"
                />
                <InputError class="mt-1" :message="form.errors.name" />
            </div>

            <div>
                <label class="block text-xs font-black text-gray-300 uppercase tracking-wider mb-1.5">E-mail</label>
                <input
                    v-model="form.email"
                    type="email"
                    required
                    autocomplete="username"
                    placeholder="seu@email.com"
                    class="w-full bg-petroleo-800/60 border border-petroleo-400/40 text-white placeholder-gray-500 rounded-xl px-4 py-3 text-sm focus:outline-none focus:border-canario/60 focus:ring-1 focus:ring-canario/40 transition-colors"
                />
                <InputError class="mt-1" :message="form.errors.email" />
            </div>

            <div>
                <label class="block text-xs font-black text-gray-300 uppercase tracking-wider mb-1.5">Senha</label>
                <input
                    v-model="form.password"
                    type="password"
                    required
                    autocomplete="new-password"
                    placeholder="Mínimo 8 caracteres"
                    class="w-full bg-petroleo-800/60 border border-petroleo-400/40 text-white placeholder-gray-500 rounded-xl px-4 py-3 text-sm focus:outline-none focus:border-canario/60 focus:ring-1 focus:ring-canario/40 transition-colors"
                />
                <InputError class="mt-1" :message="form.errors.password" />
            </div>

            <div>
                <label class="block text-xs font-black text-gray-300 uppercase tracking-wider mb-1.5">Confirmar senha</label>
                <input
                    v-model="form.password_confirmation"
                    type="password"
                    required
                    autocomplete="new-password"
                    placeholder="Repita a senha"
                    class="w-full bg-petroleo-800/60 border border-petroleo-400/40 text-white placeholder-gray-500 rounded-xl px-4 py-3 text-sm focus:outline-none focus:border-canario/60 focus:ring-1 focus:ring-canario/40 transition-colors"
                />
                <InputError class="mt-1" :message="form.errors.password_confirmation" />
            </div>

            <button
                type="submit"
                :disabled="form.processing"
                class="w-full font-display font-black text-base bg-canario text-black py-3.5 rounded-xl hover:bg-yellow-300 transition-colors uppercase tracking-wide disabled:opacity-50 disabled:cursor-not-allowed shadow-lg shadow-canario/20"
            >
                <span v-if="form.processing">Criando conta…</span>
                <span v-else>Criar Conta Grátis →</span>
            </button>

            <p class="text-center text-xs text-gray-500">
                Já tem conta?
                <Link :href="route('login')" class="text-canario hover:text-yellow-300 font-bold transition-colors">
                    Entrar agora
                </Link>
            </p>
        </form>
    </GuestLayout>
</template>
