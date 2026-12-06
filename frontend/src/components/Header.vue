<script setup>
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { api } from '../services/api.js'
const router = useRouter(), user = ref(null)
async function refresh() { try { user.value = await api('auth.php?action=session') } catch { user.value = null } }
onMounted(refresh); router.afterEach(refresh)
async function logout() { try { await api('auth.php?action=logout', {method:'POST'}); user.value=null; router.push('/login') } catch (e) { alert(e.message) } }
</script>
<template><header><RouterLink to="/shop" class="brand">No6 · Mini Shop</RouterLink><nav><RouterLink to="/shop">Mua hàng</RouterLink><RouterLink v-if="user?.role==='admin'" to="/admin">Quản trị</RouterLink><RouterLink v-if="user?.role==='admin'" to="/admin/categories">Danh mục</RouterLink><RouterLink v-if="user?.role==='user'" to="/user">Trang cá nhân</RouterLink><RouterLink v-if="user?.role==='user'" to="/cart">Giỏ hàng</RouterLink><RouterLink v-if="user?.role==='user'" to="/my-orders">Đơn hàng của tôi</RouterLink><RouterLink v-if="!user" to="/login">Đăng nhập</RouterLink><button v-else @click="logout">Đăng xuất ({{ user.name || user.login_id }})</button></nav></header></template>
