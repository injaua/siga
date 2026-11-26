<script setup>
defineProps({ message: { type: String, default: '' } });
</script>

<template>
    <div class="d-flex flex-column align-items-center justify-content-center gap-2 px-4 py-5 text-center small text-body-secondary">
        <p class="mb-0">{{ message || $t('Sem registos.') }}</p>
        <slot />
    </div>
</template>
