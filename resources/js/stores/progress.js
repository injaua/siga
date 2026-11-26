import { reactive } from 'vue';

/**
 * Contador de actividade (navegação e pedidos à API) para a barra de progresso global.
 */
export const progresso = reactive({ pendentes: 0, navegando: false });

export function iniciarProgresso() {
    progresso.pendentes++;
}

export function terminarProgresso() {
    progresso.pendentes = Math.max(0, progresso.pendentes - 1);
}
