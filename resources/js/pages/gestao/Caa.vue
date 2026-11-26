<script setup>
import { onMounted, ref } from 'vue';
import api from '../../api';
import Field from '../../components/Field.vue';
import Icon from '../../components/Icon.vue';
import Modal from '../../components/Modal.vue';
import PageHeader from '../../components/PageHeader.vue';
import RecursoCrud from '../../components/RecursoCrud.vue';
import Spinner from '../../components/Spinner.vue';
import Tabs from '../../components/Tabs.vue';
import { useForm } from '../../composables/useForm';
import { t } from '../../i18n';
import { notify } from '../../stores/toast';
import { opcoesClasse } from '../../ensino';
import { formatDate, hoje, opcoesDe, rotulo } from '../../utils';

/**
 * Centro de Apoio à Aprendizagem: módulos do ensino à distância (entrega e avaliação), tutorias e
 * encontros de orientação, e a entrega dos resultados aos alunos.
 */
const tab = ref('modulos');
const tabs = [{ value: 'modulos', label: t('Módulos') }, { value: 'tutorias', label: t('Tutorias e encontros') }];
const resumo = ref(null);
const disciplinas = ref([]);
const documentos = ref([]);
const alunos = ref([]);
const pesquisa = ref('');
const alvo = ref(null);
const modal = ref(null);
const escolhidos = ref([]);
const avaliacoes = ref([]);
const dataAvaliacao = ref(hoje());
const lista = ref(null);
const { processing, submit } = useForm();

onMounted(async () => {
    const [r, d, doc] = await Promise.allSettled([api.get('/caa/resumo'), api.get('/disciplinas', { params: { todos: 1 } }), api.get('/documentos', { params: { per_page: 100 } })]);
    resumo.value = r.status === 'fulfilled' ? r.value.data.data : null;
    disciplinas.value = d.status === 'fulfilled' ? d.value.data.data.map((x) => ({ value: x.id, label: x.nome })) : [];
    documentos.value = doc.status === 'fulfilled' ? doc.value.data.data.map((x) => ({ value: x.id, label: x.titulo })) : [];
});

async function procurarAlunos() {
    alunos.value = (await api.get('/alunos', { params: { q: pesquisa.value, per_page: 50 } })).data.data;
}

async function abrirEntrega(modulo) {
    alvo.value = modulo;
    escolhidos.value = [];
    pesquisa.value = '';
    await procurarAlunos();
    modal.value = 'entregar';
}

async function entregar() {
    if (await submit(async () => {
        const r = (await api.post(`/caa/modulos/${alvo.value.id}/entregas`, { alunos: escolhidos.value })).data.data;
        notify(t('Módulo entregue a {n} alunos.', { n: r.entregues }));
    })) {
        modal.value = null;
        lista.value?.recarregar();
    }
}

async function abrirAvaliacoes(modulo) {
    alvo.value = modulo;
    avaliacoes.value = (await api.get(`/caa/modulos/${modulo.id}/avaliacoes`)).data.data
        .map((l) => ({ ...l, nota: l.avaliacao?.nota ?? null, observacoes: l.avaliacao?.observacoes ?? '', entregue: !!l.avaliacao?.resultado_entregue_em }));
    modal.value = 'avaliar';
}

async function guardarAvaliacoes(entregarTambem) {
    const ok = await submit(async () => {
        await api.put(`/caa/modulos/${alvo.value.id}/avaliacoes`, { data: dataAvaliacao.value, avaliacoes: avaliacoes.value.map((l) => ({ aluno_id: l.aluno_id, nota: l.nota === '' ? null : l.nota, observacoes: l.observacoes || null })) });
        if (entregarTambem) {
            const r = (await api.post(`/caa/modulos/${alvo.value.id}/avaliacoes/entregar`)).data.data;
            notify(t('{n} resultados entregues aos alunos.', { n: r.entregues }));
        } else notify(t('Avaliações guardadas.'));
    });
    if (ok) modal.value = null;
}
</script>

<template>
    <PageHeader :title="$t('Centro de Apoio à Aprendizagem')" :subtitle="$t('Ensino à distância: módulos, tutorias, avaliações e resultados.')" />
    <div v-if="resumo" class="row g-3 mb-3 small">
        <div class="col-md-4"><div class="card card-body"><div class="text-body-secondary">{{ $t('Módulos') }}</div><div class="fs-4 fw-semibold">{{ resumo.modulos }}</div></div></div>
        <div class="col-md-4"><div class="card card-body"><div class="text-body-secondary">{{ $t('Alunos com módulos') }}</div><div class="fs-4 fw-semibold">{{ resumo.alunos_com_modulos }}</div></div></div>
        <div class="col-md-4"><div class="card card-body"><div class="text-body-secondary">{{ $t('Resultados por entregar') }}</div><div class="fs-4 fw-semibold">{{ resumo.resultados_por_entregar }}</div></div></div>
    </div>
    <Tabs v-model="tab" :tabs="tabs" />

    <RecursoCrud
        v-if="tab === 'modulos'"
        ref="lista"
        endpoint="/caa/modulos"
        :titulo="$t('módulo')"
        pode-gerir
        :padrao="{ numero: 1 }"
        :filtros="[{ chave: 'disciplina_id', label: $t('Disciplina'), opcoes: disciplinas }, { chave: 'classe', label: $t('Classe'), opcoes: opcoesClasse() }]"
        :colunas="[
            { chave: 'classe', label: $t('Classe'), valor: (m) => `${m.classe}.ª` },
            { chave: 'disciplina', label: $t('Disciplina'), valor: (m) => m.disciplina?.nome },
            { chave: 'numero', label: 'N.º' },
            { chave: 'titulo', label: $t('Módulo') },
            { chave: 'entregas_count', label: $t('Entregues') },
        ]"
        :campos="[
            { chave: 'disciplina_id', label: $t('Disciplina'), tipo: 'select', opcoes: disciplinas, obrigatorio: true },
            { chave: 'classe', label: $t('Classe'), tipo: 'select', opcoes: opcoesClasse(), obrigatorio: true, col: 'col-md-6' },
            { chave: 'numero', label: $t('Número'), tipo: 'number', obrigatorio: true, col: 'col-md-3' },
            { chave: 'titulo', label: $t('Título'), obrigatorio: true, col: 'col-12' },
            { chave: 'descricao', label: $t('Descrição'), tipo: 'textarea', col: 'col-12' },
            { chave: 'documento_id', label: $t('Ficheiro do módulo (em Documentos)'), tipo: 'select', opcoes: documentos, col: 'col-12' },
        ]"
    >
        <template #accoes="{ item }">
            <button class="btn btn-sm btn-light" :title="$t('Entregar aos alunos')" @click="abrirEntrega(item)"><Icon name="arrow" :size="16" /></button>
            <button class="btn btn-sm btn-light" :title="$t('Avaliações')" @click="abrirAvaliacoes(item)"><Icon name="grade" :size="16" /></button>
        </template>
    </RecursoCrud>

    <RecursoCrud
        v-else
        endpoint="/caa/tutorias"
        :titulo="$t('tutoria')"
        pode-gerir
        :padrao="{ tipo: 'tutoria', data: hoje() }"
        :filtros="[{ chave: 'tipo', label: $t('Tipo'), opcoes: opcoesDe(['orientacao', 'tutoria', 'distribuicao', 'avaliacao']) }]"
        :colunas="[
            { chave: 'data', label: $t('Data'), formato: 'data' },
            { chave: 'horario', label: $t('Horário'), valor: (x) => [x.hora_inicio, x.hora_fim].filter(Boolean).map((h) => h.slice(0, 5)).join('–') },
            { chave: 'tipo', label: $t('Tipo'), valor: (x) => rotulo(x.tipo) },
            { chave: 'tema', label: $t('Tema') },
            { chave: 'classe', label: $t('Classe'), valor: (x) => (x.classe ? `${x.classe}.ª` : $t('Todas')) },
            { chave: 'local', label: $t('Local') },
            { chave: 'tutor', label: $t('Tutor') },
        ]"
        :campos="[
            { chave: 'tipo', label: $t('Tipo'), tipo: 'select', opcoes: opcoesDe(['orientacao', 'tutoria', 'distribuicao', 'avaliacao']), obrigatorio: true },
            { chave: 'tema', label: $t('Tema'), obrigatorio: true },
            { chave: 'disciplina_id', label: $t('Disciplina'), tipo: 'select', opcoes: disciplinas },
            { chave: 'classe', label: $t('Classe (vazio = todas)'), tipo: 'select', opcoes: opcoesClasse() },
            { chave: 'data', label: $t('Data'), tipo: 'date', obrigatorio: true, col: 'col-md-4' },
            { chave: 'hora_inicio', label: $t('Início'), tipo: 'time', col: 'col-md-4' },
            { chave: 'hora_fim', label: $t('Fim'), tipo: 'time', col: 'col-md-4' },
            { chave: 'local', label: $t('Local') },
            { chave: 'tutor', label: $t('Tutor') },
            { chave: 'observacoes', label: $t('Observações'), tipo: 'textarea', col: 'col-12' },
        ]"
    />

    <Modal v-if="modal" :title="modal === 'entregar' ? $t('Entregar: {titulo}', { titulo: alvo.titulo }) : $t('Avaliações: {titulo}', { titulo: alvo.titulo })" size="lg" @close="modal = null">
        <template v-if="modal === 'entregar'">
            <div class="d-flex gap-2 mb-2"><Field v-model="pesquisa" :placeholder="$t('Procurar aluno')" @change="procurarAlunos" /></div>
            <label v-for="a in alunos" :key="a.id" class="form-check border-bottom py-1 small">
                <input v-model="escolhidos" type="checkbox" class="form-check-input" :value="a.id" />
                <span class="form-check-label">{{ a.name ?? a.user?.name }} ({{ a.numero_matricula }})</span>
            </label>
        </template>
        <template v-else>
            <div class="mb-2 campo-estreito"><Field v-model="dataAvaliacao" type="date" :label="$t('Data da avaliação')" /></div>
            <p v-if="!avaliacoes.length" class="small text-body-secondary">{{ $t('Entregue primeiro o módulo aos alunos.') }}</p>
            <div v-else class="table-responsive">
            <table class="table table-sm align-middle small">
                <thead><tr><th>{{ $t('Aluno') }}</th><th style="min-width: 6rem; width: 7rem">{{ $t('Nota (0–20)') }}</th><th>{{ $t('Observações') }}</th><th>{{ $t('Resultado') }}</th></tr></thead>
                <tbody>
                    <tr v-for="l in avaliacoes" :key="l.aluno_id">
                        <td>{{ l.aluno }} <span class="text-body-secondary">{{ l.numero_matricula }}</span></td>
                        <td><input v-model="l.nota" type="number" min="0" max="20" step="0.1" class="form-control form-control-sm" :aria-label="$t('Nota')" /></td>
                        <td style="min-width: 10rem"><input v-model="l.observacoes" class="form-control form-control-sm" :aria-label="$t('Observações')" /></td>
                        <td>{{ l.entregue ? $t('Entregue') : '—' }}</td>
                    </tr>
                </tbody>
            </table>
            </div>
        </template>
        <template #footer>
            <button class="btn btn-outline-secondary" @click="modal = null">{{ $t('Cancelar') }}</button>
            <button v-if="modal === 'entregar'" class="btn btn-primary" :disabled="!escolhidos.length || processing" @click="entregar"><Spinner v-if="processing" /> {{ $t('Entregar a {n} alunos', { n: escolhidos.length }) }}</button>
            <template v-else-if="avaliacoes.length">
                <button class="btn btn-outline-primary" :disabled="processing" @click="guardarAvaliacoes(false)">{{ $t('Guardar') }}</button>
                <button class="btn btn-primary" :disabled="processing" @click="guardarAvaliacoes(true)"><Spinner v-if="processing" /> {{ $t('Guardar e entregar resultados') }}</button>
            </template>
        </template>
    </Modal>
</template>
