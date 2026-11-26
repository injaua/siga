import { reactive } from 'vue';

/**
 * Aplica a identidade visual (nome, cores, favicon) ao documento: as cores alimentam as
 * variáveis CSS do tema (--siga-brand…), o favicon e o título do separador do navegador.
 */
const PADRAO = { nome: 'SIGA', slogan: 'Sistema Integrado de Gestão Académica', cor_primaria: '#1f56d6', cor_secundaria: '#142a5c', favicon_url: null };

function paraRgb(hex) {
    const valor = /^#([0-9a-f]{6})$/i.exec(hex ?? '')?.[1];
    if (!valor) return null;
    return [0, 2, 4].map((posicao) => parseInt(valor.slice(posicao, posicao + 2), 16));
}

function paraHex(rgb) {
    return `#${rgb.map((canal) => Math.round(Math.max(0, Math.min(255, canal))).toString(16).padStart(2, '0')).join('')}`;
}

/**
 * Mistura a cor com branco (quantidade > 0) ou com preto (quantidade < 0).
 */
function misturar(rgb, quantidade) {
    const alvo = quantidade > 0 ? 255 : 0;
    const peso = Math.abs(quantidade);
    return rgb.map((canal) => canal + (alvo - canal) * peso);
}

function definirFavicon(url) {
    let ligacao = document.querySelector('link[rel="icon"]');
    if (!url) {
        ligacao?.remove();
        return;
    }
    if (!ligacao) {
        ligacao = document.createElement('link');
        ligacao.rel = 'icon';
        document.head.appendChild(ligacao);
    }
    ligacao.href = url;
}

export function aplicarIdentidade(identidade) {
    const dados = { ...PADRAO, ...Object.fromEntries(Object.entries(identidade ?? {}).filter(([, valor]) => valor !== null && valor !== '')) };
    const raiz = document.documentElement.style;
    const primaria = paraRgb(dados.cor_primaria) ?? paraRgb(PADRAO.cor_primaria);
    const secundaria = paraRgb(dados.cor_secundaria) ?? paraRgb(PADRAO.cor_secundaria);

    raiz.setProperty('--siga-brand', paraHex(primaria));
    raiz.setProperty('--siga-brand-rgb', primaria.join(', '));
    raiz.setProperty('--siga-brand-dark', paraHex(misturar(primaria, -0.18)));
    raiz.setProperty('--siga-brand-light', paraHex(misturar(primaria, 0.35)));
    raiz.setProperty('--siga-brand-50', paraHex(misturar(primaria, 0.93)));
    raiz.setProperty('--siga-brand-100', paraHex(misturar(primaria, 0.84)));
    raiz.setProperty('--siga-brand-900', paraHex(secundaria));

    definirFavicon(dados.favicon_url);
    document.title = dados.slogan ? `${dados.nome} — ${dados.slogan}` : dados.nome;
}

/**
 * Modo de cor (claro, escuro ou automático, que segue o sistema operativo). A escolha fica
 * guardada no navegador e é aplicada em <html data-bs-theme>, que o Bootstrap usa para as
 * suas cores; o script em app.blade.php aplica-a antes do primeiro desenho, sem clarão.
 */
const CHAVE_MODO = 'siga.modo';
const consultaEscuro = window.matchMedia('(prefers-color-scheme: dark)');

export const MODOS = [
    { value: 'claro', label: 'Claro', icone: 'sun' },
    { value: 'escuro', label: 'Escuro', icone: 'moon' },
    { value: 'auto', label: 'Automático', icone: 'monitor' },
];

function modoInicial() {
    try {
        const guardado = localStorage.getItem(CHAVE_MODO);
        if (MODOS.some((modo) => modo.value === guardado)) return guardado;
    } catch {
        // Armazenamento indisponível (modo privado): segue o sistema.
    }
    return 'auto';
}

export const aparencia = reactive({ modo: modoInicial(), escuro: false });

function aplicarModo() {
    aparencia.escuro = aparencia.modo === 'escuro' || (aparencia.modo === 'auto' && consultaEscuro.matches);
    document.documentElement.setAttribute('data-bs-theme', aparencia.escuro ? 'dark' : 'light');
}

export function definirModo(modo) {
    if (!MODOS.some((opcao) => opcao.value === modo)) return;
    aparencia.modo = modo;
    aplicarModo();
    try {
        localStorage.setItem(CHAVE_MODO, modo);
    } catch {
        // Preferência apenas para esta sessão.
    }
}

/**
 * Alterna entre claro e escuro a partir do que está visível.
 */
export function alternarModo() {
    definirModo(aparencia.escuro ? 'claro' : 'escuro');
}

consultaEscuro.addEventListener('change', aplicarModo);

// A impressão sai sempre em modo claro.
window.addEventListener('beforeprint', () => document.documentElement.setAttribute('data-bs-theme', 'light'));
window.addEventListener('afterprint', aplicarModo);

aplicarModo();
