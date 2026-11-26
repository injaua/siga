import { reactive } from 'vue';
import { t } from '../i18n';

/**
 * Estado do diálogo de confirmação global (substitui window.confirm).
 */
export const dialogo = reactive({
    aberto: false,
    titulo: '',
    mensagem: '',
    botao: 'Confirmar',
    perigo: true,
    aProcessar: false,
    accao: null,
    resolver: null,
});

/**
 * Abre o diálogo e resolve com true/false. Se for passada uma acção assíncrona,
 * esta corre com o diálogo aberto (botão em estado "a processar"); um erro rejeita a promessa.
 *
 * @param {{ titulo?: string, mensagem: string, botao?: string, perigo?: boolean, accao?: () => Promise<unknown> }} opcoes
 */
export function pedirConfirmacao({ titulo = t('Confirmar acção'), mensagem, botao = t('Eliminar'), perigo = true, accao = null }) {
    return new Promise((resolve, reject) => {
        Object.assign(dialogo, { aberto: true, titulo, mensagem, botao, perigo, aProcessar: false, accao, resolver: { resolve, reject } });
    });
}

export function cancelarDialogo() {
    if (dialogo.aProcessar) return;
    dialogo.aberto = false;
    dialogo.resolver?.resolve(false);
}

export async function confirmarDialogo() {
    if (!dialogo.accao) {
        dialogo.aberto = false;
        dialogo.resolver?.resolve(true);
        return;
    }

    dialogo.aProcessar = true;
    try {
        await dialogo.accao();
        dialogo.resolver?.resolve(true);
    } catch (error) {
        dialogo.resolver?.reject(error);
    } finally {
        dialogo.aProcessar = false;
        dialogo.aberto = false;
    }
}
