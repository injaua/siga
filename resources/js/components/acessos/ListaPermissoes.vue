<script setup>
import { computed, ref } from 'vue';
import Icon from '../Icon.vue';

/**
 * Lista de permissões agrupada por módulo, com selecção por caixas de verificação.
 * "herdadas" são as permissões já concedidas pelos perfis (mostradas marcadas e bloqueadas).
 * Com "editavel", cada permissão tem um botão que emite "editar" (catálogo de permissões).
 */
const model = defineModel({ type: Array, default: () => [] });

const props = defineProps({
    modulos: { type: Array, required: true },
    herdadas: { type: Array, default: () => [] },
    readonly: { type: Boolean, default: false },
    mostrarNiveis: { type: Boolean, default: false },
    editavel: { type: Boolean, default: false },
});

const emit = defineEmits(['editar']);

const filtro = ref('');
const niveis = { rede: 'REDE', escola: 'ESC' };

const visiveis = computed(() => {
    const termo = filtro.value.trim().toLowerCase();
    return props.modulos
        .map((modulo) => ({
            ...modulo,
            permissoes: modulo.permissoes.filter((p) => !termo || p.nome.toLowerCase().includes(termo) || p.chave.includes(termo)),
        }))
        .filter((modulo) => modulo.permissoes.length);
});

const herdadas = computed(() => new Set(props.herdadas));

function marcada(chave) {
    return model.value.includes(chave) || herdadas.value.has(chave);
}

function alternar(chave) {
    if (props.readonly || herdadas.value.has(chave)) return;
    model.value = model.value.includes(chave) ? model.value.filter((c) => c !== chave) : [...model.value, chave];
}

function alternarModulo(modulo) {
    if (props.readonly) return;
    const chaves = modulo.permissoes.map((p) => p.chave).filter((c) => !herdadas.value.has(c));
    const todas = chaves.every((c) => model.value.includes(c));
    model.value = todas ? model.value.filter((c) => !chaves.includes(c)) : [...new Set([...model.value, ...chaves])];
}

function contagem(modulo) {
    return modulo.permissoes.filter((p) => marcada(p.chave)).length;
}
</script>

<template>
    <div>
        <div class="position-relative mb-2">
            <Icon name="search" :size="15" class="position-absolute top-50 translate-middle-y ms-2 text-body-tertiary" />
            <input v-model="filtro" type="search" class="form-control form-control-sm ps-4" :placeholder="$t('Filtrar permissões…')" />
        </div>
        <div class="d-grid gap-2">
            <details v-for="modulo in visiveis" :key="modulo.modulo" class="border rounded-3 bg-surface" :open="Boolean(filtro)">
                <summary class="d-flex align-items-center gap-2 px-3 py-2 small fw-semibold">
                    <span class="flex-grow-1">{{ modulo.nome }}</span>
                    <span class="badge rounded-pill" :class="contagem(modulo) ? 'text-bg-primary' : 'text-bg-light border'">{{ contagem(modulo) }}/{{ modulo.permissoes.length }}</span>
                    <button v-if="!readonly" type="button" class="btn btn-link btn-sm p-0 text-decoration-none" @click.prevent="alternarModulo(modulo)">{{ $t('Todas') }}</button>
                </summary>
                <div class="border-top px-3 py-2 d-grid gap-1">
                    <label v-for="permissao in modulo.permissoes" :key="permissao.chave" class="d-flex align-items-start gap-2 small" :class="{ 'text-body-secondary': herdadas.has(permissao.chave) }">
                        <input
                            type="checkbox"
                            class="form-check-input mt-1 flex-shrink-0"
                            :checked="marcada(permissao.chave)"
                            :disabled="readonly || herdadas.has(permissao.chave)"
                            @change="alternar(permissao.chave)"
                        />
                        <span class="flex-grow-1">
                            {{ permissao.nome }}
                            <code class="text-xxs text-body-tertiary ms-1">{{ permissao.chave }}</code>
                            <span v-if="herdadas.has(permissao.chave)" class="badge text-bg-light border ms-1">{{ $t('via perfil') }}</span>
                            <span v-if="permissao.sistema === false" class="badge text-bg-info ms-1">{{ $t('Personalizada') }}</span>
                            <span v-if="permissao.descricao" class="d-block text-xs text-body-secondary">{{ permissao.descricao }}</span>
                        </span>
                        <span v-if="mostrarNiveis" class="d-flex flex-wrap gap-1 justify-content-end">
                            <span v-for="nivel in permissao.niveis" :key="nivel" class="badge text-bg-light border text-xxs">{{ niveis[nivel] ?? nivel }}</span>
                        </span>
                        <button v-if="editavel" type="button" class="btn btn-sm btn-link p-0 text-body-secondary" :title="$t('Editar')" @click.prevent="emit('editar', permissao)">
                            <Icon name="edit" :size="14" />
                        </button>
                    </label>
                </div>
            </details>
            <p v-if="!visiveis.length" class="small text-body-secondary mb-0">{{ $t('Nenhuma permissão encontrada.') }}</p>
        </div>
    </div>
</template>
