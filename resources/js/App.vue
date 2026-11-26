<script setup>
import ConfirmDialog from './components/ConfirmDialog.vue';
import NavigationProgress from './components/NavigationProgress.vue';
import ToastContainer from './components/ToastContainer.vue';
</script>

<template>
    <NavigationProgress />
    <RouterView />
    <ToastContainer />
    <ConfirmDialog />
</template>
