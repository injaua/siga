<script setup>
import { useId } from 'vue';
import Icon from './Icon.vue';
import PasswordInput from './PasswordInput.vue';

/**
 * Campo de formulário com etiqueta e mensagem de erro de validação.
 * Use v-model; para <select> passe "options" ([{value,label}]); para textarea type="textarea".
 */
const model = defineModel({ type: [String, Number, Boolean, null], default: null });

defineProps({
    label: { type: String, default: '' },
    type: { type: String, default: 'text' },
    error: { type: String, default: null },
    options: { type: Array, default: null },
    placeholder: { type: String, default: '' },
    required: { type: Boolean, default: false },
    hint: { type: String, default: '' },
    rows: { type: Number, default: 4 },
    vazio: { type: String, default: '' },
    // id de um <datalist> com sugestões (apenas para campos de texto).
    list: { type: String, default: null },
});

const id = useId();
</script>

<template>
    <div>
        <label v-if="label" :for="id" class="form-label small fw-medium mb-1">
            {{ label }}<span v-if="required" class="text-danger"> *</span>
        </label>
        <select v-if="options" :id="id" v-model="model" class="form-select" :class="{ 'is-invalid': error }" :required="required">
            <option :value="null">{{ vazio || $t('— Seleccione —') }}</option>
            <option v-for="opcao in options" :key="opcao.value" :value="opcao.value">{{ opcao.label }}</option>
        </select>
        <textarea
            v-else-if="type === 'textarea'"
            :id="id"
            v-model="model"
            class="form-control"
            :class="{ 'is-invalid': error }"
            :rows="rows"
            :placeholder="placeholder"
            :required="required"
        />
        <PasswordInput v-else-if="type === 'password'" :id="id" v-model="model" :invalid="Boolean(error)" :placeholder="placeholder" :required="required" />
        <input
            v-else
            :id="id"
            v-model="model"
            :type="type"
            class="form-control"
            :class="{ 'is-invalid': error }"
            :placeholder="placeholder"
            :required="required"
            :list="list"
            step="any"
        />
        <div v-if="error" class="d-flex align-items-center gap-1 text-xs text-danger mt-1" role="alert">
            <Icon name="alert" :size="13" class="flex-shrink-0" />{{ error }}
        </div>
        <div v-else-if="hint" class="form-text text-xs mt-1">{{ hint }}</div>
    </div>
</template>
