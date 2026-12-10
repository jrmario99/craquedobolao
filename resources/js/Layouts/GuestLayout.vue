<script setup>
import { Link } from '@inertiajs/vue3';
</script>

<template>
    <div class="min-h-screen bg-gray-950 flex flex-col items-center justify-center p-4">
        <!-- Fundo decorativo -->
        <div class="absolute inset-0 bg-gradient-to-br from-petroleo-700/40 via-gray-950 to-gray-950 pointer-events-none"></div>

        <div class="relative w-full max-w-md">
            <!-- Logo -->
            <div class="flex items-center justify-center mb-6">
                <Link href="/">
                    <img src="/images/logo-transparent.png" alt="Craque do Bolão" class="h-28 w-auto" />
                </Link>
            </div>

            <!-- Card -->
            <div class="bg-petroleo-700 border border-petroleo-400/40 rounded-2xl shadow-2xl overflow-hidden">
                <div class="h-1 w-full bg-gradient-to-r from-canario via-yellow-300 to-canario"></div>
                <div class="px-6 py-6">
                    <slot />
                </div>
            </div>

            <p class="text-center text-xs text-gray-600 mt-4">
                © {{ new Date().getFullYear() }} Craque do Bolão · Sem apostas reais.
            </p>
        </div>
    </div>
</template>
