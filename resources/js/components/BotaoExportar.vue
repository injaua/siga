<script setup>
import { ref } from 'vue';
import { parseError } from '../api';
import { exportarTabela } from '../exportar';
import { t } from '../i18n';
import { notify } from '../stores/toast';
import Icon from './Icon.vue';
import Spinner from './Spinner.vue';

/**
 * Botão "Exportar" (Excel, CSV ou PDF). "obter" devolve { colunas, linhas } já formatadas.
 */
const props = defineProps({
    titulo: { type: String, required: true },
    obter: { type: Function, required: true },
});

const aberto = ref(false);
const aExportar = ref(false);

async function exportar(formato) {
    aberto.value = false;
    aExportar.value = true;
    try {
        const { colunas, linhas } = await props.obter();
        if (!linhas.length) {
            notify(t('Não há dados para exportar.'), 'info');
            return;
        }
        await exportarTabela({ titulo: props.titulo, colunas, linhas }, formato);
    } catch (erro) {
        notify(parseError(erro).message, 'error');
    } finally {
        aExportar.value = false;
    }
}
</script>

<template>
    <div class="position-relative">
        <button type="button" class="btn btn-outline-secondary" :disabled="aExportar" :aria-expanded="aberto" @click="aberto = !aberto">
            <Spinner v-if="aExportar" /><Icon v-else name="file" :size="16" /> {{ $t('Exportar') }}
        </button>
        <div v-if="aberto" class="dropdown-menu show end-0 mt-1" style="right: 0; left: auto">
            <button type="button" class="dropdown-item" @click="exportar('xlsx')">Excel (.xlsx)</button>
            <button type="button" class="dropdown-item" @click="exportar('csv')">CSV</button>
            <button type="button" class="dropdown-item" @click="exportar('pdf')">{{ $t('PDF (imprimir)') }}</button>
        </div>
    </div>
</template>
