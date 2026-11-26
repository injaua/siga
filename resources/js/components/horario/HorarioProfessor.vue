<script setup>
import { computed } from 'vue';
import { t } from '../../i18n';
import GrelhaHorario from './GrelhaHorario.vue';

/**
 * Horário (só de leitura) de um professor: cada célula mostra a disciplina, a turma e a sala.
 */
const props = defineProps({ dados: { type: Object, required: true } });

const aulas = computed(() =>
    props.dados.aulas.map((aula) => ({
        ...aula,
        titulo: aula.disciplina,
        subtitulo: t('Turma {nome}', { nome: aula.turma }),
        detalhe: aula.sala_efectiva,
        cor: aula.turma_id,
    })),
);
</script>

<template>
    <GrelhaHorario :dias="dados.dias" :tempos="dados.tempos" :aulas="aulas" />
</template>
