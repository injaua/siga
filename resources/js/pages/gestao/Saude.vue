<script setup>
import { ref } from 'vue';
import api from '../../api';
import Field from '../../components/Field.vue';
import Loading from '../../components/Loading.vue';
import PageHeader from '../../components/PageHeader.vue';
import RecursoCrud from '../../components/RecursoCrud.vue';
import Spinner from '../../components/Spinner.vue';
import Tabs from '../../components/Tabs.vue';
import { useForm } from '../../composables/useForm';
import { t } from '../../i18n';

/**
 * Saúde escolar (confidencial): ficha de saúde de cada aluno, vacinas e atendimentos. Os dados
 * clínicos ficam cifrados e cada consulta de uma ficha fica registada na auditoria.
 */
const tab = ref('ficha');
const tabs = [{ value: 'ficha', label: t('Ficha do aluno') }, { value: 'atendimentos', label: t('Atendimentos') }, { value: 'vacinas', label: t('Vacinas') }];
const alunos = ref([]);
const pesquisa = ref('');
const alunoId = ref(null);
const dados = ref(null);
const aCarregar = ref(false);
const { campos, errors, processing, reset, submit } = useForm();

async function procurarAlunos() {
    alunos.value = (await api.get('/alunos', { params: { q: pesquisa.value, per_page: 30 } })).data.data
        .map((x) => ({ value: x.id, label: `${x.name ?? x.user?.name} (${x.numero_matricula})` }));
}
procurarAlunos();

async function abrirFicha() {
    if (!alunoId.value) return;
    aCarregar.value = true;
    dados.value = (await api.get(`/saude/fichas/${alunoId.value}`)).data.data;
    const f = dados.value.ficha ?? {};
    reset({
        grupo_sanguineo: f.grupo_sanguineo ?? '', alergias: f.alergias ?? '', doencas_cronicas: f.doencas_cronicas ?? '', medicacao: f.medicacao ?? '',
        necessidades_especiais: f.necessidades_especiais ?? '', contacto_emergencia_nome: f.contacto_emergencia_nome ?? '',
        contacto_emergencia_telefone: f.contacto_emergencia_telefone ?? '', observacoes: f.observacoes ?? '',
    });
    aCarregar.value = false;
}

async function guardar() {
    await submit((valores) => api.put(`/saude/fichas/${alunoId.value}`, valores), t('Ficha de saúde guardada.'));
}
</script>

<template>
    <PageHeader :title="$t('Saúde escolar')" :subtitle="$t('Informação confidencial: só o responsável pela saúde escolar a consulta, e cada consulta fica registada.')" />
    <div class="row g-2 align-items-end mb-3">
        <div class="col-md-4"><Field v-model="pesquisa" :label="$t('Procurar aluno')" @change="procurarAlunos" /></div>
        <div class="col-md-5"><Field v-model="alunoId" :label="$t('Aluno')" :options="alunos" @update:model-value="abrirFicha" /></div>
    </div>
    <Tabs v-model="tab" :tabs="tabs" />

    <template v-if="tab === 'ficha'">
        <p v-if="!alunoId" class="text-body-secondary">{{ $t('Escolha um aluno para ver e editar a ficha de saúde.') }}</p>
        <Loading v-else-if="aCarregar" />
        <form v-else-if="dados" class="card card-body row g-3 mx-0" @submit.prevent="guardar">
            <div class="col-md-3"><Field v-model="campos.grupo_sanguineo" :label="$t('Grupo sanguíneo')" :error="errors.grupo_sanguineo" /></div>
            <div class="col-md-5"><Field v-model="campos.contacto_emergencia_nome" :label="$t('Contacto de emergência')" :error="errors.contacto_emergencia_nome" /></div>
            <div class="col-md-4"><Field v-model="campos.contacto_emergencia_telefone" :label="$t('Telefone de emergência')" :error="errors.contacto_emergencia_telefone" /></div>
            <div class="col-md-6"><Field v-model="campos.alergias" type="textarea" :rows="3" :label="$t('Alergias')" :error="errors.alergias" /></div>
            <div class="col-md-6"><Field v-model="campos.doencas_cronicas" type="textarea" :rows="3" :label="$t('Doenças crónicas')" :error="errors.doencas_cronicas" /></div>
            <div class="col-md-6"><Field v-model="campos.medicacao" type="textarea" :rows="3" :label="$t('Medicação')" :error="errors.medicacao" /></div>
            <div class="col-md-6"><Field v-model="campos.necessidades_especiais" type="textarea" :rows="3" :label="$t('Necessidades educativas especiais')" :error="errors.necessidades_especiais" /></div>
            <div class="col-12"><Field v-model="campos.observacoes" type="textarea" :rows="2" :label="$t('Observações')" :error="errors.observacoes" /></div>
            <div class="col-12"><button class="btn btn-primary" :disabled="processing"><Spinner v-if="processing" /> {{ $t('Guardar ficha') }}</button></div>
        </form>
    </template>

    <RecursoCrud
        v-else-if="tab === 'atendimentos'"
        endpoint="/saude/atendimentos"
        :titulo="$t('atendimentos de saúde')"
        pode-gerir
        :pesquisa="false"
        :exportavel="false"
        :parametros="{ aluno_id: alunoId }"
        :padrao="{ aluno_id: alunoId, data_hora: new Date().toISOString().slice(0, 16) }"
        :colunas="[
            { chave: 'data_hora', label: $t('Data'), formato: 'datahora' },
            { chave: 'aluno', label: $t('Aluno'), valor: (a) => a.aluno?.user?.name },
            { chave: 'motivo', label: $t('Motivo') },
            { chave: 'accao', label: $t('Acção tomada') },
            { chave: 'encarregado_contactado', label: $t('Encarregado contactado'), formato: 'sim_nao' },
        ]"
        :campos="[
            { chave: 'aluno_id', label: $t('Aluno'), tipo: 'select', opcoes: alunos, obrigatorio: true, col: 'col-12' },
            { chave: 'data_hora', label: $t('Data e hora'), tipo: 'datetime-local', obrigatorio: true },
            { chave: 'encaminhado_para', label: $t('Encaminhado para') },
            { chave: 'motivo', label: $t('Motivo'), tipo: 'textarea', obrigatorio: true, col: 'col-12' },
            { chave: 'accao', label: $t('Acção tomada'), tipo: 'textarea', col: 'col-12' },
            { chave: 'encarregado_contactado', label: $t('Encarregado contactado'), tipo: 'checkbox' },
        ]"
    />

    <RecursoCrud
        v-else
        endpoint="/saude/vacinas"
        :titulo="$t('vacinas')"
        pode-gerir
        :exportavel="false"
        :parametros="{ aluno_id: alunoId }"
        :padrao="{ aluno_id: alunoId }"
        :colunas="[
            { chave: 'aluno', label: $t('Aluno'), valor: (v) => v.aluno?.user?.name },
            { chave: 'vacina', label: $t('Vacina') },
            { chave: 'dose', label: $t('Dose') },
            { chave: 'data', label: $t('Data'), formato: 'data' },
        ]"
        :campos="[
            { chave: 'aluno_id', label: $t('Aluno'), tipo: 'select', opcoes: alunos, obrigatorio: true, col: 'col-12' },
            { chave: 'vacina', label: $t('Vacina'), obrigatorio: true },
            { chave: 'dose', label: $t('Dose') },
            { chave: 'data', label: $t('Data'), tipo: 'date' },
            { chave: 'observacoes', label: $t('Observações') },
        ]"
    />
</template>
