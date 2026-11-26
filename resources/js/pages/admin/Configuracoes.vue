<script setup>
import { computed, onMounted, ref } from 'vue';
import api from '../../api';
import Field from '../../components/Field.vue';
import Loading from '../../components/Loading.vue';
import PageHeader from '../../components/PageHeader.vue';
import Spinner from '../../components/Spinner.vue';
import { useForm } from '../../composables/useForm';
import { t } from '../../i18n';
import { carregarOpcoes } from '../../session';
import { auth } from '../../stores/auth';

const carregado = ref(false);
const { campos, errors, processing, reset, submit } = useForm();
const origem = window.location.origin;

onMounted(async () => {
    const { data } = await api.get('/configuracoes');
    reset({
        ...data.data,
        trimestre_actual: Number(data.data.trimestre_actual),
        carga_lectiva_obrigatoria: Number(data.data.carga_lectiva_obrigatoria),
        rh_taxa_inss: Number(data.data.rh_taxa_inss),
        rh_taxa_irps: Number(data.data.rh_taxa_irps),
        rh_dias_mes: Number(data.data.rh_dias_mes),
    });
    carregado.value = true;
});

async function guardar() {
    if (await submit((dados) => api.put('/configuracoes', dados), t('Configurações guardadas.'))) {
        await carregarOpcoes();
    }
}

// A plataforma e as redes configuram a escola seleccionada no topo da página.
const subtitulo = computed(() =>
    auth.daEscola
        ? t('Dados e parâmetros próprios da sua escola.')
        : t('Configurações próprias de {nome}. Cada escola tem as suas.', { nome: auth.opcoes?.escola_actual?.nome ?? '' }),
);

const trimestres = computed(() => [1, 2, 3].map((n) => ({ value: n, label: t('{n}.º trimestre', { n }) })));
</script>

<template>
    <PageHeader :title="$t('Configurações da escola')" :subtitle="subtitulo" />

    <Loading v-if="!carregado" />
    <form v-else class="row g-4" @submit.prevent="guardar">
        <div class="col-lg-8">
            <div class="card card-body">
                <h2 class="h6 fw-semibold mb-3">{{ $t('Dados da escola') }}</h2>
                <div class="row g-3">
                    <div class="col-12"><Field v-model="campos.escola_nome" :label="$t('Nome da escola')" :error="errors.escola_nome" required /></div>
                    <div class="col-sm-6"><Field v-model="campos.escola_codigo" :label="$t('Código')" :error="errors.escola_codigo" /></div>
                    <div class="col-sm-6"><Field v-model="campos.escola_director" :label="$t('Director(a)')" :error="errors.escola_director" /></div>
                    <div class="col-sm-6"><Field v-model="campos.escola_tipo" :label="$t('Tipo de escola')" :placeholder="$t('Pública, Privada, Comunitária…')" :error="errors.escola_tipo" /></div>
                    <div class="col-sm-6"><Field v-model="campos.escola_nivel_ensino" :label="$t('Nível de ensino')" :error="errors.escola_nivel_ensino" :hint="$t('Actualizado automaticamente ao guardar em Ensino e classes.')" /></div>
                    <div class="col-sm-6"><Field v-model="campos.escola_endereco" :label="$t('Endereço')" :error="errors.escola_endereco" /></div>
                    <div class="col-sm-3"><Field v-model="campos.escola_contacto" :label="$t('Contacto')" :error="errors.escola_contacto" /></div>
                    <div class="col-sm-3"><Field v-model="campos.escola_email" type="email" :label="$t('Email')" :error="errors.escola_email" /></div>
                </div>
                <h2 class="h6 fw-semibold mt-4 mb-3">{{ $t('Localização administrativa') }}</h2>
                <div class="row g-3">
                    <div class="col-sm-4"><Field v-model="campos.escola_provincia" :label="$t('Província')" :error="errors.escola_provincia" /></div>
                    <div class="col-sm-4"><Field v-model="campos.escola_distrito" :label="$t('Distrito')" :error="errors.escola_distrito" /></div>
                    <div class="col-sm-4"><Field v-model="campos.escola_zip" :label="$t('ZIP (opcional)')" :error="errors.escola_zip" /></div>
                </div>
                <p class="text-xs text-body-secondary mt-3 mb-0">{{ $t('Estes dados aparecem também na página pública da escola.') }}</p>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card card-body d-grid gap-3">
                <h2 class="h6 fw-semibold mb-0">{{ $t('Parâmetros') }}</h2>
                <Field
                    v-model="campos.trimestre_actual"
                    :label="$t('Trimestre em curso')"
                    :options="trimestres"
                    :error="errors.trimestre_actual"
                    :hint="$t('Usado por omissão no lançamento de notas.')"
                    required
                />
                <Field
                    v-model="campos.carga_lectiva_obrigatoria"
                    type="number"
                    :label="$t('Carga lectiva obrigatória (tempos/semana)')"
                    :error="errors.carga_lectiva_obrigatoria"
                    :hint="$t('ESG: 25 tempos (Estatuto do Professor, art. 23.º). Acima disto contam como horas extraordinárias.')"
                    required
                />
                <h2 class="h6 fw-semibold mb-0 mt-2">{{ $t('Recursos humanos') }}</h2>
                <Field v-model="campos.rh_taxa_inss" type="number" :label="$t('INSS do trabalhador (%)')" :error="errors.rh_taxa_inss" />
                <Field v-model="campos.rh_taxa_irps" type="number" :label="$t('Retenção de IRPS (%)')" :error="errors.rh_taxa_irps" :hint="$t('Taxa única aplicada ao salário após o INSS.')" />
                <Field v-model="campos.rh_dias_mes" type="number" :label="$t('Dias do mês (desconto de faltas)')" :error="errors.rh_dias_mes" />
                <h2 class="h6 fw-semibold mb-0 mt-2">{{ $t('Avisos aos encarregados') }}</h2>
                <label class="form-check"><input v-model="campos.notificacoes_sms" type="checkbox" true-value="1" false-value="0" class="form-check-input" /> <span class="form-check-label small">{{ $t('Enviar também por SMS os avisos automáticos (documento pronto, pagamento, ocorrência, transferência)') }}</span></label>
                <h2 class="h6 fw-semibold mb-0 mt-2">{{ $t('Lembretes de dívida') }}</h2>
                <label class="form-check"><input v-model="campos.financas_lembretes" type="checkbox" true-value="1" false-value="0" class="form-check-input" /> <span class="form-check-label small">{{ $t('Enviar lembretes automáticos aos encarregados (uma vez por semana, por cobrança vencida)') }}</span></label>
                <div class="row g-2">
                    <div class="col-6"><Field v-model="campos.financas_lembretes_dias" type="number" :label="$t('Dias após o vencimento')" :error="errors.financas_lembretes_dias" /></div>
                    <div class="col-6"><Field v-model="campos.financas_lembretes_canal" :label="$t('Canal')" :options="[{ value: 'sms', label: 'SMS' }, { value: 'whatsapp', label: 'WhatsApp' }, { value: 'plataforma', label: $t('Plataforma') }]" :error="errors.financas_lembretes_canal" /></div>
                </div>
                <h2 class="h6 fw-semibold mb-0 mt-2">{{ $t('Pré-inscrição online') }}</h2>
                <label class="form-check"><input v-model="campos.inscricoes_abertas" type="checkbox" true-value="1" false-value="0" class="form-check-input" /> <span class="form-check-label small">{{ $t('Aceitar pré-inscrições na página pública da escola') }}</span></label>
                <Field v-model="campos.inscricoes_classes" :label="$t('Classes aceites')" :placeholder="'8,9,10'" :hint="$t('Vazio = todas as classes.')" :error="errors.inscricoes_classes" />
                <Field v-model="campos.inscricoes_vagas" :label="$t('Vagas por classe')" :placeholder="'8:40,9:35'" :hint="$t('Acima das vagas, os candidatos vão para a lista de espera.')" :error="errors.inscricoes_vagas" />
                <p v-if="campos.escola_codigo" class="text-xs mb-0">{{ $t('Endereço público') }}: <code>{{ origem }}/inscricao/{{ campos.escola_codigo }}</code></p>
                <p v-else class="text-xs text-body-secondary mb-0">{{ $t('Defina o código da escola para ter o endereço público de pré-inscrição.') }}</p>
                <p class="text-xs text-body-secondary mb-0">
                    {{ $t('Escala 0–20. MT = (2 × MACS + AT) ÷ 3; MFD = média das MT; arredondamento às unidades (Regulamento Geral de Avaliação, 2021).') }}
                </p>
            </div>
        </div>
        <div class="col-12">
            <button class="btn btn-primary" :disabled="processing"><Spinner v-if="processing" /> {{ $t('Guardar configurações') }}</button>
        </div>
    </form>
</template>
