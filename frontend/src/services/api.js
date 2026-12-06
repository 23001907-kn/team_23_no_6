const base = import.meta.env.VITE_API_BASE_URL || 'http://127.0.0.1:8000/app/controller'
export async function api(path, options = {}) {
  const method = (options.method || 'GET').toUpperCase()
  let csrf = {}
  if (!['GET', 'HEAD', 'OPTIONS'].includes(method)) {
    const response = await fetch(`${base}/auth.php?action=csrf`, { credentials: 'include' })
    const payload = await response.json()
    if (!response.ok || !payload.success || !payload.data?.token) throw new Error('Không thể lấy mã bảo vệ phiên.')
    csrf = { 'X-CSRF-Token': payload.data.token }
  }
  const response = await fetch(`${base}/${path}`, { credentials: 'include', ...options, headers: { ...(options.body && !(options.body instanceof FormData) ? { 'Content-Type': 'application/json' } : {}), ...csrf, ...options.headers } })
  let result
  try { result = await response.json() } catch { throw new Error('API không trả về JSON hợp lệ.') }
  if (!response.ok || !result.success) {
    const error = new Error(result.message || 'Không thể kết nối API.')
    error.status = response.status; error.fields = result.errors
    throw error
  }
  return result.data
}
