<script setup>
import InputError from '@/Components/InputError.vue';
import { useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

const passwordInput = ref(null);
const currentPasswordInput = ref(null);

const form = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

const updatePassword = () => {
    form.put(route('password.update'), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
        onError: () => {
            if (form.errors.password) {
                form.reset('password', 'password_confirmation');
                passwordInput.value.focus();
            }
            if (form.errors.current_password) {
                form.reset('current_password');
                currentPasswordInput.value.focus();
            }
        },
    });
};
</script>

<template>
    <section>
        <h2 class="text-white font-bold text-base mb-4">Alterar Senha</h2>

        <form @submit.prevent="updatePassword" class="space-y-4">
            <div>
                <label for="current_password" class="text-gray-400 text-xs font-bold uppercase tracking-wider block mb-1">Senha Atual</label>
                <input
                    id="current_password"
                    ref="currentPasswordInput"
                    v-model="form.current_password"
                    type="password"
                    autocomplete="current-password"
                    class="w-full bg-gray-700 text-white border border-gray-600 rounded-xl px-3 py-2.5 focus:outline-none focus:border-canario"
                />
                <InputError :message="form.errors.current_password" class="mt-1" />
            </div>

            <div>
                <label for="password" class="text-gray-400 text-xs font-bold uppercase tracking-wider block mb-1">Nova Senha</label>
                <input
                    id="password"
                    ref="passwordInput"
                    v-model="form.password"
                    type="password"
                    autocomplete="new-password"
                    class="w-full bg-gray-700 text-white border border-gray-600 rounded-xl px-3 py-2.5 focus:outline-none focus:border-canario"
                />
                <InputError :message="form.errors.password" class="mt-1" />
            </div>

            <div>
                <label for="password_confirmation" class="text-gray-400 text-xs font-bold uppercase tracking-wider block mb-1">Confirmar Senha</label>
                <input
                    id="password_confirmation"
                    v-model="form.password_confirmation"
                    type="password"
                    autocomplete="new-password"
                    class="w-full bg-gray-700 text-white border border-gray-600 rounded-xl px-3 py-2.5 focus:outline-none focus:border-canario"
                />
                <InputError :message="form.errors.password_confirmation" class="mt-1" />
            </div>

            <div class="flex items-center gap-3 pt-1">
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="bg-canario text-petroleo font-black text-sm px-5 py-2.5 rounded-xl hover:bg-yellow-300 disabled:opacity-50 transition-colors"
                >
                    {{ form.processing ? 'Salvando…' : 'Atualizar Senha' }}
                </button>
                <Transition enter-from-class="opacity-0" leave-to-class="opacity-0" enter-active-class="transition" leave-active-class="transition">
                    <p v-if="form.recentlySuccessful" class="text-sm text-green-400">Salvo!</p>
                </Transition>
            </div>
        </form>
    </section>
</template>
