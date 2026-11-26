import axios from 'axios';
import { i18n, t } from './i18n';
import router from './router';
import { auth } from './stores/auth';
import { iniciarProgresso, terminarProgresso } from './stores/progress';

/**
 * Cliente HTTP da API REST (Laravel Sanctum, autenticação SPA por cookie de sessão).
 */
const api = axios.create({
    baseURL: '/api/v1',
    withCredentials: true,
    withXSRFToken: true,
    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
});

api.interceptors.request.use((config) => {
    iniciarProgresso();
    config.headers['X-Locale'] = i18n.locale;
    // O encarregado de educação consulta os dados do educando seleccionado.
    if (auth.isEncarregado && auth.educando) {
        config.headers['X-Educando'] = auth.educando.id;
    }
    // Utilizadores de níveis superiores consultam a escola seleccionada da sua jurisdição.
    if (auth.user && !auth.daEscola && auth.escolaId) {
        config.headers['X-Escola'] = auth.escolaId;
    }
    return config;
});

api.interceptors.response.use(
    (response) => {
        terminarProgresso();
        return response;
    },
    async (error) => {
        terminarProgresso();
        const status = error.response?.status;
        const pedido = error.config;

        // Token CSRF expirado (419): renova o cookie e repete o pedido uma única vez.
        if (status === 419 && pedido && !pedido._repetido) {
            pedido._repetido = true;
            await csrf();
            return api(pedido);
        }

        // A verificação inicial da sessão (/me) e as páginas públicas não redireccionam.
        const rotaActual = router.currentRoute.value;
        if (status === 401 && pedido?.url !== '/me' && !rotaActual.meta?.publica && !rotaActual.meta?.guest) {
            auth.user = null;
            router.push({ name: 'login', query: { redirect: router.currentRoute.value.fullPath } });
        }

        return Promise.reject(error);
    },
);

export async function csrf() {
    await axios.get('/sanctum/csrf-cookie', { withCredentials: true });
}

/**
 * Segundos até poder repetir o pedido (cabeçalho Retry-After de uma resposta 429).
 */
export function retryAfter(error, padrao = 60) {
    const valor = Number(error.response?.headers?.['retry-after']);
    return Number.isFinite(valor) && valor > 0 ? valor : padrao;
}

/**
 * Extrai a mensagem principal e os erros de validação (422) de uma resposta de erro.
 * Trata também falhas de rede, sessão expirada, limite de tentativas e erros do servidor.
 */
export function parseError(error) {
    const response = error.response;
    const data = response?.data && typeof response.data === 'object' ? response.data : {};
    const errors = {};

    for (const [campo, mensagens] of Object.entries(data.errors ?? {})) {
        errors[campo] = Array.isArray(mensagens) ? mensagens[0] : mensagens;
    }

    if (!response) {
        return { message: t('Não foi possível contactar o servidor. Verifique a sua ligação e tente novamente.'), errors, status: 0 };
    }

    const status = response.status;
    let message = data.message || t('Ocorreu um erro inesperado.');

    if (status === 403) {
        message = data.message && data.message !== 'This action is unauthorized.' ? data.message : t('Não tem permissão para esta acção.');
    } else if (status === 401) {
        message = t('A sua sessão terminou. Inicie sessão novamente.');
    } else if (status === 404) {
        message = data.message && !data.message.startsWith('No query results') && data.message !== 'Not Found' ? data.message : t('O recurso pedido não foi encontrado.');
    } else if (status === 419) {
        message = t('A página expirou. Actualize e tente novamente.');
    } else if (status === 429) {
        message = t('Demasiadas tentativas. Aguarde {segundos} segundos.', { segundos: retryAfter(error) });
    } else if (status >= 500) {
        message = t('Erro interno do servidor. Tente novamente dentro de momentos.');
    }

    return { message, errors, status };
}

/**
 * Descarrega um ficheiro protegido (materiais/submissões) mantendo a sessão.
 */
export async function download(url, nome) {
    const response = await axios.get(url, { responseType: 'blob', withCredentials: true });
    const link = document.createElement('a');
    link.href = URL.createObjectURL(response.data);
    link.download = nome;
    link.click();
    URL.revokeObjectURL(link.href);
}

/**
 * Descarrega um ficheiro da API (caminho relativo a /api/v1), com os cabeçalhos da sessão
 * (escola em contexto, educando).
 */
export async function baixar(caminho, nome) {
    const response = await api.get(caminho, { responseType: 'blob' });
    const link = document.createElement('a');
    link.href = URL.createObjectURL(response.data);
    link.download = nome ?? 'ficheiro';
    link.click();
    URL.revokeObjectURL(link.href);
}

/**
 * Envia um ficheiro em partes de 1 MB (abaixo do limite de upload do PHP) e devolve o
 * identificador do carregamento, que os formulários enviam no campo "{campo}_carregamento".
 * aoProgresso recebe a fracção enviada (0 a 1).
 */
export async function carregarFicheiro(ficheiro, aoProgresso = () => {}) {
    const { data } = await api.post('/carregamentos', { nome: ficheiro.name, tamanho: ficheiro.size, tipo: ficheiro.type || null });
    const { id, tamanho_parte: tamanhoParte } = data.data;
    const partes = Math.max(1, Math.ceil(ficheiro.size / tamanhoParte));
    aoProgresso(0);
    for (let indice = 0; indice < partes; indice++) {
        const corpo = new FormData();
        corpo.append('indice', indice);
        corpo.append('parte', ficheiro.slice(indice * tamanhoParte, (indice + 1) * tamanhoParte), 'parte');
        await api.post(`/carregamentos/${id}`, corpo);
        aoProgresso((indice + 1) / partes);
    }
    return id;
}

export default api;
