<script setup>
import LanguageSwitcher from '../../components/LanguageSwitcher.vue';
import ThemeSwitcher from '../../components/ThemeSwitcher.vue';
import Marca from '../../components/Marca.vue';
import { auth } from '../../stores/auth';

/**
 * Moldura das páginas públicas (verificação de documentos e pré-inscrição).
 */
defineProps({ titulo: { type: String, required: true } });
</script>

<template>
    <div class="min-vh-100 bg-body-tertiary">
        <header class="bg-surface border-bottom">
            <div class="container py-3 d-flex align-items-center gap-3">
                <RouterLink :to="{ name: 'home' }" class="text-decoration-none"><Marca :identidade="auth.identidade" tamanho="2rem" /></RouterLink>
                <div class="ms-auto d-flex align-items-center gap-2"><LanguageSwitcher /><ThemeSwitcher /></div>
            </div>
        </header>
        <main class="container py-4" style="max-width: 52rem">
            <h1 class="h4 fw-semibold mb-3">{{ titulo }}</h1>
            <slot />
        </main>
    </div>
</template>
