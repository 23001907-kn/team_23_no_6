const base = import.meta.env.VITE_API_BASE_URL || 'http://127.0.0.1:8000/app/controller'
async function request(url, options) {
  try { return await fetch(url, options) }
  catch { throw new Error('Không thể kết nối máy chủ. Vui lòng kiểm tra kết nối và thử lại.') }
}
// Establish one cookie before simultaneous layout and page requests start.
// Otherwise each first request can create a different PHP session and the
// browser may retain a cookie that does not match the CSRF token.
let sessionReady
function ensureSession() {
  if (!sessionReady) {
    sessionReady = request(`${base}/auth.php?action=csrf`, { credentials: 'include' })
      .then(async response => {
        const payload = await response.json()
        if (!response.ok || !payload.success || !payload.data?.token) throw new Error('Không thể lấy mã bảo vệ phiên.')
      })
      .catch(error => { sessionReady = null; throw error })
  }
  return sessionReady
}
export async function api(path, options = {}) {
  await ensureSession()
  const method = (options.method || 'GET').toUpperCase()
  let csrf = {}
  if (!['GET', 'HEAD', 'OPTIONS'].includes(method)) {
    const response = await request(`${base}/auth.php?action=csrf`, { credentials: 'include' })
    const payload = await response.json()
    if (!response.ok || !payload.success || !payload.data?.token) throw new Error('Không thể lấy mã bảo vệ phiên.')
    csrf = { 'X-CSRF-Token': payload.data.token }
  }
  const response = await request(`${base}/${path}`, { credentials: 'include', ...options, headers: { ...(options.body && !(options.body instanceof FormData) ? { 'Content-Type': 'application/json' } : {}), ...csrf, ...options.headers } })
  let result
  try { result = await response.json() } catch { throw new Error('API không trả về JSON hợp lệ.') }
  if (!response.ok || !result.success) {
    if (path === 'cart.php' && method === 'POST' && response.status === 401) window.dispatchEvent(new Event('cart-login-required'))
    const error = new Error(result.message || 'Không thể kết nối API.')
    error.status = response.status; error.fields = result.errors
    throw error
  }
  if (path === 'auth.php?action=logout') sessionReady = null
  if ((path.startsWith('cart.php') && method !== 'GET') || path === 'order.php?action=checkout') window.dispatchEvent(new Event('cart-updated'))
  return result.data
}
