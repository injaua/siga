<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import api, { parseError } from '../../api';
import Loading from '../../components/Loading.vue';
import PageHeader from '../../components/PageHeader.vue';
import Spinner from '../../components/Spinner.vue';
import { t } from '../../i18n';
import { carregarOpcoes } from '../../session';
import { auth } from '../../stores/auth';
import { notify } from '../../stores/toast';

/**
 * Níveis de ensino da escola (Ensino Primário, Ensino Secundário ou ambos). Cada nível divide-se
 * no I e no II Ciclo: escolhe-se a primeira classe e a última de cada ciclo, e o II Ciclo começa
 * na classe a seguir ao fim do I. As classes ficam disponíveis nas turmas e em todo o sistema.
 */
const carregado = ref(false);
const aGuardar = ref(false);
const erros = ref({});
const niveis = ref([]);

const podeGerir = computed(() => auth.pode('escola.configurar'));
const classes = Array.from({ length: 12 }, (_, i) => i + 1);

onMounted(async () => {
    const { data } = await api.get('/ensino');
    const registados = Object.fromEntries(data.data.map((nivel) => [nivel.nivel, nivel]));
    niveis.value = data.padroes.map((padrao) => {
        const registado = registados[padrao.nivel];
        const ciclos = (registado ?? padrao).ciclos;
        return {
            nivel: padrao.nivel,
            label: padrao.label,
            activo: Boolean(registado),
            primeiro: { label: ciclos[0].label, inicial: ciclos[0].classe_inicial, final: ciclos[0].classe_final },
            segundo: { label: ciclos[1].label, final: ciclos[1].classe_final },
        };
    });
    carregado.value = true;
});

const inicioSegundo = (nivel) => nivel.primeiro.final + 1;
const intervalo = (inicial, final) => (final >= inicial ? Array.from({ length: final - inicial + 1 }, (_, i) => inicial + i) : []);

const activos = computed(() => niveis.value.filter((nivel) => nivel.activo));

// Mantém cada ciclo com pelo menos uma classe ao mudar o início ou o fim do I Ciclo.
watch(
    niveis,
    (lista) => {
        for (const nivel of lista) {
            if (nivel.primeiro.final < nivel.primeiro.inicial) nivel.primeiro.final = nivel.primeiro.inicial;
            if (nivel.primeiro.final > 11) nivel.primeiro.final = 11;
            if (nivel.segundo.final < inicioSegundo(nivel)) nivel.segundo.final = inicioSegundo(nivel);
        }
    },
    { deep: true },
);

function erroDoNivel(nivel) {
    const indice = activos.value.indexOf(nivel);
    return indice < 0 ? null : Object.entries(erros.value).find(([chave]) => chave.startsWith(`niveis.${indice}.`))?.[1] ?? null;
}

async function guardar() {
    aGuardar.value = true;
    erros.value = {};
    try {
        await api.put('/ensino', {
            niveis: activos.value.map((nivel) => ({
                nivel: nivel.nivel,
                ciclos: [
                    { ciclo: 1, classe_inicial: nivel.primeiro.inicial, classe_final: nivel.primeiro.final },
                    { ciclo: 2, classe_inicial: inicioSegundo(nivel), classe_final: nivel.segundo.final },
                ],
            })),
        });
        await carregarOpcoes();
        notify(t('Níveis de ensino guardados.'));
    } catch (error) {
        const { message, errors } = parseError(error);
        erros.value = errors;
        notify(errors.niveis ?? (Object.keys(errors).length ? t('Verifique os campos assinalados.') : message), 'error');
    } finally {
        aGuardar.value = false;
    }
}
</script>

<template>
    <PageHeader
        :title="$t('Ensino e classes')"
        :subtitle="$t('Níveis de ensino que a escola lecciona, os seus ciclos e as classes de cada ciclo.')"
    />

    <Loading v-if="!carregado" />
    <form v-else class="d-grid gap-4" @submit.prevent="guardar">
        <div v-if="!activos.length" class="alert alert-warning small mb-0">
            {{ $t('Ainda não indicou nenhum nível de ensino: as turmas aceitam qualquer classe, da 1.ª à 12.ª.') }}
        </div>
        <div v-if="erros.niveis" class="alert alert-danger small mb-0" role="alert">{{ erros.niveis }}</div>

        <div class="row g-4">
            <div v-for="nivel in niveis" :key="nivel.nivel" class="col-lg-6">
                <div class="card h-100" :class="{ 'border-primary': nivel.activo }">
                    <div class="card-header bg-surface d-flex flex-wrap align-items-center gap-2 py-3">
                        <h2 class="h6 fw-semibold mb-0 flex-grow-1">{{ nivel.label }}</h2>
                        <div class="form-check form-switch mb-0">
                            <input :id="`ensino-${nivel.nivel}`" v-model="nivel.activo" type="checkbox" role="switch" class="form-check-input" :disabled="!podeGerir" />
                            <label :for="`ensino-${nivel.nivel}`" class="form-check-label small">{{ $t('A escola lecciona') }}</label>
                        </div>
                    </div>
                    <div class="card-body d-grid gap-3" :class="{ 'opacity-50': !nivel.activo }">
                        <fieldset class="d-grid gap-2" :disabled="!nivel.activo || !podeGerir">
                            <legend class="small fw-semibold mb-0">{{ nivel.primeiro.label }}</legend>
                            <div class="d-flex flex-wrap align-items-center gap-2 small">
                                <label :for="`${nivel.nivel}-i-inicial`">{{ $t('Da') }}</label>
                                <select :id="`${nivel.nivel}-i-inicial`" v-model.number="nivel.primeiro.inicial" class="form-select form-select-sm w-auto">
                                    <option v-for="classe in classes.slice(0, 11)" :key="classe" :value="classe">{{ $t('{n}.ª classe', { n: classe }) }}</option>
                                </select>
                                <label :for="`${nivel.nivel}-i-final`">{{ $t('à') }}</label>
                                <select :id="`${nivel.nivel}-i-final`" v-model.number="nivel.primeiro.final" class="form-select form-select-sm w-auto">
                                    <option v-for="classe in classes.filter((c) => c >= nivel.primeiro.inicial && c < 12)" :key="classe" :value="classe">{{ $t('{n}.ª classe', { n: classe }) }}</option>
                                </select>
                            </div>
                            <div class="d-flex flex-wrap gap-1">
                                <span v-for="classe in intervalo(nivel.primeiro.inicial, nivel.primeiro.final)" :key="classe" class="badge text-bg-light border">{{ classe }}.ª</span>
                            </div>
                        </fieldset>

                        <fieldset class="d-grid gap-2" :disabled="!nivel.activo || !podeGerir">
                            <legend class="small fw-semibold mb-0">{{ nivel.segundo.label }}</legend>
                            <div class="d-flex flex-wrap align-items-center gap-2 small">
                                <span>{{ $t('Da {n}.ª classe', { n: inicioSegundo(nivel) }) }}</span>
                                <label :for="`${nivel.nivel}-ii-final`">{{ $t('à') }}</label>
                                <select :id="`${nivel.nivel}-ii-final`" v-model.number="nivel.segundo.final" class="form-select form-select-sm w-auto">
                                    <option v-for="classe in classes.filter((c) => c >= inicioSegundo(nivel))" :key="classe" :value="classe">{{ $t('{n}.ª classe', { n: classe }) }}</option>
                                </select>
                            </div>
                            <div class="d-flex flex-wrap gap-1">
                                <span v-for="classe in intervalo(inicioSegundo(nivel), nivel.segundo.final)" :key="classe" class="badge text-bg-light border">{{ classe }}.ª</span>
                            </div>
                        </fieldset>

                        <p v-if="erroDoNivel(nivel)" class="small text-danger mb-0" role="alert">{{ erroDoNivel(nivel) }}</p>
                        <p class="text-xs text-body-secondary mb-0">
                            {{ $t('O II Ciclo começa na classe a seguir ao fim do I Ciclo.') }}
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <p class="text-xs text-body-secondary mb-0">
            {{ $t('Sugestão do Sistema Nacional de Educação: Ensino Primário — I Ciclo 1.ª a 3.ª e II Ciclo 4.ª a 6.ª; Ensino Secundário — I Ciclo 7.ª a 9.ª e II Ciclo 10.ª a 12.ª.') }}
        </p>

        <div v-if="podeGerir">
            <button class="btn btn-primary" :disabled="aGuardar"><Spinner v-if="aGuardar" /> {{ $t('Guardar níveis de ensino') }}</button>
        </div>
    </form>
</template>
