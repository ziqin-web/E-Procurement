<script setup>
defineProps({
    show: Boolean,
    title: String,
    wide: Boolean,
});
const emit = defineEmits(['close']);
</script>

<template>
    <Teleport to="body">
        <div
            v-if="show"
            class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-slate-900/50 p-4 pt-14"
            @click.self="emit('close')"
        >
            <div class="card w-full" :class="wide ? 'max-w-4xl' : 'max-w-xl'" @click.stop>
                <div class="flex items-center justify-between border-b border-slate-200 px-5 py-3.5">
                    <h3 class="text-base font-semibold text-slate-800">{{ title }}</h3>
                    <button
                        class="rounded-md p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-600"
                        @click="emit('close')"
                        aria-label="Tutup"
                    >
                        ✕
                    </button>
                </div>
                <div class="max-h-[75vh] overflow-y-auto px-5 py-4">
                    <slot />
                </div>
                <div
                    v-if="$slots.footer"
                    class="flex justify-end gap-2 border-t border-slate-200 bg-slate-50 px-5 py-3"
                >
                    <slot name="footer" />
                </div>
            </div>
        </div>
    </Teleport>
</template>
