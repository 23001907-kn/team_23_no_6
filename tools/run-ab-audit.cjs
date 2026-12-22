// Windows/XAMPP audit runner. Creates its own MariaDB data directory, API copies,
// sessions and Vite servers. Never accepts an existing DB or service URL.
const fs = require('node:fs'), path = require('node:path'), cp = require('node:child_process'), net = require('node:net'), crypto = require('node:crypto')
const root = path.resolve(__dirname, '..')
const mysqlDir = process.env.AUDIT_MYSQL_BIN || 'C:\\xampp\\mysql\\bin'
const php = process.env.AUDIT_PHP || path.join(root, '.runtime/php86/php.exe')
const ext = process.env.AUDIT_PHP_EXT || path.join(root, '.runtime/php86/ext')
const browser = process.env.AUDIT_BROWSER || 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe'
const playwright = process.env.PLAYWRIGHT_CORE || 'C:\\Users\\Dell\\.cache\\codex-runtimes\\codex-primary-runtime\\dependencies\\node\\node_modules\\playwright-core'
const bin = name => path.join(mysqlDir, name + '.exe')
const vite = path.join(root, 'frontend/node_modules/vite/bin/vite.js')
for (const p of [php, ext, browser, playwright, vite, bin('mysql'), bin('mysqld'), bin('mysql_install_db')]) if (!fs.existsSync(p)) throw Error('Missing audit dependency: ' + p)
const runDir = path.join(root, '.runtime', 'suite-' + Date.now() + '-' + crypto.randomBytes(4).toString('hex'))
fs.mkdirSync(runDir, { recursive: true })
const candidate=path.join(runDir,'candidate'); fs.mkdirSync(candidate)
for(const name of ['final-api','tests','sql']) fs.cpSync(path.join(root,name),path.join(candidate,name),{recursive:true})
fs.mkdirSync(path.join(candidate,'frontend'))
for(const name of ['src','public','index.html','package.json','vite.config.js']) { const src=path.join(root,'frontend',name); if(fs.existsSync(src)) fs.cpSync(src,path.join(candidate,'frontend',name),{recursive:true}) }
function inventory(dir, base=dir) { return fs.readdirSync(dir,{withFileTypes:true}).flatMap(e=>{const p=path.join(dir,e.name);if(e.isSymbolicLink())throw Error('Unexpected symlink in candidate: '+p);return e.isDirectory()?inventory(p,base):[{path:path.relative(base,p).replace(/\\/g,'/'),sha256:crypto.createHash('sha256').update(fs.readFileSync(p)).digest('hex')}]}) }
fs.writeFileSync(path.join(runDir,'candidate-sha256.json'),JSON.stringify(inventory(candidate).sort((a,b)=>a.path.localeCompare(b.path)),null,2))
const data = path.join(runDir, 'mysql-data'), sessions = path.join(runDir, 'sessions')
fs.mkdirSync(sessions)
const children = new Set()
function spawn(file, args, env, label, cwd = root) {
  const out = fs.openSync(path.join(runDir, label + '.log'), 'a')
  const p = cp.spawn(file, args, { cwd, env, windowsHide: true, stdio: ['ignore', out, out] })
  fs.closeSync(out); children.add(p); p.once('exit', () => children.delete(p)); return p
}
function stop(p) { if (p && p.exitCode === null) p.kill() }
const delay = ms => new Promise(r => setTimeout(r, ms))
const allocated = new Set()
async function port() { while(true) { const n=await new Promise((resolve, reject) => { const s = net.createServer(); s.on('error', reject); s.listen(0, '127.0.0.1', () => { const n = s.address().port; s.close(() => resolve(n)) }) }); if(!allocated.has(n)){allocated.add(n);return n} } }
async function ready(p, fn, label) { for (let i=0;i<150;i++) { if (p.exitCode !== null) throw Error(label + ' exited; inspect ' + runDir); try { if (await fn()) return } catch {} await delay(200) } throw Error(label + ' startup timeout; inspect ' + runDir) }
function sql(db, query) { return cp.execFileSync(bin('mysql'), ['--no-defaults','--raw','--skip-column-names','--protocol=tcp','--default-character-set=utf8mb4','-h','127.0.0.1','-P',String(dbPort),'-u','root',...(db?[db]:[])], { input: query, encoding:'utf8', windowsHide:true }) }
const cleanEnv = { ...process.env }; for (const k of Object.keys(cleanEnv)) if (/^(SHOP_|TEST_|VITE_)/.test(k)) delete cleanEnv[k]
let dbPort, mariadb, smtp, smtpFail
const results = []
async function main() {
  dbPort = await port()
  cp.execFileSync(bin('mysql_install_db'), ['--datadir=' + data, '--port=' + dbPort], { stdio:'ignore', windowsHide:true })
  mariadb = spawn(bin('mysqld'), ['--no-defaults','--datadir='+data,'--port='+dbPort,'--bind-address=127.0.0.1','--console'], cleanEnv, 'mariadb')
  await ready(mariadb, () => { const actual=sql(null,'SELECT @@datadir;').trim().split(/\r?\n/).pop().replace(/\\/g,'/').replace(/\/$/,'').toLowerCase(); return actual===data.replace(/\\/g,'/').toLowerCase() }, 'isolated MariaDB')
  const smtpPort = await port(), failPort = await port()
  smtp = net.createServer(s => { let b='', inData=false; s.write('220 local audit\r\n'); s.on('data', chunk => { b+=chunk; let i; while((i=b.indexOf('\r\n'))>=0) { const line=b.slice(0,i); b=b.slice(i+2); if(inData){if(line==='.'){inData=false;s.write('250 queued\r\n')}} else if(/^DATA/i.test(line)){inData=true;s.write('354 go\r\n')} else if(/^QUIT/i.test(line)){s.write('221 bye\r\n');s.end()} else s.write('250 OK\r\n') } }) })
  await new Promise((resolve,reject)=>{smtp.once('error',reject);smtp.listen(smtpPort,'127.0.0.1',resolve)})
  smtpFail=net.createServer(s=>s.destroy())
  await new Promise((resolve,reject)=>{smtpFail.once('error',reject);smtpFail.listen(failPort,'127.0.0.1',resolve)})
  const all = fs.readdirSync(path.join(candidate,'tests')).filter(x=>x.endsWith('.cjs')).map(x=>x.slice(0,-4)).sort()
  const groups = all.map(x=>[x])
  for (let n=0;n<groups.length;n++) {
    const group=groups[n], db='audit_suite_'+n, groupDir=path.join(runDir,'group-'+n), apiDir=path.join(groupDir,'api')
    fs.mkdirSync(groupDir); fs.cpSync(path.join(candidate,'final-api'),apiDir,{recursive:true})
    sql(null,`CREATE DATABASE \`${db}\` CHARACTER SET utf8mb4;`)
    sql(db,fs.readFileSync(path.join(candidate,'sql/schema.sql'),'utf8')+'\n'+fs.readFileSync(path.join(candidate,'sql/seed.sql'),'utf8'))
    if (group.includes('t4-boundaries')) sql(db,"UPDATE users SET reset_requested=1 WHERE email='demo@example.test'; INSERT INTO users(email,password,name,status,activation_token,token_expired) SELECT 'expired-fixture@example.test',password,'Expired',0,REPEAT('a',64),NOW()-INTERVAL 1 DAY FROM users WHERE email='demo@example.test';")
    if (group.includes('activation-integration')) { const hash=cp.execFileSync(php,['-r',"echo password_hash('Test12345', PASSWORD_DEFAULT);"],{encoding:'utf8',windowsHide:true}).trim(); if(!/^\$2[ayb]\$/.test(hash))throw Error('Cannot create activation fixture'); sql(db,`INSERT INTO users(email,password,name,status,activation_token,token_expired) VALUES ('renew@example.test','${hash}','Test',0,REPEAT('a',64),NOW()+INTERVAL 1 DAY);`) }
    if (group.includes('t5-browser')) sql(db,"INSERT INTO orders(order_code,user_id,receiver_name,phone,address,total_amount,status,created) SELECT 'TEST-COMP',id,'Test','0900000000','Test',300,3,'2020-01-10' FROM users WHERE email='demo@example.test'; INSERT INTO order_histories(order_id,from_status,to_status,actor_type,actor_id,created) SELECT id,2,3,2,(SELECT MIN(id) FROM admins),'2020-02-10' FROM orders WHERE order_code='TEST-COMP';")
    const apiPort=await port(), secondPort=await port(), webPort=await port(), nonce=crypto.randomBytes(16).toString('hex')
    const commonPath=path.join(apiDir,'app/common/api.php'), common=fs.readFileSync(commonPath,'utf8')
    fs.writeFileSync(commonPath,common.replace("'http://127.0.0.1:5173',",`'http://127.0.0.1:5173',\n    'http://127.0.0.1:${webPort}',`))
    fs.writeFileSync(path.join(apiDir,'audit-identity.php'),`<?php header('Content-Type: text/plain'); echo '${nonce}:' . getenv('SHOP_DB_NAME');`)
    const env={...cleanEnv,SHOP_DB_HOST:'127.0.0.1',SHOP_DB_PORT:String(dbPort),SHOP_DB_NAME:db,SHOP_DB_USER:'root',SHOP_DB_PASSWORD:'',SHOP_MAIL_FROM:'audit@example.test'}
    const phpArgs=(p,smtpP)=>['-d','extension_dir='+ext,'-d','extension=mbstring','-d','extension=pdo_mysql','-d','extension=fileinfo','-d','session.save_path='+sessions,'-d','SMTP=127.0.0.1','-d','smtp_port='+smtpP,'-S','127.0.0.1:'+p,'-t',apiDir]
    const a=spawn(php,phpArgs(apiPort,smtpPort),env,`api-${n}`), b=spawn(php,phpArgs(secondPort,group.includes('t4-database')||group.includes('users-integration')?failPort:smtpPort),env,`api2-${n}`)
    let web
    try {
      for(const [p,child] of [[apiPort,a],[secondPort,b]]) await ready(child,async()=>{const r=await fetch(`http://127.0.0.1:${p}/audit-identity.php`);return await r.text()===`${nonce}:${db}`},'audit API')
      const needsWeb=group.some(x=>x.includes('browser')||x==='regression-t2'||x==='t4-boundaries')
      if(needsWeb) {
        const fe=path.join(groupDir,'frontend'); fs.mkdirSync(fe)
        for(const name of ['src','public','index.html','package.json','vite.config.js']) { const src=path.join(candidate,'frontend',name); if(fs.existsSync(src)) fs.cpSync(src,path.join(fe,name),{recursive:true}) }
        fs.symlinkSync(path.join(root,'frontend/node_modules'),path.join(fe,'node_modules'),'junction')
        const viteConfig=path.join(fe,'vite.config.js'), config=fs.readFileSync(viteConfig,'utf8')
        const adjusted=config.replace('plugins: [vue()]',`plugins: [vue()], server: { fs: { allow: [${JSON.stringify(fe)}, ${JSON.stringify(path.join(root,'frontend/node_modules'))}] } }`)
        if(adjusted===config) throw Error('Unexpected Vite config; cannot set isolated dependency allowlist')
        fs.writeFileSync(viteConfig,adjusted)
        web=spawn(process.execPath,[vite,'--host','127.0.0.1','--port',String(webPort),'--strictPort'],{...cleanEnv,VITE_API_BASE_URL:`http://127.0.0.1:${apiPort}/app/controller`},`vite-${n}`,fe)
        await ready(web,async()=>{const r=await fetch(`http://127.0.0.1:${webPort}/src/services/api.js`);return (await r.text()).includes(`http://127.0.0.1:${apiPort}/app/controller`)},'audit Vite')
      }
      const testEnv={...env,PLAYWRIGHT_CORE:playwright,TEST_BROWSER:browser,TEST_DEMO_PASSWORD:'MiniShopDemo2026',TEST_MYSQL:bin('mysql'),TEST_DB:db,TEST_DB_PORT:String(dbPort),TEST_API_URL:`http://127.0.0.1:${apiPort}/app/controller`,TEST_API_URL_2:`http://127.0.0.1:${secondPort}/app/controller`,TEST_WEB_URL:`http://127.0.0.1:${webPort}`,TEST_SUCCESS_PORT:String(apiPort),TEST_FAILURE_PORT:String(secondPort),TEST_API_ROOT:apiDir,TEST_AVATAR_DIR:path.join(apiDir,'web/avatar'),TEST_PHP:php,TEST_PHP_EXT:ext}
      for(const test of group) {
        const r=await new Promise(resolve=>{const child=cp.spawn(process.execPath,[path.join(candidate,'tests',test+'.cjs')],{env:testEnv,windowsHide:true});let output='';child.stdout.on('data',x=>output+=x);child.stderr.on('data',x=>output+=x);const timer=setTimeout(()=>child.kill(),120000);child.on('error',e=>{clearTimeout(timer);resolve({code:1,output:output+e.message})});child.on('close',code=>{clearTimeout(timer);resolve({code,output})})})
        fs.writeFileSync(path.join(runDir,test+'.log'),r.output); results.push({test,status:r.code===0?'PASS':'FAIL'}); console.log(`${results.at(-1).status} ${test}`)
      }
    } catch(e) { for(const test of group) if(!results.some(x=>x.test===test)){results.push({test,status:'BLOCKED'});console.error('BLOCKED',test,e.message)} }
    finally { stop(web); stop(a); stop(b) }
  }
  fs.writeFileSync(path.join(runDir,'results.json'),JSON.stringify(results,null,2))
  for(const s of ['PASS','FAIL','BLOCKED']) console.log(`${s}: ${results.filter(x=>x.status===s).length}`)
  console.log('NOT RUN:', all.length-results.length, '\nArtifacts:', runDir)
  if(results.some(x=>x.status!=='PASS') || results.length!==all.length) process.exitCode=1
}
main().catch(e=>{console.error(e);process.exitCode=1}).finally(()=>{if(smtp)smtp.close();if(smtpFail)smtpFail.close();for(const p of children)stop(p)})
