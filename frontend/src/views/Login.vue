<script setup>
import { ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { api } from '../services/api.js'

const login = ref('')
const password = ref('')
const error = ref('')
const fieldErrors = ref({})
const loading = ref(false)
const showPassword = ref(false)
const router = useRouter()
const route = useRoute()
const preview = import.meta.env.MODE === 'layout'

async function submit() {
  if (loading.value) return
  error.value = ''
  fieldErrors.value = {}
  const account = login.value.trim()
  if (!account) fieldErrors.value.login = 'Hãy nhập tài khoản.'
  else if ([...account].length < 4) fieldErrors.value.login = 'Hãy nhập tài khoản tối thiểu 4 ký tự.'
  if (!password.value) fieldErrors.value.password = 'Hãy nhập mật khẩu.'
  else if ([...password.value].length < 6) fieldErrors.value.password = 'Hãy nhập mật khẩu tối thiểu 6 ký tự.'
  if (Object.keys(fieldErrors.value).length) return
  if (preview) { error.value = 'Chế độ xem giao diện không kết nối đăng nhập. Hãy mở ứng dụng ở cổng 5173 để đăng nhập thật.'; return }
  loading.value = true
  try {
    const user = await api('auth.php?action=login', {
      method: 'POST',
      body: JSON.stringify({ login: login.value.trim(), password: password.value }),
    })
    const requested = route.query.redirect
    const destination = typeof requested === 'string' && requested.startsWith('/shop') && (requested === '/shop' || requested.startsWith('/shop?')) ? requested : '/user'
    await router.push(user.role === 'admin' ? '/admin' : destination)
  } catch (err) {
    error.value = err.message
    password.value = ''
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <div class="login-page">
    <section class="login-card" aria-labelledby="login-title">
      <div class="login-brand"><span class="brand-mark">S</span><span>Mini Shop<small>CHÀO MỪNG TRỞ LẠI</small></span></div>
      <div class="login-intro">
        <h1 id="login-title">Đăng nhập</h1>
        <p>Đăng nhập để tiếp tục mua sắm hoặc quản lý cửa hàng của bạn.</p>
      </div>
      <form novalidate @submit.prevent="submit">
        <label for="login-account">Tài khoản
          <input id="login-account" v-model="login" name="login" type="text" autocomplete="username" placeholder="Email hoặc mã quản trị" required>
          <span v-if="fieldErrors.login" class="field-error" role="alert">{{ fieldErrors.login }}</span>
        </label>
        <label for="login-password">Mật khẩu
          <span class="password-field"><input id="login-password" v-model="password" name="password" :type="showPassword ? 'text' : 'password'" autocomplete="current-password" placeholder="Nhập mật khẩu" required><button type="button" class="password-toggle" :aria-label="showPassword ? 'Ẩn mật khẩu' : 'Hiện mật khẩu'" :aria-pressed="showPassword" @click="showPassword = !showPassword"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/><path v-if="showPassword" d="M4 4l16 16"/></svg></button></span>
          <span v-if="fieldErrors.password" class="field-error" role="alert">{{ fieldErrors.password }}</span>
        </label>
        <p v-if="error" class="login-error" role="alert">{{ error }}</p>
        <button class="login-submit" type="submit" :disabled="loading">{{ loading ? 'Đang đăng nhập…' : 'Đăng nhập' }}</button>
      </form>
      <p class="login-help"><RouterLink to="/forgot-password">Quên mật khẩu?</RouterLink> · <RouterLink to="/register">Đăng ký tài khoản</RouterLink></p>
    </section>
    <RouterLink class="back-link" to="/shop">← Quay lại cửa hàng</RouterLink>
  </div>
</template>

<style scoped>
.login-page{max-width:460px;margin:36px auto 48px}
.login-card{background:#fff;border:1px solid #e2e8f0;border-radius:16px;padding:36px;box-shadow:0 12px 40px rgb(15 23 42 / 6%)}
.login-brand{display:flex;align-items:center;gap:11px;font-size:1rem;font-weight:800;letter-spacing:-.02em}
.login-brand small{display:block;margin-top:4px;color:#64748b;font-size:.58rem;letter-spacing:.1em}
.login-intro{margin:34px 0 26px}.login-intro .eyebrow{margin-bottom:8px}.login-intro h1{font-size:1.8rem;margin-bottom:9px}.login-intro>p:last-child{color:#64748b;font-size:.875rem;line-height:1.6;margin:0}
form label{font-size:.82rem;font-weight:700;color:#334155;margin:18px 0}form input{height:46px;margin-top:8px}form input::placeholder{color:#94a3b8}.password-field{display:flex;position:relative}.password-field input{padding-right:64px}.password-toggle{position:absolute;right:4px;bottom:3px;background:transparent;color:#2563eb;font-size:.75rem;padding:0 10px}.password-toggle:hover{background:#eff6ff}
.login-error{background:#fef2f2;border:1px solid #fecaca;border-radius:8px;color:#b91c1c;font-size:.82rem;line-height:1.5;padding:10px 12px}
.field-error{display:block;color:#b91c1c;font-size:.76rem;font-weight:500;margin-top:7px}
.login-submit{width:100%;height:46px;margin-top:6px}.login-help{border-top:1px solid #e2e8f0;margin:24px 0 0;padding-top:20px;color:#64748b;font-size:.78rem;line-height:1.5;text-align:center}.back-link{display:block;text-align:center;margin-top:22px;font-size:.82rem;font-weight:600}
@media(max-width:480px){.login-page{margin:16px auto 32px}.login-card{padding:26px 22px}.login-intro{margin-top:28px}}
</style>
