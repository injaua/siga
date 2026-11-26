<script setup>
import { onBeforeUnmount, onMounted } from 'vue';
import Icon from './Icon.vue';

/**
 * Janela modal (marcação do Bootstrap, controlada pelo Vue — sem o JavaScript do Bootstrap).
 */
const props = defineProps({
    title: { type: String, required: true },
    size: { type: String, default: 'md' },
});
const emit = defineEmits(['close']);

const larguras = { sm: '', md: '', lg: 'modal-lg', xl: 'modal-xl' };

function onKey(event) {
    if (event.key === 'Escape') emit('close');
}

onMounted(() => {
    document.addEventListener('keydown', onKey);
    document.body.classList.add('modal-open');
});
onBeforeUnmount(() => {
    document.removeEventListener('keydown', onKey);
    document.body.classList.remove('modal-open');
});
</script>

<template>
    <Teleport to="body">
        <div class="modal d-block" tabindex="-1" @mousedown.self="emit('close')">
            <div class="modal-dialog modal-dialog-scrollable modal-fullscreen-sm-down" :class="larguras[props.size]" role="dialog" aria-modal="true" :aria-label="title">
                <div class="modal-content shadow">
                    <div class="modal-header py-3">
                        <h2 class="modal-title fs-6 fw-semibold">{{ title }}</h2>
                        <button type="button" class="btn btn-sm btn-light" :aria-label="$t('Fechar')" @click="emit('close')">
                            <Icon name="x" :size="18" />
                        </button>
                    </div>
                    <div class="modal-body">
                        <slot />
                    </div>
                    <div v-if="$slots.footer" class="modal-footer bg-body-tertiary py-2">
                        <slot name="footer" />
                    </div>
                </div>
            </div>
        </div>
    </Teleport>
</template>
