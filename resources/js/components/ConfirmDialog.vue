<script setup>
import { nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { cancelarDialogo, confirmarDialogo, dialogo } from '../stores/dialog';
import Icon from './Icon.vue';
import Spinner from './Spinner.vue';

const botaoCancelar = ref(null);

watch(
    () => dialogo.aberto,
    (aberto) => aberto && nextTick(() => botaoCancelar.value?.focus()),
);

function onKey(event) {
    if (dialogo.aberto && event.key === 'Escape') cancelarDialogo();
}

onMounted(() => document.addEventListener('keydown', onKey));
onBeforeUnmount(() => document.removeEventListener('keydown', onKey));
</script>

<template>
    <Teleport to="body">
        <Transition name="fade">
            <div v-if="dialogo.aberto" class="modal d-block" style="z-index: 1070" @mousedown.self="cancelarDialogo">
                <div class="modal-dialog modal-dialog-centered" role="alertdialog" aria-modal="true" :aria-label="dialogo.titulo">
                    <div class="modal-content shadow">
                        <div class="modal-body d-flex gap-3 p-4">
                            <div class="icon-circle" :class="dialogo.perigo ? 'bg-danger-subtle text-danger' : 'bg-primary-subtle text-primary'">
                                <Icon :name="dialogo.perigo ? 'alert' : 'info'" :size="20" />
                            </div>
                            <div class="min-w-0">
                                <h2 class="fs-6 fw-semibold mb-1">{{ dialogo.titulo }}</h2>
                                <p class="small text-body-secondary mb-0">{{ dialogo.mensagem }}</p>
                            </div>
                        </div>
                        <div class="modal-footer border-0 pt-0">
                            <button ref="botaoCancelar" type="button" class="btn btn-outline-secondary" :disabled="dialogo.aProcessar" @click="cancelarDialogo">
                                {{ $t('Cancelar') }}
                            </button>
                            <button type="button" class="btn" :class="dialogo.perigo ? 'btn-danger' : 'btn-primary'" :disabled="dialogo.aProcessar" @click="confirmarDialogo">
                                <Spinner v-if="dialogo.aProcessar" />
                                {{ dialogo.botao }}
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>
