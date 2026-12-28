<script setup>
import { rupiah } from '../utils';

const props = defineProps({
    modelValue: { type: Array, required: true },
    priceLabel: { type: String, default: 'Harga Satuan' },
    totalLabel: { type: String, default: 'Jumlah' },
    showTotal: { type: Boolean, default: true },
});
const emit = defineEmits(['update:modelValue']);

const add = () => {
    emit('update:modelValue', [
        ...props.modelValue,
        { name: '', specification: '', quantity: 1, unit: 'unit', unit_price: 0 },
    ]);
};

const remove = (index) => {
    emit('update:modelValue', props.modelValue.filter((_, i) => i !== index));
};

const update = (index, key, value) => {
    const next = props.modelValue.map((item, i) => (i === index ? { ...item, [key]: value } : item));
    emit('update:modelValue', next);
};

const total = () =>
    props.modelValue.reduce((sum, item) => sum + Number(item.quantity || 0) * Number(item.unit_price || 0), 0);
</script>

<template>
    <div>
        <div class="mb-2 flex items-center justify-between">
            <span class="label mb-0">Rincian Item</span>
            <button type="button" class="btn-secondary btn-sm" @click="add">+ Tambah Item</button>
        </div>

        <div class="space-y-2">
            <div
                v-for="(item, index) in modelValue"
                :key="index"
                class="rounded-lg border border-slate-200 bg-slate-50 p-3"
            >
                <div class="grid grid-cols-12 gap-2">
                    <div class="col-span-12 sm:col-span-5">
                        <input
                            class="input"
                            placeholder="Nama barang / jasa"
                            :value="item.name"
                            @input="update(index, 'name', $event.target.value)"
                        />
                    </div>
                    <div class="col-span-12 sm:col-span-7">
                        <input
                            class="input"
                            placeholder="Spesifikasi (opsional)"
                            :value="item.specification"
                            @input="update(index, 'specification', $event.target.value)"
                        />
                    </div>
                    <div class="col-span-4 sm:col-span-2">
                        <input
                            class="input"
                            type="number"
                            min="0"
                            step="any"
                            placeholder="Qty"
                            :value="item.quantity"
                            @input="update(index, 'quantity', Number($event.target.value))"
                        />
                    </div>
                    <div class="col-span-4 sm:col-span-2">
                        <input
                            class="input"
                            placeholder="Satuan"
                            :value="item.unit"
                            @input="update(index, 'unit', $event.target.value)"
                        />
                    </div>
                    <div class="col-span-4 sm:col-span-3">
                        <input
                            class="input"
                            type="number"
                            min="0"
                            step="any"
                            placeholder="Harga"
                            :value="item.unit_price"
                            @input="update(index, 'unit_price', Number($event.target.value))"
                        />
                    </div>
                    <div class="col-span-12 flex items-center justify-between gap-2 sm:col-span-12">
                        <span class="text-xs text-slate-500">
                            Subtotal: <strong class="text-slate-700">{{ rupiah(item.quantity * item.unit_price) }}</strong>
                        </span>
                        <button
                            v-if="modelValue.length > 1"
                            type="button"
                            class="text-xs font-medium text-red-500 hover:text-red-700"
                            @click="remove(index)"
                        >
                            Hapus
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div v-if="showTotal" class="mt-3 flex justify-end border-t border-slate-200 pt-2 text-sm">
            <span class="text-slate-500">{{ totalLabel }}:</span>
            <strong class="ml-2 text-slate-800">{{ rupiah(total()) }}</strong>
        </div>
    </div>
</template>
