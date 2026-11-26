<script setup>
const props = defineProps({ meta: { type: Object, default: null } });
const emit = defineEmits(['page']);
</script>

<template>
    <div v-if="props.meta && props.meta.last_page > 1" class="d-flex flex-wrap align-items-center justify-content-between gap-2 border-top px-3 py-2 small text-body-secondary">
        <span>{{ $t('{de}–{ate} de {total}', { de: props.meta.from, ate: props.meta.to, total: props.meta.total }) }}</span>
        <div class="btn-group btn-group-sm">
            <button class="btn btn-outline-secondary" :disabled="props.meta.current_page <= 1" @click="emit('page', props.meta.current_page - 1)">
                {{ $t('Anterior') }}
            </button>
            <button class="btn btn-outline-secondary" :disabled="props.meta.current_page >= props.meta.last_page" @click="emit('page', props.meta.current_page + 1)">
                {{ $t('Seguinte') }}
            </button>
        </div>
    </div>
</template>
