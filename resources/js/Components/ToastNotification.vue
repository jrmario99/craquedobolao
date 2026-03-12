<script setup>
import { ref, watch, onMounted } from 'vue';

const props = defineProps({
    message: { type: String, default: '' },
    type: { type: String, default: 'success' }, // success | error | info
    visible: { type: Boolean, default: false },
});

const emit = defineEmits(['close']);

const show = ref(props.visible);

watch(() => props.visible, (val) => {
    show.value = val;
    if (val) {
        setTimeout(() => {
            show.value = false;
            emit('close');
        }, 2500);
    }
});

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
            :class="['fixed bottom-20 left-1/2 -translate-x-1/2 z-50 flex items-center gap-2 px-4 py-3 rounded-xl border shadow-lg min-w-[220px] max-w-[90vw]', colors[type]]"
        >
            <span class="text-lg">{{ icons[type] }}</span>
            <span class="text-sm font-bold">{{ message }}</span>
        </div>
    </Transition>
</template>
