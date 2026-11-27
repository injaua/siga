<script setup>
import { computed, onMounted, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import api, { baixar } from '../../api';
import EmptyState from '../../components/EmptyState.vue';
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
import { formatDate, formatMoeda, hoje, opcoesDe, rotulo } from '../../utils';

/**
 * Recursos humanos: funcionários, faltas, férias/dispensas/licenças, recrutamento e salários.
 */
const route = useRoute();
const router = useRouter();
const tabs = computed(() => [
    ...(auth.pode('funcionarios.ver', 'funcionarios.gerir') ? [{ value: 'funcionarios', label: t('Funcionários') }] : []),
    ...(auth.pode('rh.assiduidade') ? [{ value: 'faltas', label: t('Faltas') }, { value: 'ausencias', label: t('Férias e licenças') }] : []),
    ...(auth.pode('rh.recrutamento') ? [{ value: 'recrutamento', label: t('Recrutamento') }] : []),
    ...(auth.pode('rh.salarios') ? [{ value: 'salarios', label: t('Salários') }] : []),
]);
const tab = computed({
    get: () => (tabs.value.some((item) => item.value === route.query.tab) ? route.query.tab : tabs.value[0]?.value),
    set: (valor) => router.replace({ query: { tab: valor } }),
});

const funcionarios = ref([]);
const vagas = ref([]);
const processamentos = ref([]);
const processamento = ref(null);
const modal = ref(null);
const alvo = ref(null);
const cv = ref(null);
const listaRef = ref(null);
const { campos, errors, processing, reset, submit } = useForm();

const VINCULOS = opcoesDe(['efectivo', 'contratado', 'eventual', 'estagiario']);
const TIPOS_AUSENCIA = opcoesDe(['ferias', 'dispensa', 'licenca_doenca', 'licenca_maternidade', 'licenca_paternidade', 'luto', 'outra']);
const opcoesFuncionario = computed(() => funcionarios.value.map((f) => ({ value: f.id, label: `${f.nome} · ${f.cargo}` })));
const opcoesVaga = computed(() => vagas.value.map((v) => ({ value: v.id, label: v.titulo })));
const CORES = { pedida: 'text-bg-warning', aprovada: 'text-bg-success', rejeitada: 'text-bg-danger', cancelada: 'text-bg-secondary' };

/** Perfis de acesso que quem regista o funcionário lhe pode atribuir. */
const perfis = ref([]);
const opcoesPerfil = computed(() => perfis.value.map((perfil) => ({ value: perfil.value, label: perfil.grupo ? `${perfil.label} · ${perfil.grupo}` : perfil.label })));

async function carregarPerfis() {
    if (auth.pode('funcionarios.gerir')) {
        perfis.value = (await api.get('/rh/funcionarios/perfis').catch(() => ({ data: { data: [] } }))).data.data;
    }
}

/** A conta é criada com o perfil escolhido: o email e a senha só são pedidos quando ainda não há conta. */
const criaConta = (campos) => Boolean(campos.perfil_id) && !campos.tem_conta;
const semCampoAuxiliar = (dados, editando) => {
    const { tem_conta, ...resto } = dados;
    if (!resto.password) delete resto.password;
    // Sem alterações na conta mantêm-se todos os perfis que ela já tem.
    const perfilActual = editando?.user?.perfis?.[0]?.id ?? null;
    if (!resto.perfil_id || (resto.perfil_id === perfilActual && !resto.password)) delete resto.perfil_id;
    return resto;
};

async function carregarFuncionarios() {
    if (auth.pode('funcionarios.ver', 'funcionarios.gerir', 'rh.assiduidade')) {
        funcionarios.value = (await api.get('/rh/funcionarios', { params: { todos: 1 } }).catch(() => ({ data: { data: [] } }))).data.data;
    }
}

async function carregarVagas() {
    vagas.value = (await api.get('/rh/vagas', { params: { todos: 1 } })).data.data;
}

async function carregarProcessamentos() {
    processamentos.value = (await api.get('/rh/salarios')).data.data;
}

onMounted(() => {
    carregarFuncionarios();
    carregarPerfis();
    if (auth.pode('rh.recrutamento')) carregarVagas();
    if (auth.pode('rh.salarios')) carregarProcessamentos();
});

function abrir(tipo, item = null, valores = {}) {
    alvo.value = item;
    cv.value = null;
    reset(valores);
    modal.value = tipo;
}

async function guardar() {
    const pedidos = {
        ausencia: (dados) => api.post('/rh/ausencias', dados),
        decisao: (dados) => api.post(`/rh/ausencias/${alvo.value.id}/decisao`, dados),
        candidatura: (dados) => {
            const corpo = new FormData();
            Object.entries(dados).forEach(([chave, valor]) => valor !== null && valor !== '' && corpo.append(chave, valor));
            if (cv.value) corpo.append('cv', cv.value);
            return api.post('/rh/candidaturas', corpo);
        },
        estadoCandidatura: (dados) => api.put(`/rh/candidaturas/${alvo.value.id}`, dados),
        contratar: (dados) => api.post(`/rh/candidaturas/${alvo.value.id}/contratar`, dados),
        processar: (dados) => api.post('/rh/salarios', dados).then((resposta) => (processamento.value = resposta.data.data)),
    };
    const tipo = modal.value;
    if (await submit(pedidos[tipo], t('Registo guardado.'))) {
        modal.value = null;
        listaRef.value?.recarregar();
        if (tipo === 'contratar') carregarFuncionarios();
        if (tipo === 'processar') carregarProcessamentos();
    }
}

async function verProcessamento(item) {
    processamento.value = (await api.get(`/rh/salarios/${item.id}`)).data.data;
}

async function fechar() {
    if (await confirmar(t('Fechar os salários de {ref}? O total líquido sai do banco e o processamento deixa de poder ser alterado.', { ref: processamento.value.referencia }), () => api.post(`/rh/salarios/${processamento.value.id}/fechar`), t('Salários fechados.'))) {
        await verProcessamento(processamento.value);
        carregarProcessamentos();
    }
}
</script>

<template>
    <PageHeader :title="$t('Recursos humanos')" :subtitle="$t('Funcionários, assiduidade, férias, recrutamento e salários.')" />
    <Tabs v-if="tabs.length" v-model="tab" :tabs="tabs" />

    <RecursoCrud
        v-if="tab === 'funcionarios'"
        endpoint="/rh/funcionarios"
        :titulo="$t('funcionário')"
        :pode-gerir="auth.pode('funcionarios.gerir')"
        :padrao="{ tipo_vinculo: 'efectivo', estado: 'activo', data_admissao: hoje(), salario_base: 0, subsidios: 0 }"
        :filtros="[{ chave: 'estado', label: $t('Todos os estados'), opcoes: opcoesDe(['activo', 'suspenso', 'desligado']) }, { chave: 'tipo_vinculo', label: $t('Todos os vínculos'), opcoes: VINCULOS }]"
        :colunas="[
            { chave: 'nome', label: $t('Nome') },
            { chave: 'cargo', label: $t('Cargo') },
            { chave: 'departamento', label: $t('Departamento') },
            { chave: 'tipo_vinculo', label: $t('Vínculo'), valor: (f) => rotulo(f.tipo_vinculo) },
            { chave: 'data_admissao', label: $t('Admissão'), formato: 'data' },
            { chave: 'salario_base', label: $t('Salário base'), formato: 'moeda', classe: 'text-end' },
            { chave: 'estado', label: $t('Estado'), valor: (f) => rotulo(f.estado) },
            { chave: 'acesso', label: $t('Perfil de acesso'), valor: (f) => (f.user ? f.user.perfis?.map((p) => p.nome).join(', ') || f.user.email : '—') },
        ]"
        :campos="[
            { chave: 'nome', label: $t('Nome completo'), obrigatorio: true, col: 'col-md-8' },
            { chave: 'sexo', label: $t('Sexo'), tipo: 'select', opcoes: [{ value: 'M', label: $t('Masculino') }, { value: 'F', label: $t('Feminino') }], col: 'col-md-4' },
            { chave: 'bi', label: $t('BI'), col: 'col-md-4' },
            { chave: 'nuit', label: 'NUIT', col: 'col-md-4' },
            { chave: 'data_nascimento', label: $t('Data de nascimento'), tipo: 'date', col: 'col-md-4' },
            { chave: 'contacto', label: $t('Contacto') },
            { chave: 'email', label: $t('Email'), tipo: 'email', obrigatorio: criaConta },
            { chave: 'cargo', label: $t('Cargo'), obrigatorio: true },
            { chave: 'departamento', label: $t('Departamento') },
            { chave: 'tipo_vinculo', label: $t('Vínculo'), tipo: 'select', opcoes: VINCULOS, obrigatorio: true, col: 'col-md-4' },
            { chave: 'data_admissao', label: $t('Data de admissão'), tipo: 'date', obrigatorio: true, col: 'col-md-4' },
            { chave: 'data_saida', label: $t('Data de saída'), tipo: 'date', col: 'col-md-4' },
            { chave: 'salario_base', label: $t('Salário base (MT)'), tipo: 'number', obrigatorio: true, col: 'col-md-4' },
            { chave: 'subsidios', label: $t('Subsídios (MT)'), tipo: 'number', col: 'col-md-4' },
            { chave: 'estado', label: $t('Estado'), tipo: 'select', opcoes: opcoesDe(['activo', 'suspenso', 'desligado']), obrigatorio: true, col: 'col-md-4' },
            { chave: 'banco', label: $t('Banco') },
            { chave: 'nib', label: 'NIB' },
            { chave: 'tem_conta', inicial: (item) => Boolean(item?.user_id), visivel: () => false },
            { chave: 'perfil_id', label: $t('Perfil de acesso'), tipo: 'select', opcoes: opcoesPerfil, inicial: (item) => item?.user?.perfis?.[0]?.id ?? null, dica: $t('Com um perfil, o funcionário fica com conta de acesso (entra com o email e a senha).'), col: 'col-md-6' },
            { chave: 'password', label: $t('Senha inicial'), tipo: 'password', obrigatorio: criaConta, visivel: (campos) => Boolean(campos.perfil_id), dica: $t('Na edição, deixe em branco para manter a senha.'), col: 'col-md-6' },
        ]"
        :transformar="semCampoAuxiliar"
        @alterado="carregarFuncionarios"
    />

    <RecursoCrud
        v-else-if="tab === 'faltas'"
        endpoint="/rh/faltas"
        :titulo="$t('falta')"
        pode-gerir
        :padrao="{ data: hoje(), tipo: 'injustificada', dias: 1 }"
        :filtros="[{ chave: 'funcionario_id', label: $t('Todos os funcionários'), opcoes: opcoesFuncionario }, { chave: 'tipo', label: $t('Todos os tipos'), opcoes: opcoesDe(['justificada', 'injustificada']) }]"
        :colunas="[
            { chave: 'data', label: $t('Data'), formato: 'data' },
            { chave: 'funcionario', label: $t('Funcionário'), valor: (f) => f.funcionario?.nome },
            { chave: 'tipo', label: $t('Tipo'), valor: (f) => rotulo(f.tipo) },
            { chave: 'dias', label: $t('Dias'), valor: (f) => Number(f.dias) },
            { chave: 'motivo', label: $t('Motivo') },
        ]"
        :campos="[
            { chave: 'funcionario_id', label: $t('Funcionário'), tipo: 'select', opcoes: opcoesFuncionario, obrigatorio: true, col: 'col-12' },
            { chave: 'data', label: $t('Data'), tipo: 'date', obrigatorio: true, col: 'col-md-4' },
            { chave: 'tipo', label: $t('Tipo'), tipo: 'select', opcoes: opcoesDe(['justificada', 'injustificada']), obrigatorio: true, col: 'col-md-4' },
            { chave: 'dias', label: $t('Dias'), tipo: 'number', obrigatorio: true, col: 'col-md-4' },
            { chave: 'motivo', label: $t('Motivo'), col: 'col-12' },
        ]"
    >
        <template #topo><span class="small text-body-secondary">{{ $t('As faltas injustificadas descontam no salário.') }}</span></template>
    </RecursoCrud>

    <RecursoCrud
        v-else-if="tab === 'ausencias'"
        ref="listaRef"
        endpoint="/rh/ausencias"
        :pesquisa="false"
        :filtros="[{ chave: 'estado', label: $t('Todos os estados'), opcoes: opcoesDe(['pedida', 'aprovada', 'rejeitada', 'cancelada']) }, { chave: 'tipo', label: $t('Todos os tipos'), opcoes: TIPOS_AUSENCIA }]"
        :colunas="[
            { chave: 'funcionario', label: $t('Funcionário'), valor: (a) => a.funcionario?.nome },
            { chave: 'tipo', label: $t('Tipo'), valor: (a) => rotulo(a.tipo) },
            { chave: 'periodo', label: $t('Período'), valor: (a) => `${formatDate(a.inicio)} – ${formatDate(a.fim)}` },
            { chave: 'dias', label: $t('Dias úteis') },
            { chave: 'motivo', label: $t('Motivo') },
        ]"
    >
        <template #topo>
            <button class="btn btn-primary" @click="abrir('ausencia', null, { funcionario_id: null, tipo: 'ferias', inicio: hoje(), fim: hoje(), motivo: '', aprovar: true })"><Icon name="plus" :size="16" /> {{ $t('Registar') }}</button>
        </template>
        <template #accoes="{ item }">
            <span class="badge me-2" :class="CORES[item.estado]">{{ rotulo(item.estado) }}</span>
            <button v-if="item.estado === 'pedida'" class="btn btn-sm btn-outline-primary" @click="abrir('decisao', item, { aprovada: true, observacao: '' })">{{ $t('Decidir') }}</button>
        </template>
    </RecursoCrud>

    <div v-else-if="tab === 'recrutamento'" class="row g-4">
        <div class="col-xl-5">
            <RecursoCrud
                endpoint="/rh/vagas"
                :titulo="$t('vaga')"
                pode-gerir
                :padrao="{ estado: 'aberta', quantidade: 1 }"
                :colunas="[
                    { chave: 'titulo', label: $t('Vaga') },
                    { chave: 'estado', label: $t('Estado'), valor: (v) => rotulo(v.estado) },
                    { chave: 'candidaturas_count', label: $t('Candidatos') },
                ]"
                :campos="[
                    { chave: 'titulo', label: $t('Título'), obrigatorio: true, col: 'col-12' },
                    { chave: 'cargo', label: $t('Cargo'), obrigatorio: true },
                    { chave: 'quantidade', label: $t('Vagas'), tipo: 'number', obrigatorio: true, col: 'col-md-3' },
                    { chave: 'estado', label: $t('Estado'), tipo: 'select', opcoes: opcoesDe(['aberta', 'em_seleccao', 'fechada']), obrigatorio: true, col: 'col-md-3' },
                    { chave: 'data_limite', label: $t('Data limite'), tipo: 'date' },
                    { chave: 'descricao', label: $t('Descrição'), tipo: 'textarea', col: 'col-12' },
                    { chave: 'requisitos', label: $t('Requisitos'), tipo: 'textarea', col: 'col-12' },
                ]"
                @alterado="carregarVagas"
            />
        </div>
        <div class="col-xl-7">
            <RecursoCrud
                ref="listaRef"
                endpoint="/rh/candidaturas"
                :pesquisa="false"
                :filtros="[{ chave: 'vaga_id', label: $t('Todas as vagas'), opcoes: opcoesVaga }, { chave: 'estado', label: $t('Todos os estados'), opcoes: opcoesDe(['recebida', 'entrevista', 'aprovada', 'rejeitada', 'contratada']) }]"
                :colunas="[
                    { chave: 'nome', label: $t('Candidato') },
                    { chave: 'vaga', label: $t('Vaga'), valor: (c) => c.vaga?.titulo },
                    { chave: 'contacto', label: $t('Contacto') },
                    { chave: 'estado', label: $t('Estado'), valor: (c) => rotulo(c.estado) },
                ]"
            >
                <template #topo>
                    <button class="btn btn-primary" :disabled="!vagas.length" @click="abrir('candidatura', null, { vaga_id: vagas[0]?.id, nome: '', contacto: '', email: '', observacoes: '' })"><Icon name="plus" :size="16" /> {{ $t('Candidatura') }}</button>
                </template>
                <template #accoes="{ item }">
                    <button v-if="item.nome_original" class="btn btn-sm btn-light" :title="$t('Currículo')" @click="baixar(`/rh/candidaturas/${item.id}/cv`, item.nome_original)"><Icon name="download" :size="16" /></button>
                    <template v-if="item.estado !== 'contratada'">
                        <button class="btn btn-sm btn-light" :title="$t('Estado')" @click="abrir('estadoCandidatura', item, { estado: item.estado === 'rejeitada' ? 'rejeitada' : item.estado, observacoes: item.observacoes ?? '' })"><Icon name="edit" :size="16" /></button>
                        <button v-if="item.estado !== 'rejeitada'" class="btn btn-sm btn-outline-success" @click="abrir('contratar', item, { cargo: '', departamento: '', tipo_vinculo: 'contratado', data_admissao: hoje(), salario_base: null })">{{ $t('Contratar') }}</button>
                    </template>
                </template>
            </RecursoCrud>
        </div>
    </div>

    <div v-else-if="tab === 'salarios'" class="row g-4">
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header bg-surface d-flex flex-wrap align-items-center gap-2 py-3">
                    <h2 class="h6 fw-semibold mb-0 flex-grow-1">{{ $t('Processamentos') }}</h2>
                    <button class="btn btn-sm btn-primary" @click="abrir('processar', null, { referencia: hoje().slice(0, 7) })"><Icon name="plus" :size="14" /> {{ $t('Processar mês') }}</button>
                </div>
                <div class="list-group list-group-flush small">
                    <button v-for="item in processamentos" :key="item.id" class="list-group-item list-group-item-action d-flex justify-content-between" :class="{ active: processamento?.id === item.id }" @click="verProcessamento(item)">
                        <span>{{ item.referencia }} · {{ rotulo(item.estado) }}</span><span>{{ formatMoeda(item.total_liquido) }}</span>
                    </button>
                    <p v-if="!processamentos.length" class="text-body-secondary p-3 mb-0">{{ $t('Ainda não há processamentos.') }}</p>
                </div>
            </div>
        </div>
        <div class="col-lg-8">
            <div v-if="processamento" class="card">
                <div class="card-header bg-surface d-flex flex-wrap align-items-center gap-2 py-3">
                    <h2 class="h6 fw-semibold mb-0 flex-grow-1">{{ $t('Salários de {ref}', { ref: processamento.referencia }) }}</h2>
                    <template v-if="processamento.estado === 'rascunho'">
                        <button class="btn btn-sm btn-outline-secondary" @click="abrir('processar', null, { referencia: processamento.referencia })">{{ $t('Recalcular') }}</button>
                        <button class="btn btn-sm btn-success" @click="fechar">{{ $t('Fechar e pagar') }}</button>
                    </template>
                    <span v-else class="badge text-bg-success">{{ $t('Fechado') }}</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0 small">
                        <thead><tr><th>{{ $t('Funcionário') }}</th><th class="text-end">{{ $t('Base') }}</th><th class="text-end">{{ $t('Subsídios') }}</th><th class="text-end">{{ $t('Faltas') }}</th><th class="text-end">INSS</th><th class="text-end">IRPS</th><th class="text-end">{{ $t('Líquido') }}</th></tr></thead>
                        <tbody>
                            <tr v-for="recibo in processamento.recibos" :key="recibo.id">
                                <td>{{ recibo.funcionario?.nome }}<span class="d-block text-xxs text-body-secondary">{{ recibo.funcionario?.cargo }}</span></td>
                                <td class="text-end">{{ formatMoeda(recibo.salario_base) }}</td>
                                <td class="text-end">{{ formatMoeda(recibo.subsidios) }}</td>
                                <td class="text-end">{{ Number(recibo.dias_falta) ? `−${formatMoeda(recibo.desconto_faltas)} (${Number(recibo.dias_falta)} d)` : '—' }}</td>
                                <td class="text-end">{{ formatMoeda(recibo.inss) }}</td>
                                <td class="text-end">{{ formatMoeda(recibo.irps) }}</td>
                                <td class="text-end fw-semibold">{{ formatMoeda(recibo.liquido) }}</td>
                            </tr>
                        </tbody>
                        <tfoot><tr class="fw-semibold"><td>{{ $t('Total') }}</td><td colspan="5" class="text-end">{{ $t('Bruto') }} {{ formatMoeda(processamento.total_bruto) }}</td><td class="text-end">{{ formatMoeda(processamento.total_liquido) }}</td></tr></tfoot>
                    </table>
                    <EmptyState v-if="!processamento.recibos?.length" :message="$t('Sem funcionários activos neste mês.')" />
                </div>
            </div>
            <p v-else class="small text-body-secondary">{{ $t('Escolha ou processe um mês. As taxas de INSS e IRPS definem-se nas configurações da escola.') }}</p>
        </div>
    </div>

    <Modal v-if="modal" :title="{ ausencia: $t('Registar ausência'), decisao: $t('Decidir pedido'), candidatura: $t('Nova candidatura'), estadoCandidatura: $t('Estado da candidatura'), contratar: $t('Contratar {nome}', { nome: alvo?.nome }), processar: $t('Processar salários') }[modal]" @close="modal = null">
        <form id="form-rh" class="row g-3" @submit.prevent="guardar">
            <template v-if="modal === 'ausencia'">
                <div class="col-12"><Field v-model="campos.funcionario_id" :label="$t('Funcionário')" :options="opcoesFuncionario" :error="errors.funcionario_id" required /></div>
                <div class="col-md-4"><Field v-model="campos.tipo" :label="$t('Tipo')" :options="TIPOS_AUSENCIA" required /></div>
                <div class="col-md-4"><Field v-model="campos.inicio" type="date" :label="$t('Início')" :error="errors.inicio" required /></div>
                <div class="col-md-4"><Field v-model="campos.fim" type="date" :label="$t('Fim')" :error="errors.fim" required /></div>
                <div class="col-12"><Field v-model="campos.motivo" :label="$t('Motivo')" /></div>
                <label class="col-12 form-check ms-2"><input v-model="campos.aprovar" type="checkbox" class="form-check-input" /> <span class="form-check-label small">{{ $t('Registar já como aprovada') }}</span></label>
            </template>
            <template v-else-if="modal === 'decisao'">
                <p class="col-12 small mb-0">{{ alvo.funcionario?.nome }} · {{ rotulo(alvo.tipo) }} · {{ formatDate(alvo.inicio) }} – {{ formatDate(alvo.fim) }} ({{ alvo.dias }} {{ $t('dias úteis') }})</p>
                <div class="col-12"><Field v-model="campos.aprovada" :label="$t('Decisão')" :options="[{ value: true, label: $t('Aprovar') }, { value: false, label: $t('Rejeitar') }]" required /></div>
                <div class="col-12"><Field v-model="campos.observacao" :label="$t('Observação')" /></div>
            </template>
            <template v-else-if="modal === 'candidatura'">
                <div class="col-12"><Field v-model="campos.vaga_id" :label="$t('Vaga')" :options="opcoesVaga" required /></div>
                <div class="col-12"><Field v-model="campos.nome" :label="$t('Nome')" :error="errors.nome" required /></div>
                <div class="col-md-6"><Field v-model="campos.contacto" :label="$t('Contacto')" /></div>
                <div class="col-md-6"><Field v-model="campos.email" type="email" :label="$t('Email')" :error="errors.email" /></div>
                <div class="col-12">
                    <label class="form-label small fw-medium mb-1">{{ $t('Currículo (PDF ou Word)') }}</label>
                    <input type="file" class="form-control" accept=".pdf,.doc,.docx" @change="cv = $event.target.files[0] ?? null" />
                    <div v-if="errors.cv" class="text-xs text-danger mt-1">{{ errors.cv }}</div>
                </div>
                <div class="col-12"><Field v-model="campos.observacoes" type="textarea" :rows="2" :label="$t('Observações')" /></div>
            </template>
            <template v-else-if="modal === 'estadoCandidatura'">
                <div class="col-12"><Field v-model="campos.estado" :label="$t('Estado')" :options="opcoesDe(['recebida', 'entrevista', 'aprovada', 'rejeitada'])" required /></div>
                <div class="col-12"><Field v-model="campos.observacoes" type="textarea" :rows="3" :label="$t('Observações')" /></div>
            </template>
            <template v-else-if="modal === 'contratar'">
                <div class="col-md-6"><Field v-model="campos.cargo" :label="$t('Cargo')" :placeholder="alvo.vaga?.cargo" /></div>
                <div class="col-md-6"><Field v-model="campos.departamento" :label="$t('Departamento')" /></div>
                <div class="col-md-4"><Field v-model="campos.tipo_vinculo" :label="$t('Vínculo')" :options="VINCULOS" required /></div>
                <div class="col-md-4"><Field v-model="campos.data_admissao" type="date" :label="$t('Admissão')" required /></div>
                <div class="col-md-4"><Field v-model="campos.salario_base" type="number" :label="$t('Salário base (MT)')" :error="errors.salario_base" required /></div>
            </template>
            <template v-else-if="modal === 'processar'">
                <div class="col-12"><Field v-model="campos.referencia" type="month" :label="$t('Mês')" :error="errors.referencia" required /></div>
                <p class="col-12 text-xs text-body-secondary mb-0">{{ $t('Calcula o salário de cada funcionário activo, com o desconto das faltas injustificadas do mês, o INSS e o IRPS.') }}</p>
            </template>
        </form>
        <template #footer>
            <button class="btn btn-outline-secondary" @click="modal = null">{{ $t('Cancelar') }}</button>
            <button class="btn btn-primary" form="form-rh" :disabled="processing"><Spinner v-if="processing" /> {{ $t('Confirmar') }}</button>
        </template>
    </Modal>
</template>
