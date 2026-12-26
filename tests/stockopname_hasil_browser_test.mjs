import assert from 'node:assert/strict';
import fs from 'node:fs';
import os from 'node:os';
import path from 'node:path';
import {createRequire} from 'node:module';
import {spawnSync} from 'node:child_process';
let playwright;
try { playwright = createRequire(import.meta.url)('playwright'); }
catch { playwright = createRequire(process.execPath)('playwright'); }
const base = process.env.HASIL_BASE || 'http://localhost/stockopname';
const fixture = spawnSync('C:/xampp/php/php.exe', ['-r', `
$id=bin2hex(random_bytes(16)); $file=rtrim(ini_get('session.save_path'),'/\\\\').DIRECTORY_SEPARATOR.'ci_session'.$id;
$data=['__ci_last_regenerate'=>time(),'logged_in'=>true,'username'=>'hasil-browser-test','nama'=>'Hasil Browser','jobdesk'=>'SUPERADMIN','lv'=>2];
$body=''; foreach($data as $key=>$value) $body.=$key.'|'.serialize($value); file_put_contents($file,$body); echo json_encode(['id'=>$id,'file'=>$file]);
`], {encoding: 'utf8'});
assert.equal(fixture.status, 0, fixture.stderr);
const session = JSON.parse(fixture.stdout);
const browser = await playwright.chromium.launch({channel: 'chrome', headless: true});
const output = fs.mkdtempSync(path.join(os.tmpdir(), 'stockopname-hasil-ui-'));
try {
    const context = await browser.newContext({viewport: {width: 1440, height: 1000}});
    await context.addCookies([{name: 'ci_session', value: session.id, url: base}]);
    const page = await context.newPage(), errors = [];
    page.on('pageerror', error => errors.push(error.message));
    const cdp = await context.newCDPSession(page);
    await cdp.send('Debugger.enable');
    cdp.on('Debugger.scriptFailedToParse', async event => {
        const source = await cdp.send('Debugger.getScriptSource', {scriptId:event.scriptId});
        fs.writeFileSync(path.join(output,'failed-script-'+event.scriptId+'.js'),source.scriptSource);
        console.log('PARSE ERROR: '+event.url+':'+event.startLine+' -> '+output);
    });
    const makeSummary = match => ({overall: {compare_all: {match, not_match: 3-match, persen_match: match/3*100}, compare_lot: {match, not_match: 4-match, persen_match: match/4*100}},
        ...Object.fromEntries([1,2].map(team => ['team_'+team, {progress_input: {input: 2,total:3,persen_input:66.67}, compare_all: {match,not_match:3-match,persen_match:match/3*100}, compare_lot:{match,not_match:4-match,persen_match:match/4*100}}]))});
    const batches = [{id: 101, jenis: 'awal', nama: 'Hasil Awal Uji', created_at: '2026-12-26 10:00:00', created_by: 'test', jumlah_input: 3},
        {id: 102, jenis: 'adjustment', awal_id: 101, nama: 'Adjustment Uji', created_at: '2026-12-26 11:00:00', created_by: 'test', jumlah_input: 3}];
    await page.route('**/admin/stockopname/hasil/**', async route => {
        const url = new URL(route.request().url());
        if (url.pathname.endsWith('/batches')) return route.fulfill({json: {status:true,data:batches}});
        if (url.pathname.endsWith('/result')) { const batch = batches.find(b=>b.id===Number(url.searchParams.get('id'))); return route.fulfill({json:{status:true,data:{...batch,summary:makeSummary(batch.jenis==='awal'?1:2)}}}); }
        if (url.pathname.endsWith('/rows')) return route.fulfill({json:{draw:Number(url.searchParams.get('draw')),recordsTotal:1,recordsFiltered:1,data:[{kode_barang:'000123',nama_barang:'<img src=x onerror="alert(1)">',expired_date:'2028-02-29',qty:12,qty_pcs:2,qty_box:1,input_by:'test',wilayah:'1',tim_opname:1}]}});
        return route.abort();
    });
    await page.goto(base+'/admin/stockopname/adjustment-opname');
    await page.waitForFunction(()=>document.querySelector('#hasilResult')?.hidden===false);
    assert.equal(await page.locator('#hasilInputTable tbody img').count(),0,'Input text must be escaped');
    assert.match(await page.locator('#hasilInputTable tbody').innerText(),/000123/);
    assert.match(await page.locator('[data-hasil-percent="compare_all"]').innerText(),/33,33%/);
    assert.equal(await page.evaluate(()=>Object.values(Chart.instances).filter(c=>c.config.type==='doughnut').length),2);
    await page.selectOption('#hasilJenis','adjustment');
    await page.waitForFunction(()=>document.querySelector('[data-hasil-percent="compare_all"]').textContent.includes('66,67%'));
    assert.match(await page.locator('#hasilMeta').innerText(),/Pembanding hasil awal #101/);
    assert.ok(await page.locator('.content-wrapper').evaluate(el=>el.getBoundingClientRect().x >= 250));
    await page.waitForFunction(()=>Object.values(Chart.instances).every(chart=>!chart.animating));
    await page.screenshot({path:path.join(output,'adjustment-desktop.png')});
    await page.setViewportSize({width:390,height:844});
    await page.reload();
    await page.waitForFunction(()=>document.querySelector('#hasilResult')?.hidden===false && Object.values(Chart.instances).every(chart=>!chart.animating));
    assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth <= innerWidth), 'Mobile page must fit viewport; input table scrolls within its container');
    await page.screenshot({path:path.join(output,'adjustment-mobile.png')});
    await page.goto(base+'/admin/stockopname/monitoring');
    await page.waitForFunction(()=>document.querySelector('#hasilResult')?.hidden===false);
    assert.equal(await page.locator('#btnSimpanHasilOpname').count(),1);
    assert.match(await page.locator('#btnSimpanHasilOpname').evaluate(el=>el.previousElementSibling.textContent),/Data Opname/);
    assert.deepEqual(errors,[]);
    console.log('PASS: Real PHP pages, source switching, two doughnut charts, DataTables escaped data, save button position, desktop/mobile rendering, no JS errors.');
    console.log('Screenshots: '+output);
} finally {
    await browser.close();
    fs.rmSync(session.file,{force:true});
}
