<script setup>
import { fecharToast, toasts } from '../stores/toast';
import Icon from './Icon.vue';

const estilos = {
    success: 'alert-success',
    error: 'alert-danger',
    info: 'alert-primary',
};

const icones = { success: 'success', error: 'alert', info: 'info' };
</script>

<template>
    <div class="toast-stack no-print" aria-live="polite">
        <TransitionGroup name="fade">
            <div
                v-for="toast in toasts"
                :key="toast.id"
                :role="toast.tipo === 'error' ? 'alert' : 'status'"
                class="alert d-flex align-items-start gap-2 mb-0 py-2 pe-2 shadow small"
                :class="estilos[toast.tipo]"
            >
                <Icon :name="icones[toast.tipo]" :size="18" class="flex-shrink-0 mt-1" />
                <p class="flex-grow-1 mb-0 py-1">{{ toast.mensagem }}</p>
                <button type="button" class="btn-close btn-sm mt-1" :aria-label="$t('Fechar notificação')" @click="fecharToast(toast.id)"></button>
            </div>
        </TransitionGroup>
    </div>
</template>
