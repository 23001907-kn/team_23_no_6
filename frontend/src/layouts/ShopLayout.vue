<script setup>
import { ref, onMounted, onUnmounted, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { api } from '../services/api.js'
const route = useRoute(), router = useRouter(), user = ref(null), q = ref(''), open = ref(false), accountOpen = ref(false), loggingOut = ref(false), logoutError = ref('')
const preview = import.meta.env.MODE === 'layout'
const imageBase = (import.meta.env.VITE_API_BASE_URL || 'http://127.0.0.1:8000/app/controller').replace(/\/app\/controller\/?$/, '')
watch(() => route.query.q, value => q.value = String(value || ''), { immediate: true })
function search() { router.push({ path: '/shop', query: q.value.trim() ? { q: q.value.trim() } : {} }) }
async function refresh() { if (preview) return; try { user.value = await api('auth.php?action=session') } catch { user.value = null } }
async function logout() {
  if (loggingOut.value) return
  loggingOut.value = true; logoutError.value = ''
  try { await api('auth.php?action=logout', { method: 'POST' }); user.value = null; await router.replace('/login') }
  catch (error) { logoutError.value = error.message }
  finally { loggingOut.value = false }
}
function closeAccount(event) { if (!event.target.closest('.shop-account-menu')) accountOpen.value = false }
let off
onMounted(() => { refresh(); document.addEventListener('click', closeAccount); off = router.afterEach(() => { open.value = false; accountOpen.value = false; refresh() }) })
onUnmounted(() => { off?.(); document.removeEventListener('click', closeAccount) })
</script>
<template>
  <header class="shop-header"><div class="shop-header-inner">
    <RouterLink to="/shop" class="shop-brand">Mini Shop</RouterLink>
    <form class="header-search" @submit.prevent="search"><input v-model="q" aria-label="Tìm sản phẩm" placeholder="Tìm sản phẩm bạn yêu thích..."><button aria-label="Tìm kiếm">⌕</button></form>
    <button class="mobile-menu" :aria-expanded="open" @click="open=!open">Menu ☰</button>
    <nav :class="{open}" aria-label="Menu cửa hàng">
      <RouterLink to="/shop">Mua hàng</RouterLink>
      <RouterLink v-if="preview || user?.role==='user'" to="/cart">Giỏ hàng</RouterLink>
      <RouterLink v-if="preview || user?.role==='user'" to="/my-orders">Đơn hàng</RouterLink>
      <RouterLink v-if="user?.role==='admin'" to="/admin">Quản trị</RouterLink>
      <RouterLink v-if="!user && !preview" to="/login">Đăng nhập</RouterLink>
      <div v-if="user && !preview" class="account shop-account-menu">
        <button class="account-button" :aria-expanded="accountOpen" @click="accountOpen=!accountOpen">
          <img v-if="user.role==='user' && user.avatar" class="account-image" :src="`${imageBase}/web/avatar/${encodeURIComponent(user.avatar)}`" alt="">
          <span v-else class="avatar avatar-default" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg></span>
          <span>{{ user.name || user.login_id }}</span><span aria-hidden="true">⌄</span>
        </button>
        <div v-if="accountOpen" class="account-menu">
          <RouterLink v-if="user.role==='user'" to="/profile" class="account-link">Hồ sơ cá nhân</RouterLink>
          <button class="account-logout" :disabled="loggingOut" @click="logout">{{ loggingOut ? 'Đang đăng xuất…' : 'Đăng xuất' }}</button>
          <span v-if="logoutError" class="error" role="alert">{{ logoutError }}</span>
        </div>
      </div>
    </nav>
  </div></header>
  <main class="shop-content"><slot /></main><footer class="shop-footer">Mini Shop</footer>
</template>
