import Alpine from 'alpinejs'
import {loading} from './loading'
import {openTrade,refreshContent} from './navigation'

const money = n=>Number(n||0).toLocaleString('id-ID',{maximumFractionDigits:3})
const labels={qty:'Jumlah',price:'Harga',code:'Kode',number:'Kode',time:'Tanggal',operator:'Kasir',name:'Nama',amount:'Nominal',status:'Status',method:'Pembayaran',reference:'Referensi',note:'Keterangan',remaining:'Sisa',paid:'Bayar',discount:'Diskon',donation:'Donasi',change:'Kembali',due:'Jatuh tempo',date:'Tanggal',in:'Masuk',out:'Keluar',label:'Keterangan',supplierName:'Supplier',address:'Tujuan',count:'Item',quantity:'Qty',ordinary:'Pembeli biasa',voucher:'Pembeli voucher',visitors:'Pengunjung',ratio:'Kinerja',settled:'Sudah bayar'}
const columns={saldo:'time amount operator status',lain:'time label in out',bank:'time label number in out operator',brankas:'time label number in out',struk:'number amount discount paid donation change time operator method',pembelian:'number amount discount paid time operator supplierName status',supplier:'supplierName name reference time due amount remaining',piutang:'time name number amount settled remaining note',tagihan:'name time due amount remaining',kinerja:'date ordinary voucher visitors ratio',ongkir:'reference amount method operator name address',hold:'number time name operator amount status',cart:'code name qty price amount operator',opname:'number time operator status note',po:'number time note operator count quantity status',retur:'reference time note operator quantity amount status','retur-beli':'reference time note operator quantity amount status',request:'number time operator quantity status',transfer:'number reference time operator quantity status'}
Alpine.data('trade',cfg=>({
 ...cfg, labels,fmt:money,dirty:false,busy:false,error:'',message:'',query:'',limit:10,page:1,sort:'',ascending:true,
 token:crypto.randomUUID(),form:{},paidText:'0',items:[],memberSearch:'',draft:{},scan:'',paste:'',detail:null,chosen:null,action:'',copy:false,layout:cfg.paper||'80',picker:'',methodFilter:'',tab:'order',hide:[],days:9,lead:1,safety:0,max:50,empty:true,
 init(){
 this.form={method:'Cash',account:'Kasir',direction:'Masuk',target:'warehouse',date:this.date,discount:0,paid:0,donation:0,ordinary:0,voucher:0,visitors:0,amount:0,taxDisplay:false}
 this.message=sessionStorage.getItem('trade-success')||'';sessionStorage.removeItem('trade-success')
 if(this.message)setTimeout(()=>this.message='',5000)
 if(this.kind==='kasir'&&this.area==='transaksi'){
 let hold=this.sources[0]
 if(this.cartItems.length&&hold){this.error='Selesaikan keranjang aktif sebelum mengambil transaksi hold.';hold=null}
 if(!hold){for(const r of this.cartItems)this.add(r.id,r.qty);this.dirty=false}
 this.$watch('items',()=>this.queueCart())
 if(hold){Object.assign(this.form,{parent:hold.id,name:hold.name,member:hold.member,discount:hold.discount||0,note:hold.note,promo:hold.promo});for(const row of hold.lines.filter(l=>!l.bonus)){this.add(row.product,row.qty)}}
 if(hold)this.memberSearch=this.person?.code||''
 this.$nextTick(()=>this.$refs.scan?.focus())
 }
 if(this.kind==='struk'){
 this.detail=this.rows.find(r=>r.id==new URLSearchParams(location.search).get('nota'))||this.rows[0]
 }
 this.$watch('query',()=>this.page=1)
 this.$watch('methodFilter',()=>this.page=1)
 this.$watch('limit',()=>this.page=1)
 },
 wallet:null,
 async identify(){
 if(!this.form.code||this.busy)return
 this.busy=true;this.error='';this.wallet=null
 const finish=loading()
 try{
 const id=this.form.code
 const res=await fetch('/kartu-kasir',{method:'POST',headers:{Accept:'application/json','Content-Type':'application/json','X-CSRF-TOKEN':this.csrf},body:JSON.stringify({code:id})})
 const json=await res.json()
 if(id!==this.form.code)return
 if(!res.ok){this.error=Object.values(json.errors||{}).flat().join(' ')||'Kartu belum dapat diperiksa.';return}
 if(this.form.member&&this.form.member!=json.id){this.error='Pemilik kartu berbeda dari member yang dipilih.';return}
 this.memberSearch=json.member;this.form.member=json.id;this.form.method='RFID';this.wallet=json;this.form.pin=''
 }catch{this.error='Gagal memeriksa kartu. Coba kembali.'}finally{finish();this.busy=false}
 },
 cartTimer:null,cartWrite:null,cartConflict:false,
 destroy(){clearTimeout(this.cartTimer)},
 queueCart(){
 clearTimeout(this.cartTimer)
 if(!this.shift||this.form.parent||this.busy||this.cartConflict)return
 this.cartTimer=setTimeout(()=>this.saveCart(),350)
 },
 async saveCart(){
 if(this.cartWrite)await this.cartWrite
 if(this.cartConflict||this.busy||this.items.some(r=>!(r.qty>0)))return
 this.cartWrite=this.cartRequest({shift:this.shift,revision:this.cartRevision,items:this.items.map(({id,qty})=>({id,qty}))})
 await this.cartWrite
 this.cartWrite=null
 },
 async cartRequest(payload){
 try{
 const res=await fetch('/keranjang',{method:'POST',headers:{Accept:'application/json','Content-Type':'application/json','X-CSRF-TOKEN':this.csrf},body:JSON.stringify(payload)})
 const json=await res.json()
 if(!res.ok){this.error=Object.values(json.errors||{}).flat().join(' ')||'Keranjang gagal disinkronkan.';this.cartConflict=true;return}
 this.cartRevision=json.revision
 return true
 }catch{this.error='Keranjang belum tersimpan. Periksa koneksi.'}
 },
 async removeCart(r){
 const reason=prompt('Alasan menghapus '+r.name+' dari keranjang '+r.operator)
 if(reason?.trim()&&await this.cartRequest({shift:r.shift,revision:r.revision,remove:r.id,reason,items:[]}))await refreshContent()
 },
 can(a){return this.rights.includes(a)},
 get isReport(){return this.area==='laporan'&&this.kind!=='struk'},
 get fields(){return this.isReport?Object.keys(this.rows[0]||{}):(columns[this.kind]||'number time operator name note status').split(' ')},
 get visibleFields(){return this.fields.filter(k=>!this.hide.includes(k))},
 value(r,k){
 if(k==='count')return r.lines?.length
 if(k==='quantity')return r.lines?.reduce((s,l)=>s+l.qty,0)
 if(k==='ratio')return r.visitors?money((+r.ordinary + +r.voucher)*100/r.visitors)+'%':'—'
 if(k==='settled')return r.amount-r.remaining
 if(k==='supplierName')return r.supplierName||r.name
 return r[k]??'—'
 },
 show(r,k){const v=this.value(r,k);return typeof v==='number'?money(v):v},
 get filtered(){
 const q=this.query.trim().toLowerCase()
 const rows=this.rows.filter(r=>(!this.methodFilter||r.method===this.methodFilter)&&(!q||this.fields.some(k=>String(this.value(r,k)).toLowerCase().includes(q))||r.lines?.some(l=>l.name.toLowerCase().includes(q))))
 if(this.sort)rows.sort((a,b)=>String(this.value(a,this.sort)).localeCompare(String(this.value(b,this.sort)),'id',{numeric:true})*(this.ascending?1:-1))
 return rows
 },
 get pages(){return Math.max(1,Math.ceil(this.filtered.length/this.limit))},
 get visible(){return this.filtered.slice((this.page-1)*this.limit,this.page*this.limit)},
 get person(){return this.options.member?.find(m=>m.id==this.form.member)},
 get origin(){return this.sources.find(d=>d.id==this.form.parent)},
 get product(){return this.products.find(p=>p.id==this.draft.id)},
 get invoice(){
 let before=0,net=0,tax=0
 const lines=this.items.map(r=>{
 const base=r.checked===false?0:Math.round(r.qty*r.price)
 const cut=r.checked===false?0:this.kind==='kasir'?(this.person?Math.round(base*Math.max(r.discount||0,this.person.discount||0)/100):0):+r.cut||0
 before+=base;net+=base-cut
 return {...r,base,cut}
 })
 let rest=+this.form.discount||0,left=net
 for(const r of lines){
 const amount=r.base-r.cut
 const share=this.kind==='kasir'&&left?Math.round(rest*amount/left):0
 rest-=share;left-=amount
 r.vat=Math.round((amount-share)*(+r.tax||0)/100);tax+=r.vat;r.total=amount-share+r.vat
 }
 return {lines,before,net,tax,total:net+tax-(+this.form.discount||0)}
 },
 get change(){return this.form.paid-this.invoice.total-this.form.donation},
 get isSale(){return this.area==='transaksi'&&this.kind==='kasir'},
 add(id,qty=1,extra={}){
 const p=this.products.find(o=>o.id==id)
 if(!p){this.error='Barang tidak ditemukan atau sudah tidak aktif.';return}
 const found=this.items.find(r=>r.id===p.id&&(this.kind!=='opname'||r.balance==extra.balance))
 if(found&&this.isSale)found.qty=+(+found.qty+Number(qty)).toFixed(3)
 else if(found)Object.assign(found,{qty:+qty,...extra})
 else this.items.push({...p,price:this.isSale?p.price:p.cost,sell:p.price,qty:+qty,cut:0,tax:this.isSale?p.tax||0:0,...extra})
 this.dirty=true
 },
 scanProduct(){
 const p=this.products.find(r=>r.code===this.scan.trim())
 if(!p){this.picker=this.scan;this.$refs.find.showModal();return}
 this.add(p.id);this.scan='';this.$refs.scan.focus()
 },
 selectProduct(){const p=this.product;if(p)this.draft={id:p.id,price:p.cost,sell:p.price,cut:0,tax:0,qty:1}},
 addDraft(){
 if(!this.product)return
 const {id,qty,...extra}=this.draft
 if(this.kind==='opname'){
 const lot=this.lots.find(l=>l.id==extra.balance)
 if(!lot){this.error='Pilih lot';return}
 extra.lot=lot.lot
 extra.expected=Number(lot[this.form.target])
 }
 this.add(id,qty,extra);this.draft={}
 },
 loadOrder(){
 this.items=[]
 if(this.origin)for(const l of this.origin.lines){if(l.qty>l.processed)this.add(l.product,+(l.qty-l.processed).toFixed(3),{price:l.price})}
 },
 bulk(){
 const rows=this.paste.trim().split(/\r?\n/).map(l=>l.split('\t'))
 if(rows.length>2000||rows.some(([code,n])=>!this.products.some(p=>p.code===code)||!(Number(n)>0))){this.error='Periksa kode dan qty. Gunakan maksimal 2.000 baris.';return}
 for(const [code,n] of rows)this.add(this.products.find(p=>p.code===code).id,+n)
 this.paste=''
 },
 suggest(all=false){
 const count=(Date.parse(this.filter.to)-Date.parse(this.filter.from))/86400000+1
 if(!(count>0))return
 let sold=0,empty=0
 for(const p of [...this.products].sort((a,b)=>b.sold-a.sold)){
 if(p.tracked!=='Stok'||(this.form.supplier&&p.supplier!=this.form.supplier))continue
 let n=Math.max(0,Math.ceil(p.sold/count*(+this.days + +this.lead + +this.safety)-p.stock))
 if(all){this.add(p.id,1,{checked:false});continue}
 if(p.sold>0&&sold<this.max){sold++}
 else if(this.empty&&!p.stock&&!p.sold&&empty<this.max){empty++}
 else continue
 this.add(p.id,n,{suggested:n,checked:n>0})
 }
 },
 filterPage(){
 if(!this.filter.from||!this.filter.to||this.filter.from>this.filter.to){this.error='Periksa rentang tanggal.';return}
 if(this.items.length&&!confirm('Muat ulang periode dan kosongkan draf?'))return
 this.dirty=false
 openTrade(location.pathname+'?'+new URLSearchParams(this.filter))
 },
 review(r,type='detail'){
 this.detail=r;this.action=type;this.copy=true;this.error=''
 if(type==='pay'){this.form.amount=r.remaining;this.form.account='Kasir'}
 if(type==='cancel')this.form.note=''
 this.$refs.document.showModal()
 },
 async submit(op='save'){
 if(this.busy)return
 this.error=''
 const payload={...this.form,token:this.token,op,items:this.items.filter(i=>i.checked!==false).map(({id,qty,price,sell,tax,cut,balance,expected})=>({id,qty,price,sell,tax,cut,balance,expected}))}
 if(['pay','cancel','approve','restock'].includes(op))payload.parent=this.detail.id
 if(this.isSale){
 payload.expected=this.invoice.total
 if(op==='save'&&this.form.method==='RFID'&&(!this.wallet||this.wallet.id!=this.form.member)){this.error='Cek ID kartu terlebih dahulu.';return}
 if(this.form.method!=='RFID'||op==='hold'){delete payload.pin;delete payload.code}
}
 if(this.isSale&&op==='save'&&!confirm('Selesaikan '+payload.method+' · Rp '+money(payload.expected)+'?'))return
 if(['approve','cancel','restock','pay','close'].includes(op)&&!confirm('Konfirmasi tindakan ini?'))return
 const done=loading();this.busy=true
 clearTimeout(this.cartTimer)
 if(this.cartWrite)await this.cartWrite
 if(this.isSale)payload.cartRevision=this.cartRevision
 try{
 const res=await fetch(location.pathname,{method:'POST',headers:{Accept:'application/json','Content-Type':'application/json','X-CSRF-TOKEN':this.csrf},body:JSON.stringify(payload)})
 if([401,419].includes(res.status)){this.dirty=false;location.assign('/login');return}
 const reply=await res.json()
 if(!res.ok){this.error=Object.values(reply.errors||{}).flat().join(' ')||(res.status===403?'Akses ditolak':'Data tidak dapat disimpan. Periksa isian.');return}
 this.dirty=false;this.paste='';this.$refs.document?.close()
 sessionStorage.setItem('trade-success','Tersimpan · '+reply.number)
 if(this.isSale&&op==='save'){
 this.detail=reply.receipt
 this.action='print'
 this.returnAfterReceipt=true
 this.$refs.document.showModal()
 }else if(this.isSale)await openTrade('/transaksi/hold')
 else await refreshContent()
 }catch{this.error='Koneksi gagal. Periksa riwayat sebelum mengulangi.'}
 finally{this.form.pin='';this.busy=false;done();if(this.error&&!this.$refs.document?.open)window.scrollTo(0,0)}
 },
 async exportTable(format){
 if(format==='print'){this.printing=true;await this.$nextTick();window.print();this.printing=false;return}
 const done=loading()
 try{
 const {default:x}=await import('xlsx-js-style')
 const data=[this.visibleFields.map(k=>this.labels[k]||k),...this.filtered.map(r=>this.visibleFields.map(k=>this.value(r,k)))].map(row=>row.map(v=>typeof v==='string'&&/^\s*[=@+\-]/.test(v)?"'"+v:v))
 const book=x.utils.book_new()
 x.utils.book_append_sheet(book,x.utils.aoa_to_sheet(data),'Data')
 x.writeFile(book,this.kind+'.'+format)
 }finally{done()}
 },
 printing:false,
 printDoc(){document.body.classList.add('print-trade');window.print();document.body.classList.remove('print-trade')},
 returnAfterReceipt:false,
 printSaleReceipt(){
 try{this.printDoc()}finally{this.$refs.document.close()}
 },
 receiptDialogClosed(){
 if(!this.returnAfterReceipt)return
 this.returnAfterReceipt=false
 this.action=''
 void openTrade('/transaksi/kasir')
 },
 updatePaid(event){
 const input=event.target
 const digitsBeforeCursor=input.value.slice(0,input.selectionStart).replace(/[^\d]/g,'').length
 const value=input.value.replace(/[^\d]/g,'')
 this.form.paid=Number(value)||0
 this.paidText=value?Number(value).toLocaleString('en-US'):''
 input.value=this.paidText
 let cursor=0,digits=0
 while(cursor<this.paidText.length&&digits<digitsBeforeCursor){
 if(/\d/.test(this.paidText[cursor]))digits++
 cursor++
 }
 input.setSelectionRange(cursor,cursor)
 },
 formatPaid(){this.paidText=Number(this.form.paid||0).toLocaleString('en-US')}
}))
