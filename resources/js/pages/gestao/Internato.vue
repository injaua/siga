<script setup>
import { onMounted, ref } from 'vue';
import api from '../../api';
import Field from '../../components/Field.vue';
import Icon from '../../components/Icon.vue';
import Modal from '../../components/Modal.vue';
import PageHeader from '../../components/PageHeader.vue';
import RecursoCrud from '../../components/RecursoCrud.vue';
import Spinner from '../../components/Spinner.vue';
import StatCard from '../../components/StatCard.vue';
import Tabs from '../../components/Tabs.vue';
import { confirmar, useForm } from '../../composables/useForm';
import { t } from '../../i18n';
import { hoje, opcoesDe, paraDatetimeLocal, rotulo } from '../../utils';

/**
 * Internato: alunos internos e quartos, saídas autorizadas e regressos, e supervisões diárias.
 */
const tab = ref('internos');
const tabs = [{ value: 'internos', label: t('Alunos internos') }, { value: 'saidas', label: t('Saídas e regressos') }, { value: 'quartos', label: t('Quartos') }, { value: 'supervisoes', label: t('Supervisões') }];
const resumo = ref(null);
const quartos = ref([]);
const alunos = ref([]);
const pesquisa = ref('');
const modal = ref(null);
const lista = ref(null);
const { campos, errors, processing, reset, submit } = useForm();

async function carregar() {
    resumo.value = (await api.get('/internato/resumo')).data.data;
    quartos.value = (await api.get('/internato/quartos', { params: { todos: 1, activo: 1 } })).data.data
        .map((q) => ({ value: q.id, label: `${q.nome}${q.bloco ? ` (${q.bloco})` : ''} · ${q.alojamentos_count}/${q.capacidade}` }));
}
onMounted(carregar);

async function procurarAlunos() {
    alunos.value = (await api.get('/alunos', { params: { q: pesquisa.value, per_page: 30 } })).data.data
        .map((x) => ({ value: x.id, label: `${x.name ?? x.user?.name} (${x.numero_matricula})` }));
}

function abrir(tipo) {
    pesquisa.value = '';
    procurarAlunos();
    reset(tipo === 'alojar'
        ? { aluno_id: null, quarto_id: quartos.value[0]?.value ?? null, cama: '', data_entrada: hoje(), observacoes: '' }
        : { aluno_id: null, saida_em: paraDatetimeLocal(new Date().toISOString()), regresso_previsto: '', motivo: '', autorizado_por: '', acompanhante: '' });
    modal.value = tipo;
}

async function guardar() {
    const url = modal.value === 'alojar' ? '/internato/alojamentos' : '/internato/saidas';
    if (await submit((dados) => api.post(url, dados), modal.value === 'alojar' ? t('Aluno alojado.') : t('Saída registada.'))) {
        modal.value = null;
        lista.value?.recarregar();
        carregar();
    }
}

async function terminar(item, recarregar) {
    if (await confirmar(t('Registar a saída definitiva de {nome} do internato?', { nome: item.aluno?.user?.name }), () => api.post(`/internato/alojamentos/${item.id}/terminar`, { data_saida: hoje() }), t('Alojamento terminado.'))) {
        recarregar();
        carregar();
    }
}

async function regresso(item, recarregar) {
    if (await confirmar(t('Registar o regresso de {nome}?', { nome: item.aluno?.user?.name }), () => api.post(`/internato/saidas/${item.id}/regresso`), t('Regresso registado.'))) {
        recarregar();
        carregar();
    }
}
</script>

<template>
    <PageHeader :title="$t('Internato')" :subtitle="$t('Alunos internos, quartos, saídas autorizadas e supervisões diárias.')" />
    <div v-if="resumo" class="row g-3 mb-3">
        <div class="col-6 col-lg-3"><StatCard :label="$t('Alunos internos')" :value="resumo.internos" icon="student" /></div>
        <div class="col-6 col-lg-3"><StatCard :label="$t('Lugares livres')" :value="`${resumo.lugares_livres} / ${resumo.capacidade}`" icon="home" /></div>
        <div class="col-6 col-lg-3"><StatCard :label="$t('Fora do internato')" :value="resumo.fora" icon="arrow" /></div>
        <div class="col-6 col-lg-3"><StatCard :label="$t('Regressos atrasados')" :value="resumo.regressos_atrasados" icon="alert" /></div>
    </div>
    <div v-if="resumo?.supervisoes_com_problema" class="alert alert-warning small py-2"><Icon name="alert" :size="14" /> {{ $t('{n} supervisões com problemas nos últimos 7 dias.', { n: resumo.supervisoes_com_problema }) }}</div>
    <Tabs v-model="tab" :tabs="tabs" />

    <RecursoCrud
        v-if="tab === 'internos'"
        ref="lista"
        endpoint="/internato/alojamentos"
        :titulo="$t('alunos internos')"
        :filtros="[{ chave: 'quarto_id', label: $t('Quarto'), opcoes: quartos }]"
        :colunas="[
            { chave: 'aluno', label: $t('Aluno'), valor: (a) => a.aluno?.user?.name },
            { chave: 'turma', label: $t('Turma'), valor: (a) => a.aluno?.matricula_actual?.turma?.nome },
            { chave: 'quarto', label: $t('Quarto'), valor: (a) => [a.quarto?.nome, a.cama].filter(Boolean).join(' · cama ') },
            { chave: 'data_entrada', label: $t('Entrada'), formato: 'data' },
        ]"
    >
        <template #topo><button class="btn btn-primary" @click="abrir('alojar')"><Icon name="plus" :size="16" /> {{ $t('Alojar aluno') }}</button></template>
        <template #accoes="{ item, recarregar }"><button class="btn btn-sm btn-light" @click="terminar(item, recarregar)">{{ $t('Saída definitiva') }}</button></template>
    </RecursoCrud>

    <RecursoCrud
        v-else-if="tab === 'saidas'"
        ref="lista"
        endpoint="/internato/saidas"
        :titulo="$t('saídas do internato')"
        :pesquisa="false"
        :colunas="[
            { chave: 'aluno', label: $t('Aluno'), valor: (s) => s.aluno?.user?.name },
            { chave: 'saida_em', label: $t('Saída'), formato: 'datahora' },
            { chave: 'regresso_previsto', label: $t('Regresso previsto'), formato: 'datahora' },
            { chave: 'regresso_em', label: $t('Regressou'), formato: 'datahora' },
            { chave: 'motivo', label: $t('Motivo') },
            { chave: 'autorizado_por', label: $t('Autorizado por') },
        ]"
    >
        <template #topo><button class="btn btn-primary" @click="abrir('saida')"><Icon name="plus" :size="16" /> {{ $t('Registar saída') }}</button></template>
        <template #accoes="{ item, recarregar }"><button v-if="!item.regresso_em" class="btn btn-sm btn-success" @click="regresso(item, recarregar)">{{ $t('Regressou') }}</button></template>
    </RecursoCrud>

    <RecursoCrud
        v-else-if="tab === 'quartos'"
        endpoint="/internato/quartos"
        :titulo="$t('quarto')"
        pode-gerir
        :padrao="{ capacidade: 4, activo: true }"
        :colunas="[
            { chave: 'nome', label: $t('Quarto') },
            { chave: 'bloco', label: $t('Bloco') },
            { chave: 'ocupacao', label: $t('Ocupação'), valor: (q) => `${q.alojamentos_count}/${q.capacidade}` },
            { chave: 'sexo', label: $t('Sexo'), valor: (q) => (q.sexo === 'F' ? $t('Feminino') : q.sexo === 'M' ? $t('Masculino') : $t('Misto')) },
            { chave: 'activo', label: $t('Activo'), formato: 'sim_nao' },
        ]"
        :campos="[
            { chave: 'nome', label: $t('Nome'), obrigatorio: true },
            { chave: 'bloco', label: $t('Bloco') },
            { chave: 'capacidade', label: $t('Capacidade (camas)'), tipo: 'number', obrigatorio: true },
            { chave: 'sexo', label: $t('Sexo'), tipo: 'select', opcoes: [{ value: 'F', label: $t('Feminino') }, { value: 'M', label: $t('Masculino') }] },
            { chave: 'observacoes', label: $t('Observações'), col: 'col-12' },
            { chave: 'activo', label: $t('Activo'), tipo: 'checkbox' },
        ]"
        @alterado="carregar"
    />

    <RecursoCrud
        v-else
        endpoint="/internato/supervisoes"
        :titulo="$t('supervisão')"
        pode-gerir
        :padrao="{ data: hoje(), estado: 'conforme' }"
        :filtros="[{ chave: 'estado', label: $t('Estado'), opcoes: opcoesDe(['conforme', 'a_melhorar', 'problema']) }]"
        :colunas="[
            { chave: 'data', label: $t('Data'), formato: 'data' },
            { chave: 'area', label: $t('Área') },
            { chave: 'estado', label: $t('Estado'), valor: (s) => rotulo(s.estado) },
            { chave: 'observacoes', label: $t('Observações') },
            { chave: 'user', label: $t('Supervisor'), valor: (s) => s.user?.name },
        ]"
        :campos="[
            { chave: 'data', label: $t('Data'), tipo: 'date', obrigatorio: true },
            { chave: 'area', label: $t('Área (dormitório, balneários, refeitório…)'), obrigatorio: true },
            { chave: 'estado', label: $t('Estado'), tipo: 'select', opcoes: opcoesDe(['conforme', 'a_melhorar', 'problema']), obrigatorio: true },
            { chave: 'observacoes', label: $t('Observações'), tipo: 'textarea', col: 'col-12' },
        ]"
        @alterado="carregar"
    />

    <Modal v-if="modal" :title="modal === 'alojar' ? $t('Alojar aluno') : $t('Registar saída')" @close="modal = null">
        <form id="form-internato" class="row g-3" @submit.prevent="guardar">
            <div class="col-md-5"><Field v-model="pesquisa" :label="$t('Procurar aluno')" @change="procurarAlunos" /></div>
            <div class="col-md-7"><Field v-model="campos.aluno_id" :label="$t('Aluno')" :options="alunos" :error="errors.aluno_id" required /></div>
            <template v-if="modal === 'alojar'">
                <div class="col-md-8"><Field v-model="campos.quarto_id" :label="$t('Quarto (ocupados/capacidade)')" :options="quartos" :error="errors.quarto_id" required /></div>
                <div class="col-md-4"><Field v-model="campos.cama" :label="$t('Cama')" :error="errors.cama" /></div>
                <div class="col-md-6"><Field v-model="campos.data_entrada" type="date" :label="$t('Entrada')" :error="errors.data_entrada" required /></div>
            </template>
            <template v-else>
                <div class="col-md-6"><Field v-model="campos.saida_em" type="datetime-local" :label="$t('Saída')" :error="errors.saida_em" required /></div>
                <div class="col-md-6"><Field v-model="campos.regresso_previsto" type="datetime-local" :label="$t('Regresso previsto')" :error="errors.regresso_previsto" /></div>
                <div class="col-12"><Field v-model="campos.motivo" :label="$t('Motivo')" :error="errors.motivo" required /></div>
                <div class="col-md-6"><Field v-model="campos.autorizado_por" :label="$t('Autorizado por (encarregado)')" :error="errors.autorizado_por" required /></div>
                <div class="col-md-6"><Field v-model="campos.acompanhante" :label="$t('Acompanhante')" :error="errors.acompanhante" /></div>
            </template>
        </form>
        <template #footer>
            <button class="btn btn-outline-secondary" @click="modal = null">{{ $t('Cancelar') }}</button>
            <button class="btn btn-primary" form="form-internato" :disabled="processing"><Spinner v-if="processing" /> {{ $t('Guardar') }}</button>
        </template>
    </Modal>
</template>
