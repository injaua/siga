<script setup>
import { computed, ref } from 'vue';
import api, { parseError } from '../../api';
import Field from '../../components/Field.vue';
import Icon from '../../components/Icon.vue';
import PageHeader from '../../components/PageHeader.vue';
import RecursoCrud from '../../components/RecursoCrud.vue';
import { t } from '../../i18n';
import { auth } from '../../stores/auth';
import { notify } from '../../stores/toast';
import { opcoesDe, rotulo } from '../../utils';

/**
 * Ocorrências de comportamento e processos disciplinares. O professor regista; a direcção e o
 * responsável disciplinar aplicam as medidas e informam os encarregados.
 */
const gestor = computed(() => auth.pode('disciplina.gerir'));
const alunos = ref([]);
const pesquisa = ref('');

async function procurarAlunos() {
    alunos.value = (await api.get('/alunos', { params: { q: pesquisa.value, per_page: 30 } }).catch(() => ({ data: { data: [] } }))).data.data
        .map((x) => ({ value: x.id, label: `${x.name ?? x.user?.name} (${x.numero_matricula})` }));
}
procurarAlunos();

async function notificar(item, recarregar) {
    const canal = window.prompt(t('Canal para informar o encarregado (plataforma, sms ou whatsapp):'), 'plataforma');
    if (!canal) return;
    try {
        await api.post(`/ocorrencias/${item.id}/notificar`, { canal: canal.trim().toLowerCase() });
        notify(t('Encarregado informado.'));
        recarregar();
    } catch (erro) {
        notify(parseError(erro).message, 'error');
    }
}

const campos = computed(() => [
    { chave: 'aluno_id', label: t('Aluno'), tipo: 'select', opcoes: alunos.value, obrigatorio: true, col: 'col-12', dica: t('A lista mostra até 30 alunos; pesquise acima da tabela para encontrar outro.') },
    { chave: 'data', label: t('Data'), tipo: 'date', obrigatorio: true, col: 'col-md-4' },
    { chave: 'tipo', label: t('Tipo'), tipo: 'select', opcoes: opcoesDe(['observacao', 'positiva', 'infraccao']), obrigatorio: true, col: 'col-md-4' },
    { chave: 'gravidade', label: t('Gravidade'), tipo: 'select', opcoes: opcoesDe(['leve', 'moderada', 'grave']), col: 'col-md-4', visivel: (c) => c.tipo === 'infraccao' },
    { chave: 'descricao', label: t('Descrição'), tipo: 'textarea', obrigatorio: true, col: 'col-12' },
    { chave: 'local', label: t('Local') },
    ...(gestor.value ? [
        { chave: 'estado', label: t('Estado'), tipo: 'select', opcoes: opcoesDe(['aberta', 'em_processo', 'concluida', 'arquivada']) },
        { chave: 'medida', label: t('Medida educativa'), tipo: 'select', opcoes: opcoesDe(['advertencia_verbal', 'repreensao_escrita', 'tarefa_educativa', 'trabalho_comunitario', 'suspensao', 'outra']) },
        { chave: 'medida_inicio', label: t('Início da medida'), tipo: 'date', col: 'col-md-3' },
        { chave: 'medida_fim', label: t('Fim da medida'), tipo: 'date', col: 'col-md-3' },
        { chave: 'medida_descricao', label: t('Descrição da medida'), tipo: 'textarea', col: 'col-12' },
    ] : []),
]);
</script>

<template>
    <PageHeader :title="$t('Disciplina e comportamento')" :subtitle="gestor ? $t('Todas as ocorrências da escola e as medidas aplicadas.') : $t('As ocorrências que registou.')" />
    <div class="d-flex gap-2 mb-3" style="max-width: 28rem">
        <Field v-model="pesquisa" :placeholder="$t('Procurar aluno para o formulário…')" @change="procurarAlunos" />
    </div>
    <RecursoCrud
        endpoint="/ocorrencias"
        :titulo="$t('ocorrências')"
        pode-gerir
        :padrao="{ data: new Date().toISOString().slice(0, 10), tipo: 'infraccao', gravidade: 'leve' }"
        :filtros="[{ chave: 'estado', label: $t('Estado'), opcoes: opcoesDe(['aberta', 'em_processo', 'concluida', 'arquivada']) }, { chave: 'tipo', label: $t('Tipo'), opcoes: opcoesDe(['observacao', 'positiva', 'infraccao']) }]"
        :colunas="[
            { chave: 'data', label: $t('Data'), formato: 'data' },
            { chave: 'aluno', label: $t('Aluno'), valor: (o) => `${o.aluno?.user?.name ?? ''} (${o.aluno?.matricula_actual?.turma?.nome ?? '—'})` },
            { chave: 'tipo', label: $t('Tipo'), valor: (o) => rotulo(o.tipo) + (o.gravidade ? ` · ${rotulo(o.gravidade)}` : '') },
            { chave: 'descricao', label: $t('Descrição') },
            { chave: 'medida', label: $t('Medida'), valor: (o) => (o.medida ? rotulo(o.medida) : '—') },
            { chave: 'estado', label: $t('Estado'), valor: (o) => rotulo(o.estado) },
            { chave: 'encarregado_notificado_em', label: $t('Encarregado informado'), formato: 'data' },
        ]"
        :campos="campos"
    >
        <template #accoes="{ item, recarregar }">
            <button class="btn btn-sm btn-light" :title="$t('Informar o encarregado')" @click="notificar(item, recarregar)"><Icon name="mail" :size="16" /></button>
        </template>
    </RecursoCrud>
</template>
