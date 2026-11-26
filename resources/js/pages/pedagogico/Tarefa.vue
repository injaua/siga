<script setup>
import { computed, onMounted, ref } from 'vue';
import { useRoute } from 'vue-router';
import api, { download, parseError } from '../../api';
import EmptyState from '../../components/EmptyState.vue';
import Field from '../../components/Field.vue';
import Icon from '../../components/Icon.vue';
import Loading from '../../components/Loading.vue';
import Modal from '../../components/Modal.vue';
import PageHeader from '../../components/PageHeader.vue';
import { useForm } from '../../composables/useForm';
import Spinner from '../../components/Spinner.vue';
import { t } from '../../i18n';
import { auth } from '../../stores/auth';
import { notify } from '../../stores/toast';
import { formatDateTime, formatNota, notaClass } from '../../utils';

const route = useRoute();
const tarefa = ref(null);
const linhas = ref(null);
const avaliando = ref(null);
const editar = ref(false);
const ficheiro = ref(null);
const submissao = useForm({ resposta: '' });
const avaliacao = useForm();
const edicao = useForm();

const ehAluno = auth.isAreaAluno;
const ehEncarregado = auth.isEncarregado;
const ehProfessor = computed(() => tarefa.value && auth.user.professor_id === tarefa.value.aula.turma_disciplina.professor_id);
const minha = computed(() => tarefa.value?.minha_submissao);
const podeSubmeter = computed(() => auth.isAluno && tarefa.value && !tarefa.value.prazo_expirado && !minha.value?.avaliada);

async function carregar() {
    tarefa.value = (await api.get(`/tarefas/${route.params.id}`)).data.data;
    if (!ehAluno) {
        linhas.value = (await api.get(`/tarefas/${route.params.id}/submissoes`)).data.data;
    } else {
        submissao.reset({ resposta: minha.value?.resposta ?? '' });
    }
}
onMounted(carregar);

async function submeter() {
    const dados = new FormData();
    if (submissao.campos.resposta) dados.append('resposta', submissao.campos.resposta);
    if (ficheiro.value) dados.append('ficheiro', ficheiro.value);
    if (await submissao.submit(() => api.post(`/tarefas/${tarefa.value.id}/submissoes`, dados), t('Tarefa submetida com sucesso.'))) {
        ficheiro.value = null;
        carregar();
    }
}

function abrirAvaliacao(linha) {
    avaliando.value = linha;
    avaliacao.reset({ nota: linha.submissao.nota, feedback: linha.submissao.feedback ?? '' });
}

async function avaliar() {
    if (await avaliacao.submit((dados) => api.put(`/submissoes/${avaliando.value.submissao.id}`, dados), t('Avaliação registada.'))) {
        avaliando.value = null;
        carregar();
    }
}

function abrirEdicao() {
    edicao.reset({ titulo: tarefa.value.titulo, descricao: tarefa.value.descricao, data_limite: tarefa.value.data_limite.replace(' ', 'T') });
    editar.value = true;
}

async function guardarEdicao() {
    if (await edicao.submit((dados) => api.put(`/tarefas/${tarefa.value.id}`, { ...dados, data_limite: dados.data_limite.replace('T', ' ') }), t('Tarefa actualizada.'))) {
        editar.value = false;
        carregar();
    }
}

async function baixar(url, nome) {
    try {
        await download(url, nome);
    } catch (error) {
        notify(parseError(error).message, 'error');
    }
}

const resumo = computed(() => {
    if (!linhas.value) return null;
    const submetidas = linhas.value.filter((linha) => linha.submissao);
    return { total: linhas.value.length, submetidas: submetidas.length, avaliadas: submetidas.filter((linha) => linha.submissao.avaliada).length };
});
</script>

<template>
    <Loading v-if="!tarefa" />
    <template v-else>
        <PageHeader :title="tarefa.titulo" :subtitle="`${tarefa.aula.turma_disciplina.disciplina.nome} · ${tarefa.aula.turma_disciplina.turma.nome}`">
            <template #breadcrumb>
                <RouterLink :to="{ name: 'aula', params: { id: tarefa.aula_id } }" class="d-inline-flex align-items-center gap-1 small text-body-secondary text-decoration-none mb-1">
                    <Icon name="back" :size="14" /> {{ tarefa.aula.titulo }}
                </RouterLink>
            </template>
            <button v-if="ehProfessor" class="btn btn-outline-secondary" @click="abrirEdicao"><Icon name="edit" :size="16" /> {{ $t('Editar') }}</button>
        </PageHeader>

        <div class="row g-4">
            <div class="col-lg-8">
                <div class="card card-body h-100">
                    <h2 class="h6 fw-semibold mb-2">{{ $t('Enunciado') }}</h2>
                    <p class="small text-body mb-0" style="white-space: pre-line">{{ tarefa.descricao || $t('Sem instruções adicionais.') }}</p>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card card-body small">
                    <p class="text-body-secondary mb-0">{{ $t('Prazo de entrega') }}</p>
                    <p class="fw-semibold mb-2">{{ formatDateTime(tarefa.data_limite) }}</p>
                    <div>
                        <span class="badge" :class="tarefa.prazo_expirado ? 'text-bg-danger' : 'text-bg-success'">
                            {{ tarefa.prazo_expirado ? $t('Prazo terminado') : $t('Aberta a submissões') }}
                        </span>
                    </div>
                    <template v-if="resumo">
                        <hr />
                        <p class="text-body-secondary mb-0">
                            {{ $t('{submetidas} de {total} alunos submeteram · {avaliadas} avaliadas', resumo) }}
                        </p>
                    </template>
                </div>
            </div>
        </div>

        <!-- Vista do aluno e do encarregado de educação -->
        <div v-if="ehAluno" class="row g-4 mt-1">
            <div class="col-lg-8">
                <div class="card card-body">
                    <h2 class="h6 fw-semibold mb-3">
                        {{ ehEncarregado ? $t('Submissão do educando') : minha ? $t('A minha submissão') : $t('Submeter resposta') }}
                    </h2>

                    <form v-if="podeSubmeter" class="d-grid gap-3" @submit.prevent="submeter">
                        <Field v-model="submissao.campos.resposta" :label="$t('Resposta')" type="textarea" :rows="8" :error="submissao.errors.value.resposta" />
                        <div>
                            <label for="anexo" class="form-label small fw-medium mb-1">{{ $t('Anexo (opcional)') }}</label>
                            <input
                                id="anexo"
                                type="file"
                                class="form-control"
                                :class="{ 'is-invalid': submissao.errors.value.ficheiro || submissao.errors.value.tarefa }"
                                accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.odt,.odp,.txt,.jpg,.jpeg,.png,.zip"
                                @change="ficheiro = $event.target.files[0]"
                            />
                            <div v-if="submissao.errors.value.ficheiro || submissao.errors.value.tarefa" class="text-xs text-danger mt-1">
                                {{ submissao.errors.value.ficheiro || submissao.errors.value.tarefa }}
                            </div>
                            <div v-else-if="minha?.nome_original" class="form-text text-xs mt-1">
                                {{ $t('Ficheiro actual: {nome} (enviar outro substitui-o)', { nome: minha.nome_original }) }}
                            </div>
                        </div>
                        <div>
                            <button class="btn btn-primary" :disabled="submissao.processing.value">
                                <Spinner v-if="submissao.processing.value" /> {{ minha ? $t('Actualizar submissão') : $t('Submeter') }}
                            </button>
                        </div>
                    </form>

                    <div v-else-if="minha" class="d-grid gap-2 small">
                        <p class="mb-0" style="white-space: pre-line">{{ minha.resposta || '—' }}</p>
                        <div v-if="minha.download_url">
                            <button class="btn btn-outline-secondary btn-sm" @click="baixar(minha.download_url, minha.nome_original)">
                                <Icon name="download" :size="14" /> {{ minha.nome_original }}
                            </button>
                        </div>
                        <p class="text-xs text-body-secondary mb-0">{{ $t('Submetida em {data}', { data: formatDateTime(minha.submetido_em) }) }}</p>
                    </div>
                    <EmptyState
                        v-else
                        :message="ehEncarregado
                            ? (tarefa.prazo_expirado ? $t('O prazo terminou sem submissão.') : $t('O educando ainda não submeteu esta tarefa.'))
                            : $t('O prazo terminou sem submissão.')"
                    />
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card card-body">
                    <h2 class="h6 fw-semibold mb-2">{{ $t('Avaliação') }}</h2>
                    <template v-if="minha?.avaliada">
                        <p class="display-6 fw-semibold mb-0" :class="notaClass(minha.nota)">
                            {{ formatNota(minha.nota) }}<span class="fs-6 fw-normal text-body-tertiary"> / 20</span>
                        </p>
                        <p v-if="minha.feedback" class="small bg-body-tertiary rounded-3 p-3 mt-3 mb-0" style="white-space: pre-line">{{ minha.feedback }}</p>
                        <p class="text-xs text-body-secondary mt-2 mb-0">{{ $t('Avaliada em {data}', { data: formatDateTime(minha.avaliado_em) }) }}</p>
                    </template>
                    <p v-else class="small text-body-secondary mb-0">
                        {{ minha ? $t('A aguardar correcção do professor.') : ehEncarregado ? $t('O educando ainda não submeteu esta tarefa.') : $t('Ainda não submeteu esta tarefa.') }}
                    </p>
                </div>
            </div>
        </div>

        <!-- Vista do professor / gestão -->
        <div v-else class="card mt-4">
            <h2 class="card-header bg-surface h6 fw-semibold py-3 mb-0">{{ $t('Submissões') }}</h2>
            <Loading v-if="!linhas" />
            <div v-else class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>{{ $t('Aluno') }}</th>
                            <th>{{ $t('Estado') }}</th>
                            <th>{{ $t('Submetida em') }}</th>
                            <th>{{ $t('Anexo') }}</th>
                            <th class="text-center">{{ $t('Nota') }}</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="l in linhas" :key="l.aluno_id">
                            <td class="fw-medium">{{ l.nome }}</td>
                            <td>
                                <span v-if="!l.submissao" class="badge text-bg-light border">{{ $t('Não submeteu') }}</span>
                                <span v-else-if="l.submissao.avaliada" class="badge text-bg-success">{{ $t('Avaliada') }}</span>
                                <span v-else class="badge text-bg-warning">{{ $t('Por corrigir') }}</span>
                                <span v-if="l.submissao && l.submissao.dentro_do_prazo === false" class="badge text-bg-danger ms-1">{{ $t('Fora do prazo') }}</span>
                            </td>
                            <td class="text-body-secondary">{{ l.submissao ? formatDateTime(l.submissao.submetido_em) : '—' }}</td>
                            <td>
                                <button v-if="l.submissao?.download_url" class="btn btn-link btn-sm p-0 text-decoration-none" @click="baixar(l.submissao.download_url, l.submissao.nome_original)">
                                    {{ l.submissao.nome_original }}
                                </button>
                                <span v-else class="text-body-tertiary">—</span>
                            </td>
                            <td class="text-center fw-semibold" :class="notaClass(l.submissao?.nota)">{{ formatNota(l.submissao?.nota) }}</td>
                            <td class="text-end">
                                <button v-if="l.submissao && ehProfessor" class="btn btn-outline-secondary btn-sm" @click="abrirAvaliacao(l)">
                                    {{ l.submissao.avaliada ? $t('Rever') : $t('Corrigir') }}
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <Modal v-if="avaliando" :title="$t('Corrigir — {nome}', { nome: avaliando.nome })" size="lg" @close="avaliando = null">
            <div class="bg-body-tertiary rounded-3 p-3 small mb-3">
                <p class="text-xs fw-medium text-body-secondary mb-1">{{ $t('Resposta do aluno') }}</p>
                <p class="mb-0" style="white-space: pre-line">{{ avaliando.submissao.resposta || $t('(sem texto)') }}</p>
                <button v-if="avaliando.submissao.download_url" class="btn btn-outline-secondary btn-sm mt-3" @click="baixar(avaliando.submissao.download_url, avaliando.submissao.nome_original)">
                    <Icon name="download" :size="14" /> {{ avaliando.submissao.nome_original }}
                </button>
            </div>
            <form id="f-av" class="row g-3" @submit.prevent="avaliar">
                <div class="col-sm-3"><Field v-model="avaliacao.campos.nota" :label="$t('Nota (0–20)')" type="number" :error="avaliacao.errors.value.nota" required /></div>
                <div class="col-sm-9"><Field v-model="avaliacao.campos.feedback" :label="$t('Feedback')" type="textarea" :rows="4" :error="avaliacao.errors.value.feedback" /></div>
            </form>
            <template #footer>
                <button class="btn btn-outline-secondary" @click="avaliando = null">{{ $t('Cancelar') }}</button>
                <button class="btn btn-primary" form="f-av" :disabled="avaliacao.processing.value"><Spinner v-if="avaliacao.processing.value" /> {{ $t('Guardar avaliação') }}</button>
            </template>
        </Modal>

        <Modal v-if="editar" :title="$t('Editar tarefa')" @close="editar = false">
            <form id="f-ed" class="d-grid gap-3" @submit.prevent="guardarEdicao">
                <Field v-model="edicao.campos.titulo" :label="$t('Título')" :error="edicao.errors.value.titulo" required />
                <Field v-model="edicao.campos.descricao" :label="$t('Enunciado')" type="textarea" :rows="6" :error="edicao.errors.value.descricao" />
                <Field v-model="edicao.campos.data_limite" :label="$t('Prazo')" type="datetime-local" :error="edicao.errors.value.data_limite" required />
            </form>
            <template #footer>
                <button class="btn btn-outline-secondary" @click="editar = false">{{ $t('Cancelar') }}</button>
                <button class="btn btn-primary" form="f-ed" :disabled="edicao.processing.value"><Spinner v-if="edicao.processing.value" /> {{ $t('Guardar') }}</button>
            </template>
        </Modal>
    </template>
</template>
