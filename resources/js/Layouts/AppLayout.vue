<script setup>
import { ref, watch } from 'vue';
import { Link, usePage, router } from '@inertiajs/vue3';
import ToastNotification from '@/Components/ToastNotification.vue';

defineProps({
    title:    { type: String, default: '' },
    backHref: { type: String, default: null },
});

const page = usePage();
const user = page.props.auth?.user;
const menuOpen = ref(false);

// Mensagens do servidor (flash) e erros que não pertencem a um campo de formulário
const flashToast = ref(null);
// (erros de campo já aparecem embaixo do campo; estes não têm onde aparecer)
const LOOSE_ERRORS = ['accept', 'decline', 'cancel', 'fixture_id', 'challenged_id'];
watch(() => [page.props.flash, page.props.errors], ([flash, errors]) => {
    if (flash?.error)        flashToast.value?.show(flash.error, 'error');
    else if (flash?.success) flashToast.value?.show(flash.success, 'success');
    else if (flash?.info)    flashToast.value?.show(flash.info, 'info');

    const loose = LOOSE_ERRORS.find(k => errors?.[k]);
    if (loose) flashToast.value?.show(errors[loose], 'error');
}, { deep: true, immediate: true, flush: 'post' });

function logout() {
    menuOpen.value = false;
    router.post(route('logout'));
}

const navItems = [
    {
        label: 'Home',
        route: 'dashboard',
        match: 'dashboard',
        icon: `<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
            d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>`,
    },
    {
        label: 'Palpites',
        route: 'palpites.index',
        match: 'palpites*',
        icon: `<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
            d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>`,
    },
    {
        label: 'X1',
        route: 'challenges.index',
        match: 'challenges*',
        icon: `<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
            d="M13 10V3L4 14h7v7l9-11h-7z"/>`,
    },
    {
        label: 'Bolões',
        route: 'pools.index',
        match: 'pools*',
        icon: `<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
            d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>`,
    },
    {
        label: 'Perfil',
        route: 'profile.edit',
        match: 'profile*',
        icon: `<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
            d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>`,
    },
];
</script>

<template>
    <div class="min-h-screen bg-gray-950">

        <!-- Backdrop para fechar o dropdown do usuário -->
        <div v-if="menuOpen" class="fixed inset-0 z-40" @click="menuOpen = false" />

        <!-- ══ TOP NAV ════════════════════════════════════════════════════ -->
        <!-- safe-area: no iPhone instalado como app, a barra de status cobria o topo -->
        <header class="bg-petroleo border-b border-petroleo-400/40 sticky top-0 z-50 pt-[env(safe-area-inset-top)]">
            <div class="flex items-center h-14 px-4 md:px-6 gap-3">

                <!-- Botão voltar — mobile -->
                <Link v-if="backHref" :href="backHref"
                    class="text-gray-300 hover:text-white text-2xl leading-none shrink-0 md:hidden -ml-1 pr-1">‹</Link>

                <!-- Logo -->
                <Link :href="route('dashboard')" class="flex items-center gap-2 shrink-0">
                    <span class="text-xl leading-none">⚽</span>
                    <span class="font-display font-black text-white text-sm leading-tight hidden sm:block">
                        Craque <span class="text-canario">do Bolão</span>
                    </span>
                </Link>

                <!-- Nav links — desktop -->
                <nav class="hidden md:flex items-center gap-0.5 ml-4 flex-1">
                    <!-- Botão voltar desktop -->
                    <Link v-if="backHref" :href="backHref"
                        class="flex items-center gap-1 px-3 py-1.5 rounded-lg text-sm font-bold text-gray-400 hover:text-white hover:bg-petroleo-400/40 transition-colors mr-2">
                        ‹ Voltar
                    </Link>

                    <Link
                        v-for="item in navItems"
                        :key="item.label"
                        :href="route(item.route)"
                        :class="[
                            'flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-sm font-bold transition-colors',
                            route().current(item.match)
                                ? 'bg-canario text-petroleo'
                                : 'text-petroleo-100 hover:bg-petroleo-400/40 hover:text-white'
                        ]"
                    >
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" v-html="item.icon" />
                        {{ item.label }}
                    </Link>
                </nav>

                <!-- Título da página — mobile (centro) -->
                <div class="flex-1 md:hidden min-w-0 text-center">
                    <slot name="page-title">
                        <span v-if="title" class="text-white font-bold text-sm truncate">{{ title }}</span>
                    </slot>
                </div>

                <!-- Slot lado direito do header (badge VIP, etc.) -->
                <slot name="header-right" />

                <!-- Avatar + dropdown do usuário -->
                <div class="relative shrink-0">
                    <button
                        @click="menuOpen = !menuOpen"
                        aria-label="Menu da conta"
                        :aria-expanded="menuOpen"
                        class="w-9 h-9 rounded-full bg-canario flex items-center justify-center text-petroleo font-black text-xs hover:bg-yellow-300 transition-colors"
                    >
                        {{ user?.name?.charAt(0)?.toUpperCase() }}
                    </button>

                    <!-- Dropdown -->
                    <div v-if="menuOpen"
                        class="absolute right-0 top-11 w-48 bg-gray-800 border border-gray-700 rounded-xl shadow-2xl py-1 z-50 overflow-hidden">
                        <div class="px-3 py-2.5 border-b border-gray-700">
                            <p class="text-white text-xs font-bold truncate">{{ user?.name }}</p>
                            <p class="text-gray-500 text-[10px] truncate">{{ user?.email }}</p>
                        </div>
                        <Link :href="route('profile.edit')" @click="menuOpen = false"
                            class="flex items-center gap-2 px-3 py-2.5 text-sm text-gray-300 hover:text-white hover:bg-gray-700 transition-colors w-full">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                            </svg>
                            Perfil
                        </Link>
                        <button @click="logout"
                            class="flex items-center gap-2 px-3 py-2.5 text-sm text-gray-300 hover:text-white hover:bg-gray-700 transition-colors w-full text-left">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                            </svg>
                            Sair
                        </button>
                    </div>
                </div>

            </div>
        </header>

        <!-- Sub-header mobile (override opcional por página) -->
        <div class="md:hidden">
            <slot name="mobile-header" />
        </div>

        <!-- Conteúdo principal -->
        <main class="pb-[calc(6rem+env(safe-area-inset-bottom))] md:pb-8">
            <slot />
        </main>

        <ToastNotification ref="flashToast" />

        <!-- ══ BOTTOM NAV — só mobile ═════════════════════════════════════ -->
        <nav class="md:hidden fixed bottom-0 left-0 right-0 z-50 bg-petroleo border-t border-petroleo-400 pb-[env(safe-area-inset-bottom)]">
            <div class="flex items-center justify-around h-16 px-2">
                <Link
                    v-for="item in navItems"
                    :key="item.label"
                    :href="route(item.route)"
                    :class="[
                        'flex flex-col items-center gap-0.5 px-3 py-2 rounded-lg transition-colors',
                        route().current(item.match) ? 'text-canario' : 'text-petroleo-200 hover:text-white'
                    ]"
                >
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" v-html="item.icon" />
                    <span class="text-[11px] font-bold uppercase tracking-wide">{{ item.label }}</span>
                </Link>
            </div>
        </nav>

    </div>
</template>
