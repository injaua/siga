<script setup>
import { computed, onMounted, ref } from 'vue';
import api from '../../api';
import EmptyState from '../../components/EmptyState.vue';
import Field from '../../components/Field.vue';
import Icon from '../../components/Icon.vue';
import Loading from '../../components/Loading.vue';
import Modal from '../../components/Modal.vue';
import PageHeader from '../../components/PageHeader.vue';
import RecursoCrud from '../../components/RecursoCrud.vue';
import Spinner from '../../components/Spinner.vue';
import { confirmar, useForm } from '../../composables/useForm';
import { t } from '../../i18n';
import { auth } from '../../stores/auth';
import { notify } from '../../stores/toast';
import { opcoesClasse } from '../../ensino';
import { formatDate, opcoesDe, rotulo } from '../../utils';

/**
 * Exames: calendário com vigilantes, inscrições, presenças, ocorrências e notas. O aluno e o
 * encarregado vêem os exames do aluno.
 */
const podeGerir = computed(() => auth.pode('exames.gerir'));
const areaAluno = computed(() => auth.isAreaAluno && !auth.pode('exames.ver', 'exames.gerir'));
const meus = ref(null);
const disciplinas = ref([]);
const professores = ref([]);
const anos = ref([]);
const lista = ref(null);
const modal = ref(null);
const exame = ref(null);
const inscricoes = ref([]);
const { campos, errors, processing, reset, submit } = useForm();

onMounted(async () => {
    if (areaAluno.value) {
        meus.value = (await api.get('/exames/meus')).data.data;
        return;
    }
    if (podeGerir.value) {
        // Cada lista depende de uma permissão própria; as que faltarem ficam vazias.
        const [d, p, a] = (await Promise.allSettled([api.get('/disciplinas'), api.get('/professores', { params: { todos: 1 } }), api.get('/anos-lectivos')]))
            .map((resultado) => (resultado.status === 'fulfilled' ? resultado.value.data.data : []));
        disciplinas.value = d.map((x) => ({ value: x.id, label: x.nome }));
        professores.value = p.map((x) => ({ value: x.id, label: x.name }));
        anos.value = a.map((x) => ({ value: x.id, label: String(x.ano), activo: x.activo }));
    }
});

function abrirExame(item = null) {
    exame.value = item;
    reset({
        ano_lectivo_id: item?.ano_lectivo_id ?? anos.value.find((a) => a.activo)?.value ?? anos.value[0]?.value,
        disciplina_id: item?.disciplina_id ?? null, classe: item?.classe ?? 12, epoca: item?.epoca ?? 'normal',
        data: item?.data ?? '', hora_inicio: item?.hora_inicio?.slice(0, 5) ?? '08:00', duracao: item?.duracao ?? 120,
        sala: item?.sala ?? '', estado: item?.estado ?? 'agendado', observacoes: item?.observacoes ?? '',
        vigilantes: item?.vigilantes?.map((v) => v.id) ?? [],
    });
    modal.value = 'exame';
}

async function guardar() {
    const pedido = (dados) => (exame.value ? api.put(`/exames/${exame.value.id}`, dados) : api.post('/exames', dados));
    if (await submit(pedido, t('Exame guardado.'))) {
        modal.value = null;
        lista.value?.recarregar();
    }
}

async function inscrever(item, recarregar) {
    const { data } = await api.post(`/exames/${item.id}/inscricoes`);
    notify(t('{n} alunos inscritos ({total} no total).', { n: data.data.inscritos, total: data.data.total }));
    recarregar();
}

async function abrirResultados(item) {
    exame.value = item;
    inscricoes.value = (await api.get(`/exames/${item.id}/inscricoes`)).data.data.map((i) => ({ aluno_id: i.aluno_id, nome: i.aluno?.user?.name, presente: i.presente, nota: i.nota, ocorrencia: i.ocorrencia ?? '' }));
    modal.value = 'resultados';
}

async function guardarResultados() {
    await api.put(`/exames/${exame.value.id}/resultados`, { linhas: inscricoes.value.map(({ nome, ...linha }) => ({ ...linha, nota: linha.nota === '' ? null : linha.nota })) });
    notify(t('Resultados guardados.'));
    modal.value = null;
    lista.value?.recarregar();
}

async function eliminar(item, recarregar) {
    if (await confirmar(t('Eliminar o exame?'), () => api.delete(`/exames/${item.id}`))) recarregar();
}

function alternarVigilante(id) {
    campos.vigilantes = campos.vigilantes.includes(id) ? campos.vigilantes.filter((v) => v !== id) : [...campos.vigilantes, id];
}
</script>

<template>
    <PageHeader :title="$t('Exames')" :subtitle="areaAluno ? $t('Calendário e resultados dos exames.') : $t('Calendário, vigilância, presenças e notas.')" />

    <template v-if="areaAluno">
        <Loading v-if="!meus" />
        <div v-else class="card">
            <ul class="list-group list-group-flush small">
                <li v-for="i in meus" :key="i.id" class="list-group-item d-flex gap-3">
                    <span class="fw-semibold">{{ formatDate(i.exame.data) }} {{ i.exame.hora_inicio?.slice(0, 5) }}</span>
                    <span class="flex-grow-1">{{ i.exame.disciplina?.nome }} · {{ rotulo(i.exame.epoca) }} · {{ i.exame.sala ?? '' }}</span>
                    <span v-if="i.presente === false" class="badge text-bg-danger">{{ $t('Faltou') }}</span>
                    <span v-else-if="i.nota !== null" class="badge text-bg-primary">{{ Number(i.nota) }} {{ $t('valores') }}</span>
                </li>
                <li v-if="!meus.length" class="list-group-item text-body-secondary">{{ $t('Sem exames marcados.') }}</li>
            </ul>
        </div>
    </template>

    <RecursoCrud
        v-else
        ref="lista"
        endpoint="/exames"
        :pesquisa="false"
        :filtros="[{ chave: 'epoca', label: $t('Todas as épocas'), opcoes: opcoesDe(['normal', 'recorrencia', 'especial']) }, { chave: 'estado', label: $t('Todos os estados'), opcoes: opcoesDe(['agendado', 'realizado', 'cancelado']) }]"
        :colunas="[
            { chave: 'data', label: $t('Data'), valor: (e) => `${formatDate(e.data)} ${e.hora_inicio?.slice(0, 5)}` },
            { chave: 'disciplina', label: $t('Disciplina'), valor: (e) => `${e.disciplina?.nome} (${e.classe}.ª)` },
            { chave: 'epoca', label: $t('Época'), valor: (e) => rotulo(e.epoca) },
            { chave: 'sala', label: $t('Sala') },
            { chave: 'vigilantes', label: $t('Vigilantes'), valor: (e) => e.vigilantes?.map((v) => v.user?.name).join(', ') },
            { chave: 'inscricoes_count', label: $t('Inscritos'), classe: 'text-center' },
            { chave: 'estado', label: $t('Estado'), valor: (e) => rotulo(e.estado) },
        ]"
    >
        <template #topo>
            <button v-if="podeGerir" class="btn btn-primary" @click="abrirExame()"><Icon name="plus" :size="16" /> {{ $t('Marcar exame') }}</button>
        </template>
        <template #accoes="{ item, recarregar }">
            <button v-if="podeGerir" class="btn btn-sm btn-light" :title="$t('Inscrever alunos da classe')" @click="inscrever(item, recarregar)"><Icon name="users" :size="16" /></button>
            <button class="btn btn-sm btn-outline-primary" @click="abrirResultados(item)">{{ podeGerir ? $t('Resultados') : $t('Presenças') }}</button>
            <template v-if="podeGerir">
                <button class="btn btn-sm btn-light" :title="$t('Editar')" @click="abrirExame(item)"><Icon name="edit" :size="16" /></button>
                <button class="btn btn-sm btn-light text-danger" :title="$t('Eliminar')" @click="eliminar(item, recarregar)"><Icon name="trash" :size="16" /></button>
            </template>
        </template>
    </RecursoCrud>

    <Modal v-if="modal === 'exame'" :title="exame ? $t('Editar exame') : $t('Marcar exame')" size="lg" @close="modal = null">
        <form id="form-exame" class="row g-3" @submit.prevent="guardar">
            <div class="col-md-4"><Field v-model="campos.ano_lectivo_id" :label="$t('Ano lectivo')" :options="anos" required /></div>
            <div class="col-md-5"><Field v-model="campos.disciplina_id" :label="$t('Disciplina')" :options="disciplinas" :error="errors.disciplina_id" required /></div>
            <div class="col-md-3"><Field v-model="campos.classe" :label="$t('Classe')" :options="opcoesClasse()" required /></div>
            <div class="col-md-4"><Field v-model="campos.epoca" :label="$t('Época')" :options="opcoesDe(['normal', 'recorrencia', 'especial'])" required /></div>
            <div class="col-md-4"><Field v-model="campos.data" type="date" :label="$t('Data')" :error="errors.data" required /></div>
            <div class="col-md-2"><Field v-model="campos.hora_inicio" type="time" :label="$t('Hora')" :error="errors.hora_inicio" required /></div>
            <div class="col-md-2"><Field v-model="campos.duracao" type="number" :label="$t('Min.')" required /></div>
            <div class="col-md-6"><Field v-model="campos.sala" :label="$t('Sala')" /></div>
            <div class="col-md-6"><Field v-if="exame" v-model="campos.estado" :label="$t('Estado')" :options="opcoesDe(['agendado', 'realizado', 'cancelado'])" /></div>
            <div class="col-12">
                <p class="form-label small fw-medium mb-1">{{ $t('Vigilantes') }}</p>
                <div class="d-flex flex-wrap gap-2">
                    <label v-for="p in professores" :key="p.value" class="form-check small border rounded px-2 py-1 ms-0">
                        <input type="checkbox" class="form-check-input ms-0 me-1" :checked="campos.vigilantes.includes(p.value)" @change="alternarVigilante(p.value)" />{{ p.label }}
                    </label>
                </div>
                <div v-if="errors.vigilantes" class="text-xs text-danger mt-1">{{ errors.vigilantes }}</div>
            </div>
            <div class="col-12"><Field v-model="campos.observacoes" type="textarea" :rows="2" :label="$t('Observações')" /></div>
        </form>
        <template #footer>
            <button class="btn btn-outline-secondary" @click="modal = null">{{ $t('Cancelar') }}</button>
            <button class="btn btn-primary" form="form-exame" :disabled="processing"><Spinner v-if="processing" /> {{ $t('Guardar') }}</button>
        </template>
    </Modal>

    <Modal v-if="modal === 'resultados'" :title="$t('{disciplina} · {data}', { disciplina: exame.disciplina?.nome, data: formatDate(exame.data) })" size="lg" @close="modal = null">
        <EmptyState v-if="!inscricoes.length" :message="$t('Ainda não há alunos inscritos.')" />
        <div v-else class="table-responsive">
            <table class="table table-sm align-middle small mb-0">
                <thead><tr><th>{{ $t('Aluno') }}</th><th>{{ $t('Presença') }}</th><th v-if="podeGerir" style="width: 6rem">{{ $t('Nota') }}</th><th>{{ $t('Ocorrência') }}</th></tr></thead>
                <tbody>
                    <tr v-for="linha in inscricoes" :key="linha.aluno_id">
                        <td>{{ linha.nome }}</td>
                        <td>
                            <select v-model="linha.presente" class="form-select form-select-sm">
                                <option :value="null">—</option><option :value="true">{{ $t('Presente') }}</option><option :value="false">{{ $t('Faltou') }}</option>
                            </select>
                        </td>
                        <td v-if="podeGerir"><input v-model="linha.nota" type="number" min="0" max="20" step="0.1" class="form-control form-control-sm" :disabled="linha.presente === false" /></td>
                        <td><input v-model="linha.ocorrencia" class="form-control form-control-sm" /></td>
                    </tr>
                </tbody>
            </table>
        </div>
        <template #footer>
            <button class="btn btn-outline-secondary" @click="modal = null">{{ $t('Cancelar') }}</button>
            <button class="btn btn-primary" :disabled="!inscricoes.length" @click="guardarResultados">{{ $t('Guardar') }}</button>
        </template>
    </Modal>
</template>
