import assert from 'node:assert/strict';
import fs from 'node:fs';
import vm from 'node:vm';

const read = path => fs.readFileSync(new URL('../' + path, import.meta.url), 'utf8');
const manifest = JSON.parse(read('app.webmanifest'));
assert.equal(manifest.display, 'standalone');
for (const base of ['https://example.test/stockopname/', 'https://example.test/', 'https://example.test/apps/stok/']) {
  for (const value of [manifest.id, manifest.start_url, manifest.scope]) {
    assert.equal(new URL(value, base).href, base);
  }
  for (const icon of manifest.icons) assert.ok(new URL(icon.src, base).href.startsWith(base));
}
for (const icon of manifest.icons) {
  const png = fs.readFileSync(new URL('../' + icon.src, import.meta.url));
  assert.equal(icon.sizes, `${png.readUInt32BE(16)}x${png.readUInt32BE(20)}`);
}

const scope = 'https://example.test/apps/stok/';
const handlers = {}, entries = new Map(), deleted = [];
const prefix = 'stockopname-pwa-' + encodeURIComponent(scope) + '-';
const offline = new Response('offline');
let networkFails = false;
const fetched = [];
const cache = {
  async addAll(urls) { for (const url of urls) entries.set(url, offline); },
  async match(request) { return entries.get(typeof request === 'string' ? request : request.url); }
};
vm.runInNewContext(read('sw.js'), {
  URL, Response,
  self: {
    registration: {scope}, location: {origin: new URL(scope).origin},
    clients: {async claim() {}}, addEventListener(name, fn) { handlers[name] = fn; }
  },
  caches: {
    async open() { return cache; },
    async keys() { return [prefix + 'v0', prefix + 'v1', 'another-app-cache']; },
    async delete(name) { deleted.push(name); }
  },
  async fetch(request) {
    fetched.push(request.url);
    if (networkFails) throw new Error('offline');
    return new Response('live stock');
  }
});
async function lifecycle(name) {
  let work;
  handlers[name]({waitUntil(promise) { work = promise; }});
  await work;
}
await lifecycle('install');
assert.equal(entries.size, 3);
assert.ok(entries.has(scope + 'offline.html'));
await lifecycle('activate');
assert.deepEqual(deleted, [prefix + 'v0']);
function request(path, method = 'GET', mode = 'cors') {
  let intercepted;
  handlers.fetch({request: {url: new URL(path, scope).href, method, mode}, respondWith(promise) {intercepted = promise;}});
  return intercepted;
}
assert.equal(await (await request('admin/stockopname', 'GET', 'navigate')).text(), 'live stock');
assert.equal(entries.size, 3, 'Authenticated pages must not enter the cache');
assert.equal(request('save', 'POST'), undefined);
assert.equal(request('admin/stockopname/list'), undefined);
assert.equal(request('uploads/private.csv'), undefined);
assert.equal(request('https://other.test/', 'GET', 'navigate'), undefined);
assert.equal(request('/another-app/', 'GET', 'navigate'), undefined);
networkFails = true;
assert.equal(await (await request('admin/stockopname', 'GET', 'navigate')).text(), 'offline');
assert.equal(await request('assets/images/app-icon-192.png'), offline);
entries.clear();
assert.equal((await request('admin/stockopname', 'GET', 'navigate')).status, 503);

function installer({secure = true, installed = false, ios = false} = {}) {
  const events = {}, docEvents = {}, alerts = [], registrations = [];
  const button = {hidden: true, style: {}}, label = {}, device = {style: {}};
  vm.runInNewContext(read('assets/js/install-app.js'), {
    URL, console, location: {origin: new URL(scope).origin}, alert: value => alerts.push(value),
    navigator: {
      userAgent: ios ? 'iPhone' : 'Chrome', standalone: installed,
      serviceWorker: {register(url, options) {registrations.push({url, options}); return Promise.resolve({});}}
    },
    window: {isSecureContext: secure, matchMedia: () => ({matches: installed}), addEventListener(name, fn) {events[name] = fn;}},
    document: {
      readyState: 'complete', querySelector: () => ({href: scope + 'app.webmanifest'}),
      querySelectorAll: selector => selector === '[data-install-app]' ? [button] : selector === '[data-install-label]' ? [label] : [device],
      addEventListener(name, fn) {docEvents[name] = fn;}
    }
  });
  return {button, label, device, events, alerts, registrations, click: () => docEvents.click({target: {closest: () => button}, preventDefault() {}})};
}
let app = installer();
assert.equal(app.button.hidden, false);
assert.equal(app.registrations[0].url, scope + 'sw.js');
assert.equal(app.registrations[0].options.scope, scope);
let prompts = 0;
app.events.beforeinstallprompt({preventDefault() {}, async prompt() {prompts++;}, userChoice: Promise.resolve({outcome: 'dismissed'})});
await app.click();
assert.equal(prompts, 1);
assert.equal(app.button.hidden, false, 'Dismissing the prompt must allow manual install guidance');
await app.click();
assert.equal(app.alerts.length, 1);
app.events.appinstalled();
assert.equal(app.button.hidden, true);
assert.equal(installer({installed: true}).button.hidden, true);
app = installer({secure: false});
assert.equal(app.registrations.length, 0);
await app.click();
assert.match(app.alerts[0], /HTTPS/);
app = installer({ios: true});
await app.click();
assert.match(app.alerts[0], /Bagikan/);
console.log('PASS: manifest paths/icons, scoped cache lifecycle, offline navigation, network-only transactions, installation and device guidance');
