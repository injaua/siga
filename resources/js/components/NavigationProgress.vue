<script setup>
import { onBeforeUnmount, ref, watch } from 'vue';
import { progresso } from '../stores/progress';

/**
 * Barra fina no topo do ecrã enquanto há navegação ou pedidos à API em curso.
 * Só aparece se a espera ultrapassar 150 ms, para não piscar em pedidos rápidos.
 */
const largura = ref(0);
const visivel = ref(false);

let atraso = null;
let avanco = null;
let ocultar = null;

function comecar() {
    clearTimeout(ocultar);
    if (visivel.value || atraso) return;
    atraso = setTimeout(() => {
        atraso = null;
        visivel.value = true;
        largura.value = 10;
        avanco = setInterval(() => {
            largura.value += (90 - largura.value) * 0.08;
        }, 200);
    }, 150);
}

function acabar() {
    clearTimeout(atraso);
    atraso = null;
    if (!visivel.value) return;
    clearInterval(avanco);
    largura.value = 100;
    ocultar = setTimeout(() => {
        visivel.value = false;
        largura.value = 0;
    }, 250);
}

watch(
    () => progresso.navegando || progresso.pendentes > 0,
    (activo) => (activo ? comecar() : acabar()),
);

onBeforeUnmount(() => {
    clearTimeout(atraso);
    clearInterval(avanco);
    clearTimeout(ocultar);
});
</script>

<template>
    <div class="progresso-global no-print" aria-hidden="true">
        <div :style="{ width: `${largura}%`, opacity: visivel ? 1 : 0 }" />
    </div>
</template>
