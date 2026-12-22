import { createRouter, createWebHistory } from 'vue-router'
import { api } from '../services/api.js'
import Login from '../views/Login.vue'
import Shop from '../views/Shop.vue'
import Categories from '../views/Categories.vue'
import CategoryForm from '../views/CategoryForm.vue'
import Home from '../views/Home.vue'
import Placeholder from '../views/Placeholder.vue'
import Cart from '../views/Cart.vue'
import MyOrders from '../views/MyOrders.vue'
import ForgotPassword from '../views/ForgotPassword.vue'
import ActivateAccount from '../views/ActivateAccount.vue'
import Register from '../views/Register.vue'
import Users from '../views/Users.vue'
import Profile from '../views/Profile.vue'
import Reports from '../views/Reports.vue'
import Products from '../views/Products.vue'
import ProductForm from '../views/ProductForm.vue'
import AdminOrders from '../views/AdminOrders.vue'
import AdminOrderDetail from '../views/AdminOrderDetail.vue'
const preview = import.meta.env.MODE === 'layout'
const routes = [
  { path: '/', redirect: '/shop' }, { path: '/login', component: Login }, { path: '/shop', component: Shop },
  { path: '/forgot-password', component: ForgotPassword }, { path: '/activate', component: ActivateAccount },
  { path: '/register', component: Register }, { path: '/admin/users', component: Users, meta: { role: 'admin' } },
  { path: '/admin', component: Home, meta: { role: 'admin', title: 'Trang chủ quản trị' } },
  { path: '/admin/categories', component: Categories, meta: { role: 'admin', title: 'Danh mục' } },
  { path: '/admin/categories/new', component: CategoryForm, meta: { role: 'admin', title: 'Đăng ký danh mục' } },
  { path: '/admin/categories/:id(\\d+)/edit', component: CategoryForm, meta: { role: 'admin', title: 'Sửa danh mục' } },
  { path: '/admin/products', component: Products, meta: { role: 'admin', title: 'Sản phẩm' } },
  { path: '/admin/products/new', component: ProductForm, meta: { role: 'admin', title: 'Đăng ký sản phẩm' } },
  { path: '/admin/products/:id(\\d+)/edit', component: ProductForm, meta: { role: 'admin', title: 'Sửa sản phẩm' } },
  { path: '/admin/orders', component: AdminOrders, meta: { role: 'admin', title: 'Đơn hàng' } },
  { path: '/admin/orders/:id(\\d+)', component: AdminOrderDetail, meta: { role: 'admin', title: 'Chi tiết đơn hàng' } },
  { path: '/admin/reports', component: Reports, meta: { role: 'admin', title: 'Báo cáo bán hàng' } },
  { path: '/user', component: Home, meta: { role: 'user', title: 'Trang chủ người dùng' } },
  { path: '/cart', component: Cart, meta: { role: 'user' } },
  { path: '/checkout', redirect: '/cart' },
  { path: '/my-orders', component: MyOrders, meta: { role: 'user' } },
  { path: '/profile', component: Profile, meta: { role: 'user', title: 'Hồ sơ cá nhân' } },
  { path: '/:pathMatch(.*)*', component: Placeholder, meta: { title: 'Không tìm thấy trang' } },
]
if (preview) {
  for (const route of routes) {
    if ([Categories, CategoryForm, Cart, MyOrders].includes(route.component)) {
      route.component = Placeholder
      route.meta = { ...route.meta, title: ({ '/shop': 'Mua hàng', '/admin/categories': 'Danh mục', '/cart': 'Giỏ hàng', '/my-orders': 'Đơn hàng của tôi', '/login': 'Đăng nhập' })[route.path] }
    }
  }
}
const router = createRouter({ history: createWebHistory(), routes })
router.beforeEach(async to => {
  if (!preview && to.path === '/register') {
    try { const user = await api('auth.php?action=session'); if (user?.role === 'user') return '/profile' } catch { /* Keep the registration form available. */ }
  }
  if (!preview && to.path === '/login') {
    try { const user = await api('auth.php?action=session'); if (user) return user.role === 'admin' ? '/admin' : '/user' } catch { /* Show login if the server is unavailable. */ }
  }
  if (preview || !to.meta.role) return true
  try { const user = await api('auth.php?action=session'); if (!user || user.role !== to.meta.role) return '/login'; return true } catch { return '/login' }
})
export default router
