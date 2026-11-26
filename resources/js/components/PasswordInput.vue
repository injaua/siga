<script setup>
import { ref } from 'vue';
import Icon from './Icon.vue';

/**
 * Campo de palavra-passe com botão mostrar/ocultar e aviso de Caps Lock activo.
 */
const model = defineModel({ type: [String, null], default: '' });

defineProps({
    invalid: { type: Boolean, default: false },
    autocomplete: { type: String, default: 'new-password' },
    placeholder: { type: String, default: '' },
    required: { type: Boolean, default: false },
    id: { type: String, default: undefined },
    describedby: { type: String, default: undefined },
    size: { type: String, default: '' },
});

const visivel = ref(false);
const capsLock = ref(false);
const campo = ref(null);

function verificarCapsLock(event) {
    if (typeof event.getModifierState === 'function') {
        capsLock.value = event.getModifierState('CapsLock');
    }
}

function alternar() {
    visivel.value = !visivel.value;
    campo.value?.focus();
}

defineExpose({ focus: () => campo.value?.focus() });
</script>

<template>
    <div>
        <div class="input-group" :class="[size ? `input-group-${size}` : '', { 'has-validation': invalid }]">
            <slot name="prefixo" />
            <input
                :id="id"
                ref="campo"
                v-model="model"
                :type="visivel ? 'text' : 'password'"
                class="form-control"
                :class="{ 'is-invalid': invalid }"
                :autocomplete="autocomplete"
                :placeholder="placeholder"
                :required="required"
                :aria-invalid="invalid || undefined"
                :aria-describedby="describedby"
                @keydown="verificarCapsLock"
                @keyup="verificarCapsLock"
                @blur="capsLock = false"
            />
            <button
                type="button"
                class="btn btn-outline-secondary"
                :class="{ 'border-danger': invalid }"
                :aria-label="visivel ? $t('Ocultar palavra-passe') : $t('Mostrar palavra-passe')"
                :aria-pressed="visivel"
                :title="visivel ? $t('Ocultar palavra-passe') : $t('Mostrar palavra-passe')"
                @click="alternar"
            >
                <Icon :name="visivel ? 'eye-off' : 'eye'" :size="18" />
            </button>
        </div>
        <p v-if="capsLock" class="d-flex align-items-center gap-1 text-xs text-warning-emphasis mt-1 mb-0">
            <Icon name="alert" :size="14" /> {{ $t('Caps Lock está activo.') }}
        </p>
    </div>
</template>
