<script setup>
import InputError from '@/Components/InputError.vue';
import { useForm } from '@inertiajs/vue3';
import { nextTick, ref } from 'vue';

const confirmingUserDeletion = ref(false);
const passwordInput = ref(null);

const form = useForm({ password: '' });

const confirmUserDeletion = () => {
    confirmingUserDeletion.value = true;
    nextTick(() => passwordInput.value?.focus());
};

const deleteUser = () => {
    form.delete(route('profile.destroy'), {
        preserveScroll: true,
        onSuccess: () => closeModal(),
        onError: () => passwordInput.value?.focus(),
        onFinish: () => form.reset(),
    });
};

const closeModal = () => {
    confirmingUserDeletion.value = false;
    form.clearErrors();
    form.reset();
};
</script>

<template>
    <section>
        <h2 class="text-red-400 font-bold text-base mb-1">Excluir Conta</h2>
        <p class="text-gray-500 text-xs mb-4">
            Ao excluir sua conta, todos os dados serão permanentemente removidos.
        </p>

        <button
            @click="confirmUserDeletion"
            class="border border-red-700 text-red-400 hover:bg-red-950 text-sm font-bold px-4 py-2 rounded-xl transition-colors"
        >
            Excluir minha conta
        </button>

        <Teleport to="body">
            <Transition
                enter-active-class="transition duration-200"
                enter-from-class="opacity-0"
                leave-active-class="transition duration-150"
                leave-to-class="opacity-0"
            >
                <div v-if="confirmingUserDeletion"
                    class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/70"
                    @click.self="closeModal"
                >
                    <div class="bg-gray-800 border border-gray-700 rounded-2xl p-6 w-full max-w-sm shadow-2xl">
                        <h3 class="text-white font-bold text-base mb-2">Tem certeza?</h3>
                        <p class="text-gray-400 text-sm mb-5">
                            Esta ação não pode ser desfeita. Digite sua senha para confirmar.
                        </p>

                        <input
                            ref="passwordInput"
                            v-model="form.password"
                            type="password"
                            placeholder="Sua senha"
                            @keyup.enter="deleteUser"
                            class="w-full bg-gray-700 text-white border border-gray-600 rounded-xl px-3 py-2.5 focus:outline-none focus:border-red-500 mb-2"
                        />
                        <InputError :message="form.errors.password" class="mb-4" />

                        <div class="flex gap-3 justify-end">
                            <button @click="closeModal"
                                class="px-4 py-2 text-sm text-gray-300 bg-gray-700 hover:bg-gray-600 rounded-xl transition-colors">
                                Cancelar
                            </button>
                            <button @click="deleteUser"
                                :disabled="form.processing"
                                class="px-4 py-2 text-sm font-bold text-white bg-red-700 hover:bg-red-600 rounded-xl disabled:opacity-50 transition-colors">
                                {{ form.processing ? 'Excluindo…' : 'Excluir conta' }}
                            </button>
                        </div>
                    </div>
                </div>
            </Transition>
        </Teleport>
    </section>
</template>
