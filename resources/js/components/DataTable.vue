<script setup>
defineProps({
    columns: { type: Array, required: true },
    rows: { type: Array, default: () => [] },
    loading: Boolean,
    empty: { type: String, default: 'Tidak ada data.' },
    rowKey: { type: String, default: 'id' },
});
const emit = defineEmits(['row-click']);
</script>

<template>
    <div class="overflow-x-auto">
        <table class="table-base">
            <thead>
                <tr>
                    <th v-for="col in columns" :key="col.key" :class="col.class">{{ col.label }}</th>
                    <th v-if="$slots.actions" class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <tr v-if="loading">
                    <td :colspan="columns.length + ($slots.actions ? 1 : 0)" class="py-8 text-center text-slate-400">
                        Memuat data…
                    </td>
                </tr>
                <tr v-else-if="!rows.length">
                    <td :colspan="columns.length + ($slots.actions ? 1 : 0)" class="py-8 text-center text-slate-400">
                        {{ empty }}
                    </td>
                </tr>
                <tr
                    v-for="row in rows"
                    :key="row[rowKey]"
                    class="cursor-pointer"
                    @click="emit('row-click', row)"
                >
                    <td v-for="col in columns" :key="col.key" :class="col.class">
                        <slot :name="`cell-${col.key}`" :row="row">
                            {{ row[col.key] ?? '-' }}
                        </slot>
                    </td>
                    <td v-if="$slots.actions" class="text-right" @click.stop>
                        <slot name="actions" :row="row" />
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>
