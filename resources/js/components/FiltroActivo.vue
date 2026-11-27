<script setup>
import Icon from './Icon.vue';

/**
 * Aviso de que a página está filtrada (ex.: aberta a partir do menu de uma função), com a
 * ligação para ver tudo.
 */
defineProps({
    texto: { type: String, required: true },
    limpar: { type: Object, required: true },
});
</script>

<template>
    <div class="alert alert-light border small d-flex align-items-center gap-2 py-2">
        <Icon name="search" :size="14" />
        <span class="flex-grow-1">{{ texto }}</span>
        <RouterLink :to="limpar" class="text-decoration-none">{{ $t('Ver tudo') }}</RouterLink>
    </div>
</template>
