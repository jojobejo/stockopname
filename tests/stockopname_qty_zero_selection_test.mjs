import assert from 'node:assert/strict';
import fs from 'node:fs';
import vm from 'node:vm';

// Execute the production selection code with a DOM double and deterministic API responses.
const nodes = new Map(), events = new Map(), prints = [], generations = [], deletions = [], creations = [];
let confirmDelete = false, rejectDelete = false;
const data = [
    {id:'1', kode_barang:'0001', nama_barang:'Barang <uji>', expired_date:'2028-01-01', no_lot:'A', qty:0, qr_ready:false},
    {id:'2', kode_barang:'0002', nama_barang:'Barang Dua', expired_date:'2028-01-02', no_lot:'B', qty:0, qr_ready:false},
    {id:'3', kode_barang:'0003', nama_barang:'Barang Tiga', expired_date:'2028-01-03', no_lot:'C', qty:0, qr_ready:false}
];
function element(selector) {
    const node = {
        selector, attrs:{}, props:{}, children:[], textValue:'', value:'', length:1,
        text(value) { if (!arguments.length) return this.textValue; this.textValue=value; return this; },
        attr(key,value) { if (arguments.length===1) return this.attrs[key]; this.attrs[key]=value; return this; },
        prop(key,value) { if (arguments.length===1) return this.props[key]; this.props[key]=value; return this; },
        val(value) { if (!arguments.length) return this.value; this.value=value; return this; },
        append(child) { this.children.push(child); return this; },
        empty() { this.children=[]; return this; },
        addClass() { return this; }, removeClass() { return this; }, remove() { return this; },
        modal(action) { this.modalAction=action; return this; },
        each() { return this; },
        on(event, delegate, handler) { events.set(selector+' '+event+' '+(handler?delegate:''), handler||delegate); return this; }
    };
    node[0] = {submit() { prints.push(Object.fromEntries(node.children.map(child=>[child.attrs.name,child.value]))); }};
    return node;
}
function $(selector) {
    if (typeof selector==='object') return selector;
    if (selector.startsWith('<')) return element(selector);
    if (!nodes.has(selector)) nodes.set(selector,element(selector));
    return nodes.get(selector);
}
$.getJSON = (url, query) => {
    const filtered=data.filter(row=>!query.q || (row.nama_barang+' '+row.kode_barang).includes(query.q));
    const pages=Math.max(1,Math.ceil(filtered.length/2)), page=Math.min(query.page,pages);
    const rows=filtered.slice((page-1)*2,page*2);
    const response = {status:true,data:{rows:structuredClone(rows),page,pages,total:data.length,filtered:filtered.length}};
    const request = {done(callback) {callback(response);return request;},fail(){return request;},always(callback){callback();return request;}};
    return request;
};
$.ajax = async ({url,data:posted}) => {
    if (url.endsWith('/delete')) {
        deletions.push({...posted});
        if (rejectDelete) return {status:false,message:'Item sudah dipakai'};
        data.splice(data.findIndex(row=>row.id===String(posted.id)),1);
        return {status:true,message:'Item dihapus',data:{id:posted.id}};
    }
    if (url.endsWith('/create')) {
        creations.push({...posted});
        const row={...posted,id:'4',qty:0,qr_ready:false};data.push(row);
        return {status:true,message:'Item ditambahkan',data:row};
    }
    generations.push({...posted});
    const row = data.find(row=>row.id===String(posted.id));
    row.qr_ready=true; row.qr_url='/qr/'+row.id+'.png';
    return {status:true,data:structuredClone(row)};
};
const config={base:'/zero/',token:'test-token',csrf:{name:'csrf_name',hash:'test-csrf'}};
const context = {window:{jQuery:$,stockQtyZeroQrConfig:config,confirm(){return confirmDelete;},addEventListener(event,callback){callback();}}};
vm.runInNewContext(fs.readFileSync(new URL('../assets/js/stockopname-qty-zero-qr.js',import.meta.url),'utf8'),context);
function fire(selector, event='click', delegate='', self={}) {
    const callback=events.get(selector+' '+event+' '+delegate);
    assert.equal(typeof callback,'function','Event registered: '+selector+' '+event);
    callback.call(self,{preventDefault(){}});
}
function count() {return nodes.get('.zero-selected-count').textValue;}
function check(id, checked=true) {
    const node=element('input'); node.checked=checked; node.attrs['data-id']=id;
    fire('#zeroQrRows','change','.zero-item-check',node);
}
assert.equal(count(),0);
check('1'); assert.equal(count(),1);
fire('#zeroNext'); check('3'); assert.equal(count(),2,'Selection persists across pagination');
nodes.get('#zeroSearch').value='Barang';
fire('#zeroSearchForm','submit'); assert.equal(count(),2,'Selection persists across search');
fire('#zeroGenerateSelected');
await new Promise(resolve=>setImmediate(resolve));
assert.deepEqual(generations.map(row=>row.id),['1','3'],'Generate uses only selected IDs');
assert(generations.every(row=>row.action_token==='test-token' && row.csrf_name==='test-csrf'));
const previewButton=element('button'); previewButton.attrs['data-id']='1'; previewButton.attrs['data-action']='preview';
fire('#zeroQrRows','click','.zero-row-action',previewButton);
assert.equal(nodes.get('#zeroPreviewName').textValue,'Barang <uji>','Preview name uses text');
assert.equal(nodes.get('#zeroPreviewExpired').textValue,'01/01/2028','Preview shows date in the standard QR footer');
assert.equal(nodes.get('#zeroPreviewImage').attrs.src,'/qr/1.png');
fire('#zeroSelectedModal','show.bs.modal');
assert.equal(nodes.get('#zeroSelectedRows').children.length,2,'Selected list includes both pages');
fire('#zeroPrintCards, #zeroModalPrintCards');
assert.equal(prints[0].print_mode,'cards');
assert.deepEqual(JSON.parse(prints[0].selected_ids),['1','3'],'Print contains checked rows only');
assert.equal(prints[0].action_token,'test-token'); assert.equal(prints[0].csrf_name,'test-csrf');
fire('#zeroPrintList, #zeroModalPrintList'); assert.equal(prints[1].print_mode,'list');
const remove=element('button');remove.attrs['data-id']='1';
fire('#zeroSelectedRows','click','.zero-remove',remove); assert.equal(count(),1,'Can remove a row from selected list');
fire('#zeroClearSelected'); assert.equal(count(),0);
fire('#zeroCheckPage','change','',{checked:true}); assert.equal(count(),2,'Header checkbox selects current page');
fire('#zeroNext'); fire('#zeroCheckPage','change','',{checked:true}); assert.equal(count(),3);
fire('#zeroCheckPage','change','',{checked:false}); assert.equal(count(),2,'Uncheck page preserves other-page selection');
fire('#zeroPrev');
const deleteButton=element('button');deleteButton.attrs['data-id']='1';deleteButton.attrs['data-action']='delete';
fire('#zeroQrRows','click','.zero-row-action',deleteButton);
assert.equal(deletions.length,0,'Cancel confirmation sends no delete request');
confirmDelete=true;
fire('#zeroQrRows','click','.zero-row-action',deleteButton);
await new Promise(resolve=>setImmediate(resolve));
assert.equal(deletions[0].id,'1');assert.equal(deletions[0].action_token,'test-token');
assert.equal(count(),1,'Deleting selected item removes its check');
assert.equal(nodes.get('#zeroPreviewImage').attrs.src,'','Deleting previewed item clears its QR');
rejectDelete=true;deleteButton.attrs['data-id']='2';
fire('#zeroQrRows','click','.zero-row-action',deleteButton);
await new Promise(resolve=>setImmediate(resolve));
assert.equal(count(),1,'Rejected deletion preserves selection');
assert.equal(nodes.get('#zeroQrMessage').textValue,'Item sudah dipakai');
const createForm=element('form');let resets=0;
createForm.reportValidity=()=>true;
createForm.serializeArray=()=>Object.entries({kode_barang:'0004',nama_barang:'Barang Baru',expired_date:'2028-01-04',no_lot:'0',dimensi:'12'}).map(([name,value])=>({name,value}));
createForm.reset=()=>{resets++;};
fire('#zeroCreateForm','submit','',createForm);
await new Promise(resolve=>setImmediate(resolve));
assert.equal(creations[0].kode_barang,'0004');assert.equal(creations[0].csrf_name,'test-csrf');
assert.equal(resets,1);assert.equal(nodes.get('#zeroCreateModal').modalAction,'hide');
assert.equal(nodes.get('#zeroSearch').value,'0004','New item is located after successful creation');
assert.equal(count(),1,'Create preserves unrelated print selections');
console.log('PASS: selection across pages/search, generate selected, list selected, card/list print, token, removal and check-page behavior');
console.log('PASS: create form, delete confirmation/cancel, cleanup of selection and preview, server rejection, and token payloads');
