<script setup>
import { ref } from 'vue'
import { api } from '../services/api.js'
const email=ref(''), name=ref(''), password=ref(''), confirm=ref(''), avatar=ref(null), step=ref('input'), fields=ref({}), error=ref(''), loading=ref(false)
function body() { const d=new FormData(); for (const [k,v] of Object.entries({email:email.value,name:name.value,password:password.value,confirm:confirm.value})) d.append(k,v); if (avatar.value) d.append('avatar',avatar.value); return d }
async function submit(validate) {
 fields.value={}; error.value=''; const p=password.value
 if (!email.value.trim()) fields.value.email='Hãy nhập email.'
 else if (email.value.trim().length>100) fields.value.email='Không nhập quá 100 ký tự.'
 else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value.trim())) fields.value.email='Email không đúng định dạng.'
 if (!name.value.trim()) fields.value.name='Hãy nhập tên hiển thị.'
 else if ([...name.value.trim()].length>50) fields.value.name='Không nhập quá 50 ký tự.'
 if (!p) fields.value.password='Hãy nhập mật khẩu.'
 else if (new TextEncoder().encode(p).length<8 || new TextEncoder().encode(p).length>32) fields.value.password='Mật khẩu từ 8 đến 32 ký tự.'
 else if (!/[a-zA-Z]/.test(p) || !/[0-9]/.test(p)) fields.value.password='Mật khẩu phải có cả chữ và số.'
 if (!confirm.value) fields.value.confirm='Hãy nhập lại mật khẩu.'
 else if (confirm.value!==p) fields.value.confirm='Mật khẩu nhập lại không khớp.'
 if (avatar.value && !/\.(jpe?g|png|gif)$/i.test(avatar.value.name)) fields.value.avatar='Avatar phải là ảnh jpg, jpeg, png hoặc gif.'
 else if (avatar.value && avatar.value.size>2*1024*1024) fields.value.avatar='Avatar không vượt quá 2MB.'
 if (Object.keys(fields.value).length) { step.value='input'; return }
 loading.value=true
 try { await api(`register.php${validate?'?action=validate':''}`,{method:'POST',body:body()}); step.value=validate?'confirm':'done'; if (!validate) { password.value=''; confirm.value='' } } catch(e) { fields.value=e.fields || {}; error.value=e.message; if (Object.keys(fields.value).length) step.value='input' } finally { loading.value=false }
}
</script>
<template><section class="card register"><h1>Đăng ký tài khoản</h1><p v-if="error" class="error" role="alert">{{ error }}</p><form v-if="step==='input'" novalidate @submit.prevent="submit(true)"><label>Email<input v-model="email" type="email" maxlength="100" autocomplete="email"><small>{{ fields.email }}</small></label><label>Mật khẩu<input v-model="password" type="password" autocomplete="new-password"><small>{{ fields.password }}</small></label><label>Nhập lại mật khẩu<input v-model="confirm" type="password" autocomplete="new-password"><small>{{ fields.confirm }}</small></label><label>Tên hiển thị<input v-model="name" maxlength="50"><small>{{ fields.name }}</small></label><label>Avatar (không bắt buộc)<input type="file" accept=".jpg,.jpeg,.png,.gif" @change="avatar=$event.target.files[0] || null"><small>{{ fields.avatar }}</small></label><button :disabled="loading">{{ loading?'Đang kiểm tra…':'Xác nhận' }}</button></form><div v-else-if="step==='confirm'"><p>Email: {{ email }}</p><p>Tên hiển thị: {{ name }}</p><p>Mật khẩu: ••••••••</p><p>Avatar: {{ avatar?.name || 'Không có' }}</p><button :disabled="loading" @click="submit(false)">{{ loading?'Đang đăng ký…':'Đăng ký' }}</button> <button :disabled="loading" @click="step='input'">Sửa lại</button></div><div v-else><p>Đăng ký thành công. Email kích hoạt đã được gửi tới {{ email }}. Vui lòng kích hoạt trong vòng 24 giờ.</p><RouterLink to="/login">Đến trang đăng nhập</RouterLink></div></section></template>
<style scoped>.register{max-width:500px;margin:32px auto}.register label{display:block;margin:16px 0}.register input{margin-top:6px}.register small,.error{display:block;color:#b91c1c}.register p{line-height:1.6}</style>
