import { reactive, ref, watch } from 'vue';
import { parseError } from '../api';
import { t } from '../i18n';
import { pedirConfirmacao } from '../stores/dialog';
import { notify } from '../stores/toast';

/**
 * Estado de um formulário: campos, erros de validação (422) e envio.
 */
export function useForm(inicial = {}) {
    const campos = reactive({ ...inicial });
    const errors = ref({});
    const processing = ref(false);

    // Remove o erro de validação de um campo assim que o seu valor muda.
    watch(
        () => ({ ...campos }),
        (novo, antigo) => {
            if (!Object.keys(errors.value).length) return;
            const restantes = { ...errors.value };
            for (const chave of Object.keys(novo)) {
                if (novo[chave] !== antigo[chave]) delete restantes[chave];
            }
            errors.value = restantes;
        },
    );

    function reset(valores = inicial) {
        Object.keys(campos).forEach((chave) => delete campos[chave]);
        Object.assign(campos, { ...valores });
        errors.value = {};
    }

    /**
     * Executa o pedido; devolve true em caso de sucesso.
     */
    async function submit(pedido, mensagemSucesso = null) {
        processing.value = true;
        errors.value = {};
        try {
            await pedido(campos);
            if (mensagemSucesso) notify(mensagemSucesso);
            return true;
        } catch (error) {
            const { message, errors: erros } = parseError(error);
            errors.value = erros;
            notify(Object.keys(erros).length ? t('Verifique os campos assinalados.') : message, 'error');
            return false;
        } finally {
            processing.value = false;
        }
    }

    return { campos, errors, processing, reset, submit };
}

/**
 * Executa uma acção destrutiva após confirmação.
 */
export async function confirmar(mensagem, accao, sucesso = t('Eliminado com sucesso.')) {
    const eliminar = /^(eliminar|remover|delete|remove)/i.test(mensagem);
    try {
        const confirmado = await pedirConfirmacao({
            titulo: eliminar ? t('Confirmar eliminação') : t('Confirmar acção'),
            mensagem,
            botao: /^(remover|remove)/i.test(mensagem) ? t('Remover') : eliminar ? t('Eliminar') : t('Confirmar'),
            accao,
        });
        if (!confirmado) return false;
        if (sucesso) notify(sucesso);
        return true;
    } catch (error) {
        const { message, errors } = parseError(error);
        notify(Object.values(errors)[0] ?? message, 'error');
        return false;
    }
}

export function useLista() {
    const itens = ref([]);
    const meta = ref(null);
    const carregando = ref(true);

    async function carregar(pedido) {
        carregando.value = true;
        try {
            const { data } = await pedido();
            itens.value = data.data;
            meta.value = data.meta ?? null;
        } finally {
            carregando.value = false;
        }
    }

    return { itens, meta, carregando, carregar };
}
