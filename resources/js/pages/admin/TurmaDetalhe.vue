<script setup>
import { computed, onMounted, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import api, { parseError } from '../../api';
import EmptyState from '../../components/EmptyState.vue';
import Field from '../../components/Field.vue';
import Icon from '../../components/Icon.vue';
import Loading from '../../components/Loading.vue';
import Modal from '../../components/Modal.vue';
import PageHeader from '../../components/PageHeader.vue';
import Tabs from '../../components/Tabs.vue';
import EditorHorario from '../../components/horario/EditorHorario.vue';
import Spinner from '../../components/Spinner.vue';
import { confirmar, useForm } from '../../composables/useForm';
import { t } from '../../i18n';
import { notify } from '../../stores/toast';
import { opcoesClasse, rotuloClasse } from '../../ensino';
import { auth } from '../../stores/auth';

const route = useRoute();
const router = useRouter();
const turma = ref(null);
const professores = ref([]);
const disciplinas = ref([]);
// O separador pode vir no endereço (?tab=horario), por exemplo a partir do menu do director de turma.
const tab = ref(['disciplinas', 'horario', 'alunos'].includes(route.query.tab) ? route.query.tab : 'disciplinas');
const modalEditar = ref(false);
const modalDisciplina = ref(false);
const modalMatricular = ref(false);
const pesquisa = ref('');
const candidatos = ref([]);

const form = useForm();
const nova = useForm();

/** Associar disciplinas e professores à turma e definir a carga horária (os restantes só consultam). */
const podeAtribuir = computed(() => auth.pode('atribuicoes.gerir'));
const opcoesProfessor = computed(() => professores.value.map((p) => ({ value: p.id, label: `${p.name}${p.especialidade ? ' — ' + p.especialidade : ''}` })));
const disciplinasLivres = computed(() => {
    const usadas = new Set(turma.value?.turma_disciplinas.map((td) => td.disciplina_id));
    return disciplinas.value.filter((d) => !usadas.has(d.id)).map((d) => ({ value: d.id, label: d.nome }));
});

async function carregar() {
    turma.value = (await api.get(`/turmas/${route.params.id}`)).data.data;
}

onMounted(async () => {
    await carregar();
    professores.value = (await api.get('/professores', { params: { todos: 1 } })).data.data;
    disciplinas.value = (await api.get('/disciplinas')).data.data;
});

async function atribuirProfessor(td, professorId) {
    try {
        await api.put(`/turma-disciplinas/${td.id}`, { professor_id: professorId || null });
        notify(professorId ? t('Professor atribuído.') : t('Professor removido.'));
        carregar();
    } catch (error) {
        notify(parseError(error).message, 'error');
    }
}

const turnos = computed(() => ['Manhã', 'Tarde', 'Noite'].map((turno) => ({ value: turno, label: t(turno) })));
const separadores = computed(() => [
    { value: 'disciplinas', label: t('Disciplinas e professores'), count: turma.value?.turma_disciplinas.length },
    { value: 'horario', label: t('Horário') },
    { value: 'alunos', label: t('Alunos'), count: turma.value?.matriculas.length },
]);
const alunosOrdenados = computed(() => [...(turma.value?.matriculas ?? [])].sort((a, b) => a.aluno.name.localeCompare(b.aluno.name)));

function classeCarga(td) {
    if (td.carga_horaria === null) return 'text-bg-light border';
    if (td.tempos_alocados === td.carga_horaria) return 'text-bg-success';
    return td.tempos_alocados > td.carga_horaria ? 'text-bg-danger' : 'text-bg-warning';
}

const totalCarga = computed(() => turma.value?.turma_disciplinas.reduce((soma, td) => soma + (td.carga_horaria ?? 0), 0) ?? 0);

async function definirCarga(td, valor) {
    const carga = valor === '' ? null : Number(valor);
    if (carga === td.carga_horaria) return;
    try {
        await api.put(`/turma-disciplinas/${td.id}`, { carga_horaria: carga });
        td.carga_horaria = carga;
        notify(t('Carga horária de {disciplina} actualizada.', { disciplina: td.disciplina.nome }));
    } catch (error) {
        const { message, errors } = parseError(error);
        notify(errors.carga_horaria ?? message, 'error');
        carregar();
    }
}

async function removerDisciplina(td) {
    if (await confirmar(t('Remover {disciplina} desta turma?', { disciplina: td.disciplina.nome }), () => api.delete(`/turma-disciplinas/${td.id}`), t('Disciplina removida.'))) carregar();
}

function abrirDisciplina() {
    nova.reset({ disciplina_id: null, professor_id: null });
    modalDisciplina.value = true;
}

async function adicionarDisciplina() {
    if (await nova.submit((dados) => api.post('/turma-disciplinas', { turma_id: turma.value.id, ...dados }), t('Disciplina associada à turma.'))) {
        modalDisciplina.value = false;
        carregar();
    }
}

function editar() {
    form.reset({ nome: turma.value.nome, classe: turma.value.classe, turno: turma.value.turno, sala: turma.value.sala, ano_lectivo_id: turma.value.ano_lectivo_id });
    modalEditar.value = true;
}

async function guardar() {
    if (await form.submit((dados) => api.put(`/turmas/${turma.value.id}`, dados), t('Turma actualizada.'))) {
        modalEditar.value = false;
        carregar();
    }
}

async function eliminar() {
    if (await confirmar(t('Eliminar a turma {nome}?', { nome: turma.value.nome }), () => api.delete(`/turmas/${turma.value.id}`))) router.push({ name: 'turmas' });
}

async function procurarAlunos() {
    const { data } = await api.get('/alunos', { params: { q: pesquisa.value, per_page: 10 } });
    candidatos.value = data.data;
}

function abrirMatricular() {
    pesquisa.value = '';
    candidatos.value = [];
    modalMatricular.value = true;
    procurarAlunos();
}

async function matricular(aluno) {
    try {
        await api.post('/matriculas', { aluno_id: aluno.id, turma_id: turma.value.id });
        notify(t('{nome} matriculado(a) em {turma}.', { nome: aluno.name, turma: turma.value.nome }));
        await carregar();
        procurarAlunos();
    } catch (error) {
        notify(parseError(error).message, 'error');
    }
}

async function anularMatricula(m) {
    if (await confirmar(t('Remover {nome} da turma? A matrícula será marcada como anulada.', { nome: m.aluno.name }), () => api.put(`/matriculas/${m.id}`, { estado: 'anulada' }), t('Matrícula anulada.'))) carregar();
}
</script>

<template>
    <Loading v-if="!turma" />
    <template v-else>
        <PageHeader
            :title="$t('Turma {nome}', { nome: turma.nome })"
            :subtitle="`${rotuloClasse(turma.classe)} · ${turma.turno ? $t(turma.turno) : '—'} · ${$t('Ano lectivo {ano}', { ano: turma.ano_lectivo })}`"
        >
            <template #breadcrumb>
                <RouterLink :to="{ name: 'turmas' }" class="d-inline-flex align-items-center gap-1 small text-body-secondary text-decoration-none mb-1">
                    <Icon name="back" :size="14" /> {{ $t('Turmas') }}
                </RouterLink>
            </template>
            <RouterLink :to="{ name: 'relatorios', query: { turma: turma.id } }" class="btn btn-outline-secondary"><Icon name="chart" :size="16" /> {{ $t('Relatórios') }}</RouterLink>
            <button v-if="auth.pode('turmas.gerir')" class="btn btn-outline-secondary" @click="editar"><Icon name="edit" :size="16" /> {{ $t('Editar') }}</button>
            <button v-if="auth.pode('turmas.gerir')" class="btn btn-light text-danger" :title="$t('Eliminar')" @click="eliminar"><Icon name="trash" :size="16" /></button>
        </PageHeader>

        <Tabs v-model="tab" :tabs="separadores" />

        <div v-if="tab === 'disciplinas'" class="card">
            <div class="card-header bg-surface d-flex flex-wrap align-items-center justify-content-between gap-2 py-3">
                <p class="small text-body-secondary mb-0">{{ $t('Associe cada disciplina ao professor que a lecciona nesta turma.') }}</p>
                <button v-if="podeAtribuir" class="btn btn-outline-secondary btn-sm" :disabled="!disciplinasLivres.length" @click="abrirDisciplina">
                    <Icon name="plus" :size="14" /> {{ $t('Adicionar disciplina') }}
                </button>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>{{ $t('Disciplina') }}</th>
                            <th>{{ $t('Professor') }}</th>
                            <th :title="$t('Tempos lectivos por semana')">{{ $t('Carga semanal') }}</th>
                            <th>{{ $t('No horário') }}</th>
                            <th>{{ $t('Aulas') }}</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="td in turma.turma_disciplinas" :key="td.id">
                            <td class="fw-medium">{{ td.disciplina.nome }}</td>
                            <td style="min-width: 16rem">
                                <select
                                    class="form-select form-select-sm"
                                    :class="{ 'border-warning bg-warning-subtle': !td.professor_id }"
                                    :value="td.professor_id"
                                    :disabled="!podeAtribuir"
                                    @change="atribuirProfessor(td, $event.target.value ? Number($event.target.value) : null)"
                                >
                                    <option :value="null">{{ $t('— Por atribuir —') }}</option>
                                    <option v-for="p in opcoesProfessor" :key="p.value" :value="p.value">{{ p.label }}</option>
                                </select>
                            </td>
                            <td>
                                <input
                                    type="number"
                                    min="0"
                                    max="15"
                                    class="form-control form-control-sm text-center"
                                    style="width: 5rem"
                                    :class="{ 'border-warning bg-warning-subtle': td.carga_horaria === null }"
                                    :value="td.carga_horaria"
                                    :disabled="!podeAtribuir"
                                    placeholder="—"
                                    :aria-label="$t('Carga horária de {disciplina}', { disciplina: td.disciplina.nome })"
                                    @change="definirCarga(td, $event.target.value)"
                                    @keydown.enter="$event.target.blur()"
                                />
                            </td>
                            <td>
                                <span class="badge" :class="classeCarga(td)">
                                    {{ td.tempos_alocados ?? 0 }}{{ td.carga_horaria !== null ? ` / ${td.carga_horaria}` : '' }}
                                </span>
                            </td>
                            <td>{{ td.aulas_count }}</td>
                            <td class="text-end text-nowrap">
                                <RouterLink :to="{ name: 'turma-disciplina', params: { id: td.id } }" class="btn btn-sm btn-light">{{ $t('Ver DEC') }}</RouterLink>
                                <button v-if="podeAtribuir" class="btn btn-sm btn-light text-danger" :title="$t('Remover')" @click="removerDisciplina(td)"><Icon name="trash" :size="16" /></button>
                            </td>
                        </tr>
                    </tbody>
                </table>
                <EmptyState v-if="!turma.turma_disciplinas.length" :message="$t('Nenhuma disciplina associada.')" />
            </div>
            <div v-if="turma.turma_disciplinas.length" class="card-footer bg-surface text-xs text-body-secondary py-3">
                {{ $t('Total') }}: <strong class="text-body-emphasis">{{ totalCarga }}</strong> {{ $t('tempos lectivos por semana.') }}
            </div>
        </div>

        <EditorHorario v-else-if="tab === 'horario'" :turma-id="turma.id" @alterado="carregar" />

        <div v-else class="card">
            <div class="card-header bg-surface d-flex flex-wrap align-items-center justify-content-between gap-2 py-3">
                <p class="small text-body-secondary mb-0">
                    {{ $t('{f} mulheres · {m} homens', { f: turma.matriculas.filter((m) => m.aluno.sexo === 'F').length, m: turma.matriculas.filter((m) => m.aluno.sexo === 'M').length }) }}
                </p>
                <button v-if="auth.pode('matriculas.gerir')" class="btn btn-outline-secondary btn-sm" @click="abrirMatricular"><Icon name="plus" :size="14" /> {{ $t('Matricular aluno') }}</button>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width: 3rem">{{ $t('Nº') }}</th>
                            <th>{{ $t('Nome') }}</th>
                            <th>{{ $t('Nº matrícula') }}</th>
                            <th>{{ $t('Sexo') }}</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(m, i) in alunosOrdenados" :key="m.id">
                            <td class="text-body-tertiary">{{ i + 1 }}</td>
                            <td>
                                <RouterLink :to="{ name: 'aluno', params: { id: m.aluno.id } }" class="fw-medium link-underline-opacity-0 link-underline-opacity-75-hover">{{ m.aluno.name }}</RouterLink>
                            </td>
                            <td class="font-monospace text-xs">{{ m.aluno.numero_matricula }}</td>
                            <td>{{ m.aluno.sexo ?? '—' }}</td>
                            <td class="text-end"><button class="btn btn-sm btn-light text-danger" @click="anularMatricula(m)">{{ $t('Remover') }}</button></td>
                        </tr>
                    </tbody>
                </table>
                <EmptyState v-if="!turma.matriculas.length" :message="$t('Ainda não há alunos matriculados.')" />
            </div>
        </div>

        <Modal v-if="modalDisciplina" :title="$t('Adicionar disciplina à turma')" size="sm" @close="modalDisciplina = false">
            <form id="form-td" class="d-grid gap-3" @submit.prevent="adicionarDisciplina">
                <Field v-model="nova.campos.disciplina_id" :label="$t('Disciplina')" :options="disciplinasLivres" :error="nova.errors.value.disciplina_id" required />
                <Field
                    v-model="nova.campos.professor_id"
                    :label="$t('Professor')"
                    :options="opcoesProfessor"
                    :error="nova.errors.value.professor_id"
                    :vazio="$t('— Atribuir mais tarde —')"
                />
            </form>
            <template #footer>
                <button class="btn btn-outline-secondary" @click="modalDisciplina = false">{{ $t('Cancelar') }}</button>
                <button class="btn btn-primary" form="form-td" :disabled="nova.processing.value"><Spinner v-if="nova.processing.value" /> {{ $t('Adicionar') }}</button>
            </template>
        </Modal>

        <Modal v-if="modalEditar" :title="$t('Editar turma')" size="sm" @close="modalEditar = false">
            <form id="form-ed" class="d-grid gap-3" @submit.prevent="guardar">
                <Field v-model="form.campos.nome" :label="$t('Nome')" :error="form.errors.value.nome" required />
                <Field v-model="form.campos.classe" :label="$t('Classe')" :options="opcoesClasse()" :error="form.errors.value.classe" required />
                <Field v-model="form.campos.turno" :label="$t('Turno')" :options="turnos" />
                <Field v-model="form.campos.sala" :label="$t('Sala')" />
            </form>
            <template #footer>
                <button class="btn btn-outline-secondary" @click="modalEditar = false">{{ $t('Cancelar') }}</button>
                <button class="btn btn-primary" form="form-ed" :disabled="form.processing.value"><Spinner v-if="form.processing.value" /> {{ $t('Guardar') }}</button>
            </template>
        </Modal>

        <Modal v-if="modalMatricular" :title="$t('Matricular em {turma}', { turma: turma.nome })" @close="modalMatricular = false">
            <form class="input-group mb-3" @submit.prevent="procurarAlunos">
                <input v-model="pesquisa" type="search" class="form-control" :placeholder="$t('Nome ou nº de matrícula…')" />
                <button class="btn btn-outline-secondary" :aria-label="$t('Pesquisar')"><Icon name="search" :size="16" /></button>
            </form>
            <ul class="list-group list-group-flush small overflow-y-auto" style="max-height: 20rem">
                <li v-for="a in candidatos" :key="a.id" class="list-group-item d-flex align-items-center justify-content-between gap-2 px-0">
                    <div>
                        <p class="fw-medium mb-0">{{ a.name }}</p>
                        <p class="text-xs text-body-secondary mb-0">
                            {{ a.numero_matricula }} · {{ a.matricula_actual ? $t('Turma actual: {turma}', { turma: a.matricula_actual.turma.nome }) : $t('Sem turma') }}
                        </p>
                    </div>
                    <span v-if="a.matricula_actual?.turma_id === turma.id" class="badge text-bg-success">{{ $t('Já matriculado') }}</span>
                    <button v-else class="btn btn-outline-secondary btn-sm" @click="matricular(a)">{{ a.matricula_actual ? $t('Transferir') : $t('Matricular') }}</button>
                </li>
            </ul>
            <EmptyState v-if="!candidatos.length" :message="$t('Nenhum aluno encontrado. Registe-o primeiro no menu Alunos.')" />
        </Modal>
    </template>
</template>
