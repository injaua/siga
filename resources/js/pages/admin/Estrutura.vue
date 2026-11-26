<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { useRouter } from 'vue-router';
import api from '../../api';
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
import { carregarOpcoes, mudarEscola } from '../../session';
import { auth } from '../../stores/auth';

/**
 * Escolas e redes de escolas no âmbito do utilizador. A plataforma regista redes e escolas e
 * integra escolas numa rede; uma rede regista as suas escolas. Ao registar, o sistema cria
 * automaticamente o administrador e as configurações próprias da escola.
 */
const router = useRouter();
const { itens, meta, carregando, carregar } = useLista();
const filtros = ref({ q: '', nivel: null, rede_id: null, page: 1 });
const redes = ref([]);
const modal = ref(false);
const editando = ref(null);
const comDirector = ref(false);
const { campos, errors, processing, reset, submit } = useForm();

const podeGerir = computed(() => auth.pode('estrutura.gerir'));
const podeSuspender = computed(() => auth.pode('estrutura.suspender'));
const podeConfigurar = computed(() => auth.pode('escola.configurar'));
const podePersonalizar = computed(() => auth.pode('identidade.configurar'));
const niveisCriaveis = computed(() => auth.opcoes?.niveis_subordinados ?? []);
const daPlataforma = computed(() => auth.nivel === 'plataforma');

const opcoesRede = computed(() => redes.value.map((rede) => ({ value: rede.id, label: rede.nome })));
const opcoesNivel = computed(() => (auth.opcoes?.niveis ?? []).filter((nivel) => nivel.value !== 'plataforma'));
// A rede de uma escola é escolhida pela plataforma (ao registar ou editar).
const escolheRede = computed(() => daPlataforma.value && campos.nivel === 'escola' && opcoesRede.value.length > 0);

function buscar() {
    carregar(() => api.get('/entidades', { params: filtros.value }));
}

async function carregarRedes() {
    redes.value = (await api.get('/entidades', { params: { todas: 1, nivel: 'rede' } })).data.data;
}

let temporizador;
watch(
    () => [filtros.value.q, filtros.value.nivel, filtros.value.rede_id],
    () => {
        clearTimeout(temporizador);
        temporizador = setTimeout(() => {
            filtros.value.page = 1;
            buscar();
        }, 300);
    },
);

onMounted(() => {
    buscar();
    carregarRedes();
});

function camposDaEntidade(entidade = null) {
    return {
        nome: entidade?.nome ?? '',
        codigo: entidade?.codigo ?? '',
        rede_id: entidade?.rede_id ?? null,
        provincia: entidade?.provincia ?? '',
        distrito: entidade?.distrito ?? '',
        zip: entidade?.zip ?? '',
        localizacao: entidade?.localizacao ?? '',
        contacto: entidade?.contacto ?? '',
        email: entidade?.email ?? '',
        tipo_escola: entidade?.tipo_escola ?? '',
        nivel_ensino: entidade?.nivel_ensino ?? '',
    };
}

function nova(nivel = 'escola') {
    editando.value = null;
    comDirector.value = false;
    reset({
        ...camposDaEntidade(),
        nivel: niveisCriaveis.value.some((item) => item.value === nivel) ? nivel : niveisCriaveis.value[0]?.value ?? null,
        administrador: { name: '', email: '', password: '' },
        director: { name: '', email: '', password: '' },
    });
    modal.value = true;
}

function editar(entidade) {
    editando.value = entidade;
    reset({ ...camposDaEntidade(entidade), nivel: entidade.nivel });
    modal.value = true;
}

function corpoEntidade(dados) {
    const corpo = { ...dados };
    if (corpo.nivel !== 'escola') {
        for (const campo of ['rede_id', 'provincia', 'distrito', 'zip', 'tipo_escola', 'nivel_ensino', 'director']) delete corpo[campo];
    }
    if (!escolheRede.value) delete corpo.rede_id;
    if (editando.value) {
        delete corpo.nivel;
        delete corpo.administrador;
        delete corpo.director;
    } else if (!comDirector.value) {
        delete corpo.director;
    }
    return corpo;
}

async function guardar() {
    const ok = await submit(
        (dados) => (editando.value ? api.put(`/entidades/${editando.value.id}`, corpoEntidade(dados)) : api.post('/entidades', corpoEntidade(dados))),
        editando.value ? t('Dados actualizados.') : t('Registo criado. O administrador já pode iniciar sessão.'),
    );
    if (ok) {
        modal.value = false;
        buscar();
        carregarRedes();
        carregarOpcoes();
    }
}

async function configurar(escola) {
    await mudarEscola(escola.id);
    router.push({ name: 'configuracoes' });
}

async function alternarEstado(entidade) {
    const mensagem = entidade.activo
        ? t('Suspender {nome}? Os utilizadores desta entidade deixam de conseguir aceder.', { nome: entidade.nome })
        : t('Reactivar {nome}?', { nome: entidade.nome });
    if (await confirmar(mensagem, () => api.post(`/entidades/${entidade.id}/estado`), entidade.activo ? t('Entidade suspensa.') : t('Entidade reactivada.'))) buscar();
}

async function eliminar(entidade) {
    if (await confirmar(t('Eliminar {nome}? Esta acção não pode ser desfeita.', { nome: entidade.nome }), () => api.delete(`/entidades/${entidade.id}`))) {
        buscar();
        carregarRedes();
    }
}
</script>

<template>
    <PageHeader :title="$t('Escolas e redes')" :subtitle="daPlataforma ? $t('Registe e configure as escolas e as redes de escolas.') : $t('Escolas da rede {nome}.', { nome: auth.user?.entidade?.nome ?? '' })">
        <template v-if="podeGerir">
            <button v-if="niveisCriaveis.some((nivel) => nivel.value === 'rede')" class="btn btn-outline-primary" @click="nova('rede')"><Icon name="globe" :size="16" /> {{ $t('Nova rede') }}</button>
            <button v-if="niveisCriaveis.some((nivel) => nivel.value === 'escola')" class="btn btn-primary" @click="nova('escola')"><Icon name="plus" :size="16" /> {{ $t('Registar Escola') }}</button>
        </template>
    </PageHeader>

    <div class="card">
        <div class="card-header bg-surface d-flex flex-wrap gap-2 py-3">
            <input v-model="filtros.q" type="search" class="form-control" style="max-width: 18rem" :placeholder="$t('Pesquisar nome, código ou distrito…')" />
            <select v-if="daPlataforma" v-model="filtros.nivel" class="form-select" style="max-width: 12rem">
                <option :value="null">{{ $t('Escolas e redes') }}</option>
                <option v-for="nivel in opcoesNivel" :key="nivel.value" :value="nivel.value">{{ nivel.label }}</option>
            </select>
            <select v-if="daPlataforma && redes.length" v-model="filtros.rede_id" class="form-select" style="max-width: 16rem">
                <option :value="null">{{ $t('Todas as redes') }}</option>
                <option v-for="rede in redes" :key="rede.id" :value="rede.id">{{ rede.nome }}</option>
            </select>
        </div>
        <Loading v-if="carregando" />
        <div v-else class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>{{ $t('Nome') }}</th>
                        <th>{{ $t('Tipo') }}</th>
                        <th>{{ $t('Localização') }}</th>
                        <th>{{ $t('Estado') }}</th>
                        <th class="text-center">{{ $t('Utilizadores') }}</th>
                        <th class="text-end">{{ $t('Acções') }}</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="entidade in itens" :key="entidade.id" :class="{ 'opacity-50': !entidade.activo }">
                        <td>
                            <p class="fw-medium mb-0">{{ entidade.nome }}</p>
                            <p class="text-xs text-body-secondary mb-0">
                                {{ entidade.codigo ?? '' }}
                                <template v-if="entidade.rede"> · {{ $t('Rede: {nome}', { nome: entidade.rede.nome }) }}</template>
                                <template v-if="entidade.nivel === 'rede'"> · {{ $t('{n} escolas', { n: entidade.escolas_da_rede_count ?? 0 }) }}</template>
                            </p>
                        </td>
                        <td><span class="badge text-bg-light border">{{ entidade.nivel_label }}</span></td>
                        <td class="small">{{ entidade.localizacao_administrativa || '—' }}</td>
                        <td>
                            <span v-if="entidade.activo" class="badge text-bg-success">{{ $t('Activa') }}</span>
                            <span v-else class="badge text-bg-danger">{{ $t('Suspensa') }}</span>
                        </td>
                        <td class="text-center small">{{ entidade.users_count ?? '—' }}</td>
                        <td class="text-end text-nowrap">
                            <button v-if="entidade.nivel === 'escola' && podeConfigurar" class="btn btn-sm btn-light" :title="$t('Configurações da escola')" @click="configurar(entidade)">
                                <Icon name="settings" :size="16" />
                            </button>
                            <RouterLink
                                v-if="podePersonalizar"
                                :to="{ name: 'personalizacao', query: { entidade_id: entidade.id } }"
                                class="btn btn-sm btn-light"
                                :title="$t('Personalização (logótipo, cores…)')"
                            >
                                <Icon name="eye" :size="16" />
                            </RouterLink>
                            <RouterLink
                                v-if="auth.pode('ia.configurar', 'comunicacao.configurar')"
                                :to="{ name: 'integracoes', query: { entidade_id: entidade.id } }"
                                class="btn btn-sm btn-light"
                                :title="$t('Integrações (IA, SMS, WhatsApp)')"
                            >
                                <Icon name="link" :size="16" />
                            </RouterLink>
                            <button v-if="entidade.editavel" class="btn btn-sm btn-light" :title="$t('Editar')" @click="editar(entidade)"><Icon name="edit" :size="16" /></button>
                            <template v-if="podeSuspender && entidade.id !== auth.user.entidade_id">
                                <button class="btn btn-sm btn-light" :title="entidade.activo ? $t('Suspender') : $t('Reactivar')" @click="alternarEstado(entidade)">
                                    <Icon :name="entidade.activo ? 'lock' : 'check'" :size="16" />
                                </button>
                                <button class="btn btn-sm btn-light text-danger" :title="$t('Eliminar')" @click="eliminar(entidade)"><Icon name="trash" :size="16" /></button>
                            </template>
                        </td>
                    </tr>
                </tbody>
            </table>
            <EmptyState v-if="!itens.length" :message="$t('Nenhuma escola ou rede encontrada.')" />
        </div>
        <Pagination :meta="meta" @page="(p) => { filtros.page = p; buscar(); }" />
    </div>

    <Modal
        v-if="modal"
        :title="editando ? $t('Editar {nome}', { nome: editando.nome }) : campos.nivel === 'rede' ? $t('Nova rede de escolas') : $t('Registar Escola')"
        size="lg"
        @close="modal = false"
    >
        <form id="form-entidade" class="d-grid gap-3" @submit.prevent="guardar">
            <div class="row g-3">
                <div class="col-md-8"><Field v-model="campos.nome" :label="$t('Nome')" :error="errors.nome" required /></div>
                <div class="col-md-4"><Field v-model="campos.codigo" :label="$t('Código')" :error="errors.codigo" /></div>
                <div v-if="escolheRede" class="col-md-6">
                    <Field
                        v-model="campos.rede_id"
                        :label="$t('Rede de escolas')"
                        :options="opcoesRede"
                        :error="errors.rede_id"
                        :vazio="$t('— Escola independente —')"
                        :hint="editando ? $t('A escola mantém todos os seus dados ao mudar de rede.') : ''"
                    />
                </div>
            </div>

            <template v-if="campos.nivel === 'escola'">
                <div>
                    <h3 class="h6 fw-semibold mb-2">{{ $t('Localização administrativa') }}</h3>
                    <div class="row g-3">
                        <div class="col-md-4"><Field v-model="campos.provincia" :label="$t('Província')" :error="errors.provincia" /></div>
                        <div class="col-md-4"><Field v-model="campos.distrito" :label="$t('Distrito')" :error="errors.distrito" /></div>
                        <div class="col-md-4"><Field v-model="campos.zip" :label="$t('ZIP (opcional)')" :error="errors.zip" /></div>
                    </div>
                </div>
                <div class="row g-3">
                    <div class="col-md-6"><Field v-model="campos.tipo_escola" :label="$t('Tipo de escola')" :placeholder="$t('Pública, Privada, Comunitária…')" :error="errors.tipo_escola" /></div>
                    <div class="col-md-6"><Field v-model="campos.nivel_ensino" :label="$t('Nível de ensino')" :placeholder="$t('Ensino Secundário Geral…')" :error="errors.nivel_ensino" /></div>
                </div>
            </template>
            <div class="row g-3">
                <div class="col-md-6"><Field v-model="campos.localizacao" :label="$t('Endereço')" :error="errors.localizacao" /></div>
                <div class="col-md-3"><Field v-model="campos.contacto" :label="$t('Contacto')" :error="errors.contacto" /></div>
                <div class="col-md-3"><Field v-model="campos.email" :label="$t('Email')" type="email" :error="errors.email" /></div>
            </div>

            <template v-if="!editando">
                <div class="border rounded-3 p-3 bg-body-tertiary">
                    <h3 class="h6 fw-semibold mb-1"><Icon name="shield" :size="16" /> {{ $t('Administrador') }}</h3>
                    <p class="text-xs text-body-secondary mb-2">
                        {{ campos.nivel === 'rede' ? $t('A conta é criada com o perfil de Administrador da Rede e acesso às escolas da rede.') : $t('A conta é criada com o perfil de Administrador da Escola e acesso aos dados e configurações desta escola.') }}
                    </p>
                    <div class="row g-3">
                        <div class="col-md-4"><Field v-model="campos.administrador.name" :label="$t('Nome')" :error="errors['administrador.name']" required /></div>
                        <div class="col-md-4"><Field v-model="campos.administrador.email" :label="$t('Email')" type="email" :error="errors['administrador.email']" required /></div>
                        <div class="col-md-4"><Field v-model="campos.administrador.password" :label="$t('Palavra-passe')" type="password" :error="errors['administrador.password']" required /></div>
                    </div>
                </div>
                <div v-if="campos.nivel === 'escola'" class="border rounded-3 p-3">
                    <label class="form-check mb-0">
                        <input v-model="comDirector" type="checkbox" class="form-check-input" />
                        <span class="form-check-label small fw-medium">{{ $t('Criar também a conta do Director da Escola') }}</span>
                    </label>
                    <div v-if="comDirector" class="row g-3 mt-1">
                        <div class="col-md-4"><Field v-model="campos.director.name" :label="$t('Nome')" :error="errors['director.name']" required /></div>
                        <div class="col-md-4"><Field v-model="campos.director.email" :label="$t('Email')" type="email" :error="errors['director.email']" required /></div>
                        <div class="col-md-4"><Field v-model="campos.director.password" :label="$t('Palavra-passe')" type="password" :error="errors['director.password']" required /></div>
                    </div>
                </div>
            </template>
        </form>
        <template #footer>
            <button class="btn btn-outline-secondary" @click="modal = false">{{ $t('Cancelar') }}</button>
            <button class="btn btn-primary" form="form-entidade" :disabled="processing"><Spinner v-if="processing" /> {{ $t('Guardar') }}</button>
        </template>
    </Modal>
</template>
