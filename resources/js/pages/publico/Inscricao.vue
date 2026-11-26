<script setup>
import { onMounted, ref } from 'vue';
import { useRoute } from 'vue-router';
import api, { parseError } from '../../api';
import Field from '../../components/Field.vue';
import Icon from '../../components/Icon.vue';
import Loading from '../../components/Loading.vue';
import Spinner from '../../components/Spinner.vue';
import { t } from '../../i18n';
import { notify } from '../../stores/toast';
import PaginaPublica from './PaginaPublica.vue';

/**
 * Pré-inscrição online na escola (página pública), com os documentos do candidato.
 */
const route = useRoute();
const escola = ref(null);
const erroEscola = ref(null);
const campos = ref({ nome: '', data_nascimento: '', sexo: '', bi: '', naturalidade: '', morada: '', classe: null, turno: '', escola_anterior: '', encarregado_nome: '', encarregado_contacto: '', encarregado_email: '', observacoes: '' });
const documentos = ref([]);
const errors = ref({});
const aEnviar = ref(false);
const enviada = ref(null);

onMounted(async () => {
    try {
        escola.value = (await api.get(`/publico/inscricoes/${route.params.escola}`)).data.data;
    } catch (e) {
        erroEscola.value = parseError(e).message;
    }
});

async function enviar() {
    aEnviar.value = true;
    errors.value = {};
    const dados = new FormData();
    Object.entries(campos.value).forEach(([chave, valor]) => valor !== null && valor !== '' && dados.append(chave, valor));
    documentos.value.forEach((ficheiro) => dados.append('documentos[]', ficheiro));
    try {
        enviada.value = (await api.post(`/publico/inscricoes/${route.params.escola}`, dados)).data.data;
    } catch (e) {
        const { message, errors: erros } = parseError(e);
        errors.value = erros;
        notify(Object.keys(erros).length ? t('Verifique os campos assinalados.') : message, 'error');
    } finally {
        aEnviar.value = false;
    }
}
</script>

<template>
    <PaginaPublica :titulo="escola ? $t('Pré-inscrição: {escola}', { escola: escola.nome }) : $t('Pré-inscrição')">
        <div v-if="erroEscola" class="alert alert-danger">{{ erroEscola }}</div>
        <Loading v-else-if="!escola" />
        <div v-else-if="enviada" class="card card-body">
            <p class="text-success fw-semibold d-flex gap-2 align-items-center"><Icon name="success" :size="22" /> {{ $t('Pré-inscrição recebida.') }}</p>
            <p class="mb-1">{{ $t('Número') }}: <strong>{{ enviada.numero }}</strong></p>
            <p>{{ $t('Código de acompanhamento') }}: <strong class="fs-5">{{ enviada.codigo }}</strong></p>
            <p class="small text-body-secondary">{{ $t('Guarde este código: é com ele que acompanha a decisão da escola.') }}</p>
            <RouterLink class="btn btn-outline-primary align-self-start" :to="{ name: 'acompanhar-inscricao', params: { codigo: enviada.codigo } }">{{ $t('Acompanhar a pré-inscrição') }}</RouterLink>
        </div>
        <div v-else-if="!escola.abertas" class="alert alert-light border">{{ $t('As pré-inscrições desta escola estão fechadas de momento.') }}</div>
        <form v-else class="card card-body row g-3 mx-0" @submit.prevent="enviar">
            <h2 class="h6 fw-semibold col-12 mb-0">{{ $t('Candidato') }}</h2>
            <div class="col-md-8"><Field v-model="campos.nome" :label="$t('Nome completo')" :error="errors.nome" required /></div>
            <div class="col-md-4"><Field v-model="campos.data_nascimento" type="date" :label="$t('Data de nascimento')" :error="errors.data_nascimento" required /></div>
            <div class="col-md-4"><Field v-model="campos.sexo" :label="$t('Sexo')" :options="[{ value: 'F', label: $t('Feminino') }, { value: 'M', label: $t('Masculino') }]" :error="errors.sexo" required /></div>
            <div class="col-md-4"><Field v-model="campos.bi" :label="$t('BI / cédula')" :error="errors.bi" /></div>
            <div class="col-md-4"><Field v-model="campos.naturalidade" :label="$t('Naturalidade')" :error="errors.naturalidade" /></div>
            <div class="col-md-4"><Field v-model="campos.classe" :label="$t('Classe pretendida')" :options="escola.classes.map((c) => ({ value: c, label: `${c}.ª` }))" :error="errors.classe" required /></div>
            <div class="col-md-4"><Field v-model="campos.turno" :label="$t('Turno preferido')" :options="[{ value: 'manha', label: $t('Manhã') }, { value: 'tarde', label: $t('Tarde') }, { value: 'noite', label: $t('Noite') }]" :error="errors.turno" /></div>
            <div class="col-md-4"><Field v-model="campos.escola_anterior" :label="$t('Escola anterior')" :error="errors.escola_anterior" /></div>
            <div class="col-12"><Field v-model="campos.morada" :label="$t('Morada')" :error="errors.morada" /></div>
            <h2 class="h6 fw-semibold col-12 mb-0 mt-3">{{ $t('Encarregado de educação') }}</h2>
            <div class="col-md-6"><Field v-model="campos.encarregado_nome" :label="$t('Nome')" :error="errors.encarregado_nome" required /></div>
            <div class="col-md-3"><Field v-model="campos.encarregado_contacto" :label="$t('Telefone')" :error="errors.encarregado_contacto" required /></div>
            <div class="col-md-3"><Field v-model="campos.encarregado_email" type="email" :label="$t('Email')" :error="errors.encarregado_email" /></div>
            <div class="col-12">
                <label class="form-label small">{{ $t('Documentos (cédula, certificado, fotografia — PDF ou imagem, até 5 MB cada)') }}</label>
                <input type="file" class="form-control" multiple accept=".pdf,.jpg,.jpeg,.png" @change="documentos = [...$event.target.files].slice(0, 5)" />
                <div v-if="errors.documentos || Object.keys(errors).some((k) => k.startsWith('documentos.'))" class="small text-danger mt-1">{{ errors.documentos ?? Object.entries(errors).find(([k]) => k.startsWith('documentos.'))[1] }}</div>
            </div>
            <div class="col-12"><Field v-model="campos.observacoes" type="textarea" :rows="3" :label="$t('Observações')" :error="errors.observacoes" /></div>
            <div class="col-12"><button class="btn btn-primary" :disabled="aEnviar"><Spinner v-if="aEnviar" /> {{ $t('Enviar pré-inscrição') }}</button></div>
        </form>
    </PaginaPublica>
</template>
