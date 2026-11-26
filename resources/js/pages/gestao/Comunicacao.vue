<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import api, { parseError } from '../../api';
import Field from '../../components/Field.vue';
import Icon from '../../components/Icon.vue';
import Modal from '../../components/Modal.vue';
import PageHeader from '../../components/PageHeader.vue';
import RecursoCrud from '../../components/RecursoCrud.vue';
import Spinner from '../../components/Spinner.vue';
import { useForm } from '../../composables/useForm';
import { t } from '../../i18n';
import { auth } from '../../stores/auth';
import { notify } from '../../stores/toast';
import { formatDataHora, rotulo } from '../../utils';

/**
 * Comunicação: envio por plataforma, email, SMS ou WhatsApp a turmas, perfis, funcionários,
 * pessoas ou números, com pré-visualização dos destinatários e estado da entrega.
 */
const PERMISSOES = { plataforma: 'comunicados.enviar', email: 'comunicados.enviar', sms: 'comunicacao.sms', whatsapp: 'comunicacao.whatsapp' };
const ROTULOS_CANAL = { plataforma: t('Plataforma (caixa de mensagens)'), email: 'Email', sms: 'SMS', whatsapp: 'WhatsApp' };
const disponiveis = ref({});
const turmas = ref([]);
const perfis = ref([]);
const previsao = ref(null);
const lista = ref(null);
const detalhe = ref(null);
const { campos, errors, processing, reset, submit } = useForm({
    canal: 'plataforma', assunto: '', mensagem: '', criterios: { tipo: 'turmas', publico: 'encarregados', turmas: [], perfis: [], contactos: '' },
});

const canais = computed(() => Object.keys(ROTULOS_CANAL).filter((canal) => auth.pode(PERMISSOES[canal]))
    .map((canal) => ({ value: canal, label: disponiveis.value[canal] === false ? `${ROTULOS_CANAL[canal]} — ${t('não configurado')}` : ROTULOS_CANAL[canal] })));
const TIPOS = [
    { value: 'turmas', label: t('Turmas') }, { value: 'perfis', label: t('Perfis') },
    { value: 'funcionarios', label: t('Todos os funcionários') }, { value: 'contactos', label: t('Números ou emails') },
];

onMounted(async () => {
    disponiveis.value = (await api.get('/comunicacoes/canais')).data.data;
    const [t1, t2] = await Promise.allSettled([api.get('/turmas'), api.get('/documentos/destinatarios')]);
    turmas.value = t1.status === 'fulfilled' ? t1.value.data.data.map((x) => ({ value: x.id, label: x.nome })) : [];
    perfis.value = t2.status === 'fulfilled' ? t2.value.data.data.perfis.map((x) => ({ value: x.id, label: x.nome })) : [];
});

watch(() => JSON.stringify([campos.canal, campos.criterios]), () => (previsao.value = null));

function alternar(chave, id) {
    const lista = campos.criterios[chave];
    campos.criterios[chave] = lista.includes(id) ? lista.filter((x) => x !== id) : [...lista, id];
}

function corpo() {
    const criterios = { tipo: campos.criterios.tipo };
    if (criterios.tipo === 'turmas') Object.assign(criterios, { turmas: campos.criterios.turmas, publico: campos.criterios.publico });
    if (criterios.tipo === 'perfis') criterios.perfis = campos.criterios.perfis;
    if (criterios.tipo === 'contactos') criterios.contactos = campos.criterios.contactos;
    return { canal: campos.canal, assunto: campos.assunto, mensagem: campos.mensagem, criterios };
}

async function preVisualizar() {
    try {
        previsao.value = (await api.post('/comunicacoes/previsao', corpo())).data.data;
    } catch (error) {
        errors.value = parseError(error).errors;
        notify(t('Verifique os campos assinalados.'), 'error');
    }
}

async function enviar() {
    if (await submit(() => api.post('/comunicacoes', corpo()), t('Comunicação enviada para a fila de envio.'))) {
        reset({ ...campos, assunto: '', mensagem: '' });
        previsao.value = null;
        lista.value?.recarregar();
    }
}

async function verDetalhe(item) {
    detalhe.value = (await api.get(`/comunicacoes/${item.id}`)).data.data;
}
</script>

<template>
    <PageHeader :title="$t('Comunicação')" :subtitle="$t('Mensagens por plataforma, email, SMS e WhatsApp.')" />
    <div class="row g-4">
        <div class="col-xl-5">
            <form class="card card-body d-grid gap-3" @submit.prevent="enviar">
                <h2 class="h6 fw-semibold mb-0">{{ $t('Nova comunicação') }}</h2>
                <Field v-model="campos.canal" :label="$t('Canal')" :options="canais" :error="errors.canal" required />
                <Field v-model="campos.criterios.tipo" :label="$t('Destinatários')" :options="TIPOS" required />
                <template v-if="campos.criterios.tipo === 'turmas'">
                    <Field v-model="campos.criterios.publico" :label="$t('Enviar a')" :options="[{ value: 'encarregados', label: $t('Encarregados') }, { value: 'alunos', label: $t('Alunos') }, { value: 'ambos', label: $t('Alunos e encarregados') }]" required />
                    <div class="border rounded p-2 d-flex flex-wrap gap-2">
                        <label v-for="turma in turmas" :key="turma.value" class="form-check small"><input type="checkbox" class="form-check-input" :checked="campos.criterios.turmas.includes(turma.value)" @change="alternar('turmas', turma.value)" /> {{ turma.label }}</label>
                    </div>
                </template>
                <div v-else-if="campos.criterios.tipo === 'perfis'" class="border rounded p-2 overflow-y-auto" style="max-height: 12rem">
                    <label v-for="perfil in perfis" :key="perfil.value" class="form-check small d-block"><input type="checkbox" class="form-check-input" :checked="campos.criterios.perfis.includes(perfil.value)" @change="alternar('perfis', perfil.value)" /> {{ perfil.label }}</label>
                </div>
                <Field v-else-if="campos.criterios.tipo === 'contactos'" v-model="campos.criterios.contactos" type="textarea" :rows="2" :label="$t('Números ou emails (separados por vírgula)')" :error="errors['criterios.contactos']" />
                <div v-if="errors.criterios || errors['criterios.turmas']" class="small text-danger">{{ errors.criterios ?? errors['criterios.turmas'] }}</div>
                <Field v-if="['email', 'plataforma'].includes(campos.canal)" v-model="campos.assunto" :label="$t('Assunto')" :error="errors.assunto" required />
                <Field v-model="campos.mensagem" type="textarea" :rows="5" :label="$t('Mensagem')" :error="errors.mensagem" :hint="campos.canal === 'sms' ? $t('{n} caracteres (até 480).', { n: campos.mensagem.length }) : ''" required />
                <div v-if="previsao" class="alert alert-light border small py-2 mb-0">
                    {{ $t('{n} destinatários.', { n: previsao.total }) }} <span class="text-body-secondary">{{ previsao.amostra.join(', ') }}{{ previsao.total > previsao.amostra.length ? '…' : '' }}</span>
                </div>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-outline-secondary" @click="preVisualizar">{{ $t('Ver destinatários') }}</button>
                    <button class="btn btn-primary ms-auto" :disabled="processing"><Spinner v-if="processing" /><Icon v-else name="mail" :size="16" /> {{ $t('Enviar') }}</button>
                </div>
            </form>
        </div>
        <div class="col-xl-7">
            <RecursoCrud
                ref="lista"
                endpoint="/comunicacoes"
                :filtros="[{ chave: 'canal', label: $t('Todos os canais'), opcoes: Object.entries(ROTULOS_CANAL).map(([value, label]) => ({ value, label })) }]"
                :colunas="[
                    { chave: 'created_at', label: $t('Data'), formato: 'datahora' },
                    { chave: 'canal', label: $t('Canal'), valor: (c) => rotulo(c.canal) },
                    { chave: 'assunto', label: $t('Assunto'), valor: (c) => c.assunto || c.mensagem.slice(0, 60) },
                    { chave: 'entrega', label: $t('Entrega'), valor: (c) => `${c.enviados}/${c.total}${c.falhados ? ` (${c.falhados} ${t('falhas')})` : ''}` },
                    { chave: 'estado', label: $t('Estado'), valor: (c) => rotulo(c.estado) },
                ]"
            >
                <template #accoes="{ item }">
                    <button class="btn btn-sm btn-light" :title="$t('Detalhes')" @click="verDetalhe(item)"><Icon name="eye" :size="16" /></button>
                </template>
            </RecursoCrud>
        </div>
    </div>

    <Modal v-if="detalhe" :title="detalhe.assunto || rotulo(detalhe.canal)" size="lg" @close="detalhe = null">
        <p class="small" style="white-space: pre-wrap">{{ detalhe.mensagem }}</p>
        <div class="table-responsive" style="max-height: 20rem">
            <table class="table table-sm small mb-0">
                <thead><tr><th>{{ $t('Destinatário') }}</th><th>{{ $t('Contacto') }}</th><th>{{ $t('Estado') }}</th><th>{{ $t('Lida') }}</th></tr></thead>
                <tbody>
                    <tr v-for="d in detalhe.destinatarios" :key="d.id">
                        <td>{{ d.nome }}</td><td>{{ d.contacto ?? '—' }}</td>
                        <td>{{ rotulo(d.estado) }}<span v-if="d.erro" class="d-block text-danger text-xxs">{{ d.erro }}</span></td>
                        <td>{{ d.lido_em ? formatDataHora(d.lido_em) : '—' }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </Modal>
</template>
