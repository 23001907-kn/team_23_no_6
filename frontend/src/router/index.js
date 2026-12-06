import { createRouter, createWebHistory } from 'vue-router'
import { api } from '../services/api.js'
import Login from '../views/Login.vue'
import Shop from '../views/Shop.vue'
import Categories from '../views/Categories.vue'
import Home from '../views/Home.vue'
import Placeholder from '../views/Placeholder.vue'
const routes = [
  { path: '/', redirect: '/shop' }, { path: '/login', component: Login }, { path: '/shop', component: Shop },
  { path: '/admin', component: Home, meta: { role: 'admin', title: 'Trang chủ quản trị' } },
  { path: '/admin/categories', component: Categories, meta: { role: 'admin' } },
  ...['products','orders','reports','users'].map(p => ({ path: `/admin/${p}`, component: Placeholder, meta: { role: 'admin', title: p } })),
  { path: '/user', component: Home, meta: { role: 'user', title: 'Trang chủ người dùng' } },
  ...['cart','checkout','my-orders','profile'].map(p => ({ path: `/${p}`, component: Placeholder, meta: { role: 'user', title: p } })),
  { path: '/:pathMatch(.*)*', component: Placeholder, meta: { title: 'Không tìm thấy trang' } },
]
const router = createRouter({ history: createWebHistory(), routes })
router.beforeEach(async to => {
  if (!to.meta.role) return true
  try { const user = await api('auth.php?action=session'); if (!user || user.role !== to.meta.role) return '/login'; return true } catch { return '/login' }
})
export default router
