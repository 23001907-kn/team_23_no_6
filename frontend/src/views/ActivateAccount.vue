<script setup>
import { onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import { api } from '../services/api.js'
const route = useRoute(), message = ref('Đang kích hoạt…'), failed = ref(false)
onMounted(async () => {
  try {
    await api('account.php?action=activate', { method: 'POST', body: JSON.stringify({ token: typeof route.query.token === 'string' ? route.query.token : '' }) })
    message.value = 'Kích hoạt tài khoản thành công. Bạn có thể đăng nhập.'
  } catch (e) { failed.value = true; message.value = e.message }
})
</script>
<template><section class="account-card"><h1>Kích hoạt tài khoản</h1><p :role="failed ? 'alert' : 'status'">{{ message }}</p><RouterLink v-if="failed" to="/register">Đăng ký lại</RouterLink><RouterLink v-else to="/login">Đăng nhập</RouterLink></section></template>
<style scoped>.account-card{max-width:460px;margin:36px auto;padding:32px;background:white;border:1px solid #e2e8f0;border-radius:16px}.account-card p{line-height:1.6}</style>
