<script setup>
import {ref,onMounted,onUnmounted,watch} from 'vue'
import {useRoute,useRouter} from 'vue-router'
import {api} from '../services/api.js'
const route=useRoute(),router=useRouter(),user=ref(null),q=ref(''),open=ref(false),preview=import.meta.env.MODE==='layout'
watch(()=>route.query.q,v=>q.value=String(v||''),{immediate:true})
function search(){router.push({path:'/shop',query:q.value.trim()?{q:q.value.trim()}:{}})}
async function refresh(){if(preview)return;try{user.value=await api('auth.php?action=session')}catch{user.value=null}}
async function logout(){try{await api('auth.php?action=logout',{method:'POST'});user.value=null;router.push('/login')}catch(e){alert(e.message)}}
let off;onMounted(()=>{refresh();off=router.afterEach(()=>{open.value=false;refresh()})});onUnmounted(()=>off?.())
</script>
<template><div v-if="preview" class="preview-bar">CHẾ ĐỘ XEM GIAO DIỆN · KHÔNG KẾT NỐI API <RouterLink to="/admin">Xem quản trị ↗</RouterLink></div><header class="shop-header"><div class="shop-header-inner"><RouterLink to="/shop" class="shop-brand"><span class="brand-mark">N6</span> Mini Shop</RouterLink><form class="header-search" @submit.prevent="search"><input v-model="q" aria-label="Tìm sản phẩm" placeholder="Tìm sản phẩm bạn yêu thích..."><button aria-label="Tìm kiếm">⌕</button></form><button class="mobile-menu" :aria-expanded="open" @click="open=!open">Menu ☰</button><nav :class="{open}" aria-label="Menu cửa hàng"><RouterLink to="/shop">Mua hàng</RouterLink><RouterLink v-if="preview || user?.role==='user'" to="/cart">Giỏ hàng</RouterLink><RouterLink v-if="preview || user?.role==='user'" to="/my-orders">Đơn hàng</RouterLink><RouterLink v-if="preview || user?.role==='user'" to="/profile">Hồ sơ</RouterLink><RouterLink v-if="user?.role==='admin'" to="/admin">Quản trị</RouterLink><RouterLink v-if="!user && !preview" to="/login">Đăng nhập</RouterLink><button v-if="user && !preview" class="text-button" @click="logout">Đăng xuất ({{user.name || user.login_id}})</button></nav></div></header><main class="shop-content"><slot /></main><footer class="shop-footer">Mini Shop <span>◇</span> Không gian mua sắm của bạn</footer></template>
