<script setup>import { useRoute } from 'vue-router'; const route=useRoute()</script>
<template><section class="card"><h1>{{ route.meta.title }}</h1><p>Chọn chức năng để tiếp tục.</p><RouterLink v-if="route.meta.role==='admin'" to="/admin/categories">Quản lý danh mục</RouterLink><RouterLink v-else to="/shop">Xem sản phẩm</RouterLink></section></template>
