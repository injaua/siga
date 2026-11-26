<script setup>
import { computed, onMounted, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import api from '../../api';
import CatalogoPermissoes from '../../components/acessos/CatalogoPermissoes.vue';
import GestaoPerfis from '../../components/acessos/GestaoPerfis.vue';
import GestaoUtilizadores from '../../components/acessos/GestaoUtilizadores.vue';
import Loading from '../../components/Loading.vue';
import PageHeader from '../../components/PageHeader.vue';
import Tabs from '../../components/Tabs.vue';
import { t } from '../../i18n';
import { auth } from '../../stores/auth';

/**
 * Gestão de utilizadores e permissões no âmbito do utilizador (plataforma, rede ou escola):
 * utilizadores, tipos de utilizador (perfis do sistema e personalizados) e o catálogo de permissões.
 */
const route = useRoute();
const router = useRouter();

const tabs = computed(() => [
    ...(auth.pode('utilizadores.ver', 'utilizadores.gerir') ? [{ value: 'utilizadores', label: t('Utilizadores') }] : []),
    ...(auth.pode('perfis.gerir', 'perfis.atribuir') ? [{ value: 'perfis', label: t('Tipos de utilizador') }] : []),
    ...(auth.pode('perfis.gerir', 'perfis.atribuir', 'permissoes.gerir') ? [{ value: 'permissoes', label: t('Permissões') }] : []),
]);

const tab = computed({
    get: () => (tabs.value.some((item) => item.value === route.query.tab) ? route.query.tab : tabs.value[0]?.value),
    set: (valor) => router.replace({ query: { ...route.query, tab: valor } }),
});

const entidades = ref(null);

const subtitulo = computed(() =>
    auth.user?.entidade
        ? auth.user.nivel === 'rede'
            ? t('Rede {nome} e as suas escolas.', { nome: auth.user.entidade.nome })
            : t('{nivel}: {nome}.', { nivel: auth.user.nivel_label, nome: auth.user.entidade.nome })
        : t('Administração da plataforma: todas as escolas e redes.'),
);

onMounted(async () => {
    entidades.value = (await api.get('/entidades', { params: { todas: 1 } }).catch(() => ({ data: { data: [] } }))).data.data;
});
</script>

<template>
    <PageHeader :title="$t('Utilizadores e Permissões')" :subtitle="subtitulo" />

    <Tabs v-if="tabs.length > 1" v-model="tab" :tabs="tabs" />

    <Loading v-if="entidades === null" />
    <template v-else>
        <GestaoUtilizadores v-if="tab === 'utilizadores'" :entidades="entidades" />
        <GestaoPerfis v-else-if="tab === 'perfis'" />
        <CatalogoPermissoes v-else-if="tab === 'permissoes'" />
    </template>
</template>
