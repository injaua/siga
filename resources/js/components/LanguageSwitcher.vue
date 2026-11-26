<script setup>
import { IDIOMAS, definirIdioma, i18n } from '../i18n';
import { auth } from '../stores/auth';
import Icon from './Icon.vue';

/**
 * Alterna entre português e inglês. Com sessão iniciada, recarrega as opções
 * (rótulos vindos da API) no novo idioma.
 */
defineProps({ escuro: { type: Boolean, default: false } });

async function mudar(idioma) {
    if (idioma === i18n.locale) return;
    definirIdioma(idioma);
    if (auth.user) {
        const { carregarOpcoes } = await import('../session');
        await carregarOpcoes();
    }
}
</script>

<template>
    <div class="btn-group btn-group-sm" role="group" :aria-label="$t('Idioma')">
        <span class="btn pe-1" :class="escuro ? 'text-white-50' : 'text-body-secondary'" aria-hidden="true"><Icon name="globe" :size="15" /></span>
        <button
            v-for="idioma in IDIOMAS"
            :key="idioma.value"
            type="button"
            class="btn"
            :class="i18n.locale === idioma.value ? (escuro ? 'btn-light' : 'btn-primary') : escuro ? 'btn-outline-light' : 'btn-outline-secondary'"
            :aria-pressed="i18n.locale === idioma.value"
            :title="idioma.label"
            @click="mudar(idioma.value)"
        >
            {{ idioma.curto }}
        </button>
    </div>
</template>
