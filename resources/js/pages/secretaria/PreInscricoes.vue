<script setup>
import { ref } from 'vue';
import api, { download } from '../../api';
import Field from '../../components/Field.vue';
import Modal from '../../components/Modal.vue';
import PageHeader from '../../components/PageHeader.vue';
import RecursoCrud from '../../components/RecursoCrud.vue';
import Spinner from '../../components/Spinner.vue';
import { useForm } from '../../composables/useForm';
import { t } from '../../i18n';
import { auth } from '../../stores/auth';
import { opcoesClasse } from '../../ensino';
import { formatDate, opcoesDe, rotulo } from '../../utils';

/**
 * Pré-inscrições recebidas pela página pública: análise, admissão (dentro das vagas), lista de
 * espera, rejeição e matrícula.
 */
const ESTADOS = ['submetida', 'em_analise', 'admitida', 'lista_espera', 'rejeitada', 'matriculada'];
const lista = ref(null);
const location = window.location;
const alvo = ref(null);
const turmas = ref([]);
const { campos, errors, processing, reset, submit } = useForm();

async function abrir(item) {
    alvo.value = (await api.get(`/pre-inscricoes/${item.id}`)).data.data;
    reset({ estado: alvo.value.estado === 'submetida' ? 'em_analise' : alvo.value.estado, notas_internas: alvo.value.notas_internas ?? '', turma_id: null, email: '' });
    if (alvo.value.estado === 'admitida') {
        turmas.value = (await api.get('/turmas', { params: { todos: 1 } }).catch(() => ({ data: { data: [] } }))).data.data
            .filter((x) => Number(x.classe) === Number(alvo.value.classe)).map((x) => ({ value: x.id, label: `${x.nome} (${x.turno ?? ''})` }));
    }
}

async function decidir() {
    if (await submit((dados) => api.put(`/pre-inscricoes/${alvo.value.id}`, { estado: dados.estado, notas_internas: dados.notas_internas }), t('Decisão registada.'))) {
        alvo.value = null;
        lista.value?.recarregar();
    }
}

async function matricular() {
    if (await submit((dados) => api.post(`/pre-inscricoes/${alvo.value.id}/matricular`, { turma_id: dados.turma_id, email: dados.email || null }), t('Aluno matriculado.'))) {
        alvo.value = null;
        lista.value?.recarregar();
    }
}
</script>

<template>
    <PageHeader :title="$t('Pré-inscrições')" :subtitle="$t('Candidaturas recebidas pela página pública da escola.')" />
    <p v-if="auth.user?.entidade?.codigo" class="small">{{ $t('Página pública') }}: <code>{{ `${location.origin}/inscricao/${auth.user.entidade.codigo}` }}</code></p>
    <RecursoCrud
        ref="lista"
        endpoint="/pre-inscricoes"
        :titulo="$t('pré-inscrições')"
        :filtros="[{ chave: 'estado', label: $t('Estado'), opcoes: opcoesDe(ESTADOS) }, { chave: 'classe', label: $t('Classe'), opcoes: opcoesClasse() }]"
        :colunas="[
            { chave: 'numero', label: 'N.º' },
            { chave: 'nome', label: $t('Candidato') },
            { chave: 'classe', label: $t('Classe'), valor: (p) => `${p.classe}.ª` },
            { chave: 'data_nascimento', label: $t('Nascimento'), formato: 'data' },
            { chave: 'encarregado_contacto', label: $t('Contacto') },
            { chave: 'documentos_count', label: $t('Documentos') },
            { chave: 'created_at', label: $t('Recebida'), formato: 'data' },
            { chave: 'estado', label: $t('Estado'), valor: (p) => rotulo(p.estado) },
        ]"
    >
        <template #accoes="{ item }">
            <button class="btn btn-sm btn-outline-primary" @click="abrir(item)">{{ $t('Abrir') }}</button>
        </template>
    </RecursoCrud>

    <Modal v-if="alvo" :title="`${alvo.numero} · ${alvo.nome}`" size="lg" @close="alvo = null">
        <dl class="row small">
            <dt class="col-sm-3">{{ $t('Nascimento') }}</dt><dd class="col-sm-3">{{ formatDate(alvo.data_nascimento) }} ({{ alvo.sexo }})</dd>
            <dt class="col-sm-3">{{ $t('Classe / turno') }}</dt><dd class="col-sm-3">{{ alvo.classe }}.ª · {{ alvo.turno ?? '—' }}</dd>
            <dt class="col-sm-3">{{ $t('BI') }}</dt><dd class="col-sm-3">{{ alvo.bi ?? '—' }}</dd>
            <dt class="col-sm-3">{{ $t('Escola anterior') }}</dt><dd class="col-sm-3">{{ alvo.escola_anterior ?? '—' }}</dd>
            <dt class="col-sm-3">{{ $t('Encarregado') }}</dt><dd class="col-sm-9">{{ alvo.encarregado_nome }} · {{ alvo.encarregado_contacto }} {{ alvo.encarregado_email ?? '' }}</dd>
            <dt class="col-sm-3">{{ $t('Morada') }}</dt><dd class="col-sm-9">{{ alvo.morada ?? '—' }}</dd>
            <dt v-if="alvo.observacoes" class="col-sm-3">{{ $t('Observações') }}</dt><dd v-if="alvo.observacoes" class="col-sm-9">{{ alvo.observacoes }}</dd>
            <dt v-if="alvo.posicao_lista_espera" class="col-sm-3">{{ $t('Lista de espera') }}</dt><dd v-if="alvo.posicao_lista_espera" class="col-sm-9">{{ alvo.posicao_lista_espera }}.ª</dd>
        </dl>
        <div v-if="alvo.documentos?.length" class="mb-3">
            <button v-for="d in alvo.documentos" :key="d.id" class="btn btn-sm btn-light me-2 mb-1" @click="download(`/api/v1/pre-inscricoes/${alvo.id}/documentos/${d.id}`, d.nome)">{{ d.nome }}</button>
        </div>
        <form v-if="alvo.estado !== 'matriculada'" id="form-pre" class="d-grid gap-3" @submit.prevent="alvo.estado === 'admitida' && campos.turma_id ? matricular() : decidir()">
            <div class="row g-3">
                <div class="col-md-5"><Field v-model="campos.estado" :label="$t('Decisão')" :options="opcoesDe(['em_analise', 'admitida', 'lista_espera', 'rejeitada'])" :error="errors.estado" /></div>
                <div class="col-md-7"><Field v-model="campos.notas_internas" :label="$t('Notas internas')" :error="errors.notas_internas" /></div>
            </div>
            <div v-if="alvo.estado === 'admitida'" class="row g-3 border-top pt-3">
                <p class="small mb-0">{{ $t('Para matricular, escolha a turma (cria a conta do aluno):') }}</p>
                <div class="col-md-6"><Field v-model="campos.turma_id" :label="$t('Turma')" :options="turmas" :error="errors.turma_id" /></div>
                <div class="col-md-6"><Field v-model="campos.email" type="email" :label="$t('Email do aluno (opcional)')" :error="errors.email" /></div>
            </div>
            <p class="text-xs text-body-secondary mb-0">{{ $t('Ao admitir sem vaga na classe, o candidato vai automaticamente para a lista de espera.') }}</p>
        </form>
        <template #footer>
            <button class="btn btn-outline-secondary" @click="alvo = null">{{ $t('Fechar') }}</button>
            <button v-if="alvo.estado !== 'matriculada'" class="btn btn-primary" form="form-pre" :disabled="processing"><Spinner v-if="processing" /> {{ alvo.estado === 'admitida' && campos.turma_id ? $t('Matricular') : $t('Guardar decisão') }}</button>
        </template>
    </Modal>
</template>
