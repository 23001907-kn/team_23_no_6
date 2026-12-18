// Run only against an isolated database seeded with sql/seed.sql.
// Supply TEST_DEMO_PASSWORD through the environment; never use production data.
const { chromium } = require(process.env.PLAYWRIGHT_CORE || 'playwright-core')
const base = process.env.TEST_WEB_URL || 'http://127.0.0.1:5173'
const api = process.env.TEST_API_URL || 'http://127.0.0.1:18001/app/controller'
const password = process.env.TEST_DEMO_PASSWORD
if (!password || !process.env.TEST_BROWSER) throw Error('Set TEST_DEMO_PASSWORD and TEST_BROWSER for an isolated test system.')
let passed = 0, failed = 0
function check(name, value) { console.log(`${value ? 'PASS' : 'FAIL'} ${name}`); value ? passed++ : failed++ }
async function main() {
 const browser = await chromium.launch({ executablePath: process.env.TEST_BROWSER, headless: true })
 try {
  const ctx = await browser.newContext(), page = await ctx.newPage(), request = ctx.request
  async function csrf() { const r = await request.get(`${api}/auth.php?action=csrf`); return (await r.json()).data.token }
  async function post(path, body, token) { return request.post(`${api}/${path}`, { headers: { 'X-CSRF-Token': token ?? await csrf() }, data: body }) }
  let r = await request.get(`${api}/categories.php`); check('anonymous admin API 401', r.status() === 401)
  r = await request.post(`${api}/auth.php?action=login`, { data: { login: 'demo_admin', password } }); check('CSRF required', r.status() === 403)
  let token = await csrf(), before = (await ctx.cookies()).find(x => x.name === 'PHPSESSID'); check('cookie HttpOnly and SameSite', before?.httpOnly && before?.sameSite === 'Lax')
  r = await post('auth.php?action=login', { login:'demo_admin', password }, token); let after = (await ctx.cookies()).find(x => x.name === 'PHPSESSID'); check('admin login and session rotation', r.status() === 200 && after?.value !== before?.value)
  r = await request.get(`${api}/categories.php`); check('admin categories API', r.status() === 200)
  r = await request.get(`${api}/products.php`); check('products API', r.status() === 200)
  r = await request.get(`${api}/cart.php`); check('admin cannot access user cart', r.status() === 403)
  await page.goto(`${base}/admin`); await page.getByText('demo_admin').first().waitFor(); check('admin home renders', true)
  await page.reload(); check('refresh preserves admin session', page.url().endsWith('/admin'))
  const second = await ctx.newPage(); await second.goto(`${base}/admin`); check('new tab retains session', second.url().endsWith('/admin'))
  const oldCookie = after.value; r = await post('auth.php?action=logout', {}); check('admin logout', r.status() === 200)
  const stale = await browser.newContext({ extraHTTPHeaders: { Cookie: `PHPSESSID=${oldCookie}` } }); r = await stale.request.get(`${api}/auth.php?action=session`); check('old cookie rejected after logout', (await r.json()).data === null); await stale.close()
  await page.goto(`${base}/admin`); await page.waitForURL('**/login'); check('protected URL redirects', true)
  for (const [login, expected] of [['demo@example.test',200],['locked@example.test',403],['inactive@example.test',403]]) { r = await post('auth.php?action=login', { login, password }); check(`login ${login}`, r.status() === expected) }
  r = await post('auth.php?action=login', { login:'demo@example.test', password:'WrongPassword1' }); check('wrong password', r.status() === 401)
  r = await post('auth.php?action=login', { login:'demo@example.test', password, role:'admin', id:1 }); check('user login ignores forged role', r.status() === 200 && (await r.json()).data.role === 'user')
  if (process.env.TEST_COLLISION_LOGIN) { r = await post('auth.php?action=login', { login:process.env.TEST_COLLISION_LOGIN, password }); check('matching user takes priority over admin', r.status() === 200 && (await r.json()).data.role === 'user') }
  r = await request.get(`${api}/categories.php`); check('user admin API 403', r.status() === 403)
  r = await request.get(`${api}/users.php?id=1&role=admin`); check('forged admin ID and role rejected', r.status() === 403)
  r = await request.get(`${api}/cart.php`); check('user cart API', r.status() === 200)
  r = await request.get(`${api}/order.php`); check('user orders API', r.status() === 200)
  r = await request.get(`${api}/categories.php`, { headers: { Origin:'http://127.0.0.1:5173' } }); check('CORS allowed origin', r.headers()['access-control-allow-origin'] === 'http://127.0.0.1:5173')
  r = await request.get(`${api}/products.php`, { headers: { Origin:'http://invalid.example' } }); check('CORS rejects other origin', r.status() === 403)
  await page.goto(`${base}/user`); await page.getByText('Khách hàng mẫu').first().waitFor(); check('user home and header', true)
  check('default user avatar shown', await page.locator('.shop-account-menu .avatar-default').count() === 1)
  await page.locator('.shop-account-menu .account-button').click(); check('user account menu', await page.locator('.shop-account-menu').getByRole('link', { name:'Hồ sơ cá nhân', exact:true }).isVisible() && await page.locator('.shop-account-menu').getByRole('button', { name:'Đăng xuất' }).isVisible())
  await page.goto(`${base}/shop`); await page.goBack(); check('Back returns to user home', page.url().endsWith('/user'))
  await post('auth.php?action=logout', {}); r = await request.get(`${api}/cart.php`); check('logout removes user session', r.status() === 401)
  console.log(`TOTAL ${passed} PASS ${failed} FAIL`); if (failed) process.exitCode = 1
 } finally { await browser.close() }
}
main().catch(e => { console.error(e.message); process.exitCode = 1 })
