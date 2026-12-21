<script setup>
// No2 [Admin] Danh mục > tìm kiếm. Register (No3) and edit (No4) live in CategoryForm.vue.
import { ref, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import { api } from '../services/api.js'
import PageHeader from '../components/common/PageHeader.vue'

const route = useRoute()
// `q` is the box being typed in; `applied` is the keyword the list was searched with,
// so paging never picks up a half-typed keyword.
const q = ref(''), applied = ref(''), items = ref([]), total = ref(0), page = ref(1), perPage = ref(10)
const error = ref(''), notice = ref(String(route.query.notice || '')), loading = ref(false), busy = ref(false)

// Each load gets a number; only the newest one may update the list, so a slow
// earlier response can never overwrite the results of a later search or page.
let latest = 0
async function load() {
  const request = ++latest
  loading.value = true; error.value = ''
  try {
    const d = await api(`categories.php?${new URLSearchParams({ q: applied.value, page: page.value, per_page: perPage.value })}`)
    if (request !== latest) return
    // Deleting the last row of the last page: step back so the list is not empty.
    if (!d.items.length && page.value > 1) { page.value--; return load() }
    items.value = d.items; total.value = d.total
  } catch (e) { if (request === latest) error.value = e.message }
  finally { if (request === latest) loading.value = false }
}
function search() { applied.value = q.value.trim(); page.value = 1; notice.value = ''; load() }
function go(p) { page.value = p; load() }

async function remove(c) {
  if (!confirm(`Bạn có chắc chắn muốn xóa danh mục ${c.name}?`)) return
  busy.value = true; error.value = ''; notice.value = ''
  try { await api(`categories.php?id=${c.id}`, { method: 'DELETE' }); notice.value = `Đã xóa danh mục ${c.name}.`; await load() }
  catch (e) { error.value = e.message }
  finally { busy.value = false }
}

onMounted(load)
</script>

<template>
  <section>
    <PageHeader title="Danh mục" description="Tìm kiếm, đăng ký, sửa và xóa danh mục sản phẩm.">
      <RouterLink class="button-link" to="/admin/categories/new">+ Đăng ký danh mục</RouterLink>
    </PageHeader>

    <form class="card search-bar" @submit.prevent="search">
      <label>Từ khóa<input v-model="q" maxlength="100" placeholder="Tên danh mục"></label>
      <button :disabled="loading">Tìm kiếm</button>
    </form>

    <p v-if="error" class="error" role="alert">{{ error }}</p>
    <p v-if="notice" class="notice" role="status">{{ notice }}</p>
    <h2>Số danh mục tìm thấy: {{ total }}</h2>

    <div class="table card">
      <table>
        <thead><tr><th>STT</th><th>Tên danh mục</th><th class="num">Thứ tự</th><th class="num">Số sản phẩm</th><th>Hiển thị</th><th>Thao tác</th></tr></thead>
        <tbody>
          <tr v-for="(c, i) in items" :key="c.id">
            <td>{{ (page - 1) * perPage + i + 1 }}</td>
            <td>{{ c.name }}</td>
            <td class="num">{{ c.sort_order }}</td>
            <td class="num">{{ c.product_count }}</td>
            <td><span :class="['tag', Number(c.visible_flag) ? 'tag-ok' : 'tag-off']">{{ Number(c.visible_flag) ? 'Hiển thị' : 'Đang ẩn' }}</span></td>
            <td class="actions">
              <RouterLink :to="`/admin/categories/${c.id}/edit`">Sửa</RouterLink>
              <button class="danger" :disabled="busy" @click="remove(c)">Xóa</button>
            </td>
          </tr>
          <tr v-if="!loading && !items.length"><td colspan="6">Không tìm thấy danh mục phù hợp.</td></tr>
        </tbody>
      </table>
    </div>

    <div class="pagination">
      <button :disabled="page <= 1 || loading" @click="go(page - 1)">Trước</button>
      <span>Trang {{ page }} / {{ Math.max(1, Math.ceil(total / perPage)) }}</span>
      <button :disabled="page * perPage >= total || loading" @click="go(page + 1)">Sau</button>
      <select v-model="perPage" aria-label="Số dòng mỗi trang" @change="go(1)"><option :value="10">10 dòng</option><option :value="20">20 dòng</option></select>
    </div>
  </section>
</template>

<style scoped>
.search-bar { display: flex; gap: 12px; align-items: flex-end }
.search-bar label { flex: 1; margin: 0 }
.button-link { background: var(--primary); color: #fff; padding: 10px 16px; border-radius: 8px; font-weight: 600; white-space: nowrap }
.button-link:hover { background: var(--primary-hover) }
.num { text-align: right }
.actions { display: flex; gap: 12px; align-items: center }
.danger { background: transparent; color: var(--error); padding: 0 }
.danger:hover { background: transparent; text-decoration: underline }
.tag { padding: 4px 10px; border-radius: 20px; font-size: .75rem; font-weight: 600 }
.tag-ok { background: #dcfce7; color: #15803d }
.tag-off { background: #f1f5f9; color: var(--muted) }
.notice { color: var(--success) }
.pagination { display: flex; gap: 10px; align-items: center; margin-top: 16px }
</style>
