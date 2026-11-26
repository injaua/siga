<script setup>
import { computed } from 'vue';
import GrelhaHorario from './GrelhaHorario.vue';

/**
 * Horário (só de leitura) de uma turma: cada célula mostra a disciplina, o professor e a sala.
 */
const props = defineProps({ dados: { type: Object, required: true } });

const aulas = computed(() => {
    const disciplinas = new Map(props.dados.disciplinas.map((td) => [td.id, td]));
    return props.dados.aulas.map((aula) => {
        const td = disciplinas.get(aula.turma_disciplina_id);
        return {
            ...aula,
            titulo: td?.disciplina.nome ?? '—',
            subtitulo: td?.professor?.name ?? null,
            detalhe: aula.sala ?? props.dados.turma.sala,
            cor: td?.disciplina.id ?? 0,
        };
    });
});
</script>

<template>
    <GrelhaHorario :dias="dados.dias" :tempos="dados.tempos" :aulas="aulas" />
</template>
