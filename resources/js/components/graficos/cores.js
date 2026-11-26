/**
 * Paleta categórica dos gráficos (ordem fixa, validada para daltonismo nos pares adjacentes) e
 * formatação dos valores. A cor segue a série (a mesma posição tem sempre a mesma cor).
 */
export const CORES_SERIE = ['#257de0', '#f47230', '#00b894', '#f2a600', '#ee7fac', '#008a17'];

/** Linhas da grelha: variável CSS que muda com o modo claro/escuro. */
export const GRELHA = 'var(--siga-grafico-grelha)';

import { localeIntl } from '../../i18n';
import { formatMoeda } from '../../utils';

export function formatarValor(valor, formato) {
    if (formato === 'moeda') return formatMoeda(valor);
    return Number(valor ?? 0).toLocaleString(localeIntl(), { maximumFractionDigits: 1 });
}

/**
 * Valor curto para os eixos (ex.: 12,5 mil).
 */
export function formatarCompacto(valor, formato) {
    const texto = Number(valor ?? 0).toLocaleString(localeIntl(), { notation: 'compact', maximumFractionDigits: 1 });
    return formato === 'moeda' ? `${texto} MT` : texto;
}

/**
 * Máximo "redondo" do eixo e três divisões da grelha.
 */
export function escala(maximo) {
    if (maximo <= 0) return { topo: 1, marcas: [0, 1] };
    const potencia = 10 ** Math.floor(Math.log10(maximo));
    const passo = [1, 2, 2.5, 5, 10].map((f) => f * potencia).find((p) => p * 3 >= maximo) ?? potencia * 10;
    return { topo: passo * 3, marcas: [0, passo, passo * 2, passo * 3] };
}
