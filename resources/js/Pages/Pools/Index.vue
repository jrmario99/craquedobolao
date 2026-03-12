<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';

const props = defineProps({
    ownedPools:  { type: Array,   default: () => [] },
    memberPools: { type: Array,   default: () => [] },
    canCreate:   { type: Boolean, default: true },
});

function whatsappLink(pool) {
    const text = encodeURIComponent(`🏆 Participe do bolão "${pool.name}"! Acesse: ${pool.invite_url}`);
    return `https://wa.me/?text=${text}`;
}

const modeLabels = { classic: 'Clássico', shooter: 'Atirador', retranqueiro: 'Retranqueiro' };
</script>

<template>
    <Head title="Bolões" />

    <AppLayout title="Meus Bolões">

        <template #mobile-header>
            <header class="bg-petroleo shadow-lg">
                <div class="flex items-center justify-between px-4 py-3">
                    <h1 class="text-white font-display font-bold text-lg">Meus Bolões</h1>
                    <Link :href="route('pools.create')"
                        class="bg-canario text-petroleo font-black text-sm px-3 py-1.5 rounded-xl">
                        + Criar
                    </Link>
                </div>
            </header>
        </template>

        <template #header-actions>
            <Link :href="route('pools.create')"
                class="bg-canario text-petroleo font-black text-sm px-3 py-1.5 rounded-xl">
                + Criar Bolão
            </Link>
        </template>

        <div class="max-w-3xl mx-auto px-4 md:px-8 pt-4 space-y-6">

            <!-- Bolões que gerencio -->
            <section v-if="ownedPools.length > 0">
                <h2 class="text-gray-400 text-xs font-bold uppercase tracking-widest mb-3">Gerenciando</h2>
                <div class="space-y-3">
                    <div v-for="pool in ownedPools" :key="pool.id"
                        class="bg-gray-800 border border-gray-700 rounded-xl overflow-hidden">
                        <div class="flex items-center gap-3 px-4 py-3 border-b border-gray-700/50">
                            <div class="w-9 h-9 rounded-lg bg-gray-700 flex items-center justify-center shrink-0 overflow-hidden">
                                <img v-if="pool.league?.logo_url" :src="pool.league.logo_url" class="w-7 h-7 object-contain" />
                                <span v-else class="text-base">⚽</span>
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="text-white font-bold text-sm truncate leading-tight">{{ pool.name }}</p>
                                <p class="text-gray-500 text-[11px]">{{ pool.league?.name }} · {{ pool.season }}</p>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <span class="text-[9px] bg-canario/20 text-canario border border-canario/30 font-black px-2 py-0.5 rounded-full uppercase">dono</span>
                                <span class="text-gray-500 text-xs">{{ pool.member_count }} membros</span>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 px-4 py-2.5">
                            <span class="text-[10px] bg-gray-700 text-gray-400 px-2 py-0.5 rounded-full">
                                {{ modeLabels[pool.settings?.game_mode] ?? pool.settings?.game_mode }}
                            </span>
                            <div class="flex-1" />
                            <a :href="whatsappLink(pool)" target="_blank"
                                class="bg-green-800/60 hover:bg-green-700 text-green-400 text-xs font-bold px-3 py-1.5 rounded-lg transition-colors">
                                📲
                            </a>
                            <Link :href="route('pools.show', pool.id)"
                                class="bg-canario text-petroleo font-black text-xs px-4 py-1.5 rounded-lg hover:bg-yellow-300 transition-colors">
                                Abrir
                            </Link>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Bolões que participo -->
            <section v-if="memberPools.length > 0">
                <h2 class="text-gray-400 text-xs font-bold uppercase tracking-widest mb-3">Participando</h2>
                <div class="space-y-3">
                    <div v-for="pool in memberPools" :key="pool.id"
                        class="bg-gray-800 border border-gray-700 rounded-xl overflow-hidden">
                        <div class="flex items-center gap-3 px-4 py-3 border-b border-gray-700/50">
                            <div class="w-9 h-9 rounded-lg bg-gray-700 flex items-center justify-center shrink-0 overflow-hidden">
                                <img v-if="pool.league?.logo_url" :src="pool.league.logo_url" class="w-7 h-7 object-contain" />
                                <span v-else class="text-base">⚽</span>
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="text-white font-bold text-sm truncate leading-tight">{{ pool.name }}</p>
                                <p class="text-gray-500 text-[11px]">{{ pool.league?.name }} · {{ pool.season }}</p>
                            </div>
                            <span class="text-gray-500 text-xs shrink-0">{{ pool.member_count }} membros</span>
                        </div>
                        <div class="flex items-center gap-2 px-4 py-2.5">
                            <span class="text-[10px] bg-gray-700 text-gray-400 px-2 py-0.5 rounded-full">
                                {{ modeLabels[pool.settings?.game_mode] ?? pool.settings?.game_mode }}
                            </span>
                            <div class="flex-1" />
                            <a :href="whatsappLink(pool)" target="_blank"
                                class="bg-green-800/60 hover:bg-green-700 text-green-400 text-xs font-bold px-3 py-1.5 rounded-lg transition-colors">
                                📲
                            </a>
                            <Link :href="route('pools.show', pool.id)"
                                class="bg-canario text-petroleo font-black text-xs px-4 py-1.5 rounded-lg hover:bg-yellow-300 transition-colors">
                                Abrir
                            </Link>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Banner VIP se free e já tem 1 bolão -->
            <div v-if="!canCreate && ownedPools.length >= 1"
                class="bg-gray-800 border border-canario/20 rounded-xl p-4 flex items-center gap-3">
                <span class="text-2xl shrink-0">⭐</span>
                <div>
                    <p class="text-canario text-sm font-bold">Limite de bolões atingido</p>
                    <p class="text-gray-400 text-xs mt-0.5">Usuários Free podem gerenciar 1 bolão. Assine o VIP para criar ilimitados.</p>
                </div>
            </div>

            <!-- Vazio -->
            <div v-if="ownedPools.length === 0 && memberPools.length === 0"
                class="mt-20 text-center">
                <div class="text-6xl mb-4">🏆</div>
                <p class="text-gray-400 font-bold text-lg">Nenhum bolão ainda</p>
                <p class="text-gray-600 text-sm mt-1">Crie seu bolão ou peça o link de convite para um amigo.</p>
                <Link :href="route('pools.create')"
                    class="inline-block mt-4 bg-canario text-petroleo font-black text-sm px-5 py-2.5 rounded-xl hover:bg-yellow-300 transition-colors">
                    Criar Bolão
                </Link>
            </div>

        </div>

    </AppLayout>
</template>
