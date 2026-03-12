<script setup>
import InputError from '@/Components/InputError.vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { ref, computed } from 'vue';

const props = defineProps({
    mustVerifyEmail:     { type: Boolean },
    status:              { type: String },
    teams:               { type: Array, default: () => [] },
    favoriteTeamId:      { type: Number, default: null },
    hasPushSubscription: { type: Boolean, default: false },
});

const user = usePage().props.auth.user;

const form = useForm({
    name:             user.name,
    email:            user.email,
    handle:           user.handle ?? '',
    favorite_team_id: props.favoriteTeamId ?? null,
});

// Avatar — iniciais com cor determinística por user.id
const avatarColors = ['#1B4332', '#1d4ed8', '#7c3aed', '#be123c', '#b45309', '#0f766e'];
const avatarBg = computed(() => avatarColors[(user.id ?? 0) % avatarColors.length]);
const initials = computed(() =>
    (user.name ?? '')
        .split(' ')
        .filter(Boolean)
        .map(w => w[0])
        .slice(0, 2)
        .join('')
        .toUpperCase() || '?'
);

// Busca de time
const teamSearch   = ref('');
const teamOpen     = ref(false);
const selectedTeam = computed(() => props.teams.find(t => t.id === form.favorite_team_id) ?? null);

const filteredTeams = computed(() => {
    const q = teamSearch.value.toLowerCase().trim();
    if (!q) return props.teams;
    return props.teams.filter(t => t.name.toLowerCase().includes(q));
});

function selectTeam(team) {
    form.favorite_team_id = team ? team.id : null;
    teamSearch.value      = '';
    teamOpen.value        = false;
}

// ── Push Notifications ────────────────────────────────────────────────────────
const pushEnabled  = ref(props.hasPushSubscription);
const pushLoading  = ref(false);
const pushError    = ref('');

function urlBase64ToUint8Array(base64String) {
    const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
    const base64  = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
    const raw     = atob(base64);
    return Uint8Array.from([...raw].map(c => c.charCodeAt(0)));
}

async function togglePush() {
    pushError.value = '';
    if (!('serviceWorker' in navigator) || !('PushManager' in window)) {
        pushError.value = 'Seu navegador não suporta notificações push.';
        return;
    }

    pushLoading.value = true;
    try {
        const reg = await navigator.serviceWorker.ready;

        if (pushEnabled.value) {
            // Unsubscribe
            const sub = await reg.pushManager.getSubscription();
            if (sub) await sub.unsubscribe();
            await saveSubscription(null);
            pushEnabled.value = false;
        } else {
            // Request permission
            const permission = await Notification.requestPermission();
            if (permission !== 'granted') {
                pushError.value = 'Permissão de notificação negada.';
                return;
            }

            const vapidKey = document.querySelector('meta[name="vapid-public-key"]')?.content;
            if (!vapidKey) {
                pushError.value = 'Chave VAPID não configurada.';
                return;
            }

            const sub = await reg.pushManager.subscribe({
                userVisibleOnly:      true,
                applicationServerKey: urlBase64ToUint8Array(vapidKey),
            });

            await saveSubscription(sub.toJSON());
            pushEnabled.value = true;
        }
    } catch (e) {
        pushError.value = 'Erro ao configurar notificações.';
    } finally {
        pushLoading.value = false;
    }
}

async function saveSubscription(subscription) {
    await fetch(route('profile.push-subscription'), {
        method:  'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
        },
        body: JSON.stringify({ subscription }),
    });
}
</script>

<template>
    <section>
        <h2 class="text-white font-bold text-base mb-4">Informações do Perfil</h2>

        <!-- Avatar -->
        <div class="flex items-center gap-4 mb-5">
            <div v-if="user.avatar_url"
                class="w-16 h-16 rounded-full ring-2 ring-canario/30 overflow-hidden shrink-0">
                <img :src="user.avatar_url" :alt="user.name" class="w-full h-full object-cover" />
            </div>
            <div v-else
                class="w-16 h-16 rounded-full ring-2 ring-canario/30 flex items-center justify-center shrink-0 text-white font-black text-2xl"
                :style="{ backgroundColor: avatarBg }">
                {{ initials }}
            </div>
            <div class="min-w-0">
                <p class="text-white font-bold text-sm leading-tight truncate">{{ user.name }}</p>
                <p v-if="user.handle" class="text-gray-500 text-xs mt-0.5">@{{ user.handle }}</p>
                <p v-else class="text-gray-600 text-xs mt-0.5 italic">sem @handle</p>
            </div>
        </div>

        <form
            @submit.prevent="form.patch(route('profile.update'))"
            class="space-y-4"
        >
            <!-- Nome -->
            <div>
                <label for="name" class="text-gray-400 text-xs font-bold uppercase tracking-wider block mb-1">Nome</label>
                <input
                    id="name"
                    type="text"
                    v-model="form.name"
                    required
                    autofocus
                    autocomplete="name"
                    class="w-full bg-gray-700 text-white border border-gray-600 rounded-xl px-3 py-2.5 focus:outline-none focus:border-canario"
                />
                <InputError class="mt-1" :message="form.errors.name" />
            </div>

            <!-- @handle -->
            <div>
                <label for="handle" class="text-gray-400 text-xs font-bold uppercase tracking-wider block mb-1">
                    @Handle <span class="text-gray-600 font-normal normal-case tracking-normal">(letras minúsculas, números e _)</span>
                </label>
                <div class="relative">
                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-500 text-sm select-none">@</span>
                    <input
                        id="handle"
                        type="text"
                        v-model="form.handle"
                        autocomplete="username"
                        placeholder="seu_handle"
                        maxlength="30"
                        class="w-full bg-gray-700 text-white border border-gray-600 rounded-xl pl-7 pr-3 py-2.5 focus:outline-none focus:border-canario"
                    />
                </div>
                <InputError class="mt-1" :message="form.errors.handle" />
            </div>

            <!-- E-mail -->
            <div>
                <label for="email" class="text-gray-400 text-xs font-bold uppercase tracking-wider block mb-1">E-mail</label>
                <input
                    id="email"
                    type="email"
                    v-model="form.email"
                    required
                    autocomplete="username"
                    class="w-full bg-gray-700 text-white border border-gray-600 rounded-xl px-3 py-2.5 focus:outline-none focus:border-canario"
                />
                <InputError class="mt-1" :message="form.errors.email" />
            </div>

            <div v-if="mustVerifyEmail && user.email_verified_at === null">
                <p class="text-sm text-yellow-400">
                    E-mail não verificado.
                    <Link
                        :href="route('verification.send')"
                        method="post"
                        as="button"
                        class="underline hover:text-canario"
                    >
                        Reenviar verificação.
                    </Link>
                </p>
                <div v-show="status === 'verification-link-sent'" class="mt-1 text-sm text-green-400">
                    Novo link de verificação enviado.
                </div>
            </div>

            <!-- Time do Coração -->
            <div v-if="teams.length > 0">
                <label class="text-gray-400 text-xs font-bold uppercase tracking-wider block mb-1">
                    ❤️ Time do Coração
                </label>
                <button
                    type="button"
                    @click="teamOpen = !teamOpen"
                    class="w-full flex items-center gap-3 bg-gray-700 border border-gray-600 rounded-xl px-3 py-2.5 text-left focus:outline-none focus:border-canario hover:border-gray-500 transition-colors"
                >
                    <template v-if="selectedTeam">
                        <img v-if="selectedTeam.logo_url" :src="selectedTeam.logo_url" :alt="selectedTeam.name" class="w-6 h-6 object-contain shrink-0" />
                        <span class="text-white text-sm flex-1">{{ selectedTeam.name }}</span>
                    </template>
                    <span v-else class="text-gray-500 text-sm flex-1">Selecione seu time…</span>
                    <span class="text-gray-500 text-xs">{{ teamOpen ? '▲' : '▼' }}</span>
                </button>

                <div v-if="teamOpen" class="mt-1 bg-gray-700 border border-gray-600 rounded-xl overflow-hidden shadow-xl">
                    <div class="p-2 border-b border-gray-600">
                        <input
                            v-model="teamSearch"
                            type="text"
                            placeholder="Buscar time…"
                            autofocus
                            class="w-full bg-gray-800 text-white text-sm rounded-lg px-3 py-1.5 focus:outline-none focus:ring-1 focus:ring-canario placeholder-gray-500"
                        />
                    </div>
                    <ul class="max-h-52 overflow-y-auto">
                        <li>
                            <button type="button" @click="selectTeam(null)"
                                class="w-full flex items-center gap-3 px-3 py-2 text-sm text-gray-500 hover:bg-gray-600 transition-colors">
                                — Nenhum —
                            </button>
                        </li>
                        <li v-for="team in filteredTeams" :key="team.id">
                            <button type="button" @click="selectTeam(team)"
                                :class="['w-full flex items-center gap-3 px-3 py-2 text-sm transition-colors',
                                    form.favorite_team_id === team.id
                                        ? 'bg-canario/20 text-canario'
                                        : 'text-white hover:bg-gray-600']">
                                <img v-if="team.logo_url" :src="team.logo_url" :alt="team.name" class="w-6 h-6 object-contain shrink-0" />
                                <span class="w-6 h-6 bg-gray-600 rounded-full shrink-0" v-else />
                                {{ team.name }}
                            </button>
                        </li>
                        <li v-if="filteredTeams.length === 0" class="px-3 py-3 text-sm text-gray-500 text-center">
                            Nenhum time encontrado.
                        </li>
                    </ul>
                </div>
                <InputError class="mt-1" :message="form.errors.favorite_team_id" />
            </div>

            <div class="flex items-center gap-3 pt-1">
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="bg-canario text-petroleo font-black text-sm px-5 py-2.5 rounded-xl hover:bg-yellow-300 disabled:opacity-50 transition-colors"
                >
                    {{ form.processing ? 'Salvando…' : 'Salvar Alterações' }}
                </button>
                <Transition enter-from-class="opacity-0" leave-to-class="opacity-0" enter-active-class="transition" leave-active-class="transition">
                    <p v-if="form.recentlySuccessful" class="text-sm text-green-400">Salvo!</p>
                </Transition>
            </div>
        </form>

        <!-- Push Notifications -->
        <div class="mt-6 pt-5 border-t border-gray-700">
            <h3 class="text-white font-bold text-sm mb-3">🔔 Notificações Push</h3>
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-gray-400 text-sm">
                        {{ pushEnabled ? 'Notificações ativadas' : 'Receba alertas de jogos e desafios' }}
                    </p>
                    <p v-if="pushError" class="text-red-400 text-xs mt-1">{{ pushError }}</p>
                </div>
                <button
                    type="button"
                    @click="togglePush"
                    :disabled="pushLoading"
                    :class="[
                        'relative inline-flex h-6 w-11 items-center rounded-full transition-colors focus:outline-none disabled:opacity-50',
                        pushEnabled ? 'bg-canario' : 'bg-gray-600',
                    ]"
                >
                    <span
                        :class="[
                            'inline-block h-4 w-4 transform rounded-full bg-white transition-transform',
                            pushEnabled ? 'translate-x-6' : 'translate-x-1',
                        ]"
                    />
                </button>
            </div>
        </div>
    </section>
</template>
