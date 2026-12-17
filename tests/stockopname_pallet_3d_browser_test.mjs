// Real WebGL rendering of the actual PHP partial, isolated from login/database data.
// Run with the bundled Node runtime (playwright) or a local Playwright installation.
import assert from 'node:assert/strict';
import fs from 'node:fs';
import http from 'node:http';
import path from 'node:path';
import os from 'node:os';
import { createRequire } from 'node:module';
import { spawnSync } from 'node:child_process';
import { fileURLToPath } from 'node:url';
let playwright;
try { playwright = createRequire(import.meta.url)('playwright'); }
catch { playwright = createRequire(process.execPath)('playwright'); }
const root = fileURLToPath(new URL('../', import.meta.url));
const php = process.env.PHP_BIN || 'C:/xampp/php/php.exe';
const liveUrl = process.env.PALLET_LIVE_URL;
const assetBase = liveUrl ? new URL(liveUrl).pathname : '/';
const partial = path.join(root, 'application/views/content/admin/stockopname_pallet_3d.php').replaceAll('\\', '/');
const render = spawnSync(php, ['-r', `define('BASEPATH', '.'); function base_url($path) { return getenv('PALLET_ASSET_BASE') . $path; } include '${partial}';`], { encoding: 'utf8', env: { ...process.env, PALLET_ASSET_BASE: assetBase } });
assert.equal(render.status, 0, render.stderr);
const html = '<!doctype html><meta name="viewport" content="width=device-width,initial-scale=1"><link rel="icon" href="data:,"><style>body{margin:24px;font-family:Arial;background:#f5f7fb}*{box-sizing:border-box}[hidden]{display:none!important}</style>' + render.stdout;
const server = http.createServer((req, res) => {
    if (req.url === '/') {
        res.setHeader('Content-Type', 'text/html; charset=utf-8');
        res.end(html);
        return;
    }
    const target = path.resolve(root, '.' + decodeURIComponent(req.url.split('?')[0]));
    if (!target.startsWith(path.join(root, 'assets') + path.sep) || !fs.existsSync(target)) { res.writeHead(404); res.end(); return; }
    res.setHeader('Content-Type', target.endsWith('.css') ? 'text/css' : 'text/javascript');
    res.end(fs.readFileSync(target));
});
await new Promise(resolve => server.listen(0, '127.0.0.1', resolve));
const browser = await playwright.chromium.launch({ channel: 'chrome', headless: true, args: ['--enable-unsafe-swiftshader'] });
const output = fs.mkdtempSync(path.join(os.tmpdir(), 'stockopname-pallet-3d-'));
try {
    const page = await browser.newPage({ viewport: { width: 1280, height: 850 } });
    const errors = [];
    page.on('pageerror', e => errors.push(e.message));
    page.on('console', m => { if (m.type() === 'error') errors.push(m.text()); });
    const url = liveUrl ? new URL('__pallet_browser_test__', liveUrl).href : `http://127.0.0.1:${server.address().port}/`;
    if (liveUrl) await page.route(url, route => route.fulfill({ contentType: 'text/html', body: html }));
    await page.goto(url);
    await page.waitForFunction(() => document.querySelector('#soPallet')?.dataset.boxCount === '30' && document.querySelector('#soPalletStatus').hidden);
    const canvas = page.locator('canvas');
    assert.equal(await page.locator('#soPalletLayers').textContent(), '2');
    const initial = await canvas.screenshot();
    await page.screenshot({ path: path.join(output, 'desktop-30.png'), fullPage: true });
    await page.locator('#soPalletQuantity').fill('5');
    await page.waitForFunction(() => document.querySelector('#soPallet').dataset.boxCount === '5');
    assert.equal(await page.locator('#soPalletTotal').textContent(), '5');
    assert.equal(await page.locator('#soPalletLayers').textContent(), '1');
    assert.notDeepEqual(await canvas.screenshot(), initial, 'Quantity changes the actual rendered canvas');
    await page.screenshot({ path: path.join(output, 'desktop-5.png'), fullPage: true });
    const beforeDrag = await canvas.screenshot();
    const bounds = await canvas.boundingBox();
    await page.mouse.move(bounds.x + bounds.width / 2, bounds.y + bounds.height / 2);
    await page.mouse.down(); await page.mouse.move(bounds.x + bounds.width / 2 + 140, bounds.y + bounds.height / 2 + 50, { steps: 15 }); await page.mouse.up();
    assert.notDeepEqual(await canvas.screenshot(), beforeDrag, 'Drag rotates the rendered model');
    await canvas.focus(); await page.keyboard.press('ArrowRight');
    const beforeZoom = await canvas.screenshot(); await page.mouse.wheel(0, -250);
    assert.notDeepEqual(await canvas.screenshot(), beforeZoom, 'Wheel zoom changes the model');
    await page.locator('#soPalletRotate').click();
    assert.equal(await page.locator('#soPalletRotate').getAttribute('aria-pressed'), 'true');
    await page.locator('#soPalletReset').click();
    assert.equal(await page.locator('#soPalletRotate').getAttribute('aria-pressed'), 'false');
    for (const invalid of ['0', '501', '1.5', '']) {
        await page.locator('#soPalletQuantity').fill(invalid);
        assert.equal(await page.locator('#soPalletError').isVisible(), true);
        assert.equal(await page.locator('#soPallet').getAttribute('data-box-count'), '5');
    }
    await page.locator('[data-pallet-quantity="60"]').click();
    assert.equal(await page.locator('#soPalletTotal').textContent(), '60');
    await page.locator('#soPalletQuantity').fill('500');
    assert.equal(await page.locator('#soPalletLayers').textContent(), '34');
    await canvas.screenshot({ path: path.join(output, 'desktop-500.png') });
    await page.locator('[data-pallet-quantity="30"]').click();
    await page.setViewportSize({ width: 390, height: 844 });
    assert.equal(await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth), true, 'Mobile has no horizontal overflow');
    await page.screenshot({ path: path.join(output, 'mobile-30.png'), fullPage: true });
    await page.reload();
    await page.waitForFunction(() => document.querySelector('#soPallet')?.dataset.boxCount === '30');
    assert.deepEqual(errors, [], 'No browser errors');
    const unsupported = await browser.newPage();
    if (liveUrl) await unsupported.route(url, route => route.fulfill({ contentType: 'text/html', body: html }));
    await unsupported.addInitScript(() => {
        const original = HTMLCanvasElement.prototype.getContext;
        HTMLCanvasElement.prototype.getContext = function (type, ...args) { return type.startsWith('webgl') ? null : original.call(this, type, ...args); };
    });
    await unsupported.goto(url);
    await unsupported.waitForFunction(() => document.querySelector('#soPalletStatus')?.textContent.includes('tidak tersedia'));
    assert.equal(await unsupported.locator('#soPalletRotate').isDisabled(), true);
    console.log('PASS WebGL: default 30, live 5, exact layer summaries, drag, zoom, auto rotate, reset, validation, 500, mobile, reload and WebGL fallback');
    console.log('Screenshots: ' + output);
} finally { await browser.close(); await new Promise(resolve => server.close(resolve)); }
