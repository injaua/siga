import { computed, ref } from 'vue';
import api from '../api';
import { classesDaEscola, descreverClasse, estruturaEnsino } from '../ensino';
import { t } from '../i18n';
import { auth } from '../stores/auth';

/**
 * Planificação pedagógica: os quatro documentos (programa de ensino, plano analítico, plano
 * quinzenal e plano de aula), o âmbito do utilizador (o que vê e elabora) e os dados de
 * referência, carregados uma vez por escola.
 */
export const TIPOS_PLANIFICACAO = [
    { tipo: 'programa', rota: 'programas-ensino', label: 'Programa de ensino', plural: 'Programas de ensino', icon: 'book',
        descricao: 'Programas de ensino por nível, ciclo, classe e disciplina: o texto do programa e a tabela de objectivos, conteúdos, resultados de aprendizagem e tempo.' },
    { tipo: 'analitico', rota: 'planos-analiticos', label: 'Plano analítico', plural: 'Planos analíticos', icon: 'tasks',
        descricao: 'Planos analíticos por classe, disciplina e trimestre: unidades temáticas, semanas, objectivos, conteúdos, competências e sugestões.' },
    { tipo: 'quinzenal', rota: 'planos-quinzenais', label: 'Plano quinzenal', plural: 'Planos quinzenais', icon: 'calendar',
        descricao: 'Planos de duas semanas por classe, disciplina e trimestre, ligados ao plano analítico.' },
    { tipo: 'aula', rota: 'planos-aula', label: 'Plano de aula', plural: 'Planos de aula', icon: 'clock',
        descricao: 'Planos de aula do professor, ligados ao plano quinzenal do período, com a data, a hora, o tempo e as turmas.' },
];

export function tipoPlanificacao(tipo) {
    return TIPOS_PLANIFICACAO.find((item) => item.tipo === tipo);
}

const ambito = ref(null);
let escolaCarregada = null;
let pedido = null;

export function usePlanificacao() {
    async function carregar(forcar = false) {
        const escola = auth.opcoes?.escola_actual?.id ?? null;
        if (!forcar && ambito.value && escolaCarregada === escola) return ambito.value;
        if (!pedido || forcar) {
            // Um pedido falhado não fica guardado: a próxima página volta a tentar.
            pedido = api
                .get('/planificacao/ambito')
                .then(({ data }) => {
                    ambito.value = data.data;
                    escolaCarregada = escola;
                    return ambito.value;
                })
                .finally(() => {
                    pedido = null;
                });
        }
        return pedido;
    }

    const disciplinas = computed(() => (ambito.value?.disciplinas ?? []).map((d) => ({ value: d.id, label: d.nome })));
    const anos = computed(() => (ambito.value?.anos_lectivos ?? []).map((a) => ({ value: a.id, label: `${a.ano}${a.activo ? ` (${t('activo')})` : ''}`, activo: a.activo })));

    /**
     * Classes que o utilizador pode escolher num documento: todas (supervisão), as do âmbito das
     * suas funções ou as que lecciona.
     */
    function classesPermitidas() {
        const a = ambito.value;
        if (!a || a.supervisiona) return classesDaEscola();
        const classes = new Set(a.lecciona.map((par) => par.classe));
        for (const regra of a.funcoes.filter((r) => r.elabora)) (regra.classes ?? classesDaEscola()).forEach((c) => classes.add(c));
        return [...classes].sort((x, y) => x - y);
    }

    /**
     * Disciplinas permitidas para a classe escolhida (vazio = todas as do âmbito).
     */
    function disciplinasPermitidas(classe) {
        const a = ambito.value;
        if (!a || a.supervisiona) return disciplinas.value;
        const ids = new Set();
        let todas = false;
        for (const regra of a.funcoes.filter((r) => r.elabora)) {
            if (!classe || !regra.classes || regra.classes.includes(Number(classe))) {
                if (regra.disciplina_id === null) todas = true;
                else ids.add(regra.disciplina_id);
            }
        }
        for (const par of a.lecciona) if (!classe || par.classe === Number(classe)) ids.add(par.disciplina_id);
        return todas ? disciplinas.value : disciplinas.value.filter((d) => ids.has(d.value));
    }

    function colunas(tipo) {
        return ambito.value?.tipos.find((item) => item.tipo === tipo)?.colunas ?? [];
    }

    function camposExtra(tipo) {
        return ambito.value?.tipos.find((item) => item.tipo === tipo)?.campos_extra ?? [];
    }

    return { ambito, carregar, disciplinas, anos, classesPermitidas, disciplinasPermitidas, colunas, camposExtra };
}

/**
 * Níveis e ciclos da escola para os filtros: [{ value: 'secundario', label }, { value: 'secundario:2', label }].
 */
export function opcoesNivelCiclo() {
    return estruturaEnsino().flatMap((nivel) => [
        { value: nivel.nivel, label: nivel.label },
        ...nivel.ciclos.map((ciclo) => ({ value: `${nivel.nivel}:${ciclo.ciclo}`, label: `— ${ciclo.label} · ${nivel.label}` })),
    ]);
}

export function rotuloDocumento(item) {
    const ensino = item.ensino ?? descreverClasse(item.classe);
    return [t('{n}.ª classe', { n: item.classe }), ensino ? `${ensino.ciclo_label} · ${ensino.nivel_label}` : null].filter(Boolean).join(' · ');
}

export const TRIMESTRES = [1, 2, 3].map((n) => ({ value: n, label: `${n}.º trimestre` }));
