<script setup>
import { ref, watch, onMounted } from 'vue';

const props = defineProps({
    message: { type: String, default: '' },
    type: { type: String, default: 'success' }, // success | error | info
    visible: { type: Boolean, default: false },
});

const emit = defineEmits(['close']);

const show = ref(props.visible);
const text = ref(props.message);
const kind = ref(props.type);
let timer;

function open(msg, t = 'success') {
    text.value = msg;
    kind.value = t;
    show.value = true;
    clearTimeout(timer);
    // erro fica mais tempo na tela para dar tempo de ler
    timer = setTimeout(() => { show.value = false; emit('close'); }, t === 'error' ? 5000 : 2500);
}

watch(() => props.visible, (val) => { if (val) open(props.message, props.type); });

// Uso por ref: toast.value.show('Link copiado!', 'success')
defineExpose({ show: open });

const icons = {
    success: '✅',
    error: '❌',
    info: 'ℹ️',
};

const colors = {
    success: 'bg-petroleo border-canario text-white',
    error: 'bg-red-900 border-red-400 text-white',
    info: 'bg-royal-800 border-royal-400 text-white',
};
</script>

<template>
    <Transition
        enter-active-class="transition-all duration-300 ease-out"
        enter-from-class="opacity-0 translate-y-4"
        enter-to-class="opacity-100 translate-y-0"
        leave-active-class="transition-all duration-200 ease-in"
        leave-from-class="opacity-100 translate-y-0"
        leave-to-class="opacity-0 translate-y-4"
    >
        <div
            v-if="show"
            role="status"
            aria-live="polite"
            @click="show = false"
            :class="['fixed bottom-20 left-1/2 -translate-x-1/2 z-[60] flex items-center gap-2 px-4 py-3 rounded-xl border shadow-lg min-w-[220px] max-w-[90vw]', colors[kind]]"
        >
            <span class="text-lg">{{ icons[kind] }}</span>
            <span class="text-sm font-bold">{{ text }}</span>
        </div>
    </Transition>
</template>
