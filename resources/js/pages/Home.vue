<script setup>
import { computed, onMounted, ref } from 'vue';
import api from '../api';
import Icon from '../components/Icon.vue';
import LanguageSwitcher from '../components/LanguageSwitcher.vue';
import ThemeSwitcher from '../components/ThemeSwitcher.vue';
import Marca from '../components/Marca.vue';
import { definirIdentidade } from '../session';
import { auth } from '../stores/auth';

/**
 * Página pública da escola, com acesso à área reservada.
 */
const escola = ref(null);

onMounted(async () => {
    try {
        escola.value = (await api.get('/publico')).data.data;
        // Com sessão iniciada mantém-se a identidade do utilizador.
        if (!auth.user) definirIdentidade(escola.value.identidade);
    } catch {
        escola.value = {};
    }
});

const identidade = computed(() => escola.value?.identidade ?? auth.identidade);

/** Escolas com a pré-inscrição online aberta: a da página, ou as da plataforma. */
const inscricoesAbertas = computed(() => {
    if (escola.value?.inscricao) return escola.value.inscricao.abertas ? [{ nome: escola.value.escola, codigo: escola.value.inscricao.codigo }] : [];
    return escola.value?.escolas_inscricao ?? [];
});

const localizacao = computed(() => [escola.value?.zip, escola.value?.distrito, escola.value?.provincia].filter(Boolean).join(', '));

const perfis = [
    { icon: 'settings', titulo: 'Direcção e secretaria', texto: 'Matrículas, turmas, professores, horários, relatórios e mapas de carga horária.' },
    { icon: 'teacher', titulo: 'Professores', texto: 'Aulas, conteúdos, tarefas, presenças e lançamento de notas na pauta.' },
    { icon: 'student', titulo: 'Alunos', texto: 'Materiais das aulas, entrega de tarefas, notas, faltas e horário semanal.' },
    { icon: 'family', titulo: 'Encarregados de educação', texto: 'Acompanhamento das notas, faltas, tarefas e horário de cada educando.' },
];

const funcionalidades = [
    { icon: 'grade', titulo: 'Avaliação conforme o regulamento', texto: 'Médias trimestrais e finais calculadas segundo o Regulamento Geral de Avaliação (2021).' },
    { icon: 'clock', titulo: 'Horários sem conflitos', texto: 'Grelha semanal por turma com verificação de professor, sala e carga horária.' },
    { icon: 'chart', titulo: 'Relatórios oficiais', texto: 'Lista nominal, mapa de aproveitamento, frequência e levantamento da carga horária.' },
    { icon: 'shield', titulo: 'Acesso seguro por perfil', texto: 'Cada utilizador vê apenas a informação que lhe diz respeito.' },
];
</script>

<template>
    <div class="min-vh-100 d-flex flex-column bg-surface">
        <header class="hero text-white">
            <nav class="container py-3 d-flex align-items-center gap-2 gap-sm-3">
                <div class="me-auto min-w-0">
                    <Marca :identidade="identidade" :subtitulo="escola?.escola ?? identidade?.slogan ?? ''" escuro />
                </div>
                <LanguageSwitcher escuro />
                <ThemeSwitcher escuro />
                <RouterLink v-if="auth.user" :to="{ name: 'dashboard' }" class="btn btn-light btn-sm fw-semibold flex-shrink-0" :aria-label="$t('Ir para o painel')">
                    <span class="d-none d-sm-inline">{{ $t('Ir para o painel') }}</span> <Icon name="arrow" :size="15" />
                </RouterLink>
                <RouterLink v-else :to="{ name: 'login' }" class="btn btn-light btn-sm fw-semibold flex-shrink-0">
                    <Icon name="lock" :size="15" /> {{ $t('Entrar') }}
                </RouterLink>
            </nav>

            <section class="container py-4 py-sm-5">
                <div class="row align-items-center g-4 g-lg-5 py-lg-4">
                    <div class="col-lg-7">
                        <span v-if="escola?.ano_lectivo" class="badge rounded-pill bg-white bg-opacity-10 border border-light border-opacity-25 fw-normal px-3 py-2 mb-3">
                            {{ $t('Ano lectivo {ano}', { ano: escola.ano_lectivo }) }} · {{ $t('{n}.º trimestre', { n: escola.trimestre_actual }) }}
                        </span>
                        <h1 class="display-5 fw-semibold lh-sm mb-3">{{ escola?.escola || $t('Sistema Integrado de Gestão Académica') }}</h1>
                        <p class="lead text-white-50 mb-4">
                            {{ $t('Administração, matrículas, turmas, horários, aulas, tarefas, avaliação e frequência num único lugar — para a escola, os professores, os alunos e as famílias.') }}
                        </p>
                        <div class="d-flex flex-wrap gap-2">
                            <RouterLink :to="auth.user ? { name: 'dashboard' } : { name: 'login' }" class="btn btn-light btn-lg fw-semibold px-4 flex-grow-1 flex-sm-grow-0">
                                <Icon :name="auth.user ? 'home' : 'lock'" :size="18" />
                                {{ auth.user ? $t('Ir para o painel') : $t('Entrar na área reservada') }}
                            </RouterLink>
                            <RouterLink v-if="inscricoesAbertas.length === 1" :to="{ name: 'inscricao', params: { escola: inscricoesAbertas[0].codigo } }" class="btn btn-warning btn-lg fw-semibold px-4 flex-grow-1 flex-sm-grow-0">
                                <Icon name="edit" :size="18" /> {{ $t('Fazer pré-inscrição') }}
                            </RouterLink>
                            <a v-else-if="inscricoesAbertas.length > 1" href="#pre-inscricao" class="btn btn-warning btn-lg fw-semibold px-4 flex-grow-1 flex-sm-grow-0">
                                <Icon name="edit" :size="18" /> {{ $t('Fazer pré-inscrição') }}
                            </a>
                            <a href="#perfis" class="btn btn-outline-light btn-lg px-4 flex-grow-1 flex-sm-grow-0">{{ $t('Saber mais') }}</a>
                        </div>
                    </div>
                    <div class="col-lg-5">
                        <div class="card bg-white bg-opacity-10 border-light border-opacity-25 text-white">
                            <div class="card-body p-4">
                                <h2 class="h6 text-uppercase ls-wide text-white-50 mb-3">{{ $t('Contactos da escola') }}</h2>
                                <ul class="list-unstyled d-grid gap-3 mb-0 small">
                                    <li v-if="localizacao || escola?.endereco" class="d-flex gap-2">
                                        <Icon name="pin" :size="18" class="flex-shrink-0" />
                                        <span>{{ [escola?.endereco, localizacao].filter(Boolean).join(' · ') }}</span>
                                    </li>
                                    <li v-if="escola?.contacto" class="d-flex gap-2">
                                        <Icon name="phone" :size="18" class="flex-shrink-0" />
                                        <span>{{ escola.contacto }}</span>
                                    </li>
                                    <li v-if="escola?.director" class="d-flex gap-2">
                                        <Icon name="teacher" :size="18" class="flex-shrink-0" />
                                        <span>{{ $t('Director(a)') }}: {{ escola.director }}</span>
                                    </li>
                                    <li v-if="escola && !localizacao && !escola.endereco && !escola.contacto && !escola.director" class="text-white-50">
                                        {{ $t('Contacte a secretaria da escola para obter as suas credenciais de acesso.') }}
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </header>

        <main class="flex-grow-1">
            <section v-if="inscricoesAbertas.length" id="pre-inscricao" class="border-bottom bg-warning-subtle">
                <div class="container py-4">
                    <div class="d-flex flex-wrap align-items-center gap-3">
                        <div class="icon-circle bg-surface border text-primary"><Icon name="edit" :size="20" /></div>
                        <div class="me-auto">
                            <h2 class="h6 fw-semibold mb-1">{{ $t('Pré-inscrições abertas') }}</h2>
                            <p class="small text-body-secondary mb-0">{{ $t('Inscreva o seu educando online e acompanhe a decisão da escola com o código que recebe no fim.') }}</p>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <RouterLink v-for="item in inscricoesAbertas" :key="item.codigo" :to="{ name: 'inscricao', params: { escola: item.codigo } }" class="btn btn-primary">
                                {{ inscricoesAbertas.length > 1 ? item.nome : $t('Fazer pré-inscrição') }} <Icon name="arrow" :size="16" />
                            </RouterLink>
                        </div>
                    </div>
                </div>
            </section>

            <section id="perfis" class="container py-5">
                <h2 class="h4 fw-semibold text-center mb-2">{{ $t('Uma plataforma para toda a comunidade escolar') }}</h2>
                <p class="text-body-secondary text-center mb-5">{{ $t('Cada perfil tem acesso às ferramentas de que precisa.') }}</p>
                <div class="row g-4">
                    <div v-for="perfil in perfis" :key="perfil.titulo" class="col-sm-6 col-lg-3">
                        <div class="card h-100 border-0 bg-body-tertiary">
                            <div class="card-body p-4">
                                <div class="icon-circle bg-primary-subtle text-primary mb-3"><Icon :name="perfil.icon" :size="20" /></div>
                                <h3 class="h6 fw-semibold">{{ $t(perfil.titulo) }}</h3>
                                <p class="small text-body-secondary mb-0">{{ $t(perfil.texto) }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <section class="bg-body-tertiary border-top border-bottom">
                <div class="container py-5">
                    <div class="row g-4">
                        <div v-for="item in funcionalidades" :key="item.titulo" class="col-md-6">
                            <div class="d-flex gap-3">
                                <div class="icon-circle bg-surface border text-primary"><Icon :name="item.icon" :size="20" /></div>
                                <div>
                                    <h3 class="h6 fw-semibold mb-1">{{ $t(item.titulo) }}</h3>
                                    <p class="small text-body-secondary mb-0">{{ $t(item.texto) }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <section class="container py-5 text-center">
                <h2 class="h5 fw-semibold mb-3">{{ $t('Já tem conta?') }}</h2>
                <RouterLink :to="auth.user ? { name: 'dashboard' } : { name: 'login' }" class="btn btn-primary px-4">
                    {{ auth.user ? $t('Ir para o painel') : $t('Entrar') }} <Icon name="arrow" :size="16" />
                </RouterLink>
                <p class="small text-body-secondary mt-3 mb-0">{{ $t('As credenciais são fornecidas pela secretaria da escola.') }}</p>
            </section>
        </main>

        <footer class="border-top py-4">
            <div class="container d-flex flex-wrap justify-content-between gap-2 small text-body-secondary">
                <span>{{ identidade?.rodape || `© ${new Date().getFullYear()} ${escola?.escola ?? identidade?.nome ?? 'SIGA'}` }}</span>
                <span>{{ $t('Avaliação conforme o Regulamento Geral de Avaliação (2021).') }}</span>
            </div>
        </footer>
    </div>
</template>
