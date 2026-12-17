// Runs the request form's actual view JavaScript against a small DOM/event double.
import assert from 'node:assert/strict';
import fs from 'node:fs';
import vm from 'node:vm';
const view=fs.readFileSync(new URL('../application/views/content/admin/stockopname_input_mobile.php',import.meta.url),'utf8');
const elements=new Map(), pending=[];
function wrap(target) {
    if (typeof target==='object') return target;
    if (!elements.has(target)) elements.set(target,{
        value:'',options:[],props:{},attrs:{},events:{},visible:true,data:[],
        val(value) {if(!arguments.length)return this.value;this.value=value;return this;},
        empty(){this.options=[];this.value='';return this;},
        append(option){this.options.push(option);if(option.selected)this.value=option.value;return this;},
        prop(key,value){if(arguments.length===1)return this.props[key];this.props[key]=value;return this;},
        attr(key,value){if(arguments.length===1)return this.attrs[key];this.attrs[key]=value;return this;},
        hide(){this.visible=false;return this;},toggle(value){this.visible=value;return this;},
        on(name,fn){this.events[name]=fn;return this;},
        trigger(name){if(this.events[name])this.events[name].call(this);return this;},
        select2(){return this.data;},
        find(){return this.options.find(option=>option.value===this.value)||wrap('#emptyOption');}
    });
    return elements.get(target);
}
wrap.each=(rows,fn)=>(rows||[]).forEach((row,i)=>fn(i,row));
wrap.trim=value=>String(value??'').trim();
wrap.ajax=options=>pending.push(options);
const context=vm.createContext({
    $:wrap,inputMode:'request',selectedDimensi:0,
    updateDimensiView(){},updateQtyTotal(){},toast(){},
    Option:class {
        constructor(text,value,defaultSelected,selected){this.text=text;this.value=value;this.selected=selected;this.attrs={};}
        attr(key,value){if(arguments.length===1)return this.attrs[key];this.attrs[key]=value;return this;}
    }
});
const helpers=view.slice(view.indexOf('    function requestExpiredStorageValue()'),view.indexOf('    function fillManualExpiredOptions('));
const events=view.slice(view.indexOf('    var requestDefaultDimensi ='),view.indexOf("    $('#manualBarang').on('change'"));
vm.runInContext((helpers+'\n'+events).replace(/<\?[\s\S]*?\?>/g,'test-endpoint'),context);
const barang=wrap('#requestBarang'), dates=wrap('#requestExpired'), input=wrap('#requestExpiredView');
barang.value='MN|A';barang.data=[{dimensi:24}];barang.trigger('change');
assert.equal(dates.props.disabled,true);
assert.equal(wrap('#btnSaveOpname').props.disabled,true);
pending[0].success({status:true,data:[{expired_date:'2028-01-01',dimensi:24},{expired_date:'2028-01-01',dimensi:24},{expired_date:'2028-02-01',dimensi:18}]});
assert.deepEqual(dates.options.map(option=>option.value),['','2028-01-01','2028-02-01','__new__']);
console.log('PASS: Dropdown menghapus duplikat dan menyediakan Input tanggal baru');
dates.val('2028-02-01').trigger('change');
assert.equal(input.val(),'01/02/2028');assert.equal(context.selectedDimensi,18);
assert.equal(wrap('#requestNewExpiredGroup').visible,false);
assert.equal(wrap('#btnSaveOpname').props.disabled,false);
console.log('PASS: Pilihan tanggal master menyiapkan nilai form dan dimensi yang sesuai');
dates.val('__new__').trigger('change');
assert.equal(wrap('#requestNewExpiredGroup').visible,true);assert.equal(input.val(),'');
assert.equal(wrap('#btnSaveOpname').props.disabled,true);
input.val('15032029').trigger('input');
assert.equal(input.val(),'15/03/2029');assert.equal(context.requestExpiredStorageValue(),'2029-03-15');
assert.equal(wrap('#btnSaveOpname').props.disabled,false);assert.equal(context.selectedDimensi,24);
console.log('PASS: Tanggal baru dapat diisi dan mengaktifkan tombol simpan');
barang.val('MN|B').trigger('change');
assert.equal(input.val(),'');assert.equal(wrap('#requestNewExpiredGroup').visible,false);
assert.equal(wrap('#btnSaveOpname').props.disabled,true);
barang.val('MN|C').trigger('change');
pending[1].success({status:true,data:[{expired_date:'2030-01-01',dimensi:1}]});
assert.equal(dates.props.disabled,true);
pending[2].success({status:true,data:[{expired_date:'2031-01-01',dimensi:2}]});
assert.deepEqual(dates.options.map(option=>option.value),['','2031-01-01','__new__']);
console.log('PASS: Mengganti barang mengosongkan tanggal dan mengabaikan respons lama');
barang.val('MN|D').trigger('change');pending[3].error();
assert.equal(dates.props.disabled,false);assert.deepEqual(dates.options.map(option=>option.value),['','__new__']);
console.log('PASS: Tanggal baru tetap tersedia saat pemuatan opsi gagal');
assert.ok(!view.includes('id="requestNoLot"'));
console.log('PASS: Form tidak meminta nomor lot');
