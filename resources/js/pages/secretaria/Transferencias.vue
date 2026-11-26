<script setup>
import { computed, onMounted, ref } from 'vue';
import api, { parseError } from '../../api';
import Field from '../../components/Field.vue';
import Icon from '../../components/Icon.vue';
import Modal from '../../components/Modal.vue';
import PageHeader from '../../components/PageHeader.vue';
import RecursoCrud from '../../components/RecursoCrud.vue';
import Spinner from '../../components/Spinner.vue';
import Tabs from '../../components/Tabs.vue';
import { useForm } from '../../composables/useForm';
import { t } from '../../i18n';
import { auth } from '../../stores/auth';
import { notify } from '../../stores/toast';
import { abrirImpressao } from '../../utils';

/**
 * Transferências entre escolas da mesma rede: pedidas pela escola de origem (com a guia de
 * transferência) e aceites pela escola de destino, que matricula o aluno numa turma.
 */
const podePedir = computed(() => auth.pode('transferencias.gerir'));
const podeAceitar = computed(() => auth.pode('transferencias.aprovar'));
const tab = ref(podePedir.value ? 'enviadas' : 'recebidas');
const tabs = computed(() => [...(podePedir.value ? [{ value: 'enviadas', label: t('Enviadas') }] : []), { value: 'recebidas', label: t('Recebidas') }]);
const ESTADOS = { pedida: t('Pedida'), aceite: t('Aceite'), recusada: t('Recusada'), cancelada: t('Cancelada') };
const escolas = ref([]);
const alunos = ref([]);
const turmas = ref([]);
const pesquisa = ref('');
const modal = ref(null);
const alvo = ref(null);
const lista = ref(null);
const { campos, errors, processing, reset, submit } = useForm();

onMounted(async () => {
    if (podePedir.value) escolas.value = (await api.get('/transferencias/escolas')).data.data.map((e) => ({ value: e.id, label: e.nome }));
});

async function procurarAlunos() {
    alunos.value = (await api.get('/alunos', { params: { q: pesquisa.value, per_page: 30 } })).data.data.map((x) => ({ value: x.id, label: `${x.name ?? x.user?.name} (${x.numero_matricula})` }));
}

function pedir() {
    pesquisa.value = '';
    procurarAlunos();
    reset({ aluno_id: null, escola_destino_id: escolas.value[0]?.value ?? null, motivo: '' });
    modal.value = 'pedir';
}

async function aceitar(item) {
    alvo.value = item;
    turmas.value = (await api.get('/turmas', { params: { todos: 1 } }).catch(() => ({ data: { data: [] } }))).data.data.map((x) => ({ value: x.id, label: `${x.nome} (${x.classe}.ª, ${x.turno ?? ''})` }));
    reset({ turma_id: null });
    modal.value = 'aceitar';
}

async function guardar() {
    const pedido = modal.value === 'pedir' ? (d) => api.post('/transferencias', d) : (d) => api.post(`/transferencias/${alvo.value.id}/aceitar`, d);
    if (await submit(pedido, modal.value === 'pedir' ? t('Transferência pedida e guia emitida.') : t('Aluno matriculado nesta escola.'))) {
        modal.value = null;
        lista.value?.recarregar();
    }
}

async function decidir(item, accao, recarregar) {
    const resposta = accao === 'recusar' ? window.prompt(t('Motivo da recusa:')) : null;
    if (accao === 'recusar' && !resposta) return;
    try {
        await api.post(`/transferencias/${item.id}/${accao}`, { resposta });
        notify(accao === 'recusar' ? t('Transferência recusada.') : t('Transferência cancelada.'));
        recarregar();
    } catch (erro) {
        notify(parseError(erro).message, 'error');
    }
}
</script>

<template>
    <PageHeader :title="$t('Transferências na rede')" :subtitle="$t('Transfira alunos para outras escolas da rede, com a guia de transferência e as classificações até à data.')" />
    <div v-if="podePedir && !escolas.length" class="alert alert-light border small">{{ $t('Esta escola não pertence a uma rede com outras escolas: as transferências para fora da rede fazem-se com a guia de transferência em Documentos oficiais.') }}</div>
    <Tabs v-model="tab" :tabs="tabs" />
    <RecursoCrud
        :key="tab"
        ref="lista"
        endpoint="/transferencias"
        :titulo="$t('transferências')"
        :pesquisa="false"
        :parametros="{ sentido: tab }"
        :filtros="[{ chave: 'estado', label: $t('Estado'), opcoes: Object.entries(ESTADOS).map(([value, label]) => ({ value, label })) }]"
        :colunas="[
            { chave: 'created_at', label: $t('Pedida em'), formato: 'data' },
            { chave: 'aluno', label: $t('Aluno'), valor: (x) => x.aluno?.user?.name },
            { chave: 'escola', label: tab === 'enviadas' ? $t('Para') : $t('De'), valor: (x) => (tab === 'enviadas' ? x.escola_destino?.nome : x.escola_origem?.nome) },
            { chave: 'motivo', label: $t('Motivo') },
            { chave: 'estado', label: $t('Estado'), formato: 'badge', opcoes: Object.entries(ESTADOS).map(([value, label]) => ({ value, label })) },
            { chave: 'resposta', label: $t('Resposta') },
        ]"
    >
        <template #topo><button v-if="tab === 'enviadas' && escolas.length" class="btn btn-primary" @click="pedir"><Icon name="plus" :size="16" /> {{ $t('Nova transferência') }}</button></template>
        <template #accoes="{ item, recarregar }">
            <button v-if="item.documento_oficial_id" class="btn btn-sm btn-light" :title="$t('Guia de transferência')" @click="abrirImpressao(api, `/transferencias/${item.id}/guia`)"><Icon name="file" :size="16" /></button>
            <template v-if="item.estado === 'pedida'">
                <button v-if="tab === 'enviadas'" class="btn btn-sm btn-light text-danger" @click="decidir(item, 'cancelar', recarregar)">{{ $t('Cancelar') }}</button>
                <template v-else-if="podeAceitar">
                    <button class="btn btn-sm btn-success me-1" @click="aceitar(item)">{{ $t('Aceitar') }}</button>
                    <button class="btn btn-sm btn-light text-danger" @click="decidir(item, 'recusar', recarregar)">{{ $t('Recusar') }}</button>
                </template>
            </template>
        </template>
    </RecursoCrud>

    <Modal v-if="modal" :title="modal === 'pedir' ? $t('Nova transferência') : $t('Aceitar: {nome}', { nome: alvo.aluno?.user?.name })" @close="modal = null">
        <form id="form-transf" class="d-grid gap-3" @submit.prevent="guardar">
            <template v-if="modal === 'pedir'">
                <Field v-model="pesquisa" :label="$t('Procurar aluno')" @change="procurarAlunos" />
                <Field v-model="campos.aluno_id" :label="$t('Aluno')" :options="alunos" :error="errors.aluno_id" required />
                <Field v-model="campos.escola_destino_id" :label="$t('Escola de destino')" :options="escolas" :error="errors.escola_destino_id" required />
                <Field v-model="campos.motivo" :label="$t('Motivo')" :error="errors.motivo" />
                <p class="text-xs text-body-secondary mb-0">{{ $t('É emitida a guia de transferência com as classificações; a matrícula só passa para "transferida" quando a escola de destino aceitar.') }}</p>
            </template>
            <template v-else>
                <Field v-model="campos.turma_id" :label="$t('Turma nesta escola')" :options="turmas" :error="errors.turma_id" required />
                <p class="text-xs text-body-secondary mb-0">{{ $t('A conta do aluno passa para esta escola; o histórico fica na escola de origem e na guia de transferência.') }}</p>
            </template>
        </form>
        <template #footer>
            <button class="btn btn-outline-secondary" @click="modal = null">{{ $t('Cancelar') }}</button>
            <button class="btn btn-primary" form="form-transf" :disabled="processing"><Spinner v-if="processing" /> {{ modal === 'pedir' ? $t('Pedir transferência') : $t('Aceitar e matricular') }}</button>
        </template>
    </Modal>
</template>
