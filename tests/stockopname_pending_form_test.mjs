// Execute the actual pending view script with a small DOM double.
import assert from 'node:assert/strict';
import fs from 'node:fs';
import vm from 'node:vm';
const view = fs.readFileSync(new URL('../application/views/content/admin/stockopname_barang_pending.php', import.meta.url), 'utf8');
const masters = [
    {id:1,nama_barang:'Produk A',kode_barang:'MASTER',no_lot:'MASTER-LOT',expired_date:'2028-01-01',dimensi:10,qty:100},
    {id:2,nama_barang:'Produk A',kode_barang:'OTHER',no_lot:'OTHER-LOT',expired_date:'2029-01-01',dimensi:20,qty:100}
];
const pending = {id:9,kd_do:'F1',nama_barang:'produk a*',master_nama_barang:'Produk A',kode_barang:'SOURCE',no_lot:'SOURCE-LOT',expired_date:'2028-01-01',qty:12,qty_pcs:2,qty_box:1,master_id:1};
const nodes = new Map(); const events = new Map(); const listRequests = [];
function wrap(selector) {
    if (typeof selector === 'object') return selector;
    if (!nodes.has(selector)) {
        const node = {
            length:1, value:'', options:[], markup:'', attrs:{},
            val(value) { if (!arguments.length) return this.value; this.value=value; return this; },
            html(value) {
                if (!arguments.length) return this.markup;
                this.markup=value;
                this.options=[...String(value).matchAll(/<option value="([^"]*)"/g)].map(m=>({value:m[1]}));
                if (this.options.length) this.value=this.options[0].value;
                return this;
            },
            text(){return this;}, prop(){return this;}, trigger(){return this;}, toggle(value){this.visible=value;return this;},
            data(key){return this.attrs[key];},
            append(){return this;},
            on(event, delegate, handler){events.set(selector+' '+event+' '+(handler?delegate:''),handler||delegate);return this;},
            filter(fn){const matches=this.options.filter(option=>fn.call(option));return {first(){return {length:matches.length,val(){return matches[0]?.value;}};}};}
        };
        node[0]={reset(){}}; nodes.set(selector,node);
    }
    return nodes.get(selector);
}
wrap.fn={}; wrap.trim=value=>String(value||'').trim();
wrap.getJSON=(url,data,callback)=>{listRequests.push({...data});callback({status:true,data:{rows:[pending],summary:{},pagination:{page:1,total_rows:1,total_pages:1}}});return {fail(){return this;}};};
wrap('#kodeBarang option').options=[{value:'Produk A'}];
const script=view.match(/<script>([\s\S]*?)<\/script>/)[1].replace(/<\?=[\s\S]*?\?>/g,php=>php.includes('json_encode')?JSON.stringify(masters):'test-url');
const context=vm.createContext({$:wrap,URLSearchParams,alert(){},window:{location:{search:''},scrollTo(){},addEventListener(event,fn){fn();}}});
new vm.Script(script).runInContext(context);
const edit=events.get('#barangPendingRows click .btn-edit-pending');
edit.call({data(){return pending.id;}});
assert.equal(wrap('#kodeBarang').val(),'Produk A');
assert.equal(wrap('#expiredDate').val(),1);
assert.equal(wrap('#pendingCodeInfo').val(),'SOURCE');
assert.equal(wrap('#noLot').val(),'SOURCE-LOT');
assert.equal(wrap('#qty').val(),12);
assert.equal(wrap('#namaBarang').val(),'produk a*');
assert.match(wrap('#expiredDate').markup,/2028-01-01/);
assert.doesNotMatch(wrap('#expiredDate').markup,/MASTER-LOT|OTHER-LOT/);
wrap('#expiredDate').val(2);
events.get('#expiredDate change ')();
assert.equal(wrap('#pendingExpiredValue').val(),'2029-01-01');
assert.equal(wrap('#qty').val(),12);
assert.equal(wrap('#pendingCodeInfo').val(),'SOURCE');
assert.equal(wrap('#noLot').val(),'SOURCE-LOT');
assert.equal(wrap('#pendingUnmatchedWarning').visible,false);
console.log('PASS: Form memilih nama + expired, mempertahankan qty tanpa konversi dimensi, dan mempertahankan kode/lot sumber saat edit');

wrap('#searchPending').val('Produk');
wrap('#filterStatusPending').val('unmatched');
events.get('#filterStatusPending change ')();
assert.equal(listRequests.at(-1).status, 'unmatched');
assert.equal(listRequests.at(-1).keyword, 'Produk');
assert.equal(listRequests.at(-1).page, 1);
wrap('#filterStatusPending').val('');
events.get('#filterStatusPending change ')();
assert.equal(listRequests.at(-1).status, '');
console.log('PASS: Perubahan filter status mempertahankan pencarian dan kembali ke halaman pertama');
