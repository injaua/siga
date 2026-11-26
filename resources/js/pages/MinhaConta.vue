<script setup>
import { computed, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import api, { parseError } from '../api';
import Avatar from '../components/Avatar.vue';
import Field from '../components/Field.vue';
import Icon from '../components/Icon.vue';
import PageHeader from '../components/PageHeader.vue';
import Spinner from '../components/Spinner.vue';
import Tabs from '../components/Tabs.vue';
import { useForm } from '../composables/useForm';
import { t } from '../i18n';
import { auth } from '../stores/auth';
import { notify } from '../stores/toast';

/**
 * Minha conta: o utilizador autenticado edita a imagem de perfil, os dados pessoais e a senha.
 */
const route = useRoute();
const router = useRouter();

const tabs = computed(() => [
    { value: 'dados', label: t('Dados pessoais') },
    { value: 'seguranca', label: t('Segurança') },
]);

const tab = computed({
    get: () => (route.query.tab === 'seguranca' ? 'seguranca' : 'dados'),
    set: (valor) => router.replace({ query: { ...route.query, tab: valor } }),
});

const dados = useForm({ name: auth.user?.name ?? '', email: auth.user?.email ?? '', telefone: auth.user?.telefone ?? '' });
const senha = useForm({ senha_actual: '', password: '', password_confirmation: '' });
const enviandoFoto = ref(false);
const seletorFoto = ref(null);

function actualizarSessao(resposta) {
    // Mantém as permissões já carregadas e actualiza os dados da conta.
    auth.user = { ...auth.user, ...resposta.data.data };
}

async function guardarDados() {
    await dados.submit(async (campos) => actualizarSessao(await api.put('/conta', campos)), t('Dados actualizados.'));
}

async function guardarSenha() {
    if (await senha.submit((campos) => api.put('/conta/senha', campos), t('Senha alterada.'))) {
        senha.reset({ senha_actual: '', password: '', password_confirmation: '' });
    }
}

async function enviarFoto(event) {
    const ficheiro = event.target.files?.[0];
    event.target.value = '';
    if (!ficheiro) return;
    const corpo = new FormData();
    corpo.append('foto', ficheiro);
    enviandoFoto.value = true;
    try {
        actualizarSessao(await api.post('/conta/foto', corpo));
        notify(t('Imagem de perfil actualizada.'));
    } catch (error) {
        const { message, errors } = parseError(error);
        notify(errors.foto ?? message, 'error');
    } finally {
        enviandoFoto.value = false;
    }
}

async function removerFoto() {
    enviandoFoto.value = true;
    try {
        actualizarSessao(await api.delete('/conta/foto'));
        notify(t('Imagem de perfil removida.'));
    } finally {
        enviandoFoto.value = false;
    }
}
</script>

<template>
    <PageHeader :title="$t('Minha conta')" :subtitle="$t('Os seus dados de acesso e a sua imagem de perfil.')" />

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card card-body text-center">
                <div class="d-flex justify-content-center mb-3">
                    <Avatar :user="auth.user" tamanho="7rem" />
                </div>
                <p class="fw-semibold mb-0">{{ auth.user?.name }}</p>
                <p class="small text-body-secondary mb-1">{{ auth.user?.email }}</p>
                <p class="mb-3">
                    <span class="badge text-bg-light border">{{ auth.user?.perfil_label }}</span>
                </p>
                <p class="text-xs text-body-secondary mb-3">
                    {{ auth.user?.entidade ? `${auth.user.nivel_label}: ${auth.user.entidade.nome}` : $t('Plataforma') }}
                </p>
                <input ref="seletorFoto" type="file" accept="image/png,image/jpeg,image/webp" class="d-none" @change="enviarFoto" />
                <div class="d-flex justify-content-center gap-2">
                    <button type="button" class="btn btn-outline-primary btn-sm" :disabled="enviandoFoto" @click="seletorFoto.click()">
                        <Spinner v-if="enviandoFoto" /><Icon v-else name="upload" :size="15" /> {{ auth.user?.foto_url ? $t('Alterar imagem') : $t('Carregar imagem') }}
                    </button>
                    <button v-if="auth.user?.foto_url" type="button" class="btn btn-outline-danger btn-sm" :disabled="enviandoFoto" @click="removerFoto">
                        <Icon name="trash" :size="15" />
                    </button>
                </div>
                <p class="form-text text-xs mt-2 mb-0">{{ $t('PNG, JPG ou WEBP, até 2 MB.') }}</p>
            </div>
        </div>

        <div class="col-lg-8">
            <Tabs v-model="tab" :tabs="tabs" />

            <form v-if="tab === 'dados'" class="card card-body d-grid gap-3" @submit.prevent="guardarDados">
                <Field v-model="dados.campos.name" :label="$t('Nome completo')" :error="dados.errors.value.name" required />
                <div class="row g-3">
                    <div class="col-md-7"><Field v-model="dados.campos.email" type="email" :label="$t('Email')" :error="dados.errors.value.email" required /></div>
                    <div class="col-md-5"><Field v-model="dados.campos.telefone" :label="$t('Telefone')" :error="dados.errors.value.telefone" /></div>
                </div>
                <p class="text-xs text-body-secondary mb-0">{{ $t('O email é usado para iniciar sessão.') }}</p>
                <div>
                    <button class="btn btn-primary" :disabled="dados.processing.value"><Spinner v-if="dados.processing.value" /> {{ $t('Guardar') }}</button>
                </div>
            </form>

            <form v-else class="card card-body d-grid gap-3" style="max-width: 30rem" @submit.prevent="guardarSenha">
                <Field v-model="senha.campos.senha_actual" type="password" :label="$t('Senha actual')" :error="senha.errors.value.senha_actual" required />
                <Field v-model="senha.campos.password" type="password" :label="$t('Nova senha')" :hint="$t('Mínimo 6 caracteres.')" :error="senha.errors.value.password" required />
                <Field v-model="senha.campos.password_confirmation" type="password" :label="$t('Confirmar a nova senha')" required />
                <div>
                    <button class="btn btn-primary" :disabled="senha.processing.value"><Spinner v-if="senha.processing.value" /> {{ $t('Alterar senha') }}</button>
                </div>
            </form>
        </div>
    </div>
</template>
