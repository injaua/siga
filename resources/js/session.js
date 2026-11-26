import api, { csrf } from './api';
import { auth, escolherEducando, escolherEscola } from './stores/auth';
import { aplicarIdentidade } from './tema';

export function definirIdentidade(identidade) {
    auth.identidade = identidade ?? null;
    aplicarIdentidade(auth.identidade);
}

/**
 * Identidade da página pública e do início de sessão (a da plataforma, ou a da única escola).
 */
export async function carregarIdentidadePublica() {
    try {
        definirIdentidade((await api.get('/publico')).data.data.identidade);
    } catch {
        definirIdentidade(null);
    }
}

export async function carregarOpcoes() {
    const { data } = await api.get('/opcoes');
    auth.opcoes = data.data;
    definirIdentidade(auth.opcoes.identidade);
    // A escola guardada deixou de estar disponível (ex.: outra conta): limpa a escolha.
    if (auth.escolaId && !auth.daEscola && !auth.opcoes.escola_actual) {
        escolherEscola(null);
    }
}

/**
 * Muda a escola em consulta (níveis superiores) e recarrega as opções dessa escola.
 */
export async function mudarEscola(id) {
    escolherEscola(id);
    await carregarOpcoes();
}

/**
 * Educandos do encarregado de educação; mantém a escolha anterior se ainda for válida.
 */
export async function carregarEducandos() {
    if (!auth.isEncarregado || !auth.temEscola) {
        auth.educandos = [];
        return;
    }
    const { data } = await api.get('/educandos');
    auth.educandos = data.data;
    if (!auth.educandos.some((educando) => educando.id === auth.educandoId) && auth.educandos.length) {
        escolherEducando(auth.educandos[0].id);
    }
}

async function carregarDadosDoUtilizador() {
    await carregarOpcoes();
    await carregarEducandos();
    carregarMensagensPorLer();
}

/**
 * Número de mensagens da plataforma por ler (para o menu); só com uma escola em contexto.
 */
export async function carregarMensagensPorLer() {
    if (!auth.temEscola) return;
    try {
        auth.mensagensPorLer = (await api.get('/mensagens', { params: { per_page: 1 } })).data.nao_lidas ?? 0;
    } catch {
        auth.mensagensPorLer = 0;
    }
    // Documentos recebidos por ler (só para quem usa os documentos).
    if (!auth.pode('documentos_partilhados.usar', 'documentos_partilhados.gerir')) return;
    try {
        auth.documentosPorLer = (await api.get('/documentos/caixa/recebidos', { params: { per_page: 1, nao_lidos: 1 } })).data.recebidos_por_ler ?? 0;
    } catch {
        auth.documentosPorLer = 0;
    }
}

/**
 * Restaura a sessão existente (cookie) ao abrir a aplicação.
 */
export async function carregarSessao() {
    try {
        const { data } = await api.get('/me');
        auth.user = data.data;
        await carregarDadosDoUtilizador();
    } catch {
        auth.user = null;
        await carregarIdentidadePublica();
    } finally {
        auth.carregado = true;
    }
}

export async function login(email, password, remember = false) {
    await csrf();
    const { data } = await api.post('/login', { email, password, remember });
    auth.user = data.data;
    await carregarDadosDoUtilizador();
}

export async function logout() {
    try {
        await api.post('/logout');
    } finally {
        auth.user = null;
        auth.opcoes = null;
        auth.educandos = [];
        await carregarIdentidadePublica();
    }
}
