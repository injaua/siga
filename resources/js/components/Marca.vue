<script setup>
import { computed } from 'vue';

/**
 * Marca da instituição (logótipo ou inicial da sigla/nome) com o nome e um subtítulo.
 * "escuro" é para fundos escuros (barra lateral, cabeçalhos com a cor secundária).
 */
const props = defineProps({
    identidade: { type: Object, default: null },
    subtitulo: { type: String, default: '' },
    escuro: { type: Boolean, default: false },
    tamanho: { type: String, default: '2.5rem' },
});

const nome = computed(() => props.identidade?.sigla || props.identidade?.nome || 'SIGA');
const inicial = computed(() => nome.value.trim().charAt(0).toUpperCase());
</script>

<template>
    <div class="d-flex align-items-center gap-2 min-w-0">
        <img
            v-if="identidade?.logo_url"
            :src="identidade.logo_url"
            :alt="identidade?.nome ?? ''"
            class="rounded-3 flex-shrink-0 bg-white"
            :style="{ height: tamanho, maxWidth: '8rem', objectFit: 'contain', padding: '0.15rem' }"
        />
        <div
            v-else
            class="d-flex align-items-center justify-content-center rounded-3 fw-bold flex-shrink-0"
            :class="escuro ? 'text-white' : 'bg-brand-900 text-white'"
            :style="{ width: tamanho, height: tamanho, background: escuro ? 'rgba(255, 255, 255, 0.12)' : undefined }"
        >
            {{ inicial }}
        </div>
        <div class="min-w-0">
            <p class="fw-semibold ls-wide text-truncate mb-0" :class="{ 'text-white': escuro }">{{ nome }}</p>
            <p v-if="subtitulo" class="text-xs text-truncate mb-0" :class="escuro ? 'text-white-50' : 'text-body-secondary'">{{ subtitulo }}</p>
        </div>
    </div>
</template>
