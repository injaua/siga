import { reactive } from 'vue';
import en from './en.js';

/**
 * Módulo de idioma (português e inglês), sem dependências externas.
 *
 * O texto em português é a própria chave: t('Guardar') devolve 'Guardar' em português
 * e a tradução do dicionário em inglês. Parâmetros entre chavetas: t('Olá, {nome}', { nome }).
 */
const DICIONARIOS = { en };
const CHAVE = 'siga.idioma';

/** Idioma usado até o utilizador escolher outro. */
export const IDIOMA_PADRAO = 'pt';

export const IDIOMAS = [
    { value: 'pt', label: 'Português', curto: 'PT' },
    { value: 'en', label: 'English', curto: 'EN' },
];

function idiomaInicial() {
    try {
        const guardado = localStorage.getItem(CHAVE);
        if (IDIOMAS.some((idioma) => idioma.value === guardado)) return guardado;
    } catch {
        // Armazenamento indisponível (modo privado): usa o idioma padrão.
    }
    return IDIOMA_PADRAO;
}

export const i18n = reactive({ locale: idiomaInicial() });

document.documentElement.lang = i18n.locale;

export function t(texto, parametros = {}) {
    const traducao = DICIONARIOS[i18n.locale]?.[texto] ?? texto;
    return traducao.replace(/\{(\w+)\}/g, (marca, chave) => (parametros[chave] ?? marca));
}

export function definirIdioma(idioma) {
    if (!IDIOMAS.some((opcao) => opcao.value === idioma)) return;
    i18n.locale = idioma;
    document.documentElement.lang = idioma;
    try {
        localStorage.setItem(CHAVE, idioma);
    } catch {
        // Preferência apenas para esta sessão.
    }
}

/**
 * Código de região para Intl (datas e números).
 */
export function localeIntl() {
    return i18n.locale === 'en' ? 'en-GB' : 'pt-PT';
}

export default {
    install(app) {
        app.config.globalProperties.$t = t;
    },
};
