const assert=require('node:assert/strict'),base=process.env.TEST_API_URL
if(!base)throw Error('Set isolated test API')
async function main(){const c=await fetch(`${base}/auth.php?action=csrf`),cookie=c.headers.get('set-cookie').split(';')[0],token=(await c.json()).data.token;for(const [email,message] of [['','Hãy nhập email.'],['bad','Email không đúng định dạng.']]){const r=await fetch(`${base}/account.php?action=request-reset`,{method:'POST',headers:{Cookie:cookie,'X-CSRF-Token':token,'Content-Type':'application/json'},body:JSON.stringify({email})});const data=await r.json();assert.equal(r.status,422);assert.equal(data.errors.email,message)}console.log('PASS: forgot-password required and invalid email messages match spec')}
main().catch(e=>{console.error(e);process.exitCode=1})
