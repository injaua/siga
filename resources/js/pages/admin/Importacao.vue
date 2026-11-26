<script setup>
import { computed, onMounted, ref } from 'vue';
import api, { parseError } from '../../api';
import Field from '../../components/Field.vue';
import Icon from '../../components/Icon.vue';
import Loading from '../../components/Loading.vue';
import PageHeader from '../../components/PageHeader.vue';
import Spinner from '../../components/Spinner.vue';
import { t } from '../../i18n';
import { notify } from '../../stores/toast';

/**
 * Importação em massa a partir de Excel ou CSV: descarregar o modelo, validar e importar.
 */
const tipos = ref(null);
const tipo = ref(null);
const ficheiro = ref(null);
const analise = ref(null);
const resultado = ref(null);
const aProcessar = ref(false);

const actual = computed(() => tipos.value?.find((x) => x.tipo === tipo.value));

onMounted(async () => {
    tipos.value = (await api.get('/importacoes')).data.data;
    tipo.value = tipos.value[0]?.tipo ?? null;
});

async function modelo() {
    const resposta = await api.get(`/importacoes/${tipo.value}/modelo`, { responseType: 'blob' });
    const ligacao = document.createElement('a');
    ligacao.href = URL.createObjectURL(resposta.data);
    ligacao.download = `modelo-${tipo.value}.xlsx`;
    ligacao.click();
}

async function enviar(validar) {
    if (!ficheiro.value) return;
    aProcessar.value = true;
    const dados = new FormData();
    dados.append('ficheiro', ficheiro.value);
    try {
        const resposta = (await api.post(`/importacoes/${tipo.value}${validar ? '/validar' : ''}`, dados)).data.data;
        if (validar) {
            analise.value = resposta;
            resultado.value = null;
        } else {
            resultado.value = resposta;
            analise.value = null;
            notify(t('{n} registos importados.', { n: resposta.importadas }));
        }
    } catch (erro) {
        notify(Object.values(parseError(erro).errors)[0] ?? parseError(erro).message, 'error');
    } finally {
        aProcessar.value = false;
    }
}

function escolher(evento) {
    ficheiro.value = evento.target.files[0] ?? null;
    analise.value = null;
    resultado.value = null;
}

const erradas = computed(() => (analise.value?.linhas ?? resultado.value?.rejeitadas ?? []).filter((l) => l.erros.length));
</script>

<template>
    <PageHeader :title="$t('Importar dados')" :subtitle="$t('Traga os dados de outro sistema ou de folhas de Excel: alunos, funcionários, livros e bens.')" />
    <Loading v-if="!tipos" />
    <div v-else-if="!tipos.length" class="alert alert-light border">{{ $t('O seu perfil não tem permissão para importar dados.') }}</div>
    <div v-else class="row g-4">
        <div class="col-lg-4">
            <div class="card card-body d-grid gap-3">
                <Field v-model="tipo" :label="$t('O que vai importar')" :options="tipos.map((x) => ({ value: x.tipo, label: x.titulo }))" @update:model-value="analise = resultado = null" />
                <button class="btn btn-outline-secondary" @click="modelo"><Icon name="file" :size="16" /> {{ $t('Descarregar o modelo em Excel') }}</button>
                <div>
                    <label class="form-label small">{{ $t('Ficheiro preenchido (.xlsx ou .csv)') }}</label>
                    <input type="file" class="form-control" accept=".xlsx,.csv" @change="escolher" />
                </div>
                <button class="btn btn-primary" :disabled="!ficheiro || aProcessar" @click="enviar(true)"><Spinner v-if="aProcessar" /> {{ $t('Validar') }}</button>
                <p class="text-xs text-body-secondary mb-0">{{ $t('A primeira linha tem os títulos das colunas. As colunas com * são obrigatórias. As datas podem estar no formato dd/mm/aaaa.') }}</p>
            </div>
        </div>
        <div class="col-lg-8">
            <div v-if="actual && !analise && !resultado" class="card card-body small">
                <h2 class="h6 fw-semibold">{{ $t('Colunas de {tipo}', { tipo: actual.titulo }) }}</h2>
                <div class="d-flex flex-wrap gap-2"><code v-for="(rotulo, chave) in actual.colunas" :key="chave">{{ rotulo }}</code></div>
                <p v-if="tipo === 'alunos'" class="mt-3 mb-0">{{ $t('A coluna Turma deve ter o nome exacto de uma turma do ano lectivo activo; cada aluno recebe uma conta com o número de matrícula como senha inicial.') }}</p>
            </div>
            <div v-if="analise" class="card card-body">
                <p class="mb-2"><strong class="text-success">{{ $t('{n} linhas válidas', { n: analise.validas }) }}</strong> · <strong :class="analise.invalidas ? 'text-danger' : ''">{{ $t('{n} com erros', { n: analise.invalidas }) }}</strong></p>
                <button class="btn btn-success align-self-start mb-3" :disabled="!analise.validas || aProcessar" @click="enviar(false)"><Spinner v-if="aProcessar" /> {{ $t('Importar as {n} linhas válidas', { n: analise.validas }) }}</button>
            </div>
            <div v-if="resultado" class="alert alert-success">{{ $t('{n} registos importados.', { n: resultado.importadas }) }} <span v-if="resultado.rejeitadas.length">{{ $t('{n} linhas não foram importadas (ver abaixo).', { n: resultado.rejeitadas.length }) }}</span></div>
            <div v-if="erradas.length" class="card">
                <h2 class="card-header bg-surface h6 fw-semibold py-3 mb-0">{{ $t('Linhas com erros') }}</h2>
                <div class="table-responsive" style="max-height: 50vh">
                    <table class="table table-sm small mb-0">
                        <thead><tr><th>{{ $t('Linha') }}</th><th>{{ $t('Dados') }}</th><th>{{ $t('Erros') }}</th></tr></thead>
                        <tbody>
                            <tr v-for="l in erradas" :key="l.linha">
                                <td>{{ l.linha }}</td>
                                <td class="text-body-secondary">{{ Object.values(l.dados).filter(Boolean).slice(0, 3).join(' · ') }}</td>
                                <td class="text-danger">{{ l.erros.join(' ') }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</template>
