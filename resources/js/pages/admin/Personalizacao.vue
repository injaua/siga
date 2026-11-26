<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { useRoute } from 'vue-router';
import api from '../../api';
import Field from '../../components/Field.vue';
import Icon from '../../components/Icon.vue';
import Loading from '../../components/Loading.vue';
import Marca from '../../components/Marca.vue';
import PageHeader from '../../components/PageHeader.vue';
import Spinner from '../../components/Spinner.vue';
import { useForm } from '../../composables/useForm';
import { t } from '../../i18n';
import { carregarOpcoes } from '../../session';
import { auth } from '../../stores/auth';

/**
 * Identidade visual de um nível: a do próprio utilizador (plataforma, rede ou escola) ou, com
 * ?entidade_id, a de uma escola ou rede no seu âmbito. Os campos vazios herdam do nível acima.
 */
const route = useRoute();
const entidadeId = computed(() => Number(route.query.entidade_id) || null);
const CAMPOS = ['nome', 'sigla', 'slogan', 'cor_primaria', 'cor_secundaria', 'email', 'telefone', 'website', 'rodape'];

const identidade = ref(null);
const ficheiros = ref({ logo: null, favicon: null });
const previsoes = ref({ logo: null, favicon: null });
const remover = ref([]);
const { campos, errors, processing, reset, submit } = useForm();

const herdada = computed(() => identidade.value?.herdada ?? {});
const daPropriaConta = computed(() => entidadeId.value === null || entidadeId.value === auth.user?.entidade_id);

function urlDaImagem(campo) {
    if (previsoes.value[campo]) return previsoes.value[campo];
    if (remover.value.includes(campo)) return null;
    return identidade.value?.[`${campo}_url`] ?? null;
}

// Pré-visualização: os valores do formulário, completados com os herdados.
const previsao = computed(() => {
    const resultado = { ...herdada.value };
    for (const campo of CAMPOS) if (campos[campo]) resultado[campo] = campos[campo];
    for (const campo of ['logo', 'favicon']) resultado[`${campo}_url`] = urlDaImagem(campo) ?? herdada.value[`${campo}_url`];
    return resultado;
});

async function carregar() {
    const { data } = await api.get('/identidade-visual', { params: { entidade_id: entidadeId.value ?? undefined } });
    identidade.value = data.data;
    reset(Object.fromEntries(CAMPOS.map((campo) => [campo, data.data[campo] ?? ''])));
    limparFicheiros();
}

function limparFicheiros() {
    for (const url of Object.values(previsoes.value)) if (url) URL.revokeObjectURL(url);
    ficheiros.value = { logo: null, favicon: null };
    previsoes.value = { logo: null, favicon: null };
    remover.value = [];
}

onMounted(carregar);
onBeforeUnmount(limparFicheiros);

function escolherFicheiro(campo, event) {
    const ficheiro = event.target.files?.[0];
    event.target.value = '';
    if (!ficheiro) return;
    if (previsoes.value[campo]) URL.revokeObjectURL(previsoes.value[campo]);
    ficheiros.value[campo] = ficheiro;
    previsoes.value[campo] = URL.createObjectURL(ficheiro);
    remover.value = remover.value.filter((item) => item !== campo);
}

function retirarImagem(campo) {
    if (previsoes.value[campo]) URL.revokeObjectURL(previsoes.value[campo]);
    ficheiros.value[campo] = null;
    previsoes.value[campo] = null;
    if (identidade.value?.[`${campo}_url`] && !remover.value.includes(campo)) remover.value.push(campo);
}

async function guardar() {
    const ok = await submit(async (dados) => {
        const corpo = new FormData();
        if (entidadeId.value) corpo.append('entidade_id', entidadeId.value);
        for (const campo of CAMPOS) corpo.append(campo, dados[campo] ?? '');
        for (const [campo, ficheiro] of Object.entries(ficheiros.value)) if (ficheiro) corpo.append(campo, ficheiro);
        for (const campo of remover.value) corpo.append('remover[]', campo);
        identidade.value = (await api.post('/identidade-visual', corpo)).data.data;
    }, t('Personalização guardada.'));
    if (ok) {
        limparFicheiros();
        // A identidade em uso no menu é a do nível do utilizador.
        if (daPropriaConta.value) await carregarOpcoes();
    }
}

function repor(campo) {
    campos[campo] = '';
}
</script>

<template>
    <PageHeader
        :title="$t('Personalização')"
        :subtitle="identidade ? $t('Identidade visual de {nome}. Os campos vazios herdam do nível acima.', { nome: identidade.entidade ?? $t('Plataforma') }) : ''"
    />

    <Loading v-if="!identidade" />
    <form v-else class="row g-4" @submit.prevent="guardar">
        <div class="col-lg-8 d-grid gap-4">
            <div class="card card-body">
                <h2 class="h6 fw-semibold mb-3">{{ $t('Nome e apresentação') }}</h2>
                <div class="row g-3">
                    <div class="col-md-8"><Field v-model="campos.nome" :label="$t('Nome apresentado')" :placeholder="herdada.nome ?? ''" :error="errors.nome" /></div>
                    <div class="col-md-4"><Field v-model="campos.sigla" :label="$t('Sigla')" :placeholder="herdada.sigla ?? ''" :error="errors.sigla" /></div>
                    <div class="col-12"><Field v-model="campos.slogan" :label="$t('Slogan / descrição')" :placeholder="herdada.slogan ?? ''" :error="errors.slogan" /></div>
                    <div class="col-12"><Field v-model="campos.rodape" :label="$t('Texto do rodapé')" :placeholder="herdada.rodape ?? ''" :error="errors.rodape" /></div>
                </div>
            </div>

            <div class="card card-body">
                <h2 class="h6 fw-semibold mb-3">{{ $t('Cores') }}</h2>
                <div class="row g-3">
                    <div v-for="campo in ['cor_primaria', 'cor_secundaria']" :key="campo" class="col-md-6">
                        <label class="form-label small fw-medium mb-1">{{ campo === 'cor_primaria' ? $t('Cor principal (botões e ligações)') : $t('Cor secundária (menu lateral e cabeçalhos)') }}</label>
                        <div class="input-group">
                            <input type="color" class="form-control form-control-color flex-grow-0" :value="campos[campo] || herdada[campo]" @input="campos[campo] = $event.target.value" />
                            <input v-model="campos[campo]" type="text" class="form-control" :class="{ 'is-invalid': errors[campo] }" :placeholder="herdada[campo] ?? ''" maxlength="7" />
                            <button v-if="campos[campo]" type="button" class="btn btn-outline-secondary" :title="$t('Herdar')" @click="repor(campo)"><Icon name="x" :size="15" /></button>
                        </div>
                        <div v-if="errors[campo]" class="text-xs text-danger mt-1">{{ errors[campo] }}</div>
                    </div>
                </div>
            </div>

            <div class="card card-body">
                <h2 class="h6 fw-semibold mb-3">{{ $t('Logótipo e favicon') }}</h2>
                <div class="row g-4">
                    <div v-for="campo in ['logo', 'favicon']" :key="campo" class="col-md-6">
                        <p class="form-label small fw-medium mb-1">{{ campo === 'logo' ? $t('Logótipo') : $t('Favicon (ícone do separador)') }}</p>
                        <div class="d-flex align-items-center gap-3 border rounded-3 p-2">
                            <div class="d-flex align-items-center justify-content-center bg-body-tertiary rounded-2 flex-shrink-0" style="width: 4.5rem; height: 3rem">
                                <img v-if="urlDaImagem(campo)" :src="urlDaImagem(campo)" alt="" style="max-width: 100%; max-height: 100%; object-fit: contain" />
                                <span v-else class="text-xxs text-body-tertiary text-center">{{ herdada[`${campo}_url`] ? $t('Herdado') : $t('Nenhum') }}</span>
                            </div>
                            <div class="d-flex flex-wrap gap-2">
                                <label class="btn btn-outline-primary btn-sm mb-0">
                                    <Icon name="upload" :size="14" /> {{ $t('Escolher') }}
                                    <input
                                        type="file"
                                        class="d-none"
                                        :accept="campo === 'logo' ? 'image/png,image/jpeg,image/webp,image/svg+xml' : 'image/png,image/x-icon,image/svg+xml,.ico'"
                                        @change="escolherFicheiro(campo, $event)"
                                    />
                                </label>
                                <button v-if="urlDaImagem(campo)" type="button" class="btn btn-outline-danger btn-sm" @click="retirarImagem(campo)"><Icon name="trash" :size="14" /></button>
                            </div>
                        </div>
                        <div v-if="errors[campo]" class="text-xs text-danger mt-1">{{ errors[campo] }}</div>
                        <p class="form-text text-xs mt-1 mb-0">{{ campo === 'logo' ? $t('PNG, JPG, WEBP ou SVG, até 2 MB.') : $t('PNG, ICO ou SVG quadrado, até 512 KB.') }}</p>
                    </div>
                </div>
            </div>

            <div class="card card-body">
                <h2 class="h6 fw-semibold mb-3">{{ $t('Contactos') }}</h2>
                <div class="row g-3">
                    <div class="col-md-5"><Field v-model="campos.email" type="email" :label="$t('Email')" :placeholder="herdada.email ?? ''" :error="errors.email" /></div>
                    <div class="col-md-3"><Field v-model="campos.telefone" :label="$t('Telefone')" :placeholder="herdada.telefone ?? ''" :error="errors.telefone" /></div>
                    <div class="col-md-4"><Field v-model="campos.website" type="url" :label="$t('Website')" :placeholder="herdada.website ?? 'https://'" :error="errors.website" /></div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card sticky-top" style="top: 5rem">
                <h2 class="card-header bg-surface h6 fw-semibold py-3 mb-0">{{ $t('Pré-visualização') }}</h2>
                <div class="p-3 rounded-0" :style="{ background: previsao.cor_secundaria }">
                    <Marca :identidade="previsao" :subtitulo="previsao.slogan ?? ''" escuro />
                </div>
                <div class="card-body d-grid gap-2">
                    <button type="button" class="btn text-white" :style="{ background: previsao.cor_primaria, borderColor: previsao.cor_primaria }">{{ $t('Botão principal') }}</button>
                    <a href="#" class="small" :style="{ color: previsao.cor_primaria }" @click.prevent>{{ $t('Exemplo de ligação') }}</a>
                    <div v-if="previsao.favicon_url" class="d-flex align-items-center gap-2 small text-body-secondary">
                        <img :src="previsao.favicon_url" alt="" style="width: 16px; height: 16px" /> {{ previsao.nome }}
                    </div>
                    <p v-if="previsao.rodape" class="text-xs text-body-secondary border-top pt-2 mb-0">{{ previsao.rodape }}</p>
                </div>
                <div class="card-footer bg-surface">
                    <button class="btn btn-primary w-100" :disabled="processing"><Spinner v-if="processing" /> {{ $t('Guardar personalização') }}</button>
                </div>
            </div>
        </div>
    </form>
</template>
