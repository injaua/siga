<script setup>
import { computed } from 'vue';

/**
 * Imagem de perfil do utilizador, ou as iniciais do nome quando não tem imagem.
 */
const props = defineProps({
    user: { type: Object, default: null },
    tamanho: { type: String, default: '2.25rem' },
});

const iniciais = computed(() =>
    (props.user?.name ?? '?')
        .split(' ')
        .filter(Boolean)
        .slice(0, 2)
        .map((parte) => parte[0])
        .join('')
        .toUpperCase(),
);
</script>

<template>
    <img v-if="user?.foto_url" :src="user.foto_url" :alt="user?.name ?? ''" class="rounded-circle flex-shrink-0" :style="{ width: tamanho, height: tamanho, objectFit: 'cover' }" />
    <div
        v-else
        class="d-flex align-items-center justify-content-center rounded-circle bg-brand text-white fw-semibold flex-shrink-0"
        :style="{ width: tamanho, height: tamanho, fontSize: `calc(${tamanho} * 0.36)` }"
    >
        {{ iniciais }}
    </div>
</template>
