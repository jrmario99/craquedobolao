<script setup>
import { Link, usePage } from '@inertiajs/vue3';

const page = usePage();
</script>

<template>
    <!-- Barra de navegação inferior — mobile-first -->
    <nav class="fixed bottom-0 left-0 right-0 z-50 bg-petroleo border-t border-petroleo-400 safe-area-bottom">
        <div class="flex items-center justify-around h-16 max-w-lg mx-auto px-2">

            <!-- Dashboard / Palpites -->
            <Link
                :href="route('dashboard')"
                class="flex flex-col items-center gap-0.5 px-3 py-2 rounded-lg transition-colors"
                :class="route().current('dashboard') ? 'text-canario' : 'text-petroleo-200 hover:text-white'"
            >
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                </svg>
                <span class="text-[10px] font-bold uppercase tracking-wide">Palpites</span>
            </Link>

            <!-- Bolões -->
            <Link
                :href="route('pools.index')"
                class="flex flex-col items-center gap-0.5 px-3 py-2 rounded-lg transition-colors"
                :class="route().current('pools*') ? 'text-canario' : 'text-petroleo-200 hover:text-white'"
            >
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
                <span class="text-[10px] font-bold uppercase tracking-wide">Bolões</span>
            </Link>

            <!-- Rankings -->
            <Link
                :href="route('pools.index')"
                class="flex flex-col items-center gap-0.5 px-3 py-2 rounded-lg transition-colors"
                :class="route().current('rankings*') ? 'text-canario' : 'text-petroleo-200 hover:text-white'"
            >
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                </svg>
                <span class="text-[10px] font-bold uppercase tracking-wide">Rankings</span>
            </Link>

            <!-- Perfil -->
            <Link
                :href="route('profile.edit')"
                class="flex flex-col items-center gap-0.5 px-3 py-2 rounded-lg transition-colors"
                :class="route().current('profile*') ? 'text-canario' : 'text-petroleo-200 hover:text-white'"
            >
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                </svg>
                <span class="text-[10px] font-bold uppercase tracking-wide">Perfil</span>
            </Link>

        </div>
    </nav>
</template>
