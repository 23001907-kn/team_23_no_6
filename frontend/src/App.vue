<script setup>
import { computed } from 'vue'
import { useRoute } from 'vue-router'
import AdminLayout from './layouts/AdminLayout.vue'
import ShopLayout from './layouts/ShopLayout.vue'
const route=useRoute()
const layout=computed(()=>route.path.startsWith('/admin') ? AdminLayout : ShopLayout)
</script>
<template><component :is="layout"><RouterView /></component></template>
