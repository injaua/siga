import { t } from './i18n';
import { auth } from './stores/auth';

/**
 * Estrutura de ensino da escola (níveis de ensino → I e II Ciclo → classes), vinda das opções
 * da sessão, que todos os perfis da escola recebem. Sem estrutura registada, valem as 12 classes.
 */
export function estruturaEnsino() {
    return auth.opcoes?.ensino ?? [];
}

/**
 * Nível de ensino e ciclo de uma classe: { nivel, nivel_label, ciclo, ciclo_label } ou null.
 */
export function descreverClasse(classe) {
    const numero = Number(classe);
    for (const nivel of estruturaEnsino()) {
        for (const ciclo of nivel.ciclos) {
            if (ciclo.classes.includes(numero)) return { nivel: nivel.nivel, nivel_label: nivel.label, ciclo: ciclo.ciclo, ciclo_label: ciclo.label };
        }
    }
    return null;
}

/**
 * Texto curto com o ciclo e o nível de ensino (ex.: "I Ciclo · Ensino Secundário"), ou ''.
 */
export function rotuloEnsino(classe) {
    const ensino = descreverClasse(classe);
    return ensino ? `${ensino.ciclo_label} · ${ensino.nivel_label}` : '';
}

/**
 * Classe com o ciclo e o nível de ensino (ex.: "8.ª classe · I Ciclo · Ensino Secundário").
 */
export function rotuloClasse(classe) {
    const ensino = rotuloEnsino(classe);
    const base = t('{n}.ª classe', { n: classe });
    return ensino ? `${base} · ${ensino}` : base;
}

/**
 * Classes leccionadas na escola, por ordem (todas, se não houver estrutura registada).
 */
export function classesDaEscola() {
    const classes = estruturaEnsino().flatMap((nivel) => nivel.ciclos.flatMap((ciclo) => ciclo.classes));
    return classes.length ? [...new Set(classes)].sort((a, b) => a - b) : Array.from({ length: 12 }, (_, i) => i + 1);
}

/**
 * Opções para seletores de classe: [{ value, label }], com o ciclo e o nível de ensino no rótulo.
 */
export function opcoesClasse() {
    return classesDaEscola().map((classe) => ({ value: classe, label: rotuloClasse(classe) }));
}
