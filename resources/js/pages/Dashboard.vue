<script setup>
import { computed, onMounted, ref } from 'vue';
import api from '../api';
import BlocoPainel from '../components/BlocoPainel.vue';
import EmptyState from '../components/EmptyState.vue';
import Icon from '../components/Icon.vue';
import Loading from '../components/Loading.vue';
import PageHeader from '../components/PageHeader.vue';
import StatCard from '../components/StatCard.vue';
import { t } from '../i18n';
import { auth } from '../stores/auth';
import { rotuloClasse, rotuloEnsino } from '../ensino';
import { formatDate, formatDateTime, formatNota, notaClass } from '../utils';

const dados = ref(null);
const verModulos = ref(false);

onMounted(async () => {
    if (auth.isEncarregado && auth.temEscola && !auth.educandos.length) {
        dados.value = { tipo: 'aluno', matriculado: false, semEducandos: true };
        return;
    }
    const { data } = await api.get('/dashboard');
    dados.value = data.data;
});

const saudacao = computed(() => {
    const hora = new Date().getHours();
    const nome = auth.user?.name?.split(' ')[0] ?? '';
    const texto = hora < 12 ? 'Bom dia, {nome}' : hora < 18 ? 'Boa tarde, {nome}' : 'Boa noite, {nome}';
    return t(texto, { nome });
});

const maxPorClasse = computed(() => Math.max(1, ...Object.values(dados.value?.matriculas_por_classe ?? {})));

const passos = [
    ['anos-lectivos', 'Criar e activar o ano lectivo'],
    ['turmas', 'Criar turmas'],
    ['disciplinas', 'Criar disciplinas'],
    ['professores', 'Registar professores'],
    ['turmas', 'Atribuir professor + disciplina + turma'],
    ['horarios', 'Montar os horários das turmas'],
    ['alunos', 'Registar e matricular alunos'],
];
</script>

<template>
    <PageHeader :title="saudacao" :subtitle="auth.opcoes?.escola" />

    <!-- O meu papel: perfis, responsabilidades, restrições e módulos -->
    <div v-if="dados?.papel?.perfis?.length" class="card mb-4">
        <div class="card-body">
            <div class="d-flex flex-wrap align-items-start gap-3">
                <div class="flex-grow-1 min-w-0">
                    <p class="text-xxs text-uppercase ls-wide text-body-secondary mb-1">{{ $t('O meu papel') }} · {{ dados.papel.entidade ?? dados.papel.nivel }}</p>
                    <div v-for="perfil in dados.papel.perfis" :key="perfil.nome" class="mb-2">
                        <p class="fw-semibold mb-0">{{ perfil.nome }} <span v-if="perfil.grupo" class="badge text-bg-light border fw-normal ms-1">{{ perfil.grupo }}</span></p>
                        <p v-if="perfil.descricao" class="small text-body-secondary mb-0">{{ perfil.descricao }}</p>
                        <p v-if="perfil.restricoes" class="small text-warning-emphasis mb-0"><Icon name="alert" :size="13" /> {{ perfil.restricoes }}</p>
                    </div>
                </div>
                <div class="text-end">
                    <p class="fs-4 fw-semibold mb-0">{{ dados.papel.modulos.length }}</p>
                    <p class="text-xs text-body-secondary mb-1">{{ $t('áreas · {n} permissões', { n: dados.papel.total_permissoes }) }}</p>
                    <button class="btn btn-link btn-sm p-0 text-decoration-none" @click="verModulos = !verModulos">{{ verModulos ? $t('Ocultar') : $t('Ver o que posso fazer') }}</button>
                </div>
            </div>
            <div v-if="verModulos" class="d-flex flex-wrap gap-2 mt-3">
                <span v-for="modulo in dados.papel.modulos" :key="modulo.modulo" class="badge text-bg-light border fw-normal">{{ modulo.nome }} <span class="text-body-secondary">({{ modulo.permissoes }})</span></span>
                <RouterLink :to="{ name: 'documentacao' }" class="small ms-2">{{ $t('Guias de utilização') }} →</RouterLink>
            </div>
        </div>
    </div>

    <Loading v-if="!dados" />

    <!-- Plataforma (Administrador) e redes de escolas -->
    <template v-else-if="dados.tipo === 'jurisdicao'">
        <div class="alert alert-light border d-flex align-items-center gap-2 small py-2">
            <Icon name="globe" :size="18" />
            {{ dados.entidade ? $t('{nivel}: {nome}', { nivel: dados.nivel, nome: dados.entidade }) : $t('Administração da plataforma') }}
            <span v-if="auth.opcoes?.escolas?.length" class="text-body-secondary">· {{ $t('Seleccione uma escola no topo da página para consultar e configurar os seus dados.') }}</span>
        </div>
        <div class="row g-3">
            <div class="col-sm-6 col-xl-3">
                <StatCard :label="$t('Escolas')" :value="dados.total_escolas" icon="class" :hint="$t('{n} activas', { n: dados.escolas_activas })" />
            </div>
            <div v-if="!dados.entidade" class="col-sm-6 col-xl-3"><StatCard :label="$t('Redes de escolas')" :value="dados.total_redes" icon="globe" tone="slate" /></div>
            <div class="col-sm-6 col-xl-3"><StatCard :label="$t('Alunos')" :value="dados.total_alunos" icon="student" tone="green" /></div>
            <div class="col-sm-6 col-xl-3"><StatCard :label="$t('Professores')" :value="dados.total_professores" icon="teacher" tone="amber" /></div>
            <div class="col-sm-6 col-xl-3"><StatCard :label="$t('Utilizadores')" :value="dados.total_utilizadores" icon="users" tone="slate" /></div>
        </div>
        <div class="row g-3 mt-1">
            <div class="col-lg-6">
                <div class="card h-100">
                    <h2 class="card-header bg-surface h6 fw-semibold py-3 mb-0">{{ $t('Escolas por província') }}</h2>
                    <ul class="list-group list-group-flush small">
                        <li v-for="(total, provincia) in dados.escolas_por_provincia" :key="provincia" class="list-group-item d-flex justify-content-between">
                            <span>{{ provincia }}</span><span class="fw-semibold">{{ total }}</span>
                        </li>
                        <li v-if="!Object.keys(dados.escolas_por_provincia ?? {}).length" class="list-group-item text-body-secondary">{{ $t('Ainda não há escolas registadas.') }}</li>
                    </ul>
                    <div v-if="auth.pode('estrutura.ver', 'estrutura.gerir')" class="card-footer bg-surface">
                        <RouterLink :to="{ name: 'estrutura' }" class="small">{{ $t('Gerir escolas e redes') }} →</RouterLink>
                    </div>
                </div>
            </div>
        </div>
    </template>

    <!-- Gestão da escola (indicadores e estatísticas) -->
    <template v-else-if="dados.tipo === 'gestao'">
        <div class="row g-3">
            <div class="col-sm-6 col-xl-3">
                <StatCard :label="$t('Alunos matriculados')" :value="dados.alunos_matriculados" icon="student" :hint="$t('{n} alunos registados', { n: dados.total_alunos })" />
            </div>
            <div class="col-sm-6 col-xl-3"><StatCard :label="$t('Professores')" :value="dados.total_professores" icon="teacher" tone="green" /></div>
            <div class="col-sm-6 col-xl-3">
                <StatCard
                    :label="$t('Turmas')"
                    :value="dados.total_turmas"
                    icon="class"
                    tone="amber"
                    :hint="dados.ano_lectivo ? $t('Ano lectivo {ano}', { ano: dados.ano_lectivo }) : $t('Sem ano lectivo activo')"
                />
            </div>
            <div class="col-sm-6 col-xl-3">
                <StatCard :label="$t('Disciplinas sem professor')" :value="dados.disciplinas_sem_professor" icon="book" :tone="dados.disciplinas_sem_professor ? 'red' : 'slate'" />
            </div>
        </div>

        <div class="row g-4 mt-1">
            <div class="col-lg-8">
                <div class="card h-100">
                    <div class="card-body">
                        <h2 class="h6 fw-semibold">{{ $t('Alunos matriculados por classe') }}</h2>
                        <div v-if="Object.keys(dados.matriculas_por_classe).length" class="d-grid gap-3 mt-3">
                            <div v-for="(total, classe) in dados.matriculas_por_classe" :key="classe" class="d-flex align-items-center gap-3 small">
                                <span class="text-body-secondary flex-shrink-0" style="width: 5rem" :title="rotuloEnsino(classe)">{{ $t('{n}.ª classe', { n: classe }) }}</span>
                                <div class="progress flex-grow-1" style="height: 0.6rem">
                                    <div class="progress-bar bg-brand" :style="{ width: `${(total / maxPorClasse) * 100}%` }" />
                                </div>
                                <span class="fw-medium text-end" style="width: 2.5rem">{{ total }}</span>
                            </div>
                        </div>
                        <EmptyState v-else :message="$t('Ainda não há matrículas no ano lectivo activo.')" />
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card h-100">
                    <div class="card-body">
                        <h2 class="h6 fw-semibold">{{ $t('Preparação do ano lectivo') }}</h2>
                        <ol class="list-unstyled d-grid gap-2 mt-3 mb-0 small">
                            <li v-for="(passo, i) in passos" :key="i" class="d-flex align-items-center gap-2">
                                <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-primary-subtle text-primary text-xs fw-semibold flex-shrink-0" style="width: 1.5rem; height: 1.5rem">{{ i + 1 }}</span>
                                <RouterLink v-if="passo[0] !== 'anos-lectivos' || auth.pode('anos_lectivos.gerir')" :to="{ name: passo[0] }" class="link-body-emphasis link-underline-opacity-0 link-underline-opacity-75-hover">
                                    {{ $t(passo[1]) }}
                                </RouterLink>
                                <span v-else>{{ $t(passo[1]) }}</span>
                            </li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>
    </template>

    <!-- Professor -->
    <template v-else-if="dados.tipo === 'professor'">
        <div class="row g-3">
            <div class="col-sm-4"><StatCard :label="$t('Turmas atribuídas')" :value="dados.turmas_atribuidas.length" icon="class" /></div>
            <div class="col-sm-4"><StatCard :label="$t('Alunos')" :value="dados.total_alunos" icon="student" tone="green" /></div>
            <div class="col-sm-4">
                <StatCard :label="$t('Submissões por corrigir')" :value="dados.submissoes_por_corrigir" icon="tasks" :tone="dados.submissoes_por_corrigir ? 'amber' : 'slate'" />
            </div>
        </div>

        <div class="row g-4 mt-1">
            <div class="col-lg-8">
                <div class="card">
                    <h2 class="card-header bg-surface h6 fw-semibold py-3 mb-0">{{ $t('As minhas turmas') }}</h2>
                    <div class="list-group list-group-flush">
                        <RouterLink
                            v-for="td in dados.turmas_atribuidas"
                            :key="td.id"
                            :to="{ name: 'turma-disciplina', params: { id: td.id } }"
                            class="list-group-item list-group-item-action d-flex align-items-center justify-content-between py-3"
                        >
                            <div>
                                <p class="fw-medium mb-0">{{ td.disciplina }}</p>
                                <p class="small text-body-secondary mb-0">{{ td.turma }} · {{ $t('{n} alunos', { n: td.alunos }) }}</p>
                                <p v-if="rotuloEnsino(td.classe)" class="text-xs text-body-tertiary mb-0">{{ rotuloClasse(td.classe) }}</p>
                            </div>
                            <Icon name="arrow" class="text-body-tertiary" :size="16" />
                        </RouterLink>
                    </div>
                    <EmptyState v-if="!dados.turmas_atribuidas.length" :message="$t('Ainda não tem turmas atribuídas.')" />
                </div>
            </div>

            <div class="col-lg-4 d-grid gap-4 align-content-start">
                <div class="card">
                    <h2 class="card-header bg-surface h6 fw-semibold py-3 mb-0">{{ $t('Próximas aulas') }}</h2>
                    <div class="list-group list-group-flush small">
                        <RouterLink v-for="aula in dados.proximas_aulas" :key="aula.id" :to="{ name: 'aula', params: { id: aula.id } }" class="list-group-item list-group-item-action py-3">
                            <p class="fw-medium mb-0">{{ aula.titulo }}</p>
                            <p class="text-body-secondary mb-0">{{ formatDate(aula.data) }} · {{ aula.turma }} · {{ aula.disciplina }}</p>
                        </RouterLink>
                    </div>
                    <EmptyState v-if="!dados.proximas_aulas.length" :message="$t('Sem aulas agendadas.')" />
                </div>
                <div class="card">
                    <h2 class="card-header bg-surface h6 fw-semibold py-3 mb-0">{{ $t('Tarefas por corrigir') }}</h2>
                    <div class="list-group list-group-flush small">
                        <RouterLink
                            v-for="tarefa in dados.tarefas_por_corrigir"
                            :key="tarefa.id"
                            :to="{ name: 'tarefa', params: { id: tarefa.id } }"
                            class="list-group-item list-group-item-action d-flex align-items-center justify-content-between gap-2 py-3"
                        >
                            <div class="min-w-0">
                                <p class="fw-medium text-truncate mb-0">{{ tarefa.titulo }}</p>
                                <p class="text-body-secondary mb-0">{{ tarefa.turma }} · {{ tarefa.disciplina }}</p>
                            </div>
                            <span class="badge text-bg-warning">{{ tarefa.por_avaliar }}</span>
                        </RouterLink>
                    </div>
                    <EmptyState v-if="!dados.tarefas_por_corrigir.length" :message="$t('Nada por corrigir.')" />
                </div>
            </div>
        </div>
    </template>

    <!-- Aluno e encarregado de educação -->
    <template v-else-if="dados.tipo === 'aluno'">
        <div v-if="dados.semEducandos" class="card">
            <EmptyState :message="$t('Ainda não há educandos associados à sua conta. Contacte a secretaria da escola.')" />
        </div>
        <div v-else-if="!dados.matriculado" class="card">
            <EmptyState
                :message="auth.isEncarregado
                    ? $t('O educando seleccionado não está matriculado numa turma do ano lectivo activo.')
                    : $t('Ainda não está matriculado numa turma do ano lectivo activo. Contacte a secretaria.')"
            />
        </div>
        <template v-else>
            <div v-if="auth.isEncarregado" class="alert alert-primary d-flex align-items-center gap-2 small py-2">
                <Icon name="family" :size="18" />
                {{ $t('A ver os dados de {nome} ({turma}).', { nome: dados.aluno, turma: dados.turma }) }}
            </div>
            <p v-if="dados.classe" class="d-flex flex-wrap align-items-center gap-2 small text-body-secondary mb-3">
                <Icon name="student" :size="16" class="text-primary" />
                <span class="fw-medium text-body-emphasis">{{ rotuloClasse(dados.classe) }}</span>
                <span>· {{ $t('Turma {nome}', { nome: dados.turma }) }}</span>
            </p>
            <div class="row g-3">
                <div class="col-sm-4">
                    <StatCard
                        :label="$t('Média geral')"
                        :value="formatNota(dados.media_geral)"
                        icon="grade"
                        :tone="dados.media_geral !== null && dados.media_geral < 10 ? 'red' : 'green'"
                        :hint="`${dados.turma} · ${dados.ano_lectivo}`"
                    />
                </div>
                <div class="col-sm-4"><StatCard :label="$t('Faltas')" :value="dados.total_faltas" icon="calendar" :tone="dados.total_faltas ? 'amber' : 'slate'" /></div>
                <div class="col-sm-4">
                    <StatCard :label="$t('Tarefas pendentes')" :value="dados.tarefas_pendentes" icon="tasks" :tone="dados.tarefas_pendentes ? 'amber' : 'slate'" />
                </div>
            </div>

            <div class="row g-4 mt-1">
                <div class="col-lg-8">
                    <h2 class="h6 fw-semibold mb-3">{{ $t('Disciplinas') }}</h2>
                    <div class="row g-3">
                        <div v-for="d in dados.disciplinas" :key="d.id" class="col-sm-6">
                            <RouterLink :to="{ name: 'turma-disciplina', params: { id: d.id } }" class="card card-body h-100 text-decoration-none text-body">
                                <div class="d-flex align-items-start justify-content-between gap-2">
                                    <div class="min-w-0">
                                        <p class="fw-medium text-truncate mb-0">{{ d.disciplina }}</p>
                                        <p class="text-xs text-body-secondary text-truncate mb-0">{{ d.professor ?? $t('Professor por atribuir') }}</p>
                                    </div>
                                    <span class="fs-5" :class="notaClass(d.media)">{{ formatNota(d.media) }}</span>
                                </div>
                                <div class="mt-3">
                                    <div class="d-flex justify-content-between text-xs text-body-secondary mb-1">
                                        <span>{{ $t('Progresso nas tarefas') }}</span>
                                        <span>{{ d.progresso === null ? '—' : d.progresso + '%' }}</span>
                                    </div>
                                    <div class="progress" style="height: 0.4rem">
                                        <div class="progress-bar bg-success" :style="{ width: `${d.progresso ?? 0}%` }" />
                                    </div>
                                </div>
                                <p class="text-xs text-body-secondary mt-3 mb-0">{{ $t('{aulas} aulas · {faltas} faltas', { aulas: d.aulas, faltas: d.faltas }) }}</p>
                            </RouterLink>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="card">
                        <h2 class="card-header bg-surface h6 fw-semibold py-3 mb-0">{{ $t('Próximos prazos') }}</h2>
                        <div class="list-group list-group-flush small">
                            <RouterLink v-for="tarefa in dados.proximos_prazos" :key="tarefa.id" :to="{ name: 'tarefa', params: { id: tarefa.id } }" class="list-group-item list-group-item-action py-3">
                                <p class="fw-medium mb-0">{{ tarefa.titulo }}</p>
                                <p class="text-body-secondary mb-0">{{ $t('Até {data}', { data: formatDateTime(tarefa.data_limite) }) }}</p>
                            </RouterLink>
                        </div>
                        <EmptyState v-if="!dados.proximos_prazos.length" :message="$t('Sem tarefas pendentes.')" />
                    </div>
                </div>
            </div>
        </template>
    </template>

    <!-- Perfis sem indicadores principais: os blocos abaixo formam o painel -->
    <div v-else-if="!dados.blocos?.length" class="card">
        <EmptyState :message="$t('Bem-vindo. Utilize o menu para aceder às funcionalidades do seu perfil.')" />
    </div>

    <!-- Blocos das áreas do perfil -->
    <div v-if="dados?.blocos?.length" class="row g-4" :class="{ 'mt-1': dados.tipo !== 'basico' }">
        <div v-for="bloco in dados.blocos" :key="bloco.id" class="col-md-6 col-xxl-4">
            <BlocoPainel :bloco="bloco" />
        </div>
    </div>
</template>
