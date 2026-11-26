<script setup>
import { computed, nextTick, onBeforeUnmount, reactive, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { parseError, retryAfter } from '../api';
import Icon from '../components/Icon.vue';
import LanguageSwitcher from '../components/LanguageSwitcher.vue';
import ThemeSwitcher from '../components/ThemeSwitcher.vue';
import Marca from '../components/Marca.vue';
import PasswordInput from '../components/PasswordInput.vue';
import Spinner from '../components/Spinner.vue';
import { t } from '../i18n';
import { login } from '../session';
import { auth } from '../stores/auth';
import { notify } from '../stores/toast';

const router = useRouter();
const route = useRoute();

const form = reactive({ email: '', password: '', remember: true });
const erros = reactive({ email: '', password: '' });
const erroGeral = ref('');
const aEnviar = ref(false);
const sucesso = ref(false);
const abanar = ref(false);
const bloqueadoPor = ref(0);

const campoEmail = ref(null);
const campoPassword = ref(null);

let temporizador = null;

const EMAIL_VALIDO = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

const sessaoExpirada = computed(() => Boolean(route.query.redirect) && !erroGeral.value);
const bloqueado = computed(() => bloqueadoPor.value > 0);

// Limpa o erro de um campo assim que o utilizador o corrige.
watch(() => form.email, () => {
    erros.email = '';
    erroGeral.value = '';
});
watch(() => form.password, () => {
    erros.password = '';
    erroGeral.value = '';
});

function validar() {
    erros.email = !form.email.trim() ? t('Indique o seu email.') : !EMAIL_VALIDO.test(form.email.trim()) ? t('O email não é válido.') : '';
    erros.password = !form.password ? t('Indique a palavra-passe.') : '';

    return !erros.email && !erros.password;
}

function focarPrimeiroErro() {
    nextTick(() => (erros.email ? campoEmail.value : campoPassword.value)?.focus());
}

function sinalizarErro() {
    abanar.value = false;
    nextTick(() => (abanar.value = true));
}

function iniciarBloqueio(segundos) {
    bloqueadoPor.value = segundos;
    clearInterval(temporizador);
    temporizador = setInterval(() => {
        bloqueadoPor.value--;
        if (bloqueadoPor.value <= 0) {
            clearInterval(temporizador);
            erroGeral.value = '';
        }
    }, 1000);
}

async function entrar() {
    if (aEnviar.value || bloqueado.value) return;

    erroGeral.value = '';

    if (!validar()) {
        sinalizarErro();
        focarPrimeiroErro();
        return;
    }

    aEnviar.value = true;
    try {
        await login(form.email.trim(), form.password, form.remember);
        sucesso.value = true;
        notify(t('Bem-vindo(a), {nome}!', { nome: auth.user?.name?.split(' ')[0] ?? '' }));
        router.replace(route.query.redirect || { name: 'dashboard' });
    } catch (error) {
        const { message, errors, status } = parseError(error);

        if (status === 429) {
            iniciarBloqueio(retryAfter(error));
            erroGeral.value = t('Demasiadas tentativas falhadas. Aguarde antes de tentar de novo.');
        } else if (status === 422 && (errors.email || errors.password)) {
            // Credenciais inválidas chegam no campo "email": mostra-se como aviso geral
            // para não indicar qual dos dois campos está errado.
            if (errors.email && !errors.password && form.email && form.password) {
                const mensagem = errors.email;
                form.password = '';
                nextTick(() => {
                    erroGeral.value = mensagem;
                    campoPassword.value?.focus();
                });
            } else {
                erros.email = errors.email ?? '';
                erros.password = errors.password ?? '';
                focarPrimeiroErro();
            }
        } else {
            erroGeral.value = message;
        }

        sinalizarErro();
    } finally {
        aEnviar.value = false;
    }
}

onBeforeUnmount(() => clearInterval(temporizador));
</script>

<template>
    <div class="container-fluid min-vh-100">
        <div class="row min-vh-100">
            <div class="col-lg-6 d-none d-lg-flex flex-column justify-content-between hero text-white p-5">
                <RouterLink :to="{ name: 'home' }" class="text-decoration-none">
                    <Marca :identidade="auth.identidade" escuro />
                </RouterLink>
                <div style="max-width: 28rem">
                    <h1 class="h2 fw-semibold lh-sm">{{ auth.identidade?.slogan || $t('Sistema Integrado de Gestão Académica') }}</h1>
                    <p class="text-white-50 mt-3">
                        {{ $t('Administração, matrículas, turmas, horários, aulas, tarefas, avaliação e frequência num único lugar.') }}
                    </p>
                </div>
                <p class="text-xs text-white-50 mb-0">{{ $t('Avaliação conforme o Regulamento Geral de Avaliação (2021).') }}</p>
            </div>

            <div class="col-lg-6 d-flex flex-column bg-surface">
                <div class="d-flex justify-content-between align-items-center py-3 px-2">
                    <RouterLink :to="{ name: 'home' }" class="btn btn-sm btn-link text-body-secondary text-decoration-none">
                        <Icon name="back" :size="15" /> {{ $t('Página inicial') }}
                    </RouterLink>
                    <div class="d-flex align-items-center gap-2"><LanguageSwitcher /><ThemeSwitcher /></div>
                </div>

                <div class="flex-grow-1 d-flex align-items-center justify-content-center px-3 pb-5">
                    <form class="w-100" :class="{ 'animate-shake': abanar }" style="max-width: 24rem" novalidate @submit.prevent="entrar" @animationend="abanar = false">
                        <div class="mb-4">
                            <div class="mb-4 d-lg-none">
                                <Marca :identidade="auth.identidade" />
                            </div>
                            <h2 class="h3 fw-semibold mb-1">{{ $t('Entrar') }}</h2>
                            <p class="small text-body-secondary mb-0">{{ $t('Use as credenciais fornecidas pela secretaria.') }}</p>
                        </div>

                        <Transition name="fade" mode="out-in">
                            <div v-if="erroGeral" key="erro" class="alert alert-danger d-flex align-items-start gap-2 py-2 small" role="alert" aria-live="assertive">
                                <Icon name="alert" :size="18" class="flex-shrink-0 mt-1" />
                                <div>
                                    <p class="mb-0">{{ erroGeral }}</p>
                                    <p v-if="bloqueado" class="text-xs mb-0 mt-1">{{ $t('Pode tentar novamente dentro de {s} s.', { s: bloqueadoPor }) }}</p>
                                </div>
                            </div>
                            <div v-else-if="sessaoExpirada" key="sessao" class="alert alert-primary d-flex align-items-start gap-2 py-2 small" role="status">
                                <Icon name="info" :size="18" class="flex-shrink-0 mt-1" />
                                <p class="mb-0">{{ $t('Inicie sessão para continuar.') }}</p>
                            </div>
                        </Transition>

                        <div class="mb-3">
                            <label for="login-email" class="form-label small fw-medium">{{ $t('Email') }}</label>
                            <div class="input-group" :class="{ 'has-validation': erros.email }">
                                <span class="input-group-text bg-surface" :class="erros.email ? 'text-danger border-danger' : 'text-body-tertiary'"><Icon name="mail" :size="17" /></span>
                                <input
                                    id="login-email"
                                    ref="campoEmail"
                                    v-model="form.email"
                                    type="email"
                                    inputmode="email"
                                    class="form-control"
                                    :class="{ 'is-invalid': erros.email }"
                                    placeholder="nome@escola.co.mz"
                                    autocomplete="username"
                                    autofocus
                                    :aria-invalid="Boolean(erros.email) || undefined"
                                    aria-describedby="login-email-erro"
                                />
                            </div>
                            <div v-if="erros.email" id="login-email-erro" class="d-flex align-items-center gap-1 text-xs text-danger mt-1">
                                <Icon name="alert" :size="13" /> {{ erros.email }}
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="login-password" class="form-label small fw-medium">{{ $t('Palavra-passe') }}</label>
                            <PasswordInput
                                id="login-password"
                                ref="campoPassword"
                                v-model="form.password"
                                autocomplete="current-password"
                                placeholder="••••••••"
                                :invalid="Boolean(erros.password)"
                                describedby="login-password-erro"
                            >
                                <template #prefixo>
                                    <span class="input-group-text bg-surface" :class="erros.password ? 'text-danger border-danger' : 'text-body-tertiary'"><Icon name="lock" :size="17" /></span>
                                </template>
                            </PasswordInput>
                            <div v-if="erros.password" id="login-password-erro" class="d-flex align-items-center gap-1 text-xs text-danger mt-1">
                                <Icon name="alert" :size="13" /> {{ erros.password }}
                            </div>
                        </div>

                        <div class="form-check mb-4">
                            <input id="login-remember" v-model="form.remember" type="checkbox" class="form-check-input" />
                            <label for="login-remember" class="form-check-label small text-body-secondary">{{ $t('Manter sessão iniciada') }}</label>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 py-2" :disabled="aEnviar || bloqueado || sucesso">
                            <Spinner v-if="aEnviar" />
                            <Icon v-else-if="sucesso" name="check" :size="16" />
                            <Icon v-else-if="!bloqueado" name="lock" :size="16" />
                            <span v-if="aEnviar">{{ $t('A verificar…') }}</span>
                            <span v-else-if="sucesso">{{ $t('Sessão iniciada') }}</span>
                            <span v-else-if="bloqueado">{{ $t('Aguarde {s} s', { s: bloqueadoPor }) }}</span>
                            <span v-else>{{ $t('Entrar') }}</span>
                        </button>

                        <p class="text-center text-xs text-body-tertiary mt-4 mb-0">{{ $t('Esqueceu a palavra-passe? Contacte a secretaria da escola.') }}</p>
                    </form>
                </div>
            </div>
        </div>
    </div>
</template>
