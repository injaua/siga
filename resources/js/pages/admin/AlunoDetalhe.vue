<script setup>
import { computed, onMounted, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import api from '../../api';
import BoletimTabela from '../../components/BoletimTabela.vue';
import EmptyState from '../../components/EmptyState.vue';
import Field from '../../components/Field.vue';
import Icon from '../../components/Icon.vue';
import Loading from '../../components/Loading.vue';
import Modal from '../../components/Modal.vue';
import PageHeader from '../../components/PageHeader.vue';
import Spinner from '../../components/Spinner.vue';
import Tabs from '../../components/Tabs.vue';
import { confirmar, useForm } from '../../composables/useForm';
import { t } from '../../i18n';
import { rotuloEnsino } from '../../ensino';
import { auth } from '../../stores/auth';
import { notify } from '../../stores/toast';
import { formatDate } from '../../utils';

const route = useRoute();
const router = useRouter();
const aluno = ref(null);
const boletim = ref(undefined);
const encarregados = ref([]);
const turmas = ref([]);
const tab = ref('dados');
const modalEditar = ref(false);
const modalMatricula = ref(false);
const modalEncarregado = ref(false);
const encarregadoEmEdicao = ref(null);
const form = useForm();
const matricula = useForm();
const formEncarregado = useForm();

const opcoesTurma = computed(() => turmas.value.map((turma) => ({ value: turma.id, label: t('{nome} ({classe}.ª classe)', { nome: turma.nome, classe: turma.classe }) })));
const opcoesSexo = computed(() => [{ value: 'M', label: t('Masculino') }, { value: 'F', label: t('Feminino') }]);
const opcoesParentesco = computed(() => ['Pai', 'Mãe', 'Avô', 'Avó', 'Tio(a)', 'Irmão(ã)', 'Tutor(a)', 'Outro'].map((p) => ({ value: p, label: t(p) })));

const separadores = computed(() => [
    { value: 'dados', label: t('Dados pessoais') },
    { value: 'encarregados', label: t('Encarregados de educação'), count: encarregados.value.length },
    { value: 'historico', label: t('Histórico de matrículas'), count: aluno.value?.matriculas.length },
    { value: 'boletim', label: t('Notas e faltas') },
]);

const dadosPessoais = computed(() => {
    const a = aluno.value;
    return [
        ['Email', a.email],
        ['Turma actual', a.matricula_actual?.turma?.nome ?? t('Sem matrícula activa')],
        ['Sexo', a.sexo === 'F' ? t('Feminino') : a.sexo === 'M' ? t('Masculino') : '—'],
        ['Data de nascimento', formatDate(a.data_nascimento)],
        ['BI / Cédula', a.bi],
        ['Naturalidade', a.naturalidade],
        ['Morada', a.morada],
        ['Encarregado de educação', a.encarregado_nome],
        ['Contacto do encarregado', a.encarregado_contacto],
    ];
});

async function carregarEncarregados() {
    encarregados.value = (await api.get(`/alunos/${route.params.id}/encarregados`)).data.data;
}

async function carregar() {
    aluno.value = (await api.get(`/alunos/${route.params.id}`)).data.data;
    boletim.value = (await api.get(`/alunos/${route.params.id}/boletim`)).data.data;
}

onMounted(async () => {
    await Promise.all([carregar(), carregarEncarregados()]);
    turmas.value = (await api.get('/turmas')).data.data;
});

function editar() {
    form.reset({ ...aluno.value, password: '' });
    modalEditar.value = true;
}

async function guardar() {
    const dados = { ...form.campos };
    if (!dados.password) delete dados.password;
    if (await form.submit(() => api.put(`/alunos/${aluno.value.id}`, dados), t('Dados do aluno actualizados.'))) {
        modalEditar.value = false;
        carregar();
    }
}

function abrirMatricula() {
    matricula.reset({ turma_id: aluno.value.matricula_actual?.turma_id ?? null, data_matricula: null });
    modalMatricula.value = true;
}

async function matricular() {
    if (await matricula.submit((dados) => api.post('/matriculas', { aluno_id: aluno.value.id, ...dados }), t('Matrícula registada.'))) {
        modalMatricula.value = false;
        carregar();
    }
}

async function mudarEstado(m, estado) {
    await api.put(`/matriculas/${m.id}`, { estado });
    notify(t('Estado da matrícula actualizado.'));
    carregar();
}

async function eliminar() {
    const mensagem = t('Eliminar {nome} e todo o seu histórico (notas, presenças, submissões)?', { nome: aluno.value.name });
    if (await confirmar(mensagem, () => api.delete(`/alunos/${aluno.value.id}`))) {
        router.push({ name: 'alunos' });
    }
}

function abrirEncarregado(encarregado = null) {
    encarregadoEmEdicao.value = encarregado;
    formEncarregado.reset(
        encarregado
            ? { name: encarregado.name, email: encarregado.email, password: '', contacto: encarregado.contacto, profissao: encarregado.profissao, parentesco: encarregado.parentesco, ativo: encarregado.ativo }
            : {
                name: aluno.value.encarregado_nome ?? '',
                email: '',
                password: '',
                contacto: aluno.value.encarregado_contacto ?? '',
                profissao: '',
                parentesco: null,
            },
    );
    modalEncarregado.value = true;
}

async function guardarEncarregado() {
    const dados = { ...formEncarregado.campos };
    if (!dados.password) delete dados.password;
    const base = `/alunos/${aluno.value.id}/encarregados`;
    const ok = await formEncarregado.submit(
        () => (encarregadoEmEdicao.value ? api.put(`${base}/${encarregadoEmEdicao.value.id}`, dados) : api.post(base, dados)),
        encarregadoEmEdicao.value ? t('Encarregado de educação actualizado.') : t('Encarregado de educação associado ao aluno.'),
    );
    if (ok) {
        modalEncarregado.value = false;
        carregarEncarregados();
    }
}

async function desassociar(encarregado) {
    const mensagem = t('Retirar {nome} como encarregado de educação de {aluno}? A conta continua a existir.', { nome: encarregado.name, aluno: aluno.value.name });
    if (await confirmar(mensagem, () => api.delete(`/alunos/${aluno.value.id}/encarregados/${encarregado.id}`))) {
        carregarEncarregados();
    }
}
</script>

<template>
    <Loading v-if="!aluno" />
    <template v-else>
        <PageHeader :title="aluno.name" :subtitle="$t('Nº de matrícula {numero}', { numero: aluno.numero_matricula })">
            <template #breadcrumb>
                <RouterLink :to="{ name: 'alunos' }" class="d-inline-flex align-items-center gap-1 small text-body-secondary text-decoration-none mb-1">
                    <Icon name="back" :size="14" /> {{ $t('Alunos') }}
                </RouterLink>
            </template>
            <button v-if="auth.pode('matriculas.gerir')" class="btn btn-outline-secondary" @click="abrirMatricula"><Icon name="class" :size="16" /> {{ $t('Matricular / transferir') }}</button>
            <button v-if="auth.pode('alunos.gerir')" class="btn btn-outline-secondary" @click="editar"><Icon name="edit" :size="16" /> {{ $t('Editar') }}</button>
            <button v-if="auth.pode('alunos.gerir')" class="btn btn-light text-danger" :title="$t('Eliminar')" @click="eliminar"><Icon name="trash" :size="16" /></button>
        </PageHeader>

        <Tabs v-model="tab" :tabs="separadores" />

        <div v-if="tab === 'dados'" class="card card-body">
            <dl class="row g-3 small mb-0">
                <div v-for="[rotulo, valor] in dadosPessoais" :key="rotulo" class="col-sm-6 col-lg-4">
                    <dt class="fw-normal text-body-secondary">{{ $t(rotulo) }}</dt>
                    <dd class="fw-medium mb-0">{{ valor || '—' }}</dd>
                </div>
            </dl>
        </div>

        <div v-else-if="tab === 'encarregados'">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <p class="small text-body-secondary mb-0">
                    {{ $t('O encarregado de educação entra com o seu email e acompanha as notas, faltas, tarefas e horário do educando.') }}
                </p>
                <button v-if="auth.pode('encarregados.gerir')" class="btn btn-primary btn-sm" @click="abrirEncarregado()"><Icon name="plus" :size="15" /> {{ $t('Associar encarregado') }}</button>
            </div>
            <div class="card">
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>{{ $t('Nome') }}</th>
                                <th>{{ $t('Parentesco') }}</th>
                                <th>{{ $t('Contacto') }}</th>
                                <th>{{ $t('Educandos') }}</th>
                                <th>{{ $t('Estado') }}</th>
                                <th class="text-end">{{ $t('Acções') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="encarregado in encarregados" :key="encarregado.id">
                                <td>
                                    <p class="fw-medium mb-0">{{ encarregado.name }}</p>
                                    <p class="text-xs text-body-secondary mb-0">{{ encarregado.email }}</p>
                                </td>
                                <td>{{ encarregado.parentesco ? $t(encarregado.parentesco) : '—' }}</td>
                                <td>
                                    {{ encarregado.contacto ?? '—' }}
                                    <p v-if="encarregado.profissao" class="text-xs text-body-secondary mb-0">{{ encarregado.profissao }}</p>
                                </td>
                                <td>{{ encarregado.educandos_count }}</td>
                                <td>
                                    <span class="badge" :class="encarregado.ativo ? 'text-bg-success' : 'text-bg-danger'">
                                        {{ encarregado.ativo ? $t('Activo') : $t('Desactivado') }}
                                    </span>
                                </td>
                                <td class="text-end text-nowrap">
                                    <button v-if="auth.pode('encarregados.gerir')" class="btn btn-sm btn-light" :title="$t('Editar')" @click="abrirEncarregado(encarregado)"><Icon name="edit" :size="16" /></button>
                                    <button class="btn btn-sm btn-light text-danger" :title="$t('Retirar')" @click="desassociar(encarregado)"><Icon name="trash" :size="16" /></button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <EmptyState v-if="!encarregados.length" :message="$t('Nenhum encarregado de educação com acesso ao sistema.')" />
            </div>
        </div>

        <div v-else-if="tab === 'historico'" class="card">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>{{ $t('Ano lectivo') }}</th>
                            <th>{{ $t('Turma') }}</th>
                            <th>{{ $t('Classe') }}</th>
                            <th>{{ $t('Data') }}</th>
                            <th>{{ $t('Estado') }}</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="m in aluno.matriculas" :key="m.id">
                            <td class="fw-medium">{{ m.ano_lectivo }}</td>
                            <td>{{ m.turma.nome }}</td>
                            <td>{{ m.turma.classe }}.ª <span v-if="rotuloEnsino(m.turma.classe)" class="d-block text-xs text-body-secondary">{{ rotuloEnsino(m.turma.classe) }}</span></td>
                            <td>{{ formatDate(m.data_matricula) }}</td>
                            <td>
                                <span class="badge" :class="m.estado === 'activa' ? 'text-bg-success' : 'text-bg-light border'">
                                    {{ auth.opcoes?.estados_matricula?.find((e) => e.value === m.estado)?.label ?? m.estado }}
                                </span>
                            </td>
                            <td class="text-end">
                                <select class="form-select form-select-sm d-inline-block w-auto" :value="m.estado" @change="mudarEstado(m, $event.target.value)">
                                    <option v-for="e in auth.opcoes?.estados_matricula" :key="e.value" :value="e.value">{{ e.label }}</option>
                                </select>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <EmptyState v-if="!aluno.matriculas.length" :message="$t('Sem matrículas registadas.')" />
        </div>

        <div v-else>
            <div v-if="!boletim" class="card"><EmptyState :message="$t('O aluno não tem matrícula activa no ano lectivo corrente.')" /></div>
            <BoletimTabela v-else :boletim="boletim" />
        </div>

        <Modal v-if="modalEditar" :title="$t('Editar aluno')" size="lg" @close="modalEditar = false">
            <form id="form-editar" class="row g-3" @submit.prevent="guardar">
                <div class="col-12"><Field v-model="form.campos.name" :label="$t('Nome completo')" :error="form.errors.value.name" required /></div>
                <div class="col-sm-6"><Field v-model="form.campos.email" :label="$t('Email')" type="email" :error="form.errors.value.email" required /></div>
                <div class="col-sm-6">
                    <Field v-model="form.campos.password" :label="$t('Nova palavra-passe')" type="password" :error="form.errors.value.password" :hint="$t('Deixe vazio para manter.')" />
                </div>
                <div class="col-sm-6"><Field v-model="form.campos.numero_matricula" :label="$t('Nº de matrícula')" :error="form.errors.value.numero_matricula" /></div>
                <div class="col-sm-6"><Field v-model="form.campos.data_nascimento" :label="$t('Data de nascimento')" type="date" :error="form.errors.value.data_nascimento" /></div>
                <div class="col-sm-6"><Field v-model="form.campos.sexo" :label="$t('Sexo')" :options="opcoesSexo" /></div>
                <div class="col-sm-6"><Field v-model="form.campos.bi" :label="$t('Nº do BI / Cédula')" /></div>
                <div class="col-sm-6"><Field v-model="form.campos.naturalidade" :label="$t('Naturalidade')" /></div>
                <div class="col-sm-6"><Field v-model="form.campos.morada" :label="$t('Morada')" /></div>
                <div class="col-sm-6"><Field v-model="form.campos.encarregado_nome" :label="$t('Encarregado de educação')" /></div>
                <div class="col-sm-6"><Field v-model="form.campos.encarregado_contacto" :label="$t('Contacto do encarregado')" /></div>
                <div class="col-12 form-check ms-2">
                    <input id="aluno-activo" v-model="form.campos.ativo" type="checkbox" class="form-check-input" />
                    <label for="aluno-activo" class="form-check-label small">{{ $t('Conta activa (pode entrar no sistema)') }}</label>
                </div>
            </form>
            <template #footer>
                <button class="btn btn-outline-secondary" @click="modalEditar = false">{{ $t('Cancelar') }}</button>
                <button class="btn btn-primary" form="form-editar" :disabled="form.processing.value"><Spinner v-if="form.processing.value" /> {{ $t('Guardar') }}</button>
            </template>
        </Modal>

        <Modal v-if="modalMatricula" :title="$t('Matricular / transferir de turma')" size="sm" @close="modalMatricula = false">
            <form id="form-matricula" class="d-grid gap-3" @submit.prevent="matricular">
                <Field v-model="matricula.campos.turma_id" :label="$t('Turma (ano lectivo activo)')" :options="opcoesTurma" :error="matricula.errors.value.turma_id" required />
                <Field
                    v-model="matricula.campos.data_matricula"
                    :label="$t('Data da matrícula')"
                    type="date"
                    :error="matricula.errors.value.data_matricula"
                    :hint="$t('Se vazio, assume a data de hoje.')"
                />
                <p class="text-xs text-body-secondary mb-0">{{ $t('Cada aluno tem uma matrícula por ano lectivo. Se já estiver matriculado, a turma é actualizada.') }}</p>
            </form>
            <template #footer>
                <button class="btn btn-outline-secondary" @click="modalMatricula = false">{{ $t('Cancelar') }}</button>
                <button class="btn btn-primary" form="form-matricula" :disabled="matricula.processing.value"><Spinner v-if="matricula.processing.value" /> {{ $t('Confirmar') }}</button>
            </template>
        </Modal>

        <Modal
            v-if="modalEncarregado"
            :title="encarregadoEmEdicao ? $t('Editar encarregado de educação') : $t('Associar encarregado de educação')"
            size="lg"
            @close="modalEncarregado = false"
        >
            <form id="form-encarregado" class="row g-3" @submit.prevent="guardarEncarregado">
                <div v-if="!encarregadoEmEdicao" class="col-12">
                    <div class="alert alert-info small py-2 mb-0">
                        {{ $t('Se o email já pertencer a um encarregado registado (por exemplo, de um irmão), a conta existente é associada a este aluno.') }}
                    </div>
                </div>
                <div class="col-12"><Field v-model="formEncarregado.campos.name" :label="$t('Nome completo')" :error="formEncarregado.errors.value.name" required /></div>
                <div class="col-sm-6">
                    <Field v-model="formEncarregado.campos.email" :label="$t('Email (acesso ao sistema)')" type="email" :error="formEncarregado.errors.value.email" required />
                </div>
                <div class="col-sm-6">
                    <Field
                        v-model="formEncarregado.campos.password"
                        :label="encarregadoEmEdicao ? $t('Nova palavra-passe') : $t('Palavra-passe')"
                        type="password"
                        :error="formEncarregado.errors.value.password"
                        :hint="encarregadoEmEdicao ? $t('Deixe vazio para manter.') : $t('Obrigatória para uma conta nova.')"
                    />
                </div>
                <div class="col-sm-4">
                    <Field v-model="formEncarregado.campos.parentesco" :label="$t('Parentesco')" :options="opcoesParentesco" :error="formEncarregado.errors.value.parentesco" />
                </div>
                <div class="col-sm-4"><Field v-model="formEncarregado.campos.contacto" :label="$t('Contacto')" :error="formEncarregado.errors.value.contacto" /></div>
                <div class="col-sm-4"><Field v-model="formEncarregado.campos.profissao" :label="$t('Profissão')" :error="formEncarregado.errors.value.profissao" /></div>
                <div v-if="encarregadoEmEdicao" class="col-12 form-check ms-2">
                    <input id="enc-activo" v-model="formEncarregado.campos.ativo" type="checkbox" class="form-check-input" />
                    <label for="enc-activo" class="form-check-label small">{{ $t('Conta activa (pode entrar no sistema)') }}</label>
                </div>
            </form>
            <template #footer>
                <button class="btn btn-outline-secondary" @click="modalEncarregado = false">{{ $t('Cancelar') }}</button>
                <button class="btn btn-primary" form="form-encarregado" :disabled="formEncarregado.processing.value">
                    <Spinner v-if="formEncarregado.processing.value" /> {{ $t('Guardar') }}
                </button>
            </template>
        </Modal>
    </template>
</template>
