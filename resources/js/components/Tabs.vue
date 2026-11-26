<script setup>
const model = defineModel({ type: String, required: true });
defineProps({ tabs: { type: Array, required: true } });
</script>

<template>
    <ul class="nav nav-tabs no-print mb-4 flex-nowrap overflow-x-auto overflow-y-hidden" role="tablist">
        <li v-for="tab in tabs" :key="tab.value" class="nav-item">
            <button
                type="button"
                role="tab"
                class="nav-link text-nowrap"
                :class="{ active: model === tab.value }"
                :aria-selected="model === tab.value"
                @click="model = tab.value"
            >
                {{ tab.label }}
                <span v-if="tab.count !== undefined" class="badge rounded-pill text-bg-light border ms-1">{{ tab.count }}</span>
            </button>
        </li>
    </ul>
</template>
