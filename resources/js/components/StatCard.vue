<script setup>
defineProps({
    label: String,
    value: [String, Number],
    sub: String,
    color: { type: String, default: 'text-slate-800' },
    accent: { type: String, default: 'bg-blue-500' },
});
</script>

<template>
    <div class="card flex items-start gap-4 p-5">
        <div class="h-11 w-1.5 shrink-0 rounded-full" :class="accent"></div>
        <div class="min-w-0">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ label }}</p>
            <p class="mt-1 truncate text-2xl font-bold" :class="color">{{ value }}</p>
            <p v-if="sub" class="mt-0.5 text-xs text-slate-400">{{ sub }}</p>
        </div>
    </div>
</template>
