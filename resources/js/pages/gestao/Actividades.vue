<script setup>
import { computed, onMounted, ref } from 'vue';
import api from '../../api';
import Icon from '../../components/Icon.vue';
import Modal from '../../components/Modal.vue';
import PageHeader from '../../components/PageHeader.vue';
import RecursoCrud from '../../components/RecursoCrud.vue';
import Spinner from '../../components/Spinner.vue';
import { t } from '../../i18n';
import { auth } from '../../stores/auth';
import { notify } from '../../stores/toast';
import { formatDataHora, formatMoeda, opcoesDe, rotulo } from '../../utils';

/**
 * Actividades escolares: planeamento, responsável, orçamento, participantes e relatório.
 */
const podeGerir = computed(() => auth.pode('actividades.gerir'));
const TIPOS = opcoesDe(['cultural', 'desportiva', 'cientifica', 'visita_estudo', 'comunitaria', 'religiosa', 'outra']);
const ESTADOS = opcoesDe(['planeada', 'aprovada', 'realizada', 'cancelada']);
const CORES = { planeada: 'text-bg-secondary', aprovada: 'text-bg-primary', realizada: 'text-bg-success', cancelada: 'text-bg-danger' };
const equipa = ref([]);
const turmas = ref([]);
const actividade = ref(null);
const seleccao = ref([]);
const guardando = ref(false);
const lista = ref(null);

onMounted(async () => {
    if (!podeGerir.value) return;
    const [e, tm] = await Promise.allSettled([api.get('/tarefas-equipa/equipa'), api.get('/turmas')]);
    equipa.value = e.status === 'fulfilled' ? e.value.data.data.map((u) => ({ value: u.id, label: u.name })) : [];
    turmas.value = tm.status === 'fulfilled' ? tm.value.data.data.map((x) => ({ value: x.id, label: x.nome })) : [];
});

async function abrirParticipantes(item) {
    actividade.value = (await api.get(`/actividades/${item.id}`)).data.data;
    seleccao.value = [];
}

async function guardarParticipantes() {
    guardando.value = true;
    try {
        const alunos = actividade.value.participantes.map((p) => p.id);
        actividade.value = (await api.put(`/actividades/${actividade.value.id}/participantes`, { alunos, turmas: seleccao.value })).data.data;
        seleccao.value = [];
        notify(t('Participantes actualizados.'));
        lista.value?.recarregar();
    } finally {
        guardando.value = false;
    }
}

function retirar(aluno) {
    actividade.value.participantes = actividade.value.participantes.filter((p) => p.id !== aluno.id);
}
</script>

<template>
    <PageHeader :title="$t('Actividades escolares')" :subtitle="$t('Actividades culturais, desportivas, científicas e visitas de estudo.')" />
    <RecursoCrud
        ref="lista"
        endpoint="/actividades"
        :titulo="$t('actividade')"
        :pode-gerir="podeGerir"
        :padrao="{ tipo: 'cultural', estado: 'planeada' }"
        :filtros="[{ chave: 'tipo', label: $t('Todos os tipos'), opcoes: TIPOS }, { chave: 'estado', label: $t('Todos os estados'), opcoes: ESTADOS }]"
        :colunas="[
            { chave: 'titulo', label: $t('Actividade') },
            { chave: 'tipo', label: $t('Tipo'), valor: (a) => rotulo(a.tipo) },
            { chave: 'inicio', label: $t('Data'), formato: 'datahora' },
            { chave: 'local', label: $t('Local') },
            { chave: 'responsavel', label: $t('Responsável'), valor: (a) => a.responsavel?.name },
            { chave: 'participantes_count', label: $t('Participantes'), classe: 'text-center' },
            { chave: 'orcamento', label: $t('Orçamento'), formato: 'moeda', classe: 'text-end' },
        ]"
        :campos="[
            { chave: 'titulo', label: $t('Título'), obrigatorio: true, col: 'col-md-8' },
            { chave: 'tipo', label: $t('Tipo'), tipo: 'select', opcoes: TIPOS, obrigatorio: true, col: 'col-md-4' },
            { chave: 'inicio', label: $t('Início'), tipo: 'datetime-local', obrigatorio: true },
            { chave: 'fim', label: $t('Fim'), tipo: 'datetime-local' },
            { chave: 'local', label: $t('Local') },
            { chave: 'responsavel_id', label: $t('Responsável'), tipo: 'select', opcoes: equipa },
            { chave: 'orcamento', label: $t('Orçamento (MT)'), tipo: 'number' },
            { chave: 'estado', label: $t('Estado'), tipo: 'select', opcoes: ESTADOS, obrigatorio: true },
            { chave: 'descricao', label: $t('Descrição'), tipo: 'textarea', col: 'col-12' },
            { chave: 'relatorio', label: $t('Relatório (após a realização)'), tipo: 'textarea', col: 'col-12' },
        ]"
    >
        <template #accoes="{ item }">
            <span class="badge me-1" :class="CORES[item.estado]">{{ rotulo(item.estado) }}</span>
            <button v-if="podeGerir" class="btn btn-sm btn-light" :title="$t('Participantes')" @click="abrirParticipantes(item)"><Icon name="users" :size="16" /></button>
        </template>
    </RecursoCrud>

    <Modal v-if="actividade" :title="$t('Participantes: {titulo}', { titulo: actividade.titulo })" size="lg" @close="actividade = null">
        <p class="small text-body-secondary">{{ formatDataHora(actividade.inicio) }} · {{ actividade.local ?? '' }} · {{ formatMoeda(actividade.orcamento) }}</p>
        <p class="form-label small fw-medium mb-1">{{ $t('Acrescentar todos os alunos das turmas') }}</p>
        <div class="d-flex flex-wrap gap-2 mb-3">
            <label v-for="turma in turmas" :key="turma.value" class="form-check small"><input v-model="seleccao" type="checkbox" class="form-check-input" :value="turma.value" /> {{ turma.label }}</label>
        </div>
        <ul class="list-group small overflow-y-auto" style="max-height: 18rem">
            <li v-for="aluno in actividade.participantes" :key="aluno.id" class="list-group-item d-flex align-items-center">
                <span class="flex-grow-1">{{ aluno.user?.name }} ({{ aluno.numero_matricula }})</span>
                <button class="btn btn-sm btn-light text-danger" @click="retirar(aluno)"><Icon name="x" :size="14" /></button>
            </li>
            <li v-if="!actividade.participantes.length" class="list-group-item text-body-secondary">{{ $t('Sem participantes.') }}</li>
        </ul>
        <template #footer>
            <button class="btn btn-outline-secondary" @click="actividade = null">{{ $t('Fechar') }}</button>
            <button class="btn btn-primary" :disabled="guardando" @click="guardarParticipantes"><Spinner v-if="guardando" /> {{ $t('Guardar participantes') }}</button>
        </template>
    </Modal>
</template>
