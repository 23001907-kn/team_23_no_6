<script setup>
import { ref, onMounted } from 'vue'; import { api } from '../services/api.js'
const q=ref(''), items=ref([]), total=ref(0), page=ref(1), perPage=ref(10), error=ref('')
async function load() { try { error.value=''; const d=await api(`products.php?${new URLSearchParams({q:q.value,page:page.value,per_page:perPage.value})}`); items.value=d.items; total.value=d.total } catch(e) { error.value=e.message } }
onMounted(load)
</script>
<template><section><h1>Sản phẩm</h1><form class="search" @submit.prevent="page=1;load()"><input v-model="q" placeholder="Tìm theo tên hoặc mô tả"><button>Tìm kiếm</button></form><p v-if="error" class="error">{{ error }}</p><p>{{ total }} sản phẩm</p><div class="grid"><article v-for="p in items" :key="p.id" class="card"><small>{{ p.category }}</small><h2>{{ p.name }}</h2><p>{{ p.description }}</p><strong>{{ Number(p.price).toLocaleString('vi-VN') }} đ</strong><p>Còn lại: {{ p.quantity }}</p></article></div><div class="pagination"><button :disabled="page<=1" @click="page--;load()">Trước</button><span>Trang {{ page }}</span><button :disabled="page*perPage>=total" @click="page++;load()">Sau</button><select v-model="perPage" @change="page=1;load()"><option :value="10">10 dòng</option><option :value="20">20 dòng</option></select></div></section></template>
