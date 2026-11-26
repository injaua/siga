import api from './api';
import { t } from './i18n';
import { auth } from './stores/auth';
import { formatDataHora } from './utils';

/**
 * Exporta uma tabela (colunas e linhas já formatadas como o utilizador as vê) para Excel ou CSV
 * (gerados no servidor) ou para PDF (página de impressão do navegador: "Guardar como PDF").
 */
export async function exportarTabela({ titulo, colunas, linhas }, formato) {
    if (formato === 'pdf') {
        imprimirTabela(titulo, colunas, linhas);
        return;
    }

    const resposta = await api.post('/exportar', { formato, titulo, colunas, linhas }, { responseType: 'blob' });
    const ligacao = document.createElement('a');
    ligacao.href = URL.createObjectURL(resposta.data);
    ligacao.download = `${titulo.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/[^a-z0-9]+/g, '-')}.${formato}`;
    ligacao.click();
    setTimeout(() => URL.revokeObjectURL(ligacao.href), 1000);
}

function escapar(valor) {
    return String(valor ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);
}

/**
 * Abre a tabela numa janela própria, pronta a imprimir ou guardar como PDF.
 */
export function imprimirTabela(titulo, colunas, linhas) {
    const janela = window.open('', '_blank');
    if (!janela) return;
    const escola = auth.user?.entidade?.nome ?? '';
    janela.document.write(`<!doctype html><html lang="pt"><head><meta charset="utf-8"><title>${escapar(titulo)}</title>
<style>body{font:12px Arial,sans-serif;margin:24px;color:#111}h1{font-size:16px;margin:0}p{margin:2px 0 12px;color:#555}
table{border-collapse:collapse;width:100%}th,td{border:1px solid #999;padding:4px 6px;text-align:left}th{background:#eee}
@media print{button{display:none}}</style></head><body>
<button onclick="window.print()" style="float:right">${escapar(t('Imprimir / guardar como PDF'))}</button>
<h1>${escapar(titulo)}</h1><p>${escapar(escola)} · ${escapar(formatDataHora(new Date().toISOString()))}</p>
<table><thead><tr>${colunas.map((c) => `<th>${escapar(c)}</th>`).join('')}</tr></thead>
<tbody>${linhas.map((l) => `<tr>${l.map((v) => `<td>${escapar(v)}</td>`).join('')}</tr>`).join('')}</tbody></table>
</body></html>`);
    janela.document.close();
}
