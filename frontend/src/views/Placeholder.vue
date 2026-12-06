<script setup>import { useRoute } from 'vue-router'; const route=useRoute()</script>
<template><section class="card"><h1>{{ route.meta.title }}</h1><p>Chức năng này chưa được triển khai.</p><RouterLink to="/shop">Về trang mua hàng</RouterLink></section></template>
