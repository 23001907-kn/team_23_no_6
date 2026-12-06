const base = import.meta.env.VITE_API_BASE_URL || 'http://127.0.0.1:8000/app/controller'
export async function api(path, options = {}) {
  const response = await fetch(`${base}/${path}`, { credentials: 'include', ...options, headers: { ...(options.body ? { 'Content-Type': 'application/json' } : {}), ...options.headers } })
  let result
  try { result = await response.json() } catch { throw new Error('API không trả về JSON hợp lệ.') }
  if (!response.ok || !result.success) {
    const error = new Error(result.message || 'Không thể kết nối API.')
    error.status = response.status; error.fields = result.errors
    throw error
  }
  return result.data
}
