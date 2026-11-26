<script setup>
import { aparencia, alternarModo } from '../tema';
import Icon from './Icon.vue';

/**
 * Botão que alterna entre o modo claro e o escuro (a escolha fica guardada no navegador).
 */
defineProps({ escuro: { type: Boolean, default: false } });
</script>

<template>
    <button
        type="button"
        class="btn btn-sm"
        :class="escuro ? 'text-white-50' : 'btn-outline-secondary'"
        :title="aparencia.escuro ? $t('Mudar para modo claro') : $t('Mudar para modo escuro')"
        :aria-label="aparencia.escuro ? $t('Mudar para modo claro') : $t('Mudar para modo escuro')"
        @click="alternarModo"
    >
        <Icon :name="aparencia.escuro ? 'sun' : 'moon'" :size="15" />
    </button>
</template>
