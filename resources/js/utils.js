import { localeIntl, t } from './i18n';

/**
 * Funções de formatação partilhadas pelas páginas.
 */
export function formatDate(valor) {
    if (!valor) return '—';
    const [data] = String(valor).split(' ');
    const [ano, mes, dia] = data.split('-');
    return `${dia}/${mes}/${ano}`;
}

export function formatDateTime(valor) {
    if (!valor) return '—';
    const [data, hora] = String(valor).split(' ');
    return `${formatDate(data)}${hora ? ' ' + hora.slice(0, 5) : ''}`;
}

export function formatNota(valor, casas = 1) {
    if (valor === null || valor === undefined || valor === '') return '—';
    return Number(valor).toLocaleString(localeIntl(), { minimumFractionDigits: 0, maximumFractionDigits: casas });
}

export function formatBytes(bytes) {
    if (!bytes) return '';
    const unidades = ['B', 'KB', 'MB', 'GB'];
    let i = 0;
    let valor = bytes;
    while (valor >= 1024 && i < unidades.length - 1) {
        valor /= 1024;
        i++;
    }
    return `${valor.toFixed(i === 0 ? 0 : 1)} ${unidades[i]}`;
}

/**
 * Classe de cor para uma nota na escala 0–20 (negativa < 10).
 */
export function notaClass(valor) {
    if (valor === null || valor === undefined || valor === '') return 'text-body-tertiary';
    return Math.round(Number(valor)) < 10 ? 'text-danger fw-semibold' : 'text-body-emphasis';
}

export function hoje() {
    const d = new Date();
    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
}

export function youtubeEmbed(url) {
    const match = String(url).match(/(?:youtube\.com\/watch\?v=|youtu\.be\/|youtube\.com\/embed\/)([\w-]{11})/);
    return match ? `https://www.youtube.com/embed/${match[1]}` : null;
}

/**
 * Cor estável por disciplina (estilo inline) para distinguir as células da grelha horária.
 */
export function corDisciplina(id) {
    const tons = [210, 150, 25, 280, 350, 190, 45, 120, 320, 260, 0, 170, 70, 230];
    const h = tons[Math.abs(Number(id)) % tons.length];
    return {
        // Saturação e luminosidade vêm do tema (--siga-disciplina-*), para o modo claro e o escuro.
        backgroundColor: `hsl(${h} var(--siga-disciplina-fundo))`,
        borderColor: `hsl(${h} var(--siga-disciplina-borda))`,
        color: `hsl(${h} var(--siga-disciplina-texto))`,
    };
}

/**
 * Minutos desde a meia-noite de uma hora "HH:MM".
 */
export function minutos(hora) {
    const [h, m] = String(hora).split(':').map(Number);
    return h * 60 + m;
}

/**
 * Valor monetário (meticais por omissão), ex.: 1 500,00 MT.
 */
export function formatMoeda(valor, moeda = 'MT') {
    if (valor === null || valor === undefined || valor === '') return '—';
    return `${Number(valor).toLocaleString(localeIntl(), { minimumFractionDigits: 2, maximumFractionDigits: 2 })} ${moeda}`;
}

/**
 * Data e hora vindas da API em ISO 8601 (ex.: 2026-11-26T07:29:44.000000Z), na hora local.
 */
export function formatDataHora(valor) {
    if (!valor) return '—';
    const data = new Date(valor);
    if (Number.isNaN(data.getTime())) return formatDateTime(valor);
    return data.toLocaleString(localeIntl(), { day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit' });
}

/**
 * Valor para um campo <input type="datetime-local"> a partir de ISO 8601.
 */
export function paraDatetimeLocal(valor) {
    if (!valor) return '';
    const data = new Date(valor);
    if (Number.isNaN(data.getTime())) return String(valor).slice(0, 16);
    const local = new Date(data.getTime() - data.getTimezoneOffset() * 60000);
    return local.toISOString().slice(0, 16);
}

const ROTULOS = {
    razoavel: 'Razoável', em_reparacao: 'Em reparação', transferencia: 'Transferência', manutencao: 'Manutenção', reparacao: 'Reparação',
    doacao: 'Doação', devolucao: 'Devolução', requisicao: 'Requisição', saida: 'Saída', numerario: 'Numerário', transferencia_bancaria: 'Transferência',
    deposito: 'Depósito', oficio: 'Ofício', despachada: 'Despachada', em_despacho: 'Em despacho', em_seleccao: 'Em selecção', ferias: 'Férias',
    licenca_doenca: 'Licença por doença', licenca_maternidade: 'Licença de maternidade', licenca_paternidade: 'Licença de paternidade',
    estagiario: 'Estagiário', recorrencia: 'Recorrência', reuniao: 'Reunião', avaliacao: 'Avaliação', plataforma: 'Plataforma',
    funcionarios: 'Funcionários', unica: 'Única', subsidios: 'Subsídios', doacoes: 'Doações', matriculas: 'Matrículas',
    outras_receitas: 'Outras receitas', salarios: 'Salários', servicos: 'Serviços', alimentacao: 'Alimentação', outras_despesas: 'Outras despesas',
    activo: 'Activo', rendimento: 'Rendimento', mpesa: 'M-Pesa', emola: 'e-Mola', mkesh: 'mKesh', cartao: 'Cartão', medio: 'Médio',
    escolha_unica: 'Escolha única',
    escolha_multipla: 'Escolha múltipla',
    verdadeiro_falso: 'Verdadeiro ou falso',
    resposta_curta: 'Resposta curta',
    resposta_aberta: 'Resposta aberta',
    observacao: 'Observação',
    positiva: 'Comportamento positivo',
    infraccao: 'Infracção',
    leve: 'Leve',
    moderada: 'Moderada',
    grave: 'Grave',
    advertencia_verbal: 'Advertência verbal',
    repreensao_escrita: 'Repreensão escrita',
    tarefa_educativa: 'Tarefa educativa',
    trabalho_comunitario: 'Trabalho comunitário',
    suspensao: 'Suspensão',
    outra: 'Outra',
    aberta: 'Aberta',
    em_processo: 'Em processo',
    concluida: 'Concluída',
    arquivada: 'Arquivada',
    submetida: 'Submetida',
    em_analise: 'Em análise',
    admitida: 'Admitida',
    lista_espera: 'Lista de espera',
    rejeitada: 'Rejeitada',
    matriculada: 'Matriculada',
    facil: 'Fácil',
    media: 'Média',
    dificil: 'Difícil',
    conforme: 'Conforme',
    a_melhorar: 'A melhorar',
    problema: 'Problema',
    orientacao: 'Encontro de orientação',
    tutoria: 'Tutoria',
    distribuicao: 'Distribuição de módulos',
};

/**
 * Rótulo legível de um valor interno (ex.: "em_reparacao" → "Em reparação").
 */
export function rotulo(valor) {
    if (valor === null || valor === undefined || valor === '') return '—';
    const texto = ROTULOS[valor] ?? String(valor).replaceAll('_', ' ');
    return t(texto.charAt(0).toUpperCase() + texto.slice(1));
}

/**
 * Opções [{ value, label }] para selectores a partir de uma lista de valores internos.
 */
export function opcoesDe(valores) {
    return (valores ?? []).map((valor) => ({ value: valor, label: rotulo(valor) }));
}

function escaparHtml(texto) {
    return String(texto).replaceAll('&', '&amp;').replaceAll('<', '&lt;').replaceAll('>', '&gt;').replaceAll('"', '&quot;');
}

/**
 * Markdown simples (títulos, negrito, itálico, listas, tabelas e parágrafos) para as respostas
 * da IA. O texto é escapado antes de formatar, pelo que nunca injecta HTML.
 */
export function markdownSimples(texto) {
    const linhas = escaparHtml(texto ?? '').split('\n');
    const html = [];
    let lista = null;
    let tabela = null;
    const inline = (linha) => linha.replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>').replace(/(^|[^*])\*(?!\s)(.+?)\*/g, '$1<em>$2</em>').replace(/`(.+?)`/g, '<code>$1</code>');
    const fecharLista = () => { if (lista) { html.push(`</${lista}>`); lista = null; } };
    const fecharTabela = () => { if (tabela) { html.push(`<div class="table-responsive"><table class="table table-sm table-bordered small">${tabela.join('')}</table></div>`); tabela = null; } };

    for (const linha of linhas) {
        const celulas = /^\s*\|(.+)\|\s*$/.exec(linha);
        if (celulas) {
            fecharLista();
            if (/^[\s|:-]+$/.test(celulas[1])) continue;
            tabela ??= [];
            const tag = tabela.length === 0 ? 'th' : 'td';
            tabela.push(`<tr>${celulas[1].split('|').map((celula) => `<${tag}>${inline(celula.trim())}</${tag}>`).join('')}</tr>`);
            continue;
        }
        fecharTabela();
        const titulo = /^(#{1,4})\s+(.*)$/.exec(linha);
        const item = /^\s*[-*•]\s+(.*)$/.exec(linha);
        const numerado = /^\s*\d+[.)]\s+(.*)$/.exec(linha);
        if (titulo) {
            fecharLista();
            html.push(`<h${Math.min(6, titulo[1].length + 3)} class="fw-semibold mt-3">${inline(titulo[2])}</h${Math.min(6, titulo[1].length + 3)}>`);
        } else if (item || numerado) {
            const tipo = item ? 'ul' : 'ol';
            if (lista !== tipo) { fecharLista(); html.push(`<${tipo}>`); lista = tipo; }
            html.push(`<li>${inline((item ?? numerado)[1])}</li>`);
        } else if (linha.trim() === '') {
            fecharLista();
        } else {
            fecharLista();
            html.push(`<p class="mb-2">${inline(linha)}</p>`);
        }
    }
    fecharLista();
    fecharTabela();
    return html.join('');
}

/**
 * Abre um documento HTML protegido (ex.: documento oficial) numa nova janela, pronto a imprimir.
 */
export async function abrirImpressao(api, url) {
    const janela = window.open('', '_blank');
    const resposta = await api.get(url, { responseType: 'text', headers: { Accept: 'text/html' } });
    const endereco = URL.createObjectURL(new Blob([resposta.data], { type: 'text/html' }));
    if (janela) janela.location.href = endereco;
    else window.location.href = endereco;
}

/**
 * Tipos de documentos oficiais.
 */
export const TIPOS_DOCUMENTO = {
    declaracao_matricula: 'Declaração de matrícula',
    declaracao_frequencia: 'Declaração de frequência',
    declaracao_aproveitamento: 'Declaração de aproveitamento',
    certificado: 'Certificado de habilitações',
    boletim: 'Boletim de notas',
    guia_transferencia: 'Guia de transferência',
};
