import { reactive } from 'vue';

let proximoId = 1;

export const toasts = reactive([]);

const DURACAO = { success: 4000, info: 5000, error: 7000 };

export function fecharToast(id) {
    const indice = toasts.findIndex((toast) => toast.id === id);
    if (indice >= 0) toasts.splice(indice, 1);
}

/**
 * Mostra uma notificação temporária. tipo: success | error | info
 * Mensagens repetidas não se acumulam: a existente é substituída.
 */
export function notify(mensagem, tipo = 'success') {
    const repetida = toasts.find((toast) => toast.mensagem === mensagem && toast.tipo === tipo);
    if (repetida) fecharToast(repetida.id);

    const id = proximoId++;
    toasts.push({ id, mensagem, tipo });
    if (toasts.length > 4) toasts.shift();

    setTimeout(() => fecharToast(id), DURACAO[tipo] ?? 4000);
}
