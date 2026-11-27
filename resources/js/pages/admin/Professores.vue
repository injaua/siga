<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { useRoute } from 'vue-router';
import api from '../../api';
import FiltroActivo from '../../components/FiltroActivo.vue';
import FuncoesProfessor from '../../components/acessos/FuncoesProfessor.vue';
import ListaPermissoes from '../../components/acessos/ListaPermissoes.vue';
import EmptyState from '../../components/EmptyState.vue';
import Field from '../../components/Field.vue';
import Icon from '../../components/Icon.vue';
import Loading from '../../components/Loading.vue';
import Modal from '../../components/Modal.vue';
import PageHeader from '../../components/PageHeader.vue';
import Pagination from '../../components/Pagination.vue';
import Spinner from '../../components/Spinner.vue';
import { confirmar, useForm, useLista } from '../../composables/useForm';
import { t } from '../../i18n';
import { auth } from '../../stores/auth';

const { itens, meta, carregando, carregar } = useLista();
// ?disciplina_id=…&rotulo=… (por exemplo a partir do menu do delegado de disciplina).
const route = useRoute();
const filtros = ref({ q: '', page: 1, disciplina_id: route.query.disciplina_id ? Number(route.query.disciplina_id) : undefined });
const modal = ref(false);
const editando = ref(null);
const detalhe = ref(null);
const { campos, errors, processing, reset, submit } = useForm();
const opcoesFuncoes = ref(null);
const abrindo = ref(false);

/** Funções (delegado, coordenador, director de turma…) e permissões adicionais do professor. */
const podeFuncoes = computed(() => auth.pode('atribuicoes.gerir', 'perfis.atribuir'));
const podePermissoes = computed(() => auth.pode('perfis.atribuir') && Boolean(opcoesFuncoes.value?.modulos));

const herdadas = computed(() => {
    const porPerfil = opcoesFuncoes.value?.permissoes_dos_perfis ?? {};
    const perfis = ['professor', ...(campos.funcoes ?? []).map((f) => opcoesFuncoes.value?.funcoes.find((o) => o.value === f.funcao)?.perfil).filter(Boolean)];
    return [...new Set(perfis.flatMap((slug) => porPerfil[slug] ?? []))];
});

function descreverFuncao(funcao) {
    const ambito = funcao.disciplina?.nome ?? funcao.turma?.nome ?? (funcao.classe ? t('{n}.ª classe', { n: funcao.classe }) : null) ?? (funcao.ciclo_label ? `${funcao.ciclo_label} · ${funcao.nivel_label}` : null);
    return ambito ? `${funcao.funcao_label} (${ambito})` : funcao.funcao_label;
}

const buscar = () => carregar(() => api.get('/professores', { params: filtros.value }));

let temporizador;
watch(() => filtros.value.q, () => {
    clearTimeout(temporizador);
    temporizador = setTimeout(() => {
        filtros.value.page = 1;
        buscar();
    }, 300);
});
onMounted(buscar);

async function abrir(professor = null) {
    editando.value = professor;
    abrindo.value = true;
    try {
        // As opções trazem também as disciplinas da escola, escolhidas no formulário.
        if (!opcoesFuncoes.value) opcoesFuncoes.value = (await api.get('/professores/opcoes-funcoes')).data.data;
        const ficha = professor ? (await api.get(`/professores/${professor.id}`)).data.data : null;
        reset(ficha
            ? { name: ficha.name, email: ficha.email, password: '', disciplinas: (ficha.disciplinas ?? []).map((d) => d.id), contacto: ficha.contacto, ativo: ficha.ativo, funcoes: ficha.funcoes ?? [], permissoes: ficha.permissoes ?? [] }
            : { name: '', email: '', password: '', disciplinas: [], contacto: '', ativo: true, funcoes: [], permissoes: [] });
        modal.value = true;
    } finally {
        abrindo.value = false;
    }
}

async function guardar() {
    const dados = { ...campos };
    if (!dados.disciplinas?.length) {
        errors.value = { ...errors.value, disciplinas: t('Escolha pelo menos uma disciplina.') };
        return;
    }
    if (editando.value && !dados.password) delete dados.password;
    if (!podeFuncoes.value) delete dados.funcoes;
    if (!podePermissoes.value) delete dados.permissoes;
    const ok = await submit(
        () => (editando.value ? api.put(`/professores/${editando.value.id}`, dados) : api.post('/professores', dados)),
        editando.value ? t('Professor actualizado.') : t('Professor registado.'),
    );
    if (ok) {
        modal.value = false;
        buscar();
    }
}

async function verDisciplinas(professor) {
    detalhe.value = (await api.get(`/professores/${professor.id}`)).data.data;
}

async function eliminar(professor) {
    const mensagem = t('Eliminar o professor {nome}? As disciplinas atribuídas ficarão sem professor.', { nome: professor.name });
    if (await confirmar(mensagem, () => api.delete(`/professores/${professor.id}`))) buscar();
}
</script>

<template>
    <PageHeader :title="$t('Professores')" :subtitle="$t('Cadastro, disciplinas que leccionam e turmas atribuídas.')">
        <button v-if="auth.pode('professores.gerir')" class="btn btn-primary" :disabled="abrindo" @click="abrir()"><Spinner v-if="abrindo && !editando" /><Icon v-else name="plus" :size="16" /> {{ $t('Novo professor') }}</button>
    </PageHeader>
    <FiltroActivo v-if="filtros.disciplina_id" :texto="$t('Só os professores de {disciplina}.', { disciplina: route.query.rotulo ?? '' })" :limpar="{ name: 'professores' }" />

    <div class="card">
        <div class="card-header bg-surface py-3">
            <input v-model="filtros.q" type="search" class="form-control" style="max-width: 18rem" :placeholder="$t('Nome ou disciplina…')" />
        </div>
        <Loading v-if="carregando" />
        <div v-else class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>{{ $t('Nome') }}</th>
                        <th>{{ $t('Disciplinas que lecciona') }}</th>
                        <th>{{ $t('Contacto') }}</th>
                        <th>{{ $t('Disciplinas atribuídas') }}</th>
                        <th>{{ $t('Estado') }}</th>
                        <th class="text-end">{{ $t('Acções') }}</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="p in itens" :key="p.id">
                        <td>
                            <p class="fw-medium mb-0">{{ p.name }}</p>
                            <p class="text-xs text-body-secondary mb-0">{{ p.email }}</p>
                            <div v-if="p.funcoes?.length" class="d-flex flex-wrap gap-1 mt-1">
                                <span v-for="funcao in p.funcoes" :key="funcao.id" class="badge text-bg-primary bg-opacity-10 text-primary fw-normal">{{ descreverFuncao(funcao) }}</span>
                            </div>
                        </td>
                        <td>
                            <div v-if="p.disciplinas?.length" class="d-flex flex-wrap gap-1">
                                <span v-for="d in p.disciplinas" :key="d.id" class="badge text-bg-light border fw-normal">{{ d.nome }}</span>
                            </div>
                            <span v-else>{{ p.especialidade ?? '—' }}</span>
                        </td>
                        <td>{{ p.contacto ?? '—' }}</td>
                        <td>
                            <button class="btn btn-link btn-sm p-0 text-decoration-none" @click="verDisciplinas(p)">
                                {{ $t('{n} turma(s)/disciplina(s)', { n: p.turma_disciplinas_count }) }}
                            </button>
                        </td>
                        <td>
                            <span class="badge" :class="p.ativo ? 'text-bg-success' : 'text-bg-danger'">{{ p.ativo ? $t('Activo') : $t('Desactivado') }}</span>
                        </td>
                        <td class="text-end text-nowrap">
                            <button v-if="auth.pode('professores.gerir')" class="btn btn-sm btn-light" :title="$t('Editar')" :disabled="abrindo" @click="abrir(p)"><Icon name="edit" :size="16" /></button>
                            <button v-if="auth.pode('professores.gerir')" class="btn btn-sm btn-light text-danger" :title="$t('Eliminar')" @click="eliminar(p)">
                                <Icon name="trash" :size="16" />
                            </button>
                        </td>
                    </tr>
                </tbody>
            </table>
            <EmptyState v-if="!itens.length" :message="$t('Nenhum professor registado.')" />
        </div>
        <Pagination :meta="meta" @page="(p) => { filtros.page = p; buscar(); }" />
    </div>

    <Modal v-if="modal" :title="editando ? $t('Editar professor') : $t('Novo professor')" size="lg" @close="modal = false">
        <form id="form-prof" class="row g-3" @submit.prevent="guardar">
            <div class="col-12"><Field v-model="campos.name" :label="$t('Nome completo')" :error="errors.name" required /></div>
            <div class="col-sm-6"><Field v-model="campos.email" :label="$t('Email')" type="email" :error="errors.email" required /></div>
            <div class="col-sm-6">
                <Field
                    v-model="campos.password"
                    :label="$t('Palavra-passe')"
                    type="password"
                    :error="errors.password"
                    :required="!editando"
                    :hint="editando ? $t('Deixe vazio para manter.') : ''"
                />
            </div>
            <div class="col-sm-6"><Field v-model="campos.contacto" :label="$t('Contacto')" :error="errors.contacto" /></div>
            <fieldset class="col-12">
                <legend class="form-label small mb-1">{{ $t('Disciplinas que lecciona') }} <span class="text-danger">*</span></legend>
                <p v-if="!opcoesFuncoes?.disciplinas?.length" class="small text-body-secondary mb-0">{{ $t('A escola ainda não tem disciplinas registadas.') }}</p>
                <div v-else class="row row-cols-2 row-cols-md-3 g-1 border rounded p-2 mx-0" :class="{ 'border-danger': errors.disciplinas }" style="max-height: 12rem; overflow-y: auto">
                    <label v-for="d in opcoesFuncoes.disciplinas" :key="d.id" class="form-check small mb-0">
                        <input v-model="campos.disciplinas" type="checkbox" class="form-check-input" :value="d.id" />
                        <span class="form-check-label">{{ d.nome }}</span>
                    </label>
                </div>
                <div v-if="errors.disciplinas" class="small text-danger mt-1">{{ errors.disciplinas }}</div>
            </fieldset>
            <div v-if="editando" class="col-12 form-check ms-2">
                <input id="prof-activo" v-model="campos.ativo" type="checkbox" class="form-check-input" />
                <label for="prof-activo" class="form-check-label small">{{ $t('Conta activa') }}</label>
            </div>
            <fieldset v-if="podeFuncoes && opcoesFuncoes" class="col-12">
                <legend class="h6 fw-semibold mb-1">{{ $t('Funções') }}</legend>
                <p class="text-xs text-body-secondary mb-2">{{ $t('Cada função dá ao professor o perfil correspondente e o âmbito na planificação pedagógica (o que vê e elabora).') }}</p>
                <FuncoesProfessor v-model="campos.funcoes" :opcoes="opcoesFuncoes" :erros="errors" />
            </fieldset>
            <details v-if="podePermissoes" class="col-12">
                <summary class="h6 fw-semibold mb-0">{{ $t('Permissões adicionais') }} <span class="badge text-bg-light border fw-normal">{{ campos.permissoes?.length ?? 0 }}</span></summary>
                <p class="text-xs text-body-secondary mt-2 mb-2">{{ $t('As permissões do perfil de professor e das funções escolhidas já estão marcadas. Marque outras só se o professor precisar delas.') }}</p>
                <ListaPermissoes v-model="campos.permissoes" :modulos="opcoesFuncoes.modulos" :herdadas="herdadas" />
                <p v-if="errors.permissoes" class="small text-danger mb-0">{{ errors.permissoes }}</p>
            </details>
        </form>
        <template #footer>
            <button class="btn btn-outline-secondary" @click="modal = false">{{ $t('Cancelar') }}</button>
            <button class="btn btn-primary" form="form-prof" :disabled="processing"><Spinner v-if="processing" /> {{ $t('Guardar') }}</button>
        </template>
    </Modal>

    <Modal v-if="detalhe" :title="$t('Disciplinas de {nome}', { nome: detalhe.name })" @close="detalhe = null">
        <ul class="list-group list-group-flush small">
            <li v-for="td in detalhe.turma_disciplinas" :key="td.id" class="list-group-item d-flex align-items-center justify-content-between px-0">
                <span class="fw-medium">{{ td.disciplina.nome }}</span>
                <RouterLink :to="{ name: 'turma', params: { id: td.turma.id } }" class="badge text-bg-primary bg-opacity-10 text-primary text-decoration-none" @click="detalhe = null">
                    {{ td.turma.nome }} · {{ td.turma.ano_lectivo }}
                </RouterLink>
            </li>
        </ul>
        <EmptyState v-if="!detalhe.turma_disciplinas.length" :message="$t('Sem disciplinas atribuídas. Atribua no detalhe de cada turma.')" />
    </Modal>

</template>
