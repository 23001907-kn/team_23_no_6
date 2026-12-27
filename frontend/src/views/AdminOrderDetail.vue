<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { api } from '../services/api.js'
import PageHeader from '../components/common/PageHeader.vue'

const route = useRoute(), router = useRouter()
const labels = { 1: 'Mới đặt', 2: 'Đang giao', 3: 'Hoàn tất', 9: 'Đã hủy' }
// Next step offered for each status (spec No9, mục 1.5). Hoàn tất / Đã hủy have no buttons.
const nextStep = { 1: { to: 2, label: 'Xác nhận giao hàng' }, 2: { to: 3, label: 'Hoàn tất' } }

const order = ref(null), loading = ref(true), error = ref(''), notice = ref('')
const dialog = ref(null) // { to, title, cancel }
const reason = ref(''), dialogError = ref(''), busy = ref(false)

const money = n => `${Number(n || 0).toLocaleString('vi-VN')} đ`
const status = computed(() => Number(order.value?.status))
const next = computed(() => nextStep[status.value])
const canCancel = computed(() => status.value === 1 || status.value === 2)

async function load() {
  try {
    order.value = await api(`order.php?id=${encodeURIComponent(route.params.id)}`)
  } catch (e) {
    if (e.status === 404) return router.replace({ path: '/admin/orders', query: { notice: 'Đơn hàng không tồn tại.' } })
    error.value = e.message
  } finally {
    loading.value = false
  }
}

function open(to) {
  const cancel = to === 9
  dialog.value = { to, cancel, title: cancel ? 'Hủy đơn hàng' : nextStep[status.value].label }
  reason.value = ''; dialogError.value = ''
}

function close() { if (!busy.value) dialog.value = null }

async function submit() {
  const text = reason.value.trim()
  if (dialog.value.cancel && !text) { dialogError.value = 'Hãy nhập lý do hủy.'; return }
  if ([...text].length > 255) { dialogError.value = 'Không nhập quá 255 ký tự.'; return }
  busy.value = true; dialogError.value = ''
  try {
    const result = await api('order.php?action=transition', {
      method: 'POST',
      body: JSON.stringify({ id: Number(order.value.id), status: dialog.value.to, reason: text }),
    })
    notice.value = result.mail_sent ? 'Đã cập nhật trạng thái đơn hàng và gửi email cho khách hàng.' : 'Đã cập nhật trạng thái đơn hàng; chưa gửi được email cho khách hàng.'
    error.value = ''
    dialog.value = null
    await load()
  } catch (e) {
    dialogError.value = e.fields?.reason || e.message
    // Someone else changed the order: show the fresh state behind the dialog.
    if (e.status === 409) await load()
  } finally {
    busy.value = false
  }
}

onMounted(load)
</script>

<template>
  <section>
    <PageHeader title="Chi tiết đơn hàng" />
    <p v-if="loading">Đang tải…</p>
    <p v-else-if="error" role="alert" class="error">{{ error }}</p>
    <template v-if="order">
      <p v-if="notice" class="notice" role="status">{{ notice }}</p>

      <div class="card">
        <h2>Thông tin đơn</h2>
        <dl>
          <dt>Mã đơn</dt><dd>{{ order.order_code }}</dd>
          <dt>Ngày đặt</dt><dd>{{ String(order.created).slice(0, 16) }}</dd>
          <dt>Trạng thái</dt><dd><span :class="['tag', `status-${status}`]">{{ labels[status] }}</span></dd>
          <dt>Tổng tiền</dt><dd><strong>{{ money(order.total_amount) }}</strong></dd>
          <template v-if="status === 9">
            <dt>Lý do hủy</dt><dd>{{ order.cancel_reason }}</dd>
            <dt>Người hủy</dt><dd>{{ Number(order.cancelled_by) === 1 ? 'Khách hàng' : 'Cửa hàng' }}</dd>
          </template>
        </dl>
      </div>

      <div class="grid">
        <div class="card">
          <h2>Khách hàng</h2>
          <p>{{ order.customer_name }}<br>{{ order.email }}</p>
        </div>
        <div class="card">
          <h2>Giao tới</h2>
          <p>{{ order.receiver_name }} · {{ order.phone }}<br>{{ order.address }}</p>
          <p v-if="order.note">Ghi chú: {{ order.note }}</p>
        </div>
      </div>

      <div class="card table">
        <h2>Sản phẩm</h2>
        <table>
          <thead><tr><th>Tên sản phẩm</th><th>Đơn giá</th><th>Số lượng</th><th>Thành tiền</th><th>Tồn kho hiện tại</th></tr></thead>
          <tbody>
            <tr v-for="(item, i) in order.items" :key="i">
              <td>{{ item.product_name }}</td>
              <td>{{ money(item.price) }}</td>
              <td>{{ item.quantity }}</td>
              <td>{{ money(item.price * item.quantity) }}</td>
              <td>{{ item.stock ?? 'Sản phẩm đã bị xóa' }}</td>
            </tr>
          </tbody>
          <tfoot><tr><td colspan="3">Tổng cộng</td><td><strong>{{ money(order.total_amount) }}</strong></td><td></td></tr></tfoot>
        </table>
      </div>

      <div class="card table">
        <h2>Lịch sử trạng thái</h2>
        <table>
          <thead><tr><th>Thời điểm</th><th>Từ → Sang</th><th>Người thực hiện</th><th>Ghi chú</th></tr></thead>
          <tbody>
            <tr v-for="(h, i) in order.history" :key="i">
              <td>{{ String(h.created).slice(0, 16) }}</td>
              <td>{{ h.from_status ? labels[h.from_status] : 'Tạo đơn' }} → {{ labels[h.to_status] }}</td>
              <td>{{ h.actor_name || (Number(h.actor_type) === 2 ? 'Cửa hàng' : 'Khách hàng') }}</td>
              <td>{{ h.note }}</td>
            </tr>
          </tbody>
        </table>
      </div>
    </template>

    <div class="actions">
      <button v-if="next" @click="open(next.to)">{{ next.label }}</button>
      <button v-if="canCancel" class="danger" @click="open(9)">Hủy đơn</button>
      <RouterLink to="/admin/orders">Về danh sách</RouterLink>
    </div>

    <div v-if="dialog" class="overlay" @click.self="close">
      <form class="dialog" role="dialog" aria-modal="true" :aria-label="dialog.title" @submit.prevent="submit">
        <button type="button" class="close" aria-label="Đóng" @click="close">×</button>
        <h2>{{ dialog.title }}</h2>
        <p>Đơn {{ order.order_code }}: {{ labels[status] }} → {{ labels[dialog.to] }}</p>
        <label>
          {{ dialog.cancel ? 'Lý do hủy (bắt buộc)' : 'Ghi chú (không bắt buộc, vd mã vận đơn)' }}
          <textarea v-model="reason" rows="3" maxlength="255"></textarea>
        </label>
        <small>{{ [...reason].length }}/255</small>
        <p v-if="dialogError" class="error" role="alert">{{ dialogError }}</p>
        <div class="actions">
          <button :class="{ danger: dialog.cancel }" :disabled="busy">{{ busy ? 'Đang xử lý…' : (dialog.cancel ? 'Xác nhận hủy' : 'Xác nhận') }}</button>
          <button type="button" :disabled="busy" @click="close">Đóng</button>
        </div>
      </form>
    </div>
  </section>
</template>

<style scoped>
.card { margin-bottom: 16px; }
.grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 16px; }
dl { display: grid; grid-template-columns: 120px 1fr; gap: 8px; margin: 0; }
dd { margin: 0; }
.table { overflow: auto; }
tfoot td { font-weight: 600; }
.tag { padding: 4px 8px; border-radius: 12px; }
.status-1 { background: #dbeafe; } .status-2 { background: #fef3c7; } .status-3 { background: #dcfce7; } .status-9 { background: #fee2e2; }
.actions { display: flex; gap: 12px; align-items: center; flex-wrap: wrap; margin-top: 16px; }
.danger { background: #b91c1c; color: #fff; }
.notice { color: #166534; }
.overlay { position: fixed; inset: 0; background: #0009; display: grid; place-items: center; z-index: 100; }
.dialog { position: relative; background: #fff; padding: 24px; border-radius: 8px; width: min(480px, 92vw); }
.dialog textarea { width: 100%; display: block; margin-top: 6px; }
.close { position: absolute; top: 8px; right: 8px; background: none; font-size: 1.4rem; }
</style>
