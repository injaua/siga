<script setup>
import { onMounted, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import api, { parseError } from '../../api';
import Icon from '../../components/Icon.vue';
import Loading from '../../components/Loading.vue';
import { formatDate } from '../../utils';
import PaginaPublica from './PaginaPublica.vue';

/**
 * Verificação pública da autenticidade de um documento oficial (pelo QR ou pelo código).
 */
const route = useRoute();
const router = useRouter();
const codigo = ref(route.params.codigo ?? '');
const resultado = ref(null);
const erro = ref(null);
const aVerificar = ref(false);

async function verificar() {
    if (!codigo.value.trim()) return;
    aVerificar.value = true;
    erro.value = null;
    resultado.value = null;
    try {
        resultado.value = (await api.get(`/publico/verificar/${encodeURIComponent(codigo.value.trim().toUpperCase())}`)).data.data;
        router.replace({ name: 'verificar', params: { codigo: codigo.value.trim().toUpperCase() } });
    } catch (e) {
        erro.value = parseError(e).message;
    } finally {
        aVerificar.value = false;
    }
}

onMounted(() => codigo.value && verificar());
</script>

<template>
    <PaginaPublica :titulo="$t('Verificar documento')">
        <form class="card card-body mb-3 d-flex flex-row gap-2" @submit.prevent="verificar">
            <input v-model="codigo" class="form-control text-uppercase" :placeholder="$t('Código de verificação')" :aria-label="$t('Código de verificação')" />
            <button class="btn btn-primary" :disabled="aVerificar">{{ $t('Verificar') }}</button>
        </form>
        <Loading v-if="aVerificar" />
        <div v-else-if="erro" class="alert alert-danger d-flex gap-2"><Icon name="alert" :size="18" /> {{ erro }}</div>
        <div v-else-if="resultado" class="card card-body">
            <div class="d-flex align-items-center gap-2 mb-3" :class="resultado.valido ? 'text-success' : 'text-danger'">
                <Icon :name="resultado.valido ? 'success' : 'alert'" :size="24" />
                <strong class="fs-5">{{ resultado.valido ? $t('Documento autêntico e válido') : resultado.estado === 'anulado' ? $t('Documento anulado') : $t('Documento ainda não aprovado') }}</strong>
            </div>
            <dl class="row mb-0">
                <dt class="col-sm-4">{{ $t('Documento') }}</dt><dd class="col-sm-8">{{ resultado.titulo }} n.º {{ resultado.numero }}</dd>
                <dt class="col-sm-4">{{ $t('Aluno') }}</dt><dd class="col-sm-8">{{ resultado.aluno }}</dd>
                <dt class="col-sm-4">{{ $t('Escola') }}</dt><dd class="col-sm-8">{{ resultado.escola }}</dd>
                <dt class="col-sm-4">{{ $t('Emitido em') }}</dt><dd class="col-sm-8">{{ formatDate(resultado.emitido_em) }}</dd>
                <template v-if="resultado.anulado_em"><dt class="col-sm-4">{{ $t('Anulado em') }}</dt><dd class="col-sm-8">{{ formatDate(resultado.anulado_em) }}</dd></template>
            </dl>
            <p class="text-xs text-body-secondary mt-3 mb-0">{{ $t('Compare estes dados com o documento em papel: qualquer diferença indica que foi alterado.') }}</p>
        </div>
    </PaginaPublica>
</template>
