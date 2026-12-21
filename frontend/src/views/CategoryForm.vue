<script setup>
// No3 [Admin] Danh mục > Đăng ký and No4 [Admin] Danh mục > Sửa.
// Flow: NHẬP THÔNG TIN → XÁC NHẬN THÔNG TIN → HOÀN TẤT. The server validates at both steps.
import { ref, computed, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { api } from '../services/api.js'
import PageHeader from '../components/common/PageHeader.vue'

const route = useRoute(), router = useRouter()
const id = computed(() => route.params.id ? Number(route.params.id) : null)
const editing = computed(() => id.value !== null)
const form = ref({ name: '', sort_order: '', visible: true })
const step = ref('input'), fields = ref({}), error = ref(''), busy = ref(false), loading = ref(false)

// Raw text is sent as typed so the server can tell "empty" from "not a number".
const payload = () => JSON.stringify({ name: form.value.name, sort_order: String(form.value.sort_order), visible_flag: form.value.visible ? 1 : 0 })
const endpoint = action => `categories.php?${new URLSearchParams({ ...(action ? { action } : {}), ...(editing.value ? { id: id.value } : {}) })}`

async function confirmInput() {
  busy.value = true; error.value = ''; fields.value = {}
  try { await api(endpoint('validate'), { method: editing.value ? 'PUT' : 'POST', body: payload() }); step.value = 'confirm' }
  catch (e) { fields.value = e.fields || {}; if (!Object.keys(fields.value).length) error.value = e.message }
  finally { busy.value = false }
}

async function save() {
  busy.value = true; error.value = ''
  try { await api(endpoint(), { method: editing.value ? 'PUT' : 'POST', body: payload() }); step.value = 'done' }
  // Another admin may have taken the name meanwhile: go back to the form and show why.
  catch (e) { fields.value = e.fields || {}; error.value = Object.keys(fields.value).length ? '' : e.message; step.value = 'input' }
  finally { busy.value = false }
}

function again() { form.value = { name: '', sort_order: '', visible: true }; fields.value = {}; step.value = 'input' }

onMounted(async () => {
  if (!editing.value) return
  loading.value = true
  try {
    const c = await api(`categories.php?id=${id.value}`)
    form.value = { name: c.name, sort_order: String(c.sort_order), visible: Number(c.visible_flag) === 1 }
  } catch (e) {
    // Spec No4 §0: an unknown ID returns to the search screen.
    router.replace({ path: '/admin/categories', query: { notice: e.status === 404 || e.status === 422 ? 'Danh mục không tồn tại.' : e.message } })
  } finally { loading.value = false }
})
</script>

<template>
  <section>
    <PageHeader :eyebrow="editing ? 'DANH MỤC > SỬA' : 'DANH MỤC > ĐĂNG KÝ'" :title="editing ? 'Sửa danh mục' : 'Đăng ký danh mục'" />
    <ol class="steps"><li :class="{ on: step === 'input' }">1. Nhập thông tin</li><li :class="{ on: step === 'confirm' }">2. Xác nhận thông tin</li><li :class="{ on: step === 'done' }">3. Hoàn tất</li></ol>
    <p v-if="error" class="error" role="alert">{{ error }}</p>

    <div v-if="loading" class="card">Đang tải dữ liệu…</div>

    <form v-else-if="step === 'input'" class="card form" novalidate @submit.prevent="confirmInput">
      <label>Tên danh mục <em>*</em><input v-model="form.name" maxlength="100" autofocus><small class="error">{{ fields.name }}</small></label>
      <label>Thứ tự hiển thị <em>*</em><input v-model="form.sort_order" inputmode="numeric" placeholder="0 – 999"><small class="error">{{ fields.sort_order }}</small></label>
      <label class="inline"><input v-model="form.visible" type="checkbox"> Hiển thị ở trang mua hàng</label>
      <small class="muted">Bỏ chọn sẽ ẩn danh mục và toàn bộ sản phẩm thuộc danh mục khỏi trang mua hàng.</small>
      <div class="buttons"><button :disabled="busy">Xác nhận</button><RouterLink to="/admin/categories">Về danh sách</RouterLink></div>
    </form>

    <div v-else-if="step === 'confirm'" class="card form">
      <dl>
        <dt>Tên danh mục</dt><dd>{{ form.name.trim() }}</dd>
        <dt>Thứ tự hiển thị</dt><dd>{{ String(form.sort_order).trim() }}</dd>
        <dt>Hiển thị</dt><dd>{{ form.visible ? 'Hiển thị' : 'Đang ẩn' }}</dd>
      </dl>
      <div class="buttons"><button :disabled="busy" @click="save">{{ busy ? 'Đang lưu…' : (editing ? 'Cập nhật' : 'Đăng ký') }}</button><button class="secondary" :disabled="busy" @click="step = 'input'">Sửa lại</button></div>
    </div>

    <div v-else class="card form">
      <p class="done">{{ editing ? 'Bạn đã cập nhật thành công danh mục.' : 'Bạn đã đăng ký thành công danh mục.' }}</p>
      <div class="buttons"><RouterLink to="/admin">Trở về trang chủ</RouterLink><RouterLink to="/admin/categories">Về danh sách danh mục</RouterLink><button v-if="!editing" class="secondary" @click="again">Đăng ký tiếp</button></div>
    </div>
  </section>
</template>

<style scoped>
.form { max-width: 560px }
.form label { margin: 0 0 18px }
.form em { color: var(--error); font-style: normal }
.inline { display: flex; align-items: center; gap: 8px; margin-bottom: 4px !important }
.buttons { display: flex; gap: 16px; align-items: center; margin-top: 20px; flex-wrap: wrap }
.secondary { background: #f1f5f9; color: var(--text) }
.secondary:hover { background: #e2e8f0 }
.steps { display: flex; gap: 8px; list-style: none; padding: 0; margin: 0 0 16px; font-size: .8rem; color: var(--muted) }
.steps li { padding: 6px 12px; border-radius: 20px; background: #f1f5f9 }
.steps li.on { background: #dbeafe; color: var(--primary); font-weight: 700 }
dl { display: grid; grid-template-columns: 160px 1fr; gap: 12px; margin: 0 }
dt { color: var(--muted) }
dd { margin: 0; font-weight: 600 }
.done { color: var(--success); font-weight: 700 }
</style>
