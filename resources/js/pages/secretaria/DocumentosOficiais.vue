<script setup>
import { computed, onMounted, ref } from 'vue';
import api from '../../api';
import Field from '../../components/Field.vue';
import Icon from '../../components/Icon.vue';
import Modal from '../../components/Modal.vue';
import PageHeader from '../../components/PageHeader.vue';
import RecursoCrud from '../../components/RecursoCrud.vue';
import Spinner from '../../components/Spinner.vue';
import Tabs from '../../components/Tabs.vue';
import { confirmar, useForm } from '../../composables/useForm';
import { t } from '../../i18n';
import { auth } from '../../stores/auth';
import { notify } from '../../stores/toast';
import { abrirImpressao, TIPOS_DOCUMENTO } from '../../utils';

/**
 * Documentos oficiais: emissão (declarações, certificados, boletins, guias), aprovação pela
 * direcção, anulação, impressão com QR, pedidos dos alunos e modelos editáveis.
 */
const podeEmitir = computed(() => auth.pode('documentos.emitir'));
const podeAprovar = computed(() => auth.pode('documentos.aprovar'));
const tab = ref('emitidos');
const tabs = [{ value: 'emitidos', label: t('Documentos') }, { value: 'pedidos', label: t('Pedidos') }, { value: 'modelos', label: t('Modelos') }];
const tipos = Object.entries(TIPOS_DOCUMENTO).map(([value, label]) => ({ value, label: t(label) }));
const ESTADOS = { por_aprovar: t('A aguardar aprovação'), emitido: t('Emitido'), anulado: t('Anulado') };
const ESTADOS_PEDIDO = { pendente: t('Pendente'), em_tratamento: t('Em tratamento'), pronto: t('Pronto'), rejeitado: t('Rejeitado'), entregue: t('Entregue') };

const lista = ref(null);
const pedidos = ref(null);
const modal = ref(null);
const alunos = ref([]);
const pesquisa = ref('');
const pedidoAlvo = ref(null);
const modelos = ref([]);
const marcadores = ref([]);
const modeloAlvo = ref(null);
const { campos, errors, processing, reset, submit } = useForm();

async function procurarAlunos() {
    alunos.value = (await api.get('/alunos', { params: { q: pesquisa.value, per_page: 20 } })).data.data
        .map((x) => ({ value: x.id, label: `${x.name ?? x.user?.name} (${x.numero_matricula})` }));
}

function emitir() {
    reset({ aluno_id: null, tipo: 'declaracao_matricula', finalidade: '', escola_destino: '' });
    pesquisa.value = '';
    procurarAlunos();
    modal.value = 'emitir';
}

async function guardar() {
    const accoes = {
        emitir: () => api.post('/documentos-oficiais', campos),
        pedido: () => api.post(`/pedidos-documentos/${pedidoAlvo.value.id}/emitir`, { escola_destino: campos.escola_destino || null }),
        modelo: () => api.put(`/documentos-oficiais/modelos/${modeloAlvo.value.tipo}`, campos),
    };
    if (await submit(accoes[modal.value], modal.value === 'modelo' ? t('Modelo guardado.') : t('Documento emitido.'))) {
        modal.value = null;
        lista.value?.recarregar();
        pedidos.value?.recarregar();
        if (tab.value === 'modelos') carregarModelos();
    }
}

async function aprovar(documento, recarregar) {
    if (await confirmar(t('Aprovar o documento n.º {numero}?', { numero: documento.numero }), () => api.post(`/documentos-oficiais/${documento.id}/aprovar`), t('Documento aprovado.'))) recarregar();
}

async function anular(documento, recarregar) {
    const motivo = window.prompt(t('Motivo da anulação do documento n.º {numero}:', { numero: documento.numero }));
    if (!motivo) return;
    await api.post(`/documentos-oficiais/${documento.id}/anular`, { motivo });
    notify(t('Documento anulado.'));
    recarregar();
}

async function tratarPedido(pedido, estado, recarregar) {
    const resposta = estado === 'rejeitado' ? window.prompt(t('Motivo da rejeição:')) : null;
    if (estado === 'rejeitado' && !resposta) return;
    await api.put(`/pedidos-documentos/${pedido.id}`, { estado, resposta });
    notify(t('Pedido actualizado.'));
    recarregar();
}

function emitirPedido(pedido) {
    pedidoAlvo.value = pedido;
    reset({ escola_destino: '' });
    modal.value = 'pedido';
}

async function carregarModelos() {
    const dados = (await api.get('/documentos-oficiais/modelos')).data.data;
    modelos.value = dados.modelos;
    marcadores.value = dados.marcadores;
}

function editarModelo(modelo) {
    modeloAlvo.value = modelo;
    reset({ titulo: modelo.titulo, corpo: modelo.corpo, rodape: modelo.rodape ?? '' });
    modal.value = 'modelo';
}

async function reporModelo(modelo) {
    if (await confirmar(t('Repor o modelo por omissão de "{titulo}"?', { titulo: modelo.titulo }), () => api.delete(`/documentos-oficiais/modelos/${modelo.tipo}`), t('Modelo reposto.'))) carregarModelos();
}

onMounted(carregarModelos);
</script>

<template>
    <PageHeader :title="$t('Documentos oficiais')" :subtitle="$t('Declarações, certificados, boletins e guias de transferência, numerados e com código QR de verificação.')" />
    <Tabs v-model="tab" :tabs="tabs" />

    <RecursoCrud
        v-if="tab === 'emitidos'"
        ref="lista"
        endpoint="/documentos-oficiais"
        :titulo="$t('documentos oficiais')"
        :filtros="[{ chave: 'estado', label: $t('Estado'), opcoes: Object.entries(ESTADOS).map(([value, label]) => ({ value, label })) }, { chave: 'tipo', label: $t('Tipo'), opcoes: tipos }]"
        :colunas="[
            { chave: 'numero', label: 'N.º' },
            { chave: 'titulo', label: $t('Documento') },
            { chave: 'aluno', label: $t('Aluno'), valor: (d) => d.aluno?.user?.name },
            { chave: 'emissor', label: $t('Emitido por'), valor: (d) => d.emissor?.name },
            { chave: 'created_at', label: $t('Data'), formato: 'data' },
            { chave: 'estado', label: $t('Estado'), formato: 'badge', opcoes: Object.entries(ESTADOS).map(([value, label]) => ({ value, label })) },
        ]"
    >
        <template #topo>
            <button v-if="podeEmitir" class="btn btn-primary" @click="emitir"><Icon name="plus" :size="16" /> {{ $t('Emitir documento') }}</button>
        </template>
        <template #accoes="{ item, recarregar }">
            <button class="btn btn-sm btn-light" :title="$t('Imprimir')" @click="abrirImpressao(api, `/documentos-oficiais/${item.id}/imprimir`)"><Icon name="file" :size="16" /></button>
            <button v-if="podeAprovar && item.estado === 'por_aprovar'" class="btn btn-sm btn-light text-success" :title="$t('Aprovar')" @click="aprovar(item, recarregar)"><Icon name="check" :size="16" /></button>
            <button v-if="podeAprovar && item.estado !== 'anulado'" class="btn btn-sm btn-light text-danger" :title="$t('Anular')" @click="anular(item, recarregar)"><Icon name="trash" :size="16" /></button>
        </template>
    </RecursoCrud>

    <RecursoCrud
        v-else-if="tab === 'pedidos'"
        ref="pedidos"
        endpoint="/pedidos-documentos"
        :titulo="$t('pedidos de documentos')"
        :pesquisa="false"
        :filtros="[{ chave: 'estado', label: $t('Estado'), opcoes: Object.entries(ESTADOS_PEDIDO).map(([value, label]) => ({ value, label })) }]"
        :colunas="[
            { chave: 'created_at', label: $t('Pedido em'), formato: 'data' },
            { chave: 'aluno', label: $t('Aluno'), valor: (p) => `${p.aluno?.user?.name ?? ''} (${p.aluno?.matricula_actual?.turma?.nome ?? '—'})` },
            { chave: 'tipo', label: $t('Documento'), valor: (p) => $t(TIPOS_DOCUMENTO[p.tipo] ?? p.tipo) },
            { chave: 'finalidade', label: $t('Finalidade') },
            { chave: 'user', label: $t('Pedido por'), valor: (p) => p.user?.name },
            { chave: 'estado', label: $t('Estado'), formato: 'badge', opcoes: Object.entries(ESTADOS_PEDIDO).map(([value, label]) => ({ value, label })) },
        ]"
    >
        <template #accoes="{ item, recarregar }">
            <template v-if="podeEmitir && ['pendente', 'em_tratamento'].includes(item.estado) && !item.documento_oficial_id">
                <button class="btn btn-sm btn-primary me-1" @click="emitirPedido(item)">{{ $t('Emitir') }}</button>
                <button v-if="item.estado === 'pendente'" class="btn btn-sm btn-light me-1" @click="tratarPedido(item, 'em_tratamento', recarregar)">{{ $t('Em tratamento') }}</button>
                <button class="btn btn-sm btn-light text-danger" @click="tratarPedido(item, 'rejeitado', recarregar)">{{ $t('Rejeitar') }}</button>
            </template>
            <template v-else-if="item.documento_oficial_id">
                <button class="btn btn-sm btn-light" :title="$t('Imprimir')" @click="abrirImpressao(api, `/documentos-oficiais/${item.documento_oficial_id}/imprimir`)"><Icon name="file" :size="16" /></button>
                <button v-if="podeEmitir && item.estado === 'pronto'" class="btn btn-sm btn-light" @click="tratarPedido(item, 'entregue', recarregar)">{{ $t('Entregue') }}</button>
            </template>
        </template>
    </RecursoCrud>

    <div v-else class="row g-3">
        <div v-for="modelo in modelos" :key="modelo.tipo" class="col-lg-6">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex align-items-start gap-2 mb-2">
                        <h2 class="h6 fw-semibold mb-0 flex-grow-1">{{ modelo.titulo }}</h2>
                        <span class="badge" :class="modelo.personalizado ? 'text-bg-primary' : 'text-bg-light border'">{{ modelo.personalizado ? $t('Da escola') : $t('Por omissão') }}</span>
                    </div>
                    <p class="small text-body-secondary mb-3" style="white-space: pre-line; max-height: 9rem; overflow: hidden">{{ modelo.corpo }}</p>
                    <button v-if="podeAprovar" class="btn btn-sm btn-outline-primary me-2" @click="editarModelo(modelo)">{{ $t('Editar') }}</button>
                    <button v-if="podeAprovar && modelo.personalizado" class="btn btn-sm btn-light" @click="reporModelo(modelo)">{{ $t('Repor o original') }}</button>
                </div>
            </div>
        </div>
    </div>

    <Modal v-if="modal" :title="modal === 'modelo' ? $t('Modelo: {titulo}', { titulo: modeloAlvo.titulo }) : $t('Emitir documento')" size="lg" @close="modal = null">
        <form id="form-documento" class="d-grid gap-3" @submit.prevent="guardar">
            <template v-if="modal === 'emitir'">
                <div class="row g-2 align-items-end">
                    <div class="col-md-5"><Field v-model="pesquisa" :label="$t('Pesquisar aluno')" :placeholder="$t('Nome ou número')" @keyup.enter.prevent="procurarAlunos" @change="procurarAlunos" /></div>
                    <div class="col-md-7"><Field v-model="campos.aluno_id" :label="$t('Aluno')" :options="alunos" :error="errors.aluno_id" required /></div>
                </div>
                <Field v-model="campos.tipo" :label="$t('Documento')" :options="tipos" :error="errors.tipo" required />
                <Field v-model="campos.finalidade" :label="$t('Finalidade')" :placeholder="$t('ex.: abono de família, bolsa de estudo')" :error="errors.finalidade" />
                <Field v-if="campos.tipo === 'guia_transferencia'" v-model="campos.escola_destino" :label="$t('Escola de destino')" :error="errors.escola_destino" required />
                <p class="text-xs text-body-secondary mb-0">{{ podeAprovar ? $t('O documento fica emitido e aprovado por si.') : $t('O documento fica a aguardar a aprovação do Chefe da Secretaria ou da Direcção.') }}</p>
            </template>
            <template v-else-if="modal === 'pedido'">
                <p class="mb-0">{{ $t(TIPOS_DOCUMENTO[pedidoAlvo.tipo]) }} · <strong>{{ pedidoAlvo.aluno?.user?.name }}</strong></p>
                <p v-if="pedidoAlvo.observacoes" class="small text-body-secondary mb-0">{{ pedidoAlvo.observacoes }}</p>
                <Field v-if="pedidoAlvo.tipo === 'guia_transferencia'" v-model="campos.escola_destino" :label="$t('Escola de destino')" :error="errors.escola_destino" required />
            </template>
            <template v-else>
                <Field v-model="campos.titulo" :label="$t('Título')" :error="errors.titulo" required />
                <Field v-model="campos.corpo" type="textarea" :rows="12" :label="$t('Texto')" :error="errors.corpo" :hint="$t('Separe os parágrafos com uma linha em branco. Coloque {tabela_notas} ou {tabela_trimestral} sozinhos num parágrafo para inserir as notas.')" required />
                <Field v-model="campos.rodape" type="textarea" :rows="2" :label="$t('Nota de rodapé (opcional)')" :error="errors.rodape" />
                <div class="small"><span class="text-body-secondary">{{ $t('Marcadores') }}:</span> <code v-for="m in marcadores" :key="m" class="me-2">{{ m }}</code></div>
            </template>
        </form>
        <template #footer>
            <button class="btn btn-outline-secondary" @click="modal = null">{{ $t('Cancelar') }}</button>
            <button class="btn btn-primary" form="form-documento" :disabled="processing"><Spinner v-if="processing" /> {{ modal === 'modelo' ? $t('Guardar') : $t('Emitir') }}</button>
        </template>
    </Modal>
</template>
