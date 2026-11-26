<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import api from '../../api';
import { confirmar, useForm, useLista } from '../../composables/useForm';
import { t } from '../../i18n';
import { auth } from '../../stores/auth';
import EmptyState from '../EmptyState.vue';
import Field from '../Field.vue';
import Icon from '../Icon.vue';
import Loading from '../Loading.vue';
import Modal from '../Modal.vue';
import Pagination from '../Pagination.vue';
import Spinner from '../Spinner.vue';
import ListaPermissoes from './ListaPermissoes.vue';

/**
 * Utilizadores no âmbito de quem gere (plataforma: todos; rede: a rede e as suas escolas;
 * escola: a própria), com os perfis e as permissões adicionais aplicáveis ao nível de cada um.
 * A plataforma cria também contas da plataforma (Administrador), sem escola nem rede.
 */
const props = defineProps({
    entidades: { type: Array, required: true },
});

// Perfis que exigem a ficha criada no respectivo módulo (alunos, professores, encarregados).
const PERFIS_COM_FICHA = ['aluno', 'professor', 'encarregado'];
// Valor do selector que representa as contas da plataforma (entidade_id nulo).
const PLATAFORMA = 'plataforma';

const { itens, meta, carregando, carregar } = useLista();
const filtros = ref({ q: '', entidade_id: null, perfil_id: null, ativo: null, page: 1 });
const editando = ref(null);
const modal = ref(false);
const { campos, errors, processing, reset, submit } = useForm();

const perfisDisponiveis = ref([]);
const modulos = ref([]);
const perfisFiltro = ref([]);
const carregandoAcessos = ref(false);

const podeGerir = computed(() => auth.pode('utilizadores.gerir'));
const podeAtribuir = computed(() => auth.pode('perfis.atribuir'));
const propria = computed(() => editando.value?.id === auth.user.id);

const daPlataforma = computed(() => auth.nivel === 'plataforma');

const opcoesEntidade = computed(() => [
    ...(daPlataforma.value ? [{ value: PLATAFORMA, label: t('Plataforma · conta de administração') }] : []),
    ...props.entidades.map((entidade) => ({ value: entidade.id, label: `${entidade.nivel_label} · ${entidade.nome}` })),
]);

const nivelDaEntidade = computed(() =>
    campos.entidade_id === PLATAFORMA ? 'plataforma' : props.entidades.find((entidade) => entidade.id === campos.entidade_id)?.nivel ?? auth.nivel,
);

function entidadeParaEnvio(valor) {
    return valor === PLATAFORMA ? null : valor;
}

const grupos = computed(() => {
    const porGrupo = {};
    for (const perfil of perfisDisponiveis.value) (porGrupo[perfil.grupo ?? t('Outros')] ??= []).push(perfil);
    return porGrupo;
});

const herdadas = computed(() => [
    ...new Set(perfisDisponiveis.value.filter((perfil) => campos.perfis?.includes(perfil.id)).flatMap((perfil) => perfil.permissoes)),
]);

const totalEfectivas = computed(() => new Set([...herdadas.value, ...(campos.permissoes ?? [])]).size);

function buscar() {
    carregar(() => api.get('/users', { params: filtros.value }));
}

let temporizador;
watch(
    () => [filtros.value.q, filtros.value.entidade_id, filtros.value.perfil_id, filtros.value.ativo],
    () => {
        clearTimeout(temporizador);
        temporizador = setTimeout(() => {
            filtros.value.page = 1;
            buscar();
        }, 300);
    },
);

onMounted(async () => {
    buscar();
    if (podeAtribuir.value) {
        perfisFiltro.value = (await api.get('/perfis')).data.data;
    }
});

async function carregarAcessos() {
    if (!podeAtribuir.value || !modal.value) return;
    carregandoAcessos.value = true;
    try {
        const [perfis, permissoes] = await Promise.all([
            api.get('/perfis', { params: { entidade_id: entidadeParaEnvio(campos.entidade_id) ?? '' } }),
            api.get('/permissoes', { params: { nivel: nivelDaEntidade.value } }),
        ]);
        perfisDisponiveis.value = perfis.data.data;
        modulos.value = permissoes.data.data;

        // Ao mudar de entidade, mantém apenas o que continua aplicável.
        const ids = new Set(perfisDisponiveis.value.map((perfil) => perfil.id));
        const chaves = new Set(modulos.value.flatMap((modulo) => modulo.permissoes.map((p) => p.chave)));
        campos.perfis = (campos.perfis ?? []).filter((id) => ids.has(id));
        campos.permissoes = (campos.permissoes ?? []).filter((chave) => chaves.has(chave));
    } finally {
        carregandoAcessos.value = false;
    }
}

watch(() => campos.entidade_id, carregarAcessos);

function abrir(user = null) {
    editando.value = user;
    reset(
        user
            ? {
                  name: user.name,
                  email: user.email,
                  password: '',
                  ativo: user.ativo,
                  entidade_id: user.entidade_id ?? PLATAFORMA,
                  perfis: user.perfis.map((perfil) => perfil.id),
                  permissoes: [...user.permissoes_directas],
              }
            : {
                  name: '',
                  email: '',
                  password: '',
                  ativo: true,
                  entidade_id: auth.user.entidade_id ?? props.entidades[0]?.id ?? PLATAFORMA,
                  perfis: [],
                  permissoes: [],
              },
    );
    modal.value = true;
    carregarAcessos();
}

function perfilBloqueado(perfil) {
    return perfil.sistema && PERFIS_COM_FICHA.includes(perfil.slug) && !editando.value?.perfis.some((atribuido) => atribuido.id === perfil.id);
}

function alternarPerfil(perfil) {
    campos.perfis = campos.perfis.includes(perfil.id) ? campos.perfis.filter((id) => id !== perfil.id) : [...campos.perfis, perfil.id];
}

function dadosParaEnvio(dados) {
    const envio = { name: dados.name, email: dados.email, password: dados.password, ativo: dados.ativo };
    if (!propria.value) {
        envio.entidade_id = entidadeParaEnvio(dados.entidade_id);
        if (podeAtribuir.value) {
            envio.perfis = dados.perfis;
            envio.permissoes = dados.permissoes;
        }
    }
    return envio;
}

async function guardar() {
    const ok = await submit(
        (dados) => (editando.value ? api.put(`/users/${editando.value.id}`, dadosParaEnvio(dados)) : api.post('/users', dadosParaEnvio(dados))),
        editando.value ? t('Utilizador actualizado.') : t('Utilizador criado.'),
    );
    if (ok) {
        modal.value = false;
        buscar();
    }
}

async function alternarEstado(user) {
    await api.put(`/users/${user.id}`, { name: user.name, email: user.email, ativo: !user.ativo });
    buscar();
}

async function eliminar(user) {
    if (await confirmar(t('Eliminar a conta de {nome}? Esta acção não pode ser desfeita.', { nome: user.name }), () => api.delete(`/users/${user.id}`))) buscar();
}

defineExpose({ abrir });
</script>

<template>
    <div class="card">
        <div class="card-header bg-surface d-flex flex-wrap align-items-center gap-2 py-3">
            <input v-model="filtros.q" type="search" class="form-control" style="max-width: 16rem" :placeholder="$t('Pesquisar nome ou email…')" />
            <select v-if="daPlataforma || entidades.length > 1" v-model="filtros.entidade_id" class="form-select" style="max-width: 16rem">
                <option :value="null">{{ $t('Todas as escolas e redes') }}</option>
                <option v-if="daPlataforma" :value="PLATAFORMA">{{ $t('Contas da plataforma') }}</option>
                <option v-for="entidade in entidades" :key="entidade.id" :value="entidade.id">{{ entidade.nivel_label }} · {{ entidade.nome }}</option>
            </select>
            <select v-if="perfisFiltro.length" v-model="filtros.perfil_id" class="form-select" style="max-width: 14rem">
                <option :value="null">{{ $t('Todos os perfis') }}</option>
                <option v-for="perfil in perfisFiltro" :key="perfil.id" :value="perfil.id">{{ perfil.nome }}</option>
            </select>
            <select v-model="filtros.ativo" class="form-select" style="max-width: 10rem">
                <option :value="null">{{ $t('Todos os estados') }}</option>
                <option :value="1">{{ $t('Activos') }}</option>
                <option :value="0">{{ $t('Desactivados') }}</option>
            </select>
            <button v-if="podeGerir" class="btn btn-primary ms-auto" @click="abrir()"><Icon name="plus" :size="16" /> {{ $t('Novo utilizador') }}</button>
        </div>
        <Loading v-if="carregando" />
        <div v-else class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>{{ $t('Nome') }}</th>
                        <th>{{ $t('Entidade') }}</th>
                        <th>{{ $t('Perfis') }}</th>
                        <th>{{ $t('Estado') }}</th>
                        <th class="text-end">{{ $t('Acções') }}</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="user in itens" :key="user.id">
                        <td>
                            <p class="fw-medium mb-0">{{ user.name }}</p>
                            <p class="text-xs text-body-secondary mb-0">{{ user.email }}</p>
                        </td>
                        <td class="small">
                            <span class="badge text-bg-light border me-1">{{ user.nivel_label }}</span>
                            {{ user.entidade?.nome ?? '' }}
                        </td>
                        <td>
                            <div class="d-flex flex-wrap gap-1">
                                <span v-for="perfil in user.perfis" :key="perfil.id" class="badge text-bg-primary bg-opacity-75">{{ perfil.nome }}</span>
                                <span v-if="user.permissoes_directas.length" class="badge text-bg-warning" :title="user.permissoes_directas.join(', ')">
                                    {{ $t('+{n} permissões', { n: user.permissoes_directas.length }) }}
                                </span>
                                <span v-if="!user.perfis.length && !user.permissoes_directas.length" class="text-xs text-body-tertiary">{{ $t('Sem perfil') }}</span>
                            </div>
                        </td>
                        <td>
                            <span class="badge" :class="user.ativo ? 'text-bg-success' : 'text-bg-danger'">{{ user.ativo ? $t('Activo') : $t('Desactivado') }}</span>
                        </td>
                        <td class="text-end text-nowrap">
                            <template v-if="user.id !== auth.user.id && podeGerir">
                                <button class="btn btn-sm btn-link text-decoration-none" @click="alternarEstado(user)">{{ user.ativo ? $t('Desactivar') : $t('Activar') }}</button>
                                <button class="btn btn-sm btn-light" :title="$t('Editar')" @click="abrir(user)"><Icon name="edit" :size="16" /></button>
                                <button class="btn btn-sm btn-light text-danger" :title="$t('Eliminar')" @click="eliminar(user)"><Icon name="trash" :size="16" /></button>
                            </template>
                            <button v-else-if="user.id === auth.user.id && podeGerir" class="btn btn-sm btn-light" :title="$t('Editar')" @click="abrir(user)"><Icon name="edit" :size="16" /></button>
                        </td>
                    </tr>
                </tbody>
            </table>
            <EmptyState v-if="!itens.length" :message="$t('Nenhum utilizador encontrado.')" />
        </div>
        <Pagination :meta="meta" @page="(p) => { filtros.page = p; buscar(); }" />
    </div>

    <Modal v-if="modal" :title="editando ? $t('Editar utilizador') : $t('Novo utilizador')" size="lg" @close="modal = false">
        <form id="form-user" class="d-grid gap-3" @submit.prevent="guardar">
            <div class="row g-3">
                <div class="col-md-6"><Field v-model="campos.name" :label="$t('Nome completo')" :error="errors.name" required /></div>
                <div class="col-md-6"><Field v-model="campos.email" :label="$t('Email')" type="email" :error="errors.email" required /></div>
                <div class="col-md-6">
                    <Field
                        v-model="campos.password"
                        :label="$t('Palavra-passe')"
                        type="password"
                        :error="errors.password"
                        :required="!editando"
                        :hint="editando ? $t('Deixe em branco para manter a actual.') : $t('Mínimo 6 caracteres.')"
                    />
                </div>
                <div v-if="!propria && opcoesEntidade.length > 1" class="col-md-6">
                    <Field v-model="campos.entidade_id" :label="$t('Escola / rede')" :options="opcoesEntidade" :error="errors.entidade_id" required />
                </div>
            </div>

            <template v-if="podeAtribuir && !propria">
                <Loading v-if="carregandoAcessos" />
                <template v-else>
                    <div>
                        <div class="d-flex align-items-baseline justify-content-between">
                            <h3 class="h6 fw-semibold mb-1">{{ $t('Perfis') }}</h3>
                            <span class="text-xs text-body-secondary">{{ $t('{n} permissões efectivas', { n: totalEfectivas }) }}</span>
                        </div>
                        <p class="text-xs text-body-secondary mb-2">{{ $t('Os perfis disponíveis dependem do nível da entidade do utilizador.') }}</p>
                        <div v-if="errors.perfis" class="small text-danger mb-2">{{ errors.perfis }}</div>
                        <div class="border rounded-3 p-2 overflow-y-auto" style="max-height: 16rem">
                            <div v-for="(perfis, grupo) in grupos" :key="grupo" class="mb-2">
                                <p class="text-xxs text-uppercase ls-wide text-body-secondary mb-1">{{ grupo }}</p>
                                <div class="row g-1">
                                    <div v-for="perfil in perfis" :key="perfil.id" class="col-md-6">
                                        <label class="d-flex align-items-start gap-2 small p-1 rounded" :class="{ 'opacity-50': perfilBloqueado(perfil) }" :title="perfil.restricoes ?? ''">
                                            <input type="checkbox" class="form-check-input mt-1" :checked="campos.perfis.includes(perfil.id)" :disabled="perfilBloqueado(perfil)" @change="alternarPerfil(perfil)" />
                                            <span>
                                                {{ perfil.nome }}
                                                <span class="text-xs text-body-tertiary">({{ perfil.permissoes.length }})</span>
                                                <span v-if="!perfil.sistema" class="badge text-bg-info ms-1">{{ $t('personalizado') }}</span>
                                            </span>
                                        </label>
                                    </div>
                                </div>
                            </div>
                            <EmptyState v-if="!perfisDisponiveis.length" :message="$t('Não há perfis para este nível.')" />
                        </div>
                        <p class="text-xs text-body-tertiary mt-1 mb-0">{{ $t('Alunos, professores e encarregados são criados nos respectivos menus.') }}</p>
                    </div>

                    <div>
                        <h3 class="h6 fw-semibold mb-1">{{ $t('Permissões adicionais') }}</h3>
                        <p class="text-xs text-body-secondary mb-2">{{ $t('Concedidas directamente ao utilizador, além das dos perfis seleccionados.') }}</p>
                        <div v-if="errors.permissoes" class="small text-danger mb-2">{{ errors.permissoes }}</div>
                        <ListaPermissoes v-model="campos.permissoes" :modulos="modulos" :herdadas="herdadas" />
                    </div>
                </template>
            </template>
            <p v-else-if="propria" class="small text-body-secondary mb-0">{{ $t('Não pode alterar os seus próprios perfis, entidade ou estado.') }}</p>
        </form>
        <template #footer>
            <button class="btn btn-outline-secondary" @click="modal = false">{{ $t('Cancelar') }}</button>
            <button class="btn btn-primary" form="form-user" :disabled="processing"><Spinner v-if="processing" /> {{ $t('Guardar') }}</button>
        </template>
    </Modal>
</template>
