const {chromium}=require('C:/Users/bram/.cache/codex-runtimes/codex-primary-runtime/dependencies/node/node_modules/playwright');
const path=require('node:path');
const img=path.resolve(__dirname,'../../docs/usage/panduan-mobile/images');
async function mark(page,items,file){
 await page.evaluate(items=>{for(const [sel,num] of items){let e=document.querySelector(sel);if(!e)throw Error(sel);let r=e.getBoundingClientRect(),d=document.createElement('div');d.className='guide-mark';Object.assign(d.style,{position:'absolute',left:r.left+scrollX-3+'px',top:r.top+scrollY-3+'px',width:r.width+6+'px',height:r.height+6+'px',border:'2px solid #dc2626',borderRadius:'7px',zIndex:'99999',pointerEvents:'none'});let s=document.createElement('span');s.textContent=num;Object.assign(s.style,{position:'absolute',left:'-9px',top:'-12px',background:'#dc2626',color:'white',font:'bold 13px Arial',borderRadius:'50%',width:'22px',height:'22px',textAlign:'center',lineHeight:'22px'});d.append(s);document.body.append(d);}},items);
 await page.screenshot({path:path.join(img,file)});await page.evaluate(()=>document.querySelectorAll('.guide-mark').forEach(e=>e.remove()));
}
(async()=>{
 const b=await chromium.launch({headless:true,executablePath:'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe'});
 try{
  async function login(username){const c=await b.newContext({viewport:{width:390,height:844},deviceScaleFactor:2,isMobile:true,hasTouch:true});const p=await c.newPage();await p.goto('http://localhost/stockopname/');await p.locator('[name=user_isi]').fill(username);await p.locator('[name=pass_isi]').fill('1234');await p.locator('button[type=submit]').click();await p.waitForLoadState('networkidle');return {c,p};}
  for(const username of ['nila14','ahmad14','anam15','lia15']){const {c,p}=await login(username);if(!p.url().endsWith('/admin/stockopname/input'))throw Error('Login gagal '+username);console.log('PASS login '+username);await c.close();}
  const {c,p}=await login('supervisor1');if(!p.url().includes('supervisi-opname'))throw Error('Login supervisor gagal');
  const scopes=await p.locator('#filterWilayah option').evaluateAll(es=>es.map(e=>e.value));if(scopes.join(',')!=='0,1,2,3,4')throw Error('Pilihan wilayah supervisor1 salah: '+scopes);console.log('PASS pilihan supervisor1: 1,2,3,4');
  await p.locator('.btn-sup-mode[data-mode=scan]').click();await mark(p,[['.btn-sup-mode[data-mode=scan]','1'],['#btnOpenScan','2'],['a[href*=tracking]','3']],'07-supervisor.png');
  await p.locator('.btn-sup-mode[data-mode=manual]').click();await p.locator('#supManualBarang').locator('..').locator('.select2-selection').click();await p.locator('.select2-results__option').filter({hasText:'A-PlusCal 20 X 250 gr'}).first().click();await p.locator('#supManualExpired option[value="2031-03-01"]').waitFor({state:'attached'});await p.locator('#supManualExpired').selectOption('2031-03-01');await p.locator('#supManualPanel').scrollIntoViewIfNeeded();await mark(p,[['#supManualBarang + .select2','1'],['#supManualExpired','2'],['#supManualResult','3']],'08-supervisor-manual.png');
  await p.goto('http://localhost/stockopname/supervisi-opname');await p.locator('#filterWilayah').scrollIntoViewIfNeeded();await mark(p,[['#filterWilayah','1'],['#filterKeyword','2'],['.sup-empty','3']],'09-request-supervisor.png');await c.close();
 }finally{await b.close();}
})().catch(e=>{console.error(e);process.exitCode=1;});
