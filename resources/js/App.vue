<script setup>
import { ref, onMounted } from 'vue';
import { RouterView, useRoute, useRouter } from 'vue-router';
import { useAuthStore } from './stores/auth';

const auth = useAuthStore();
const route = useRoute();
const router = useRouter();
const ready = ref(false);

onMounted(async () => {
    if (auth.token && !auth.user) {
        await auth.fetchMe();
    }
    ready.value = true;
});
</script>

<template>
    <RouterView v-if="ready" />
    <div
        v-else
        class="flex min-h-screen items-center justify-center bg-slate-100 text-slate-400"
    >
        Memuat…
    </div>
</template>
