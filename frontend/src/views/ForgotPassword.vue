<script setup>
import { ref } from 'vue'
import { api } from '../services/api.js'
const email = ref(''), error = ref(''), message = ref(''), loading = ref(false)
async function submit() {
  error.value = ''; message.value = ''
  const value = email.value.trim()
  if (!value) { error.value = 'Hãy nhập email.'; return }
  if (value.length > 100 || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) { error.value = 'Email không đúng định dạng.'; return }
  loading.value = true
  try {
    await api('account.php?action=request-reset', { method: 'POST', body: JSON.stringify({ email: value }) })
    message.value = 'Đã ghi nhận yêu cầu. Nếu email đã đăng ký, mật khẩu mới sẽ được gửi tới email sau khi quản trị viên xác nhận.'
  } catch (e) { error.value = e.fields?.email || e.message } finally { loading.value = false }
}
</script>
<template>
  <section class="account-card">
    <h1>Quên mật khẩu</h1>
    <p>Nhập email để gửi yêu cầu cấp lại mật khẩu tới quản trị viên.</p>
    <form novalidate @submit.prevent="submit">
      <label>Email<input v-model="email" type="email" autocomplete="email" maxlength="100"></label>
      <p v-if="error" class="error" role="alert">{{ error }}</p>
      <p v-if="message" role="status">{{ message }}</p>
      <button :disabled="loading">{{ loading ? 'Đang gửi…' : 'Gửi yêu cầu' }}</button>
    </form>
    <p><RouterLink to="/login">Đăng nhập</RouterLink></p>
  </section>
</template>
<style scoped>
.account-card{max-width:460px;margin:36px auto;padding:32px;background:white;border:1px solid #e2e8f0;border-radius:16px}.account-card p{line-height:1.6}.account-card label{display:block;font-weight:600;margin:20px 0}.account-card input{margin-top:8px}.error{color:#b91c1c}@media(max-width:480px){.account-card{padding:22px;margin:16px auto}}
</style>
