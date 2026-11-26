<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import api, { parseError } from '../../api';
import { t } from '../../i18n';
import { pedirConfirmacao } from '../../stores/dialog';
import { auth } from '../../stores/auth';
import { notify } from '../../stores/toast';
import { corDisciplina } from '../../utils';
import EmptyState from '../EmptyState.vue';
import Field from '../Field.vue';
import Icon from '../Icon.vue';
import Loading from '../Loading.vue';
import Modal from '../Modal.vue';
import Spinner from '../Spinner.vue';
import GrelhaHorario from './GrelhaHorario.vue';

/**
 * Editor da grelha horária de uma turma (gestão).
 * Arraste uma disciplina para uma célula, arraste uma aula para a mover, ou seleccione
 * uma disciplina ("pincel") e clique nas células vazias — útil em ecrãs tácteis.
 */
const props = defineProps({ turmaId: { type: Number, required: true } });
const emit = defineEmits(['alterado']);

const dados = ref(null);
const pincel = ref(null);
const destaque = ref(null);
const aProcessar = ref(null);
const mostrarSabado = ref(false);
const modal = ref(null);
const sala = ref('');
const disciplinaModal = ref(null);
const aGravar = ref(false);

async function carregar() {
    dados.value = (await api.get(`/turmas/${props.turmaId}/horario`)).data.data;
    mostrarSabado.value = dados.value.dias.some((dia) => dia.value === 6);
}

onMounted(carregar);
watch(() => props.turmaId, () => {
    pincel.value = null;
    carregar();
});

const disciplinasPorId = computed(() => new Map((dados.value?.disciplinas ?? []).map((td) => [td.id, td])));

const dias = computed(() => {
    const todos = auth.opcoes?.dias_semana ?? dados.value?.dias ?? [];
    return todos.filter((dia) => dia.value !== 6 || mostrarSabado.value);
});

const aulas = computed(() =>
    (dados.value?.aulas ?? []).map((aula) => {
        const td = disciplinasPorId.value.get(aula.turma_disciplina_id);
        return {
            ...aula,
            titulo: td?.disciplina.nome ?? '—',
            subtitulo: td?.professor?.name ?? t('Sem professor'),
            detalhe: aula.sala,
            cor: td?.disciplina.id ?? 0,
        };
    }),
);

const resumo = computed(() => {
    const disciplinas = dados.value?.disciplinas ?? [];
    const previstos = disciplinas.reduce((soma, td) => soma + (td.carga_horaria ?? 0), 0);
    return { previstos, alocados: dados.value?.aulas.length ?? 0, capacidade: dias.value.length * (dados.value?.tempos.length ?? 0) };
});

function estado(td) {
    if (td.carga_horaria === null) return { classe: 'text-body-tertiary', texto: t('{n} tempos', { n: td.tempos_alocados }) };
    if (td.tempos_alocados >= td.carga_horaria) return { classe: 'text-success', texto: `${td.tempos_alocados}/${td.carga_horaria}` };
    return { classe: 'text-warning-emphasis', texto: `${td.tempos_alocados}/${td.carga_horaria}` };
}

function completa(td) {
    return td.carga_horaria !== null && td.tempos_alocados >= td.carga_horaria;
}

function mensagemErro(error) {
    const { message, errors } = parseError(error);
    return Object.values(errors)[0] ?? message;
}

function actualizarContagem(turmaDisciplinaId, delta) {
    const td = disciplinasPorId.value.get(turmaDisciplinaId);
    if (td) td.tempos_alocados += delta;
}

async function colocar(turmaDisciplinaId, dia, tempo, salaEscolhida = null) {
    aProcessar.value = `${dia.value}-${tempo.id}`;
    try {
        const { data } = await api.post('/horarios', {
            turma_disciplina_id: turmaDisciplinaId,
            dia_semana: dia.value,
            tempo_lectivo_id: tempo.id,
            sala: salaEscolhida || null,
        });
        dados.value.aulas.push(data.data);
        actualizarContagem(turmaDisciplinaId, 1);
        emit('alterado');

        const td = disciplinasPorId.value.get(turmaDisciplinaId);
        if (pincel.value === turmaDisciplinaId && completa(td)) {
            notify(t('{disciplina}: carga horária completa.', { disciplina: td.disciplina.nome }), 'info');
            pincel.value = null;
        }
        return true;
    } catch (error) {
        notify(mensagemErro(error), 'error');
        return false;
    } finally {
        aProcessar.value = null;
    }
}

async function mover(aula, dia, tempo) {
    if (aula.dia_semana === dia.value && aula.tempo_lectivo_id === tempo.id) return;
    aProcessar.value = `${dia.value}-${tempo.id}`;
    try {
        const { data } = await api.put(`/horarios/${aula.id}`, { dia_semana: dia.value, tempo_lectivo_id: tempo.id });
        Object.assign(dados.value.aulas.find((a) => a.id === aula.id), data.data);
        notify(t('Aula movida.'));
    } catch (error) {
        notify(mensagemErro(error), 'error');
    } finally {
        aProcessar.value = null;
    }
}

async function retirar(aula, silencioso = false) {
    try {
        await api.delete(`/horarios/${aula.id}`);
        dados.value.aulas = dados.value.aulas.filter((a) => a.id !== aula.id);
        actualizarContagem(aula.turma_disciplina_id, -1);
        emit('alterado');
        if (!silencioso) notify(t('{disciplina} retirada do horário.', { disciplina: aula.titulo }));
        return true;
    } catch (error) {
        notify(mensagemErro(error), 'error');
        return false;
    }
}

async function aoLargar({ dia, tempo, dados: arrastado, aula }) {
    if (arrastado.tipo === 'aula') {
        const origem = dados.value.aulas.find((a) => a.id === arrastado.id);
        if (!origem) return;
        if (aula && aula.id !== origem.id) {
            notify(t('Esse tempo já está ocupado. Retire primeiro a aula que lá está.'), 'info');
            return;
        }
        await mover(origem, dia, tempo);
        return;
    }

    if (arrastado.tipo === 'disciplina') {
        if (aula) {
            const nova = disciplinasPorId.value.get(arrastado.id);
            const confirmado = await pedirConfirmacao({
                titulo: t('Substituir aula'),
                mensagem: t('Substituir {antiga} por {nova} no {n}.º tempo de {dia}?', { antiga: aula.titulo, nova: nova.disciplina.nome, n: tempo.numero, dia: dia.label }),
                botao: t('Substituir'),
                perigo: false,
            });
            if (!confirmado || !(await retirar(aula, true))) return;
        }
        await colocar(arrastado.id, dia, tempo);
    }
}

function aoClicar({ dia, tempo, aula }) {
    if (aula) {
        modal.value = { dia, tempo, aula };
        sala.value = aula.sala ?? '';
        return;
    }

    if (pincel.value !== null) {
        colocar(pincel.value, dia, tempo);
        return;
    }

    modal.value = { dia, tempo, aula: null };
    sala.value = '';
    disciplinaModal.value = null;
}

const opcoesDisciplina = computed(() =>
    (dados.value?.disciplinas ?? []).map((td) => ({
        value: td.id,
        label: `${td.disciplina.nome}${td.carga_horaria !== null ? ` (${td.tempos_alocados}/${td.carga_horaria})` : ''}`,
    })),
);

async function gravarModal() {
    aGravar.value = true;
    try {
        if (modal.value.aula) {
            const { data } = await api.put(`/horarios/${modal.value.aula.id}`, { sala: sala.value || null });
            Object.assign(dados.value.aulas.find((a) => a.id === modal.value.aula.id), data.data);
            notify(t('Sala actualizada.'));
            modal.value = null;
        } else if (disciplinaModal.value && (await colocar(disciplinaModal.value, modal.value.dia, modal.value.tempo, sala.value))) {
            notify(t('Aula adicionada ao horário.'));
            modal.value = null;
        }
    } catch (error) {
        notify(mensagemErro(error), 'error');
    } finally {
        aGravar.value = false;
    }
}

async function retirarDoModal() {
    if (await retirar(modal.value.aula)) modal.value = null;
}

function arrastarDisciplina(event, td) {
    event.dataTransfer.effectAllowed = 'copy';
    event.dataTransfer.setData('application/x-siga', JSON.stringify({ tipo: 'disciplina', id: td.id }));
}

function alternarPincel(td) {
    pincel.value = pincel.value === td.id ? null : td.id;
    if (pincel.value !== null) notify(t('Clique nas células vazias para colocar {disciplina}.', { disciplina: td.disciplina.nome }), 'info');
}
</script>

<template>
    <Loading v-if="!dados" />
    <div v-else-if="!dados.tempos.length" class="card">
        <EmptyState :message="$t('Não há tempos lectivos definidos para o turno: {turno}.', { turno: dados.turma.turno ? $t(dados.turma.turno) : '—' })">
            <RouterLink v-if="auth.pode('tempos_lectivos.gerir')" :to="{ name: 'horarios', query: { tab: 'tempos' } }" class="btn btn-outline-secondary btn-sm">
                <Icon name="clock" :size="14" /> {{ $t('Definir tempos lectivos') }}
            </RouterLink>
            <p v-else class="text-xs mb-0">{{ $t('Peça ao administrador que defina os tempos lectivos deste turno.') }}</p>
        </EmptyState>
    </div>
    <div v-else class="row g-3">
        <div class="col-xl-3">
            <aside class="card card-body p-2 no-print sticky-xl-top" style="top: 5rem">
                <div class="d-flex align-items-center justify-content-between px-1 mb-2">
                    <h3 class="small fw-semibold mb-0">{{ $t('Disciplinas') }}</h3>
                    <span class="text-xs text-body-secondary" :title="$t('Capacidade da grelha: {n} tempos', { n: resumo.capacidade })">{{ resumo.alocados }}/{{ resumo.previstos }}</span>
                </div>
                <div class="progress mb-2" style="height: 0.35rem">
                    <div class="progress-bar bg-brand" :style="{ width: `${resumo.previstos ? Math.min(100, (resumo.alocados / resumo.previstos) * 100) : 0}%` }" />
                </div>
                <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-1 g-1">
                    <div v-for="td in dados.disciplinas" :key="td.id" class="col">
                        <button
                            type="button"
                            draggable="true"
                            class="d-flex w-100 align-items-center gap-2 rounded-3 border px-2 py-2 text-start cursor-grab"
                            :class="{ 'shadow-sm border-2': pincel === td.id }"
                            :style="[corDisciplina(td.disciplina.id), pincel === td.id ? { outline: '2px solid var(--siga-brand)', outlineOffset: '1px' } : {}]"
                            :aria-pressed="pincel === td.id"
                            :title="pincel === td.id ? $t('Clique para deixar de seleccionar') : $t('Arraste para a grelha ou clique para seleccionar')"
                            @dragstart="arrastarDisciplina($event, td)"
                            @click="alternarPincel(td)"
                            @mouseenter="destaque = td.disciplina.id"
                            @mouseleave="destaque = null"
                            @focus="destaque = td.disciplina.id"
                            @blur="destaque = null"
                        >
                            <span class="min-w-0 flex-grow-1">
                                <span class="d-block text-truncate text-xs fw-semibold">{{ td.disciplina.nome }}</span>
                                <span class="d-block text-truncate text-xxs opacity-75">{{ td.professor?.name ?? $t('Sem professor') }}</span>
                            </span>
                            <span class="flex-shrink-0 rounded bg-surface bg-opacity-75 px-1 text-xxs fw-semibold" :class="estado(td).classe">
                                <Icon v-if="completa(td)" name="check" :size="11" />{{ estado(td).texto }}
                            </span>
                        </button>
                    </div>
                </div>
                <p class="text-xxs text-body-secondary px-1 mt-2 mb-0">
                    {{ $t('Arraste uma disciplina para a grelha, ou clique nela e depois nas células vazias. Arraste uma aula para a mudar de tempo.') }}
                </p>
            </aside>
        </div>

        <section class="col-xl-9">
            <div class="card card-body p-2">
                <div class="no-print d-flex flex-wrap align-items-center justify-content-between gap-2 px-1 mb-2">
                    <p class="small text-body-secondary mb-0">
                        <strong class="text-body-emphasis">{{ dados.turma.nome }}</strong> ·
                        {{ dados.turma.turno ? $t(dados.turma.turno) : $t('Sem turno') }} · {{ dados.turma.sala ?? $t('Sem sala') }}
                        <span v-if="pincel !== null" class="badge text-bg-primary ms-2">
                            {{ $t('A colocar: {disciplina}', { disciplina: disciplinasPorId.get(pincel)?.disciplina.nome }) }}
                            <button type="button" class="btn btn-link btn-sm p-0 ms-1 text-white" :aria-label="$t('Cancelar selecção')" @click="pincel = null"><Icon name="x" :size="12" /></button>
                        </span>
                    </p>
                    <div class="d-flex align-items-center gap-3">
                        <div class="form-check mb-0">
                            <input id="mostrar-sabado" v-model="mostrarSabado" type="checkbox" class="form-check-input" />
                            <label for="mostrar-sabado" class="form-check-label text-xs text-body-secondary">{{ $t('Sábado') }}</label>
                        </div>
                        <button type="button" class="btn btn-outline-secondary btn-sm" @click="carregar"><Icon name="clock" :size="14" /> {{ $t('Actualizar') }}</button>
                    </div>
                </div>
                <GrelhaHorario
                    :dias="dias"
                    :tempos="dados.tempos"
                    :aulas="aulas"
                    :destaque="destaque"
                    :a-processar="aProcessar"
                    editavel
                    @celula="aoClicar"
                    @largar="aoLargar"
                    @remover="retirar"
                />
            </div>
        </section>

        <Modal
            v-if="modal"
            :title="$t('{dia} · {n}.º tempo ({inicio}–{fim})', { dia: modal.dia.label, n: modal.tempo.numero, inicio: modal.tempo.hora_inicio, fim: modal.tempo.hora_fim })"
            size="sm"
            @close="modal = null"
        >
            <form id="form-celula" class="d-grid gap-3" @submit.prevent="gravarModal">
                <div v-if="modal.aula" class="rounded-3 border px-3 py-2" :style="corDisciplina(modal.aula.cor)">
                    <p class="small fw-semibold mb-0">{{ modal.aula.titulo }}</p>
                    <p class="text-xs opacity-75 mb-0">{{ modal.aula.subtitulo }}</p>
                </div>
                <Field v-else v-model="disciplinaModal" :label="$t('Disciplina')" :options="opcoesDisciplina" required />
                <Field
                    v-model="sala"
                    :label="$t('Sala')"
                    :placeholder="dados.turma.sala ?? $t('Ex.: Laboratório')"
                    :hint="dados.turma.sala ? $t('Deixe vazio para usar a sala da turma ({sala}).', { sala: dados.turma.sala }) : $t('Deixe vazio para usar a sala da turma.')"
                />
            </form>
            <template #footer>
                <button v-if="modal.aula" type="button" class="btn btn-light text-danger me-auto" @click="retirarDoModal"><Icon name="trash" :size="16" /> {{ $t('Retirar') }}</button>
                <button type="button" class="btn btn-outline-secondary" @click="modal = null">{{ $t('Cancelar') }}</button>
                <button class="btn btn-primary" form="form-celula" :disabled="aGravar || (!modal.aula && !disciplinaModal)">
                    <Spinner v-if="aGravar" />
                    {{ modal.aula ? $t('Guardar') : $t('Adicionar') }}
                </button>
            </template>
        </Modal>
    </div>
</template>
