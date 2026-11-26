<script setup>
import Icon from './Icon.vue';

defineProps({
    label: { type: String, required: true },
    value: { type: [String, Number], default: '—' },
    icon: { type: String, default: 'chart' },
    hint: { type: String, default: '' },
    tone: { type: String, default: 'brand' },
});

const tons = {
    brand: 'bg-primary-subtle text-primary',
    green: 'bg-success-subtle text-success',
    amber: 'bg-warning-subtle text-warning-emphasis',
    red: 'bg-danger-subtle text-danger',
    slate: 'bg-body-secondary text-body-secondary',
};
</script>

<template>
    <div class="card h-100">
        <div class="card-body d-flex align-items-start gap-3">
            <div class="rounded-3 p-2" :class="tons[tone]">
                <Icon :name="icon" :size="22" />
            </div>
            <div class="min-w-0">
                <p class="small text-body-secondary mb-0">{{ label }}</p>
                <p class="fs-4 fw-semibold mb-0 text-body-emphasis">{{ value ?? '—' }}</p>
                <p v-if="hint" class="text-xs text-body-secondary mb-0">{{ hint }}</p>
            </div>
        </div>
    </div>
</template>
