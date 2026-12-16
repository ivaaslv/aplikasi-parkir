<script setup>
import { RouterView } from 'vue-router'
import GlobalLoadingOverlay from './components/GlobalLoadingOverlayView.vue'
</script>

<template>
  <GlobalLoadingOverlay gif-src="/loading-parkir.gif" />
  <RouterView />
</template>