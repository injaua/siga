<script setup>
import { computed, onMounted, ref } from 'vue';
import { useRoute } from 'vue-router';
import api, { parseError } from '../../api';
import Field from '../../components/Field.vue';
import Icon from '../../components/Icon.vue';
import Loading from '../../components/Loading.vue';
import PageHeader from '../../components/PageHeader.vue';
import Spinner from '../../components/Spinner.vue';
import { t } from '../../i18n';
import { notify } from '../../stores/toast';

/**
 * Integrações da escola ou rede: provedor de IA (qualquer provedor), SMS e WhatsApp. As chaves
 * ficam cifradas e nunca são mostradas; deixar o campo vazio mantém a chave guardada.
 */
const route = useRoute();
const entidadeId = computed(() => Number(route.query.entidade_id) || null);

const DRIVERS = {
    anthropic: { label: 'Anthropic (Claude)', credenciais: ['api_key'], opcoes: ['modelo', 'url'], modelo: 'claude-opus-5-5' },
    openai: { label: t('Compatível com OpenAI (OpenAI, Groq, Mistral, DeepSeek, OpenRouter, Ollama…)'), credenciais: ['api_key'], opcoes: ['modelo', 'url'], modelo: 'gpt-4o-mini' },
    gemini: { label: 'Google Gemini', credenciais: ['api_key'], opcoes: ['modelo'], modelo: 'gemini-2.0-flash' },
    simulado: { label: t('Simulado (demonstração, sem custos)'), credenciais: [], opcoes: [] },
    twilio: { label: 'Twilio', credenciais: ['conta_sid', 'token'], opcoes: ['remetente'] },
    http: { label: t('Gateway HTTP genérico'), credenciais: ['token'], opcoes: ['url', 'remetente'] },
    meta: { label: 'Meta WhatsApp Cloud API', credenciais: ['token', 'numero_id'], opcoes: [] },
    registo: { label: t('Registo (escreve no log, sem envio real)'), credenciais: [], opcoes: [] },
};
// Pagamentos: os mesmos nomes de driver têm campos próprios.
const DRIVERS_PAGAMENTO = {
    mpesa: { label: 'M-Pesa (Vodacom, API C2B)', credenciais: ['chave_api', 'chave_publica', 'codigo_servico'], opcoes: ['url', 'origem'] },
    http: { label: t('Agregador de pagamentos (e-Mola)'), credenciais: ['token', 'segredo_webhook'], opcoes: ['url'] },
    simulado: { label: t('Simulado (demonstração, confirma de imediato)'), credenciais: [], opcoes: [] },
};
function driverDe(tipo, driver) {
    return (['mpesa', 'emola'].includes(tipo) ? DRIVERS_PAGAMENTO[driver] : DRIVERS[driver]) ?? { label: driver, credenciais: [], opcoes: [] };
}
const ROTULOS = {
    chave_api: t('Chave da API'), chave_publica: t('Chave pública (portal do M-Pesa)'), codigo_servico: t('Código do serviço (ServiceProviderCode)'),
    segredo_webhook: t('Segredo das notificações (cabeçalho X-Siga-Token)'), origem: t('Origem (cabeçalho Origin)'),
    api_key: t('Chave de API'), conta_sid: 'Account SID', token: t('Token de acesso'), numero_id: t('ID do número (Phone number ID)'),
    modelo: t('Modelo'), url: t('URL base da API'), remetente: t('Remetente (número ou nome)'),
};
const TIPOS = { ia: t('Inteligência artificial'), sms: 'SMS', whatsapp: 'WhatsApp', mpesa: t('Pagamentos M-Pesa'), emola: t('Pagamentos e-Mola') };
const FUNCIONALIDADES = [
    ['assistente', t('Perguntas ao assistente')], ['redaccao', t('Redacção de textos')], ['planificacao', t('Planificação de aulas')],
    ['analise', t('Análise de turmas')], ['insights', t('Insights para a direcção')], ['aprendizagem', t('Acompanhamento do aluno')],
];

const dados = ref(null);
const formularios = ref({});
const erros = ref({});
const guardando = ref(null);
const teste = ref(null);

function formulario(integracao) {
    return {
        activo: integracao.activo,
        driver: integracao.driver,
        credenciais: {},
        opcoes: {
            modelo: integracao.opcoes.modelo ?? '',
            url: integracao.opcoes.url ?? '',
            remetente: integracao.opcoes.remetente ?? '',
            origem: integracao.opcoes.origem ?? '',
            max_tokens: integracao.opcoes.max_tokens ?? null,
            funcionalidades: integracao.opcoes.funcionalidades ?? FUNCIONALIDADES.map(([valor]) => valor),
        },
    };
}

async function carregar() {
    dados.value = (await api.get('/integracoes', { params: { entidade_id: entidadeId.value ?? undefined } })).data.data;
    formularios.value = Object.fromEntries(dados.value.integracoes.map((integracao) => [integracao.tipo, formulario(integracao)]));
}

onMounted(carregar);

function corpo(tipo) {
    const form = formularios.value[tipo];
    const opcoes = Object.fromEntries(Object.entries(form.opcoes).filter(([, valor]) => valor !== '' && valor !== null));
    if (tipo !== 'ia') delete opcoes.funcionalidades;
    return { entidade_id: entidadeId.value ?? undefined, activo: form.activo, driver: form.driver || null, credenciais: form.credenciais, opcoes };
}

async function guardar(tipo) {
    guardando.value = tipo;
    erros.value = {};
    try {
        const resposta = (await api.put(`/integracoes/${tipo}`, corpo(tipo))).data.data;
        dados.value.integracoes = dados.value.integracoes.map((item) => (item.tipo === tipo ? resposta : item));
        formularios.value[tipo] = formulario(resposta);
        notify(t('Integração guardada.'));
    } catch (error) {
        erros.value = parseError(error).errors;
        notify(parseError(error).message, 'error');
    } finally {
        guardando.value = null;
    }
}

async function testar() {
    teste.value = { aEnviar: true };
    try {
        teste.value = (await api.post('/integracoes/ia/testar', corpo('ia'))).data.data;
    } catch (error) {
        teste.value = { ok: false, mensagem: parseError(error).message };
    }
}

function alternarFuncionalidade(valor) {
    const lista = formularios.value.ia.opcoes.funcionalidades;
    formularios.value.ia.opcoes.funcionalidades = lista.includes(valor) ? lista.filter((item) => item !== valor) : [...lista, valor];
}
</script>

<template>
    <PageHeader :title="$t('Integrações')" :subtitle="dados ? $t('Provedores de IA, SMS e WhatsApp de {nome}.', { nome: dados.entidade.nome }) : ''" />

    <Loading v-if="!dados" />
    <div v-else class="row g-4">
        <div v-for="integracao in dados.integracoes" :key="integracao.tipo" class="col-xl-4 col-lg-6">
            <form class="card h-100" @submit.prevent="guardar(integracao.tipo)">
                <div class="card-header bg-surface d-flex align-items-center gap-2 py-3">
                    <h2 class="h6 fw-semibold mb-0 flex-grow-1">{{ TIPOS[integracao.tipo] }}</h2>
                    <span class="badge" :class="integracao.em_uso ? 'text-bg-success' : 'text-bg-light border'">{{ integracao.em_uso ? $t('Em uso') : $t('Inactiva') }}</span>
                </div>
                <div class="card-body d-grid gap-3 align-content-start">
                    <label class="form-check form-switch mb-0">
                        <input v-model="formularios[integracao.tipo].activo" type="checkbox" class="form-check-input" />
                        <span class="form-check-label small fw-medium">{{ dados.entidade.nivel === 'rede' ? $t('Disponibilizar às escolas da rede') : $t('Activar nesta escola') }}</span>
                    </label>
                    <p v-if="integracao.rede_disponibiliza" class="small alert alert-light border py-2 mb-0">
                        <Icon name="info" :size="14" /> {{ $t('A rede disponibiliza um provedor. Deixe o provedor vazio para o usar (a escola só precisa de activar).') }}
                    </p>
                    <Field
                        v-model="formularios[integracao.tipo].driver"
                        :label="$t('Provedor')"
                        :options="integracao.drivers.map((driver) => ({ value: driver, label: driverDe(integracao.tipo, driver).label }))"
                        :vazio="integracao.rede_disponibiliza ? $t('— Usar o da rede —') : $t('— Nenhum —')"
                        :error="erros.driver"
                    />
                    <template v-if="formularios[integracao.tipo].driver">
                        <div v-for="chave in driverDe(integracao.tipo, formularios[integracao.tipo].driver).credenciais" :key="chave">
                            <Field
                                v-model="formularios[integracao.tipo].credenciais[chave]"
                                type="password"
                                :label="ROTULOS[chave]"
                                :placeholder="integracao.credenciais_definidas.includes(chave) ? $t('•••••• (guardada — deixe vazio para manter)') : ''"
                            />
                        </div>
                        <div v-for="chave in driverDe(integracao.tipo, formularios[integracao.tipo].driver).opcoes" :key="chave">
                            <Field
                                v-model="formularios[integracao.tipo].opcoes[chave]"
                                :label="ROTULOS[chave]"
                                :placeholder="chave === 'modelo' ? driverDe(integracao.tipo, formularios[integracao.tipo].driver).modelo : chave === 'url' ? 'https://…' : ''"
                                :error="erros[`opcoes.${chave}`]"
                            />
                        </div>
                    </template>
                    <div v-if="integracao.tipo === 'ia'">
                        <p class="form-label small fw-medium mb-1">{{ $t('Funcionalidades activas na escola') }}</p>
                        <label v-for="[valor, nome] in FUNCIONALIDADES" :key="valor" class="form-check small mb-1">
                            <input type="checkbox" class="form-check-input" :checked="formularios.ia.opcoes.funcionalidades.includes(valor)" @change="alternarFuncionalidade(valor)" />
                            <span class="form-check-label">{{ nome }}</span>
                        </label>
                    </div>
                    <div v-if="integracao.tipo === 'ia' && teste" class="small alert py-2 mb-0" :class="teste.aEnviar ? 'alert-light' : teste.ok ? 'alert-success' : 'alert-danger'">
                        <Spinner v-if="teste.aEnviar" />
                        <template v-else>{{ teste.ok ? $t('Ligação bem-sucedida ({modelo}).', { modelo: teste.modelo }) : teste.mensagem }}</template>
                    </div>
                </div>
                <div class="card-footer bg-surface d-flex gap-2">
                    <button v-if="integracao.tipo === 'ia' && integracao.driver" type="button" class="btn btn-outline-secondary" @click="testar">{{ $t('Testar ligação') }}</button>
                    <button class="btn btn-primary ms-auto" :disabled="guardando === integracao.tipo"><Spinner v-if="guardando === integracao.tipo" /> {{ $t('Guardar') }}</button>
                </div>
            </form>
        </div>
    </div>
</template>
