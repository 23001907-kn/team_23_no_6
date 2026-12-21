<script setup>
// No15 [User] Mua hàng > tìm kiếm. Layout and preview mode come from the shared shop design;
// filters, messages and paging follow spec No15.
import { ref, onMounted, watch } from 'vue'
import { useRoute } from 'vue-router'
import { api } from '../services/api.js'
import ProductCard from '../components/shop/ProductCard.vue'
import EmptyState from '../components/common/EmptyState.vue'
import LoadingState from '../components/common/LoadingState.vue'

const route = useRoute(), preview = import.meta.env.MODE === 'layout'
// `form` is what the user is editing; `applied` is what the list shows.
// Paging reuses `applied`, so half-typed changes never leak into the next page.
const form = ref({ q: String(route.query.q || ''), category: '', min: '', max: '', sort: 'new' })
const applied = ref({ ...form.value })
const items = ref([]), total = ref(0), page = ref(1), perPage = ref(10)
const categories = ref([]), error = ref(''), fields = ref({}), notice = ref(''), loading = ref(false)

// Hard-coded rows are only for `npm run dev:layout`; the normal app always reads the API.
const sample = [{id:1,name:'Bình giữ nhiệt',category:'Đồ dùng',price:249000,quantity:12,description:'Thiết kế gọn nhẹ cho mỗi ngày.'},{id:2,name:'Túi vải canvas',category:'Phụ kiện',price:159000,quantity:8,description:'Đơn giản và tiện dụng.'},{id:3,name:'Sổ tay ghi chép',category:'Văn phòng',price:89000,quantity:20,description:'Lưu lại những ý tưởng của bạn.'},{id:4,name:'Ly sứ tối giản',category:'Đồ dùng',price:129000,quantity:0,description:'Một chút cảm hứng cho góc bàn.'}]
function loadSample() {
  const f = applied.value
  const data = sample.filter(p => p.name.toLowerCase().includes(f.q.toLowerCase()) && (!f.category || p.category === f.category) && (f.min === '' || p.price >= Number(f.min)) && (f.max === '' || p.price <= Number(f.max)))
  if (f.sort === 'price_asc') data.sort((a, b) => a.price - b.price)
  if (f.sort === 'price_desc') data.sort((a, b) => b.price - a.price)
  if (f.sort === 'name') data.sort((a, b) => a.name.localeCompare(b.name))
  total.value = data.length
  items.value = data.slice((page.value - 1) * perPage.value, page.value * perPage.value)
}

// Each load gets a number; only the newest one may update the page. Without this,
// a slow earlier response could arrive last and overwrite newer results (TC07).
let latest = 0
async function load() {
  const request = ++latest
  loading.value = true; error.value = ''
  try {
    if (preview) loadSample()
    else {
      const d = await api(`products.php?${new URLSearchParams({ ...applied.value, page: page.value, per_page: perPage.value })}`)
      if (request !== latest) return
      items.value = d.items; total.value = d.total
    }
  } catch (e) { if (request === latest) { error.value = e.message; fields.value = e.fields || {} } }
  finally { if (request === latest) loading.value = false }
}

// Same rules as the server (spec No15 §1.1); the server stays the authority.
const isPriceText = value => value === '' || /^\d+$/.test(String(value).trim())
function search() {
  const f = form.value, errs = {}
  if (!isPriceText(f.min)) errs.min = 'Giá từ phải là số nguyên dương.'
  if (!isPriceText(f.max)) errs.max = 'Giá đến phải là số nguyên dương.'
  if (!errs.min && !errs.max && f.min !== '' && f.max !== '' && Number(f.min) > Number(f.max)) errs.max = 'Giá từ phải nhỏ hơn hoặc bằng giá đến.'
  fields.value = errs
  if (Object.keys(errs).length) return
  applied.value = { ...f, min: String(f.min).trim(), max: String(f.max).trim() }
  page.value = 1; load()
}
function go(p) { page.value = p; load() }

async function add(p) {
  notice.value = ''; error.value = ''
  if (preview) { notice.value = 'Chế độ minh họa không lưu giỏ hàng.'; return }
  try { await api('cart.php', { method: 'POST', body: JSON.stringify({ product_id: Number(p.id), quantity: 1 }) }); notice.value = `Đã thêm ${p.name} vào giỏ hàng.` }
  catch (e) { error.value = e.status === 401 || e.status === 403 ? 'Vui lòng đăng nhập bằng tài khoản người dùng.' : e.message }
}

// The header search box sends its keyword through ?q=.
watch(() => route.query.q, v => { form.value.q = String(v || ''); search() })
onMounted(async () => {
  if (preview) categories.value = ['Đồ dùng', 'Phụ kiện', 'Văn phòng'].map(name => ({ id: name, name }))
  else try { categories.value = await api('products.php?action=categories') } catch (e) { error.value = e.message }
  await load()
})
</script>

<template>
  <section>
    <div v-if="preview" class="demo-note">DỮ LIỆU MINH HỌA · Sản phẩm chỉ dùng để xem giao diện.</div>
    <div id="products" class="shop-title">
      <div><p class="eyebrow">BỘ SƯU TẬP</p><h2>Khám phá sản phẩm</h2><p class="muted">Chọn những món đồ phù hợp với bạn.</p></div>
      <span>Số sản phẩm tìm thấy: <strong>{{ total }}</strong></span>
    </div>
    <div class="shop-layout">
      <aside class="filter-panel">
        <h3>Bộ lọc</h3>
        <form @submit.prevent="search" novalidate>
          <label>Từ khóa<input v-model="form.q" maxlength="100" placeholder="Tên hoặc mô tả"></label>
          <label>Danh mục
            <select v-model="form.category"><option value="">Tất cả danh mục</option><option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option></select>
          </label>
          <label>Giá từ<input v-model="form.min" inputmode="numeric" placeholder="0 đ"><small class="error">{{ fields.min }}</small></label>
          <label>Giá đến<input v-model="form.max" inputmode="numeric" placeholder="Không giới hạn"><small class="error">{{ fields.max }}</small></label>
          <label>Sắp xếp
            <select v-model="form.sort"><option value="new">Mới nhất</option><option value="price_asc">Giá tăng dần</option><option value="price_desc">Giá giảm dần</option><option value="name">Tên A → Z</option></select>
          </label>
          <button :disabled="loading">Tìm kiếm</button>
        </form>
      </aside>
      <div>
        <p v-if="error" class="error" role="alert">{{ error }}</p>
        <p v-if="notice" role="status">{{ notice }}</p>
        <LoadingState v-if="loading" />
        <EmptyState v-else-if="!items.length && !error" title="Không tìm thấy sản phẩm" description="Hãy thử thay đổi từ khóa hoặc bộ lọc." />
        <div v-else class="product-grid"><ProductCard v-for="p in items" :key="p.id" :product="p" @add="add" /></div>
        <div class="pagination">
          <button :disabled="page <= 1 || loading" @click="go(page - 1)">Trước</button>
          <span>Trang {{ page }} / {{ Math.max(1, Math.ceil(total / perPage)) }}</span>
          <button :disabled="page * perPage >= total || loading" @click="go(page + 1)">Sau</button>
          <select v-model="perPage" aria-label="Số sản phẩm mỗi trang" @change="go(1)"><option :value="10">10 dòng</option><option :value="20">20 dòng</option></select>
        </div>
      </div>
    </div>
  </section>
</template>
