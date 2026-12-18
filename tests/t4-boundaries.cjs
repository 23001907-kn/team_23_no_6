// Requires a disposable test DB and running app, never a team database.
const { chromium } = require(process.env.PLAYWRIGHT_CORE || 'playwright-core')
const base=process.env.TEST_WEB_URL || 'http://127.0.0.1:5173', password=process.env.TEST_DEMO_PASSWORD
if (!password || !process.env.TEST_BROWSER) throw Error('Set TEST_DEMO_PASSWORD and TEST_BROWSER.')
let pass=0,fail=0; function check(n,v){console.log(`${v?'PASS':'FAIL'} ${n}`);v?pass++:fail++}
async function main(){const browser=await chromium.launch({executablePath:process.env.TEST_BROWSER,headless:true});try{
 const ctx=await browser.newContext(),p=await ctx.newPage(),errors=[],badRequests=[];p.on('pageerror',e=>errors.push(e.message));p.on('console',m=>{if(m.type()==='error' && !/Failed to load resource: the server responded with a status of 422/.test(m.text()))errors.push(m.text())});p.on('requestfailed',r=>badRequests.push(r.url()));
 await p.goto(`${base}/activate?token=bad`);await p.getByText('Liên kết kích hoạt không hợp lệ',{exact:false}).waitFor();check('invalid token message',true)
 await p.goto(`${base}/activate?token=${'a'.repeat(64)}`);await p.getByText('Liên kết kích hoạt đã hết hạn.',{exact:false}).waitFor();check('expired token message',true)
 await p.goto(`${base}/login`);await p.locator('#login-account').fill('demo_admin');await p.locator('#login-password').fill(password);await p.getByRole('button',{name:'Đăng nhập',exact:true}).click();await p.waitForURL('**/admin');await p.goto(`${base}/admin/users`);await p.getByText('Số user tìm thấy:',{exact:false}).waitFor()
 for(const [value,label] of [['0','Chưa kích hoạt'],['1','Hoạt động'],['2','Bị khóa']]){await p.locator('select').first().selectOption(value);await p.getByRole('button',{name:'Tìm kiếm'}).click();await p.waitForFunction(expected=>{let rows=[...document.querySelectorAll('tbody tr')];return rows.length>0&&rows.every(r=>r.cells[3]?.textContent.trim()===expected)},label);check('filter '+label,true)}
 await p.locator('select').first().selectOption('');await p.getByPlaceholder('Email hoặc tên').fill('does-not-exist@example.test');await p.getByRole('button',{name:'Tìm kiếm'}).click();await p.getByText('Không có user phù hợp.').waitFor();check('empty state',true)
 await p.getByPlaceholder('Email hoặc tên').fill('demo@example.test');await p.getByRole('button',{name:'Tìm kiếm'}).click();const row=p.getByRole('row').filter({hasText:'demo@example.test'});await row.waitFor();p.once('dialog',d=>d.dismiss());await row.getByRole('button',{name:'Khóa',exact:true}).click();check('cancel confirmation leaves row unlocked',await row.getByRole('button',{name:'Khóa',exact:true}).isVisible())
 await p.getByPlaceholder('Email hoặc tên').fill('');await p.getByLabel('Yêu cầu reset').check();await p.getByRole('button',{name:'Tìm kiếm'}).click();await p.getByRole('row').filter({hasText:'demo@example.test'}).waitFor();check('reset request filter',true)
 check('no unexpected page or console errors',errors.length===0);check('no failed network requests',badRequests.length===0);if(errors.length)console.error('Unexpected console errors:',errors)
 const rate=await browser.newContext(), request=rate.request, api=process.env.TEST_API_URL || 'http://127.0.0.1:18001/app/controller'; let results=[]
 for(let i=0;i<6;i++){let c=await request.get(`${api}/auth.php?action=csrf`);let token=(await c.json()).data.token;let r=await request.post(`${api}/account.php?action=request-reset`,{headers:{'X-CSRF-Token':token},data:{email:'unknown@example.test'}});results.push(r.status())}
 check('reset requests limited to five per session',results.join(',')==='200,200,200,200,200,429');await rate.close()
 console.log(`TOTAL ${pass} PASS ${fail} FAIL`);if(fail)process.exitCode=1
 }finally{await browser.close()}}
main().catch(e=>{console.error(e.message);process.exitCode=1})
