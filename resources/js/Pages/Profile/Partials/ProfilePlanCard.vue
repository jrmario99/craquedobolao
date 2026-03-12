<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    plan: { type: Object, required: true },
});
</script>

<template>
    <section>
        <h2 class="text-white font-bold text-base mb-4">Plano</h2>

        <div v-if="plan.is_vip" class="flex items-center justify-between">
            <div>
                <div class="flex items-center gap-2 mb-1">
                    <span class="text-[11px] bg-canario text-black font-black uppercase px-2 py-0.5 rounded-full">👑 VIP</span>
                </div>
                <p v-if="plan.vip_expires_at" class="text-gray-500 text-xs">
                    Válido até {{ plan.vip_expires_at }}
                </p>
                <p v-else class="text-gray-500 text-xs">Sem data de expiração</p>
            </div>
            <Link :href="route('profile.edit')"
                class="text-gray-500 text-xs hover:text-gray-300 transition-colors">
                Gerenciar →
            </Link>
        </div>

        <div v-else>
            <div class="flex items-center gap-2 mb-3">
                <span class="text-[11px] bg-gray-700 text-gray-400 font-bold uppercase px-2 py-0.5 rounded-full">Free</span>
            </div>
            <ul class="text-gray-500 text-xs space-y-1 mb-4">
                <li>• 1 bolão ativo · máx. 10 membros</li>
                <li>• 3 desafios X1 simultâneos</li>
                <li>• Probabilidades ocultas</li>
            </ul>
            <Link :href="route('profile.edit')"
                class="inline-flex items-center gap-1.5 bg-canario text-petroleo font-black text-xs px-4 py-2 rounded-xl hover:bg-yellow-300 transition-colors">
                👑 Fazer Upgrade para VIP
            </Link>
        </div>
    </section>
</template>
