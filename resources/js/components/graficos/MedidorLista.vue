<script setup>
import Icon from '../Icon.vue';

/**
 * Lista de medidores: uma linha por item, com o nome, a barra (ocupação face ao limite) e o valor.
 * Acima de 90% a barra passa a aviso e acima do limite a crítico, sempre com ícone e texto.
 */
defineProps({ medidores: { type: Object, required: true } });

function estado(item) {
    if (!item.limite) return { cor: '#257de0', icone: null, texto: '' };
    const razao = item.valor / item.limite;
    if (razao > 1) return { cor: '#dc3c3d', icone: 'alert', texto: 'Acima da lotação' };
    if (razao >= 0.9) return { cor: '#fbb315', icone: 'alert', texto: 'Quase cheia' };
    return { cor: '#257de0', icone: null, texto: '' };
}
</script>

<template>
    <figure class="mb-0">
        <figcaption class="text-xs fw-medium text-body-secondary mb-2">{{ medidores.titulo }}</figcaption>
        <ul class="list-unstyled small mb-0 d-grid gap-2">
            <li v-for="item in medidores.itens" :key="item.label">
                <div class="d-flex align-items-center gap-2">
                    <span class="text-truncate flex-grow-1">{{ item.label }}</span>
                    <span v-if="estado(item).icone" class="text-xs" :title="$t(estado(item).texto)"><Icon :name="estado(item).icone" :size="12" /> {{ $t(estado(item).texto) }}</span>
                    <span class="text-nowrap fw-medium">{{ item.valor }}{{ item.limite ? ` / ${item.limite}` : '' }}</span>
                </div>
                <div class="rounded-pill mt-1" style="height: 8px; background: var(--siga-medidor-fundo)" role="meter" :aria-valuenow="item.valor" :aria-valuemax="item.limite ?? item.valor" :aria-label="item.label">
                    <div class="rounded-pill h-100" :style="{ width: `${Math.min(100, item.limite ? (item.valor / item.limite) * 100 : 100)}%`, background: estado(item).cor }" />
                </div>
            </li>
        </ul>
    </figure>
</template>
