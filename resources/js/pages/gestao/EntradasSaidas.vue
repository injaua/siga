<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import api, { baixar } from '../../api';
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
import { auth } from '../../stores/auth';
import { notify } from '../../stores/toast';
import { formatMoeda, hoje, opcoesDe, rotulo } from '../../utils';

/**
 * Entradas e saídas: expediente (correspondência), portaria (pessoas), stock (materiais) e
 * caixa/banco (dinheiro).
 */
const route = useRoute();
const router = useRouter();

const tabs = computed(() => [
    ...(auth.pode('correspondencia.gerir', 'correspondencia.despachar') ? [{ value: 'expediente', label: t('Expediente') }] : []),
    ...(auth.pode('portaria.gerir') ? [{ value: 'portaria', label: t('Portaria') }] : []),
    ...(auth.pode('stock.gerir') ? [{ value: 'stock', label: t('Stock (materiais)') }] : []),
    ...(auth.pode('tesouraria.gerir', 'financas.ver', 'contabilidade.ver') ? [{ value: 'caixa', label: t('Caixa e banco') }] : []),
]);
const tab = computed({
    get: () => (tabs.value.some((item) => item.value === route.query.tab) ? route.query.tab : tabs.value[0]?.value),
    set: (valor) => router.replace({ query: { tab: valor } }),
});

const modal = ref(null);
const alvo = ref(null);
const ficheiro = ref(null);
const lista = ref(null);
const artigos = ref([]);
const saldos = ref(null);
const utilizadores = ref([]);
const { campos, errors, processing, reset, submit } = useForm();

const SENTIDOS = opcoesDe(['entrada', 'saida']);
const TIPOS_DOCUMENTO = opcoesDe(['oficio', 'carta', 'circular', 'requerimento', 'despacho', 'nota', 'convite', 'outro']);
const PRIORIDADES = opcoesDe(['normal', 'urgente', 'confidencial']);
const ESTADOS_CORRESPONDENCIA = opcoesDe(['registada', 'em_despacho', 'despachada', 'respondida', 'arquivada']);
const MOTIVOS = { entrada: opcoesDe(['compra', 'doacao', 'devolucao', 'ajuste']), saida: opcoesDe(['consumo', 'requisicao', 'perda', 'ajuste']) };
const CATEGORIAS = computed(() => opcoesDe(saldos.value?.categorias?.[campos.tipo] ?? []));

async function carregarArtigos() {
    artigos.value = (await api.get('/stock/artigos', { params: { todos: 1 } })).data.data;
}

async function carregarSaldos() {
    saldos.value = (await api.get('/tesouraria/saldos')).data.data;
}

watch(tab, (valor) => {
    if (valor === 'stock') carregarArtigos();
    if (valor === 'caixa') carregarSaldos();
}, { immediate: true });

onMounted(async () => {
    if (auth.pode('correspondencia.gerir')) {
        utilizadores.value = (await api.get('/documentos/destinatarios').catch(() => ({ data: { data: { utilizadores: [] } } }))).data.data.utilizadores
            .map((user) => ({ value: user.id, label: user.name }));
    }
});

function abrir(tipo, item = null, valores = {}) {
    alvo.value = item;
    ficheiro.value = null;
    reset(valores);
    modal.value = tipo;
}

function novaCorrespondencia(item = null) {
    abrir('correspondencia', item, {
        sentido: item?.sentido ?? 'entrada', data: item?.data ?? hoje(), entidade_externa: item?.entidade_externa ?? '', assunto: item?.assunto ?? '',
        tipo_documento: item?.tipo_documento ?? 'oficio', referencia_externa: item?.referencia_externa ?? '', prioridade: item?.prioridade ?? 'normal',
        prazo: item?.prazo ?? '', estado: item?.estado ?? 'registada',
    });
}

async function guardar() {
    const pedidos = {
        correspondencia: (dados) => {
            const corpo = new FormData();
            Object.entries(dados).forEach(([chave, valor]) => {
                if (valor !== null && valor !== '' && !(alvo.value && chave === 'sentido')) corpo.append(chave, valor);
            });
            if (ficheiro.value) corpo.append('ficheiro', ficheiro.value);
            return api.post(alvo.value ? `/correspondencias/${alvo.value.id}` : '/correspondencias', corpo);
        },
        despacho: (dados) => api.post(`/correspondencias/${alvo.value.id}/despacho`, dados),
        stock: (dados) => api.post('/stock/movimentos', dados),
        caixa: (dados) => api.post('/tesouraria/movimentos', dados),
    };
    if (await submit(pedidos[modal.value], t('Registo guardado.'))) {
        if (modal.value === 'stock') carregarArtigos();
        if (modal.value === 'caixa') carregarSaldos();
        modal.value = null;
        lista.value?.recarregar();
    }
}

async function registarSaida(registo, recarregar) {
    await api.post(`/portaria/${registo.id}/saida`);
    notify(t('Saída registada.'));
    recarregar();
}

async function eliminarCorrespondencia(item, recarregar) {
    if (await confirmar(t('Eliminar o registo {numero}?', { numero: item.numero }), () => api.delete(`/correspondencias/${item.id}`))) recarregar();
}

const presentes = ref(false);
</script>

<template>
    <PageHeader :title="$t('Entradas e saídas')" :subtitle="$t('Expediente, portaria, materiais do armazém e dinheiro.')" />
    <Tabs v-if="tabs.length" v-model="tab" :tabs="tabs" />

    <!-- Expediente -->
    <RecursoCrud
        v-if="tab === 'expediente'"
        ref="lista"
        endpoint="/correspondencias"
        :filtros="[{ chave: 'sentido', label: $t('Entradas e saídas'), opcoes: SENTIDOS }, { chave: 'estado', label: $t('Todos os estados'), opcoes: ESTADOS_CORRESPONDENCIA }]"
        :colunas="[
            { chave: 'numero', label: $t('Número') },
            { chave: 'data', label: $t('Data'), formato: 'data' },
            { chave: 'entidade_externa', label: $t('Remetente / destinatário') },
            { chave: 'assunto', label: $t('Assunto') },
            { chave: 'prioridade', label: $t('Prioridade'), valor: (c) => rotulo(c.prioridade) },
            { chave: 'estado', label: $t('Estado'), valor: (c) => rotulo(c.estado) },
            { chave: 'encaminhado', label: $t('Encaminhado a'), valor: (c) => c.encaminhado_para?.name },
        ]"
    >
        <template #topo>
            <button v-if="auth.pode('correspondencia.gerir')" class="btn btn-primary" @click="novaCorrespondencia()"><Icon name="plus" :size="16" /> {{ $t('Registar') }}</button>
        </template>
        <template #accoes="{ item, recarregar }">
            <button v-if="item.nome_original" class="btn btn-sm btn-light" :title="$t('Descarregar')" @click="baixar(`/correspondencias/${item.id}/ficheiro`, item.nome_original)"><Icon name="download" :size="16" /></button>
            <button v-if="auth.pode('correspondencia.despachar') && item.sentido === 'entrada'" class="btn btn-sm btn-outline-primary" @click="abrir('despacho', item, { despacho: item.despacho ?? '', encaminhado_para_id: item.encaminhado_para_id, estado: 'despachada' })">{{ $t('Despachar') }}</button>
            <template v-if="auth.pode('correspondencia.gerir')">
                <button class="btn btn-sm btn-light" :title="$t('Editar')" @click="novaCorrespondencia(item)"><Icon name="edit" :size="16" /></button>
                <button class="btn btn-sm btn-light text-danger" :title="$t('Eliminar')" @click="eliminarCorrespondencia(item, recarregar)"><Icon name="trash" :size="16" /></button>
            </template>
        </template>
    </RecursoCrud>

    <!-- Portaria -->
    <template v-else-if="tab === 'portaria'">
        <label class="form-check form-switch mb-3">
            <input v-model="presentes" type="checkbox" class="form-check-input" />
            <span class="form-check-label small">{{ $t('Mostrar apenas quem ainda está na escola') }}</span>
        </label>
        <RecursoCrud
            endpoint="/portaria"
            :titulo="$t('entrada')"
            pode-gerir
            :parametros="{ presentes: presentes ? 1 : null }"
            :padrao="{ tipo_pessoa: 'visitante' }"
            :filtros="[{ chave: 'tipo_pessoa', label: $t('Todas as pessoas'), opcoes: opcoesDe(['visitante', 'aluno', 'funcionario', 'encarregado', 'fornecedor', 'outro']) }]"
            :colunas="[
                { chave: 'nome', label: $t('Nome') },
                { chave: 'tipo_pessoa', label: $t('Tipo'), valor: (r) => rotulo(r.tipo_pessoa) },
                { chave: 'motivo', label: $t('Motivo') },
                { chave: 'pessoa_visitada', label: $t('Visita a') },
                { chave: 'entrada_em', label: $t('Entrada'), formato: 'datahora' },
                { chave: 'saida_em', label: $t('Saída'), formato: 'datahora' },
            ]"
            :campos="[
                { chave: 'tipo_pessoa', label: $t('Tipo de pessoa'), tipo: 'select', opcoes: opcoesDe(['visitante', 'aluno', 'funcionario', 'encarregado', 'fornecedor', 'outro']), obrigatorio: true },
                { chave: 'nome', label: $t('Nome'), obrigatorio: true },
                { chave: 'documento', label: $t('Documento de identificação') },
                { chave: 'motivo', label: $t('Motivo'), obrigatorio: true },
                { chave: 'pessoa_visitada', label: $t('Pessoa a visitar') },
                { chave: 'viatura', label: $t('Matrícula da viatura') },
                { chave: 'autorizado_por', label: $t('Autorizado por'), dica: $t('Obrigatório na saída de alunos.') },
                { chave: 'observacoes', label: $t('Observações'), tipo: 'textarea', col: 'col-12' },
            ]"
        >
            <template #accoes="{ item, recarregar }">
                <button v-if="!item.saida_em" class="btn btn-sm btn-outline-success" @click="registarSaida(item, recarregar)"><Icon name="logout" :size="14" /> {{ $t('Saída') }}</button>
            </template>
        </RecursoCrud>
    </template>

    <!-- Stock -->
    <template v-else-if="tab === 'stock'">
        <div v-if="artigos.some((a) => Number(a.quantidade) <= Number(a.stock_minimo))" class="alert alert-warning small py-2">
            <Icon name="alert" :size="14" /> {{ $t('Artigos no stock mínimo ou abaixo: {lista}', { lista: artigos.filter((a) => Number(a.quantidade) <= Number(a.stock_minimo)).map((a) => a.nome).join(', ') }) }}
        </div>
        <div class="row g-4">
            <div class="col-xl-6">
                <RecursoCrud
                    endpoint="/stock/artigos"
                    :titulo="$t('artigo')"
                    pode-gerir
                    :padrao="{ unidade: 'un', stock_minimo: 0 }"
                    :colunas="[
                        { chave: 'nome', label: $t('Artigo') },
                        { chave: 'quantidade', label: $t('Stock'), valor: (a) => `${Number(a.quantidade)} ${a.unidade}`, classe: 'text-end' },
                        { chave: 'stock_minimo', label: $t('Mínimo'), valor: (a) => Number(a.stock_minimo), classe: 'text-end' },
                    ]"
                    :campos="[
                        { chave: 'nome', label: $t('Nome'), obrigatorio: true, col: 'col-12' },
                        { chave: 'codigo', label: $t('Código') },
                        { chave: 'categoria', label: $t('Categoria') },
                        { chave: 'unidade', label: $t('Unidade'), obrigatorio: true },
                        { chave: 'stock_minimo', label: $t('Stock mínimo'), tipo: 'number', obrigatorio: true },
                    ]"
                    @alterado="carregarArtigos"
                />
            </div>
            <div class="col-xl-6">
                <RecursoCrud
                    ref="lista"
                    endpoint="/stock/movimentos"
                    :pesquisa="false"
                    :filtros="[{ chave: 'tipo', label: $t('Entradas e saídas'), opcoes: SENTIDOS }]"
                    :colunas="[
                        { chave: 'data', label: $t('Data'), formato: 'data' },
                        { chave: 'artigo', label: $t('Artigo'), valor: (m) => m.artigo?.nome },
                        { chave: 'tipo', label: $t('Tipo'), valor: (m) => `${rotulo(m.tipo)} · ${rotulo(m.motivo)}` },
                        { chave: 'quantidade', label: $t('Qtd.'), valor: (m) => `${m.tipo === 'saida' ? '−' : '+'}${Number(m.quantidade)}`, classe: 'text-end' },
                    ]"
                >
                    <template #topo>
                        <button class="btn btn-primary" :disabled="!artigos.length" @click="abrir('stock', null, { artigo_id: artigos[0]?.id, tipo: 'entrada', motivo: 'compra', quantidade: 1, data: hoje(), custo_unitario: null, documento: '', terceiro: '' })">
                            <Icon name="plus" :size="16" /> {{ $t('Movimento') }}
                        </button>
                    </template>
                </RecursoCrud>
            </div>
        </div>
    </template>

    <!-- Caixa e banco -->
    <template v-else-if="tab === 'caixa'">
        <div v-if="saldos" class="row g-3 mb-4">
            <div class="col-sm-6"><StatCard :label="$t('Saldo da caixa')" :value="formatMoeda(saldos.caixa)" icon="grade" tone="green" /></div>
            <div class="col-sm-6"><StatCard :label="$t('Saldo do banco')" :value="formatMoeda(saldos.banco)" icon="chart" /></div>
        </div>
        <RecursoCrud
            ref="lista"
            endpoint="/tesouraria/movimentos"
            :filtros="[{ chave: 'tipo', label: $t('Entradas e saídas'), opcoes: SENTIDOS }, { chave: 'conta', label: $t('Caixa e banco'), opcoes: opcoesDe(['caixa', 'banco']) }]"
            :colunas="[
                { chave: 'data', label: $t('Data'), formato: 'data' },
                { chave: 'descricao', label: $t('Descrição') },
                { chave: 'categoria', label: $t('Categoria'), valor: (m) => rotulo(m.categoria) },
                { chave: 'conta', label: $t('Conta'), valor: (m) => `${rotulo(m.conta)} · ${rotulo(m.metodo)}` },
                { chave: 'valor', label: $t('Valor'), valor: (m) => `${m.tipo === 'saida' ? '−' : '+'}${formatMoeda(m.valor)}`, classe: 'text-end' },
            ]"
        >
            <template #topo>
                <template v-if="auth.pode('tesouraria.gerir')">
                    <button class="btn btn-outline-success" @click="abrir('caixa', null, { tipo: 'entrada', categoria: 'doacoes', descricao: '', valor: null, data: hoje(), metodo: 'numerario', conta: 'caixa', documento: '' })">
                        <Icon name="plus" :size="16" /> {{ $t('Entrada') }}
                    </button>
                    <button class="btn btn-outline-danger" @click="abrir('caixa', null, { tipo: 'saida', categoria: 'material', descricao: '', valor: null, data: hoje(), metodo: 'numerario', conta: 'caixa', documento: '' })">
                        <Icon name="logout" :size="16" /> {{ $t('Saída') }}
                    </button>
                </template>
            </template>
        </RecursoCrud>
    </template>

    <Modal v-if="modal" :title="{ correspondencia: alvo ? $t('Editar {numero}', { numero: alvo.numero }) : $t('Registar correspondência'), despacho: $t('Despacho de {numero}', { numero: alvo?.numero }), stock: $t('Movimento de stock'), caixa: campos.tipo === 'entrada' ? $t('Entrada de dinheiro') : $t('Saída de dinheiro') }[modal]" size="lg" @close="modal = null">
        <form id="form-es" class="row g-3" @submit.prevent="guardar">
            <template v-if="modal === 'correspondencia'">
                <div class="col-md-4"><Field v-if="!alvo" v-model="campos.sentido" :label="$t('Sentido')" :options="SENTIDOS" required /></div>
                <div class="col-md-4"><Field v-model="campos.data" type="date" :label="$t('Data')" :error="errors.data" required /></div>
                <div class="col-md-4"><Field v-model="campos.tipo_documento" :label="$t('Tipo de documento')" :options="TIPOS_DOCUMENTO" required /></div>
                <div class="col-md-6"><Field v-model="campos.entidade_externa" :label="campos.sentido === 'entrada' ? $t('Remetente') : $t('Destinatário')" :error="errors.entidade_externa" required /></div>
                <div class="col-md-6"><Field v-model="campos.referencia_externa" :label="$t('Referência externa')" /></div>
                <div class="col-12"><Field v-model="campos.assunto" :label="$t('Assunto')" :error="errors.assunto" required /></div>
                <div class="col-md-4"><Field v-model="campos.prioridade" :label="$t('Prioridade')" :options="PRIORIDADES" required /></div>
                <div class="col-md-4"><Field v-model="campos.prazo" type="date" :label="$t('Prazo de resposta')" /></div>
                <div class="col-md-4"><Field v-if="alvo" v-model="campos.estado" :label="$t('Estado')" :options="ESTADOS_CORRESPONDENCIA" /></div>
                <div class="col-12">
                    <label class="form-label small fw-medium mb-1">{{ $t('Documento digitalizado (PDF, imagem ou Word)') }}</label>
                    <input type="file" class="form-control" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" @change="ficheiro = $event.target.files[0] ?? null" />
                    <div v-if="errors.ficheiro" class="text-xs text-danger mt-1">{{ errors.ficheiro }}</div>
                </div>
            </template>
            <template v-else-if="modal === 'despacho'">
                <p class="col-12 small mb-0">{{ alvo.assunto }} · {{ alvo.entidade_externa }}</p>
                <div class="col-12"><Field v-model="campos.despacho" type="textarea" :rows="4" :label="$t('Despacho')" :error="errors.despacho" required /></div>
                <div class="col-md-6"><Field v-model="campos.encaminhado_para_id" :label="$t('Encaminhar a')" :options="utilizadores" :vazio="$t('— Ninguém —')" /></div>
                <div class="col-md-6"><Field v-model="campos.estado" :label="$t('Estado')" :options="ESTADOS_CORRESPONDENCIA" required /></div>
            </template>
            <template v-else-if="modal === 'stock'">
                <div class="col-12"><Field v-model="campos.artigo_id" :label="$t('Artigo')" :options="artigos.map((a) => ({ value: a.id, label: `${a.nome} (${Number(a.quantidade)} ${a.unidade})` }))" required /></div>
                <div class="col-md-4"><Field v-model="campos.tipo" :label="$t('Tipo')" :options="SENTIDOS" required @update:model-value="(valor) => (campos.motivo = MOTIVOS[valor][0].value)" /></div>
                <div class="col-md-4"><Field v-model="campos.motivo" :label="$t('Motivo')" :options="MOTIVOS[campos.tipo]" :error="errors.motivo" required /></div>
                <div class="col-md-4"><Field v-model="campos.quantidade" type="number" :label="$t('Quantidade')" :error="errors.quantidade" required /></div>
                <div class="col-md-4"><Field v-model="campos.data" type="date" :label="$t('Data')" required /></div>
                <div class="col-md-4"><Field v-model="campos.custo_unitario" type="number" :label="$t('Custo unitário (MT)')" /></div>
                <div class="col-md-4"><Field v-model="campos.documento" :label="$t('Documento (factura, guia…)')" /></div>
                <div class="col-12"><Field v-model="campos.terceiro" :label="campos.tipo === 'entrada' ? $t('Fornecedor / doador') : $t('Requisitante / destino')" /></div>
            </template>
            <template v-else-if="modal === 'caixa'">
                <div class="col-md-6"><Field v-model="campos.categoria" :label="$t('Categoria')" :options="CATEGORIAS" :error="errors.categoria" required /></div>
                <div class="col-md-6"><Field v-model="campos.valor" type="number" :label="$t('Valor (MT)')" :error="errors.valor" required /></div>
                <div class="col-12"><Field v-model="campos.descricao" :label="$t('Descrição')" :error="errors.descricao" required /></div>
                <div class="col-md-4"><Field v-model="campos.data" type="date" :label="$t('Data')" required /></div>
                <div class="col-md-4"><Field v-model="campos.conta" :label="$t('Conta')" :options="opcoesDe(['caixa', 'banco'])" required /></div>
                <div class="col-md-4"><Field v-model="campos.metodo" :label="$t('Método')" :options="opcoesDe(saldos?.metodos ?? [])" required /></div>
                <div class="col-12"><Field v-model="campos.documento" :label="$t('Documento de suporte')" /></div>
                <p class="col-12 text-xs text-body-secondary mb-0">{{ $t('O movimento é lançado automaticamente na contabilidade.') }}</p>
            </template>
        </form>
        <template #footer>
            <button class="btn btn-outline-secondary" @click="modal = null">{{ $t('Cancelar') }}</button>
            <button class="btn btn-primary" form="form-es" :disabled="processing"><Spinner v-if="processing" /> {{ $t('Guardar') }}</button>
        </template>
    </Modal>
</template>
