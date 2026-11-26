<script setup>
defineProps({
    title: { type: String, required: true },
    subtitle: { type: String, default: '' },
});
</script>

<template>
    <div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4">
        <div class="min-w-0">
            <slot name="breadcrumb" />
            <h1 class="h3 fw-semibold mb-0 text-break text-body-emphasis">{{ title }}</h1>
            <p v-if="subtitle" class="text-body-secondary small mb-0 mt-1">{{ subtitle }}</p>
        </div>
        <div class="no-print d-flex flex-wrap align-items-center gap-2">
            <slot />
        </div>
    </div>
</template>
