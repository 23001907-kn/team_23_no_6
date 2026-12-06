<script setup>
import { ref } from 'vue'; import { useRouter } from 'vue-router'; import { api } from '../services/api.js'
const login=ref(''), password=ref(''), error=ref(''), router=useRouter()
async function submit() { error.value=''; try { const u=await api('auth.php?action=login',{method:'POST',body:JSON.stringify({login:login.value,password:password.value})}); await router.push(u.role==='admin'?'/admin':'/user') } catch(e) { error.value=e.message } }
</script>
<template><section class="card narrow"><h1>Đăng nhập</h1><p>Nhập email người dùng hoặc mã đăng nhập quản trị.</p><form @submit.prevent="submit"><label>Tài khoản<input v-model="login" autocomplete="username" required></label><label>Mật khẩu<input v-model="password" type="password" autocomplete="current-password" required></label><p v-if="error" class="error" role="alert">{{ error }}</p><button>Đăng nhập</button></form></section></template>
