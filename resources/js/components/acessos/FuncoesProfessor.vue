<script setup>
import { computed, reactive, watch } from 'vue';
import { estruturaEnsino, opcoesClasse } from '../../ensino';
import Field from '../Field.vue';

/**
 * Funções do professor, cada uma com o seu âmbito: delegado de disciplina (disciplinas e,
 * opcionalmente, o nível), coordenador de ciclo (nível e ciclo), coordenador de classe (classe),
 * director de turma (turmas) e membro do conselho da escola. O v-model é a lista de funções no
 * formato da API: [{ funcao, nivel, ciclo, classe, disciplina_id, turma_id }].
 *
 * Com opcoes.classes_do_ambito (o Director Adjunto Pedagógico de um ciclo), só se oferecem as
 * funções, os ciclos, as classes e as turmas desse ciclo.
 */
const model = defineModel({ type: Array, default: () => [] });
const props = defineProps({
    opcoes: { type: Object, required: true },
    erros: { type: Object, default: () => ({}) },
});

const estado = reactive({
    delegado_disciplina: { activo: false, disciplinas: [], nivel: null, ciclo: null },
    coordenador_ciclo: { activo: false, nivel: null, ciclo: null },
    coordenador_classe: { activo: false, classe: null },
    director_turma: { activo: false, turmas: [] },
    membro_conselho_escola: { activo: false },
});

// Lista da API → estado do formulário (ao abrir).
function carregar(lista) {
    Object.values(estado).forEach((item) => (item.activo = false));
    estado.delegado_disciplina.disciplinas = [];
    estado.director_turma.turmas = [];
    for (const funcao of lista ?? []) {
        const item = estado[funcao.funcao];
        if (!item) continue;
        item.activo = true;
        if (funcao.funcao === 'delegado_disciplina') {
            item.disciplinas.push(funcao.disciplina_id);
            item.nivel = funcao.nivel ?? null;
            item.ciclo = funcao.ciclo ?? null;
        }
        if (funcao.funcao === 'coordenador_ciclo') Object.assign(item, { nivel: funcao.nivel, ciclo: funcao.ciclo });
        if (funcao.funcao === 'coordenador_classe') item.classe = funcao.classe;
        if (funcao.funcao === 'director_turma') item.turmas.push(funcao.turma_id);
    }
}
carregar(model.value);

// Estado do formulário → lista da API.
watch(
    estado,
    () => {
        const lista = [];
        if (estado.delegado_disciplina.activo) {
            const disciplinas = estado.delegado_disciplina.disciplinas.length ? estado.delegado_disciplina.disciplinas : [null];
            disciplinas.forEach((id) => lista.push({ funcao: 'delegado_disciplina', disciplina_id: id, nivel: estado.delegado_disciplina.nivel, ciclo: estado.delegado_disciplina.ciclo }));
        }
        if (estado.coordenador_ciclo.activo) lista.push({ funcao: 'coordenador_ciclo', nivel: estado.coordenador_ciclo.nivel, ciclo: estado.coordenador_ciclo.ciclo });
        if (estado.coordenador_classe.activo) lista.push({ funcao: 'coordenador_classe', classe: estado.coordenador_classe.classe });
        if (estado.director_turma.activo) {
            const turmas = estado.director_turma.turmas.length ? estado.director_turma.turmas : [null];
            turmas.forEach((id) => lista.push({ funcao: 'director_turma', turma_id: id }));
        }
        if (estado.membro_conselho_escola.activo) lista.push({ funcao: 'membro_conselho_escola' });
        model.value = lista;
    },
    { deep: true },
);

const classesDoAmbito = computed(() => props.opcoes.classes_do_ambito ?? null);
/** As classes estão todas no âmbito de quem atribui (sem âmbito, todas servem). */
const noAmbito = (classes) => !classesDoAmbito.value || (classes.length > 0 && classes.every((classe) => classesDoAmbito.value.includes(classe)));
const disponivel = (funcao) => props.opcoes.funcoes.some((item) => item.value === funcao);
const niveis = computed(() => estruturaEnsino().filter((nivel) => nivel.ciclos.some((ciclo) => noAmbito(ciclo.classes))).map((nivel) => ({ value: nivel.nivel, label: nivel.label })));
const classes = computed(() => opcoesClasse().filter((opcao) => noAmbito([Number(opcao.value)])));
/** Ciclos do delegado: os do nível escolhido ou, sem nível, os da escola (I e II Ciclo). */
const ciclosDelegado = computed(() => {
    const niveisEscolhidos = estruturaEnsino().filter((nivel) => !estado.delegado_disciplina.nivel || nivel.nivel === estado.delegado_disciplina.nivel);
    const vistos = new Map();
    niveisEscolhidos.flatMap((nivel) => nivel.ciclos).filter((ciclo) => noAmbito(ciclo.classes)).forEach((ciclo) => vistos.set(ciclo.ciclo, ciclo.label));
    return [...vistos].map(([value, label]) => ({ value, label }));
});
const ciclos = computed(() => (estruturaEnsino().find((nivel) => nivel.nivel === estado.coordenador_ciclo.nivel)?.ciclos ?? []).filter((ciclo) => noAmbito(ciclo.classes)).map((ciclo) => ({ value: ciclo.ciclo, label: ciclo.label })));
const rotulo = (valor) => props.opcoes.funcoes.find((funcao) => funcao.value === valor)?.label ?? valor;

/** Primeiro erro de validação de uma função (as chaves vêm como funcoes.N.campo). */
function erroDe(funcao) {
    const indices = model.value.map((item, indice) => (item.funcao === funcao ? indice : null)).filter((i) => i !== null);
    return Object.entries(props.erros).find(([chave]) => indices.some((i) => chave.startsWith(`funcoes.${i}.`)))?.[1] ?? null;
}
</script>

<template>
    <div class="d-grid gap-2">
        <!-- Delegado de disciplina -->
        <div class="border rounded-3 p-2">
            <label class="form-check mb-0">
                <input v-model="estado.delegado_disciplina.activo" type="checkbox" class="form-check-input" />
                <span class="form-check-label small fw-medium">{{ rotulo('delegado_disciplina') }}</span>
            </label>
            <div v-if="estado.delegado_disciplina.activo" class="row g-2 mt-1">
                <div class="col-sm-8">
                    <p class="form-label small mb-1">{{ $t('Disciplinas') }} <span class="text-danger">*</span></p>
                    <div class="d-flex flex-wrap gap-2 border rounded-3 p-2 overflow-y-auto" style="max-height: 8rem">
                        <label v-for="disciplina in opcoes.disciplinas" :key="disciplina.id" class="form-check mb-0 me-2">
                            <input v-model="estado.delegado_disciplina.disciplinas" type="checkbox" :value="disciplina.id" class="form-check-input" />
                            <span class="form-check-label small">{{ disciplina.nome }}</span>
                        </label>
                        <span v-if="!opcoes.disciplinas.length" class="small text-body-secondary">{{ $t('A escola ainda não tem disciplinas registadas.') }}</span>
                    </div>
                </div>
                <div class="col-sm-4">
                    <Field v-model="estado.delegado_disciplina.nivel" :label="$t('Nível de ensino')" :options="niveis" :vazio="$t('— Todos —')" />
                    <div class="mt-2">
                        <Field v-model="estado.delegado_disciplina.ciclo" :label="$t('Ciclo')" :options="ciclosDelegado" :vazio="classesDoAmbito ? '' : $t('— Todos —')" :required="Boolean(classesDoAmbito)" :hint="$t('Com ciclo, é o Delegado de Disciplina do I ou do II Ciclo.')" />
                    </div>
                </div>
            </div>
            <p v-if="erroDe('delegado_disciplina')" class="small text-danger mt-1 mb-0">{{ erroDe('delegado_disciplina') }}</p>
        </div>

        <!-- Coordenador de ciclo -->
        <div class="border rounded-3 p-2">
            <label class="form-check mb-0">
                <input v-model="estado.coordenador_ciclo.activo" type="checkbox" class="form-check-input" />
                <span class="form-check-label small fw-medium">{{ rotulo('coordenador_ciclo') }}</span>
            </label>
            <div v-if="estado.coordenador_ciclo.activo" class="row g-2 mt-1">
                <div class="col-sm-6"><Field v-model="estado.coordenador_ciclo.nivel" :label="$t('Nível de ensino')" :options="niveis" required /></div>
                <div class="col-sm-6"><Field v-model="estado.coordenador_ciclo.ciclo" :label="$t('Ciclo')" :options="ciclos" required /></div>
                <p v-if="!niveis.length" class="small text-warning-emphasis col-12 mb-0">{{ $t('Registe primeiro os níveis de ensino da escola (Ensino e classes).') }}</p>
            </div>
            <p v-if="erroDe('coordenador_ciclo')" class="small text-danger mt-1 mb-0">{{ erroDe('coordenador_ciclo') }}</p>
        </div>

        <!-- Coordenador de classe -->
        <div class="border rounded-3 p-2">
            <label class="form-check mb-0">
                <input v-model="estado.coordenador_classe.activo" type="checkbox" class="form-check-input" />
                <span class="form-check-label small fw-medium">{{ rotulo('coordenador_classe') }}</span>
            </label>
            <div v-if="estado.coordenador_classe.activo" class="mt-1">
                <Field v-model="estado.coordenador_classe.classe" :label="$t('Classe')" :options="classes" required />
            </div>
            <p v-if="erroDe('coordenador_classe')" class="small text-danger mt-1 mb-0">{{ erroDe('coordenador_classe') }}</p>
        </div>

        <!-- Director de turma -->
        <div class="border rounded-3 p-2">
            <label class="form-check mb-0">
                <input v-model="estado.director_turma.activo" type="checkbox" class="form-check-input" />
                <span class="form-check-label small fw-medium">{{ rotulo('director_turma') }}</span>
            </label>
            <div v-if="estado.director_turma.activo" class="mt-1">
                <p class="form-label small mb-1">{{ $t('Turmas do ano lectivo corrente') }} <span class="text-danger">*</span></p>
                <div class="d-flex flex-wrap gap-2 border rounded-3 p-2 overflow-y-auto" style="max-height: 8rem">
                    <label v-for="turma in opcoes.turmas" :key="turma.id" class="form-check mb-0 me-2">
                        <input v-model="estado.director_turma.turmas" type="checkbox" :value="turma.id" class="form-check-input" />
                        <span class="form-check-label small">{{ turma.nome }}</span>
                    </label>
                    <span v-if="!opcoes.turmas.length" class="small text-body-secondary">{{ $t('Ainda não há turmas no ano lectivo corrente.') }}</span>
                </div>
            </div>
            <p v-if="erroDe('director_turma')" class="small text-danger mt-1 mb-0">{{ erroDe('director_turma') }}</p>
        </div>

        <!-- Membro do conselho da escola (não é uma função de ciclo) -->
        <div v-if="disponivel('membro_conselho_escola')" class="border rounded-3 p-2">
            <label class="form-check mb-0">
                <input v-model="estado.membro_conselho_escola.activo" type="checkbox" class="form-check-input" />
                <span class="form-check-label small fw-medium">{{ rotulo('membro_conselho_escola') }}</span>
            </label>
        </div>
    </div>
</template>
