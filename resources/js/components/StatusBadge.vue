<script setup>
import { statusLabel, statusColor } from '../utils';

defineProps({ status: { type: String, default: '' } });
</script>

<template>
    <span class="badge" :class="statusColor(status)">{{ statusLabel(status) }}</span>
</template>
