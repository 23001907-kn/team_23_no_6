<script setup>
import { computed, onMounted, onUnmounted } from 'vue'
import { useRoute } from 'vue-router'
import AdminLayout from './layouts/AdminLayout.vue'
import ShopLayout from './layouts/ShopLayout.vue'
const route=useRoute()
const layout=computed(()=>route.path.startsWith('/admin') ? AdminLayout : ShopLayout)
function handlePageShow(event) { if (event.persisted && route.meta.role) window.location.reload() }
onMounted(() => window.addEventListener('pageshow', handlePageShow))
onUnmounted(() => window.removeEventListener('pageshow', handlePageShow))
</script>
<template><component :is="layout"><RouterView /></component></template>
