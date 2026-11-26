<script setup>
import { computed, onMounted, ref } from 'vue';
import api from '../../api';
import Field from '../../components/Field.vue';
import Icon from '../../components/Icon.vue';
import Loading from '../../components/Loading.vue';
import Modal from '../../components/Modal.vue';
import PageHeader from '../../components/PageHeader.vue';
import RecursoCrud from '../../components/RecursoCrud.vue';
import Spinner from '../../components/Spinner.vue';
import Tabs from '../../components/Tabs.vue';
import { useForm } from '../../composables/useForm';
import { t } from '../../i18n';
import { auth } from '../../stores/auth';
import { formatDate, formatMoeda, opcoesDe, rotulo } from '../../utils';

/**
 * Transporte escolar: viaturas, rotas (motorista, horário, paragens) e alunos inscritos; o
 * aluno e o encarregado vêem a rota do aluno.
 */
const areaAluno = computed(() => auth.isAreaAluno && !auth.pode('transporte.ver', 'transporte.gerir'));
const podeGerir = computed(() => auth.pode('transporte.gerir'));
const tab = ref('rotas');
const tabs = [{ value: 'rotas', label: t('Rotas') }, { value: 'inscricoes', label: t('Alunos inscritos') }, { value: 'viaturas', label: t('Viaturas') }];
const meu = ref(undefined);
const viaturas = ref([]);
const rotas = ref([]);
const motoristas = ref([]);
const alertas = ref([]);
const alunos = ref([]);
const modal = ref(false);
const lista = ref(null);
const { campos, errors, processing, reset, submit } = useForm();

async function carregarListas() {
    const [v, r, f, a] = await Promise.allSettled([
        api.get('/transporte/viaturas', { params: { todos: 1 } }), api.get('/transporte/rotas', { params: { todos: 1 } }),
        api.get('/rh/funcionarios', { params: { todos: 1 } }), api.get('/transporte/alertas'),
    ]);
    const dados = (resultado) => (resultado.status === 'fulfilled' ? resultado.value.data.data : []);
    viaturas.value = dados(v).map((x) => ({ value: x.id, label: `${x.matricula} (${x.lotacao} ${t('lugares')})` }));
    rotas.value = dados(r).map((x) => ({ value: x.id, label: x.nome }));
    motoristas.value = dados(f).map((x) => ({ value: x.id, label: `${x.nome} · ${x.cargo}` }));
    alertas.value = dados(a);
}

onMounted(async () => {
    if (areaAluno.value) {
        meu.value = (await api.get('/transporte/meu')).data.data;
        return;
    }
    carregarListas();
});

async function procurarAlunos(q) {
    alunos.value = (await api.get('/alunos', { params: { q, per_page: 20 } }).catch(() => ({ data: { data: [] } }))).data.data
        .map((x) => ({ value: x.id, label: `${x.name ?? x.user?.name} (${x.numero_matricula})` }));
}

function inscrever() {
    reset({ rota_id: rotas.value[0]?.value ?? null, aluno_id: null, paragem: '' });
    procurarAlunos('');
    modal.value = true;
}

async function guardar() {
    if (await submit((dados) => api.post('/transporte/inscricoes', dados), t('Aluno inscrito.'))) {
        modal.value = false;
        lista.value?.recarregar();
    }
}
</script>

<template>
    <PageHeader :title="$t('Transporte escolar')" :subtitle="areaAluno ? $t('A rota do aluno.') : $t('Viaturas, rotas e alunos transportados.')" />

    <template v-if="areaAluno">
        <Loading v-if="meu === undefined" />
        <div v-else-if="!meu" class="alert alert-light border">{{ $t('O aluno não está inscrito no transporte escolar.') }}</div>
        <div v-else class="card card-body">
            <h2 class="h5 fw-semibold">{{ meu.rota.nome }}</h2>
            <p class="mb-1"><strong>{{ $t('Paragem') }}:</strong> {{ meu.paragem ?? '—' }}</p>
            <p class="mb-1"><strong>{{ $t('Partida') }}:</strong> {{ meu.rota.hora_partida?.slice(0, 5) ?? '—' }} · <strong>{{ $t('Regresso') }}:</strong> {{ meu.rota.hora_regresso?.slice(0, 5) ?? '—' }}</p>
            <p class="mb-1"><strong>{{ $t('Viatura') }}:</strong> {{ meu.rota.viatura ? `${meu.rota.viatura.matricula} · ${meu.rota.viatura.marca ?? ''} ${meu.rota.viatura.modelo ?? ''}` : '—' }}</p>
            <p class="mb-1"><strong>{{ $t('Motorista') }}:</strong> {{ meu.rota.motorista ? `${meu.rota.motorista.nome} · ${meu.rota.motorista.contacto ?? ''}` : '—' }}</p>
            <p class="mb-0"><strong>{{ $t('Valor mensal') }}:</strong> {{ formatMoeda(meu.rota.valor_mensal) }}</p>
        </div>
    </template>

    <template v-else>
        <div v-if="alertas.length" class="alert alert-warning small py-2">
            <Icon name="alert" :size="14" /> {{ $t('Seguro ou inspecção a vencer:') }}
            <span v-for="v in alertas" :key="v.id" class="ms-2">{{ v.matricula }} ({{ $t('seguro') }} {{ formatDate(v.seguro_valido_ate) }}, {{ $t('inspecção') }} {{ formatDate(v.inspeccao_valida_ate) }})</span>
        </div>
        <Tabs v-model="tab" :tabs="tabs" />

        <RecursoCrud
            v-if="tab === 'rotas'"
            endpoint="/transporte/rotas"
            :titulo="$t('rota')"
            :pode-gerir="podeGerir"
            :padrao="{ valor_mensal: 0, activo: true }"
            :colunas="[
                { chave: 'nome', label: $t('Rota') },
                { chave: 'viatura', label: $t('Viatura'), valor: (r) => r.viatura?.matricula },
                { chave: 'motorista', label: $t('Motorista'), valor: (r) => r.motorista?.nome },
                { chave: 'horario', label: $t('Horário'), valor: (r) => [r.hora_partida, r.hora_regresso].filter(Boolean).map((h) => h.slice(0, 5)).join(' / ') },
                { chave: 'inscricoes_count', label: $t('Alunos'), valor: (r) => `${r.inscricoes_count}${r.viatura ? '/' + r.viatura.lotacao : ''}` },
                { chave: 'valor_mensal', label: $t('Mensalidade'), formato: 'moeda', classe: 'text-end' },
            ]"
            :campos="[
                { chave: 'nome', label: $t('Nome da rota'), obrigatorio: true, col: 'col-12' },
                { chave: 'viatura_id', label: $t('Viatura'), tipo: 'select', opcoes: viaturas },
                { chave: 'motorista_id', label: $t('Motorista'), tipo: 'select', opcoes: motoristas },
                { chave: 'turno', label: $t('Turno'), col: 'col-md-4' },
                { chave: 'hora_partida', label: $t('Partida'), tipo: 'time', col: 'col-md-4' },
                { chave: 'hora_regresso', label: $t('Regresso'), tipo: 'time', col: 'col-md-4' },
                { chave: 'paragens', label: $t('Paragens (uma por linha)'), tipo: 'textarea', col: 'col-12' },
                { chave: 'valor_mensal', label: $t('Valor mensal (MT)'), tipo: 'number', obrigatorio: true },
                { chave: 'activo', label: $t('Activa'), tipo: 'checkbox' },
            ]"
            @alterado="carregarListas"
        />

        <RecursoCrud
            v-else-if="tab === 'inscricoes'"
            ref="lista"
            endpoint="/transporte/inscricoes"
            :pesquisa="false"
            :filtros="[{ chave: 'rota_id', label: $t('Todas as rotas'), opcoes: rotas }, { chave: 'estado', label: $t('Todos os estados'), opcoes: opcoesDe(['activa', 'suspensa', 'cancelada']) }]"
            :colunas="[
                { chave: 'aluno', label: $t('Aluno'), valor: (i) => i.aluno?.user?.name },
                { chave: 'turma', label: $t('Turma'), valor: (i) => i.aluno?.matricula_actual?.turma?.nome },
                { chave: 'rota', label: $t('Rota'), valor: (i) => i.rota?.nome },
                { chave: 'paragem', label: $t('Paragem') },
                { chave: 'estado', label: $t('Estado'), valor: (i) => rotulo(i.estado) },
            ]"
        >
            <template #topo>
                <button v-if="podeGerir" class="btn btn-primary" :disabled="!rotas.length" @click="inscrever"><Icon name="plus" :size="16" /> {{ $t('Inscrever aluno') }}</button>
            </template>
        </RecursoCrud>

        <RecursoCrud
            v-else
            endpoint="/transporte/viaturas"
            :titulo="$t('viatura')"
            :pode-gerir="podeGerir"
            :padrao="{ estado: 'operacional', lotacao: 30 }"
            :colunas="[
                { chave: 'matricula', label: $t('Matrícula') },
                { chave: 'modelo', label: $t('Viatura'), valor: (v) => `${v.marca ?? ''} ${v.modelo ?? ''}` },
                { chave: 'lotacao', label: $t('Lotação') },
                { chave: 'seguro_valido_ate', label: $t('Seguro até'), formato: 'data' },
                { chave: 'inspeccao_valida_ate', label: $t('Inspecção até'), formato: 'data' },
                { chave: 'estado', label: $t('Estado'), valor: (v) => rotulo(v.estado) },
            ]"
            :campos="[
                { chave: 'matricula', label: $t('Matrícula'), obrigatorio: true, col: 'col-md-4' },
                { chave: 'marca', label: $t('Marca'), col: 'col-md-4' },
                { chave: 'modelo', label: $t('Modelo'), col: 'col-md-4' },
                { chave: 'lotacao', label: $t('Lotação'), tipo: 'number', obrigatorio: true, col: 'col-md-4' },
                { chave: 'estado', label: $t('Estado'), tipo: 'select', opcoes: opcoesDe(['operacional', 'em_manutencao', 'inactiva']), obrigatorio: true, col: 'col-md-4' },
                { chave: 'seguro_valido_ate', label: $t('Seguro válido até'), tipo: 'date', col: 'col-md-4' },
                { chave: 'inspeccao_valida_ate', label: $t('Inspecção válida até'), tipo: 'date', col: 'col-md-4' },
                { chave: 'observacoes', label: $t('Observações'), tipo: 'textarea', col: 'col-12' },
            ]"
            @alterado="carregarListas"
        />
    </template>

    <Modal v-if="modal" :title="$t('Inscrever aluno no transporte')" @close="modal = false">
        <form id="form-inscricao" class="d-grid gap-3" @submit.prevent="guardar">
            <Field v-model="campos.rota_id" :label="$t('Rota')" :options="rotas" :error="errors.rota_id" required />
            <input type="search" class="form-control" :placeholder="$t('Pesquisar aluno pelo nome ou número…')" @input="procurarAlunos($event.target.value)" />
            <Field v-model="campos.aluno_id" :label="$t('Aluno')" :options="alunos" :error="errors.aluno_id" required />
            <Field v-model="campos.paragem" :label="$t('Paragem')" />
        </form>
        <template #footer>
            <button class="btn btn-outline-secondary" @click="modal = false">{{ $t('Cancelar') }}</button>
            <button class="btn btn-primary" form="form-inscricao" :disabled="processing"><Spinner v-if="processing" /> {{ $t('Inscrever') }}</button>
        </template>
    </Modal>
</template>
