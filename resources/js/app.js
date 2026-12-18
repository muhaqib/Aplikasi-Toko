import './dashboard'
import './trade'
import './operations'
import './settings'
import Alpine from 'alpinejs'
import { installNavigation, refreshContent } from './navigation'
import { loading, navigating } from './loading'
const columns={
 barang:'code name jenis sub supplier cost price margin stock box discount tax rack tenant status',
 jenis:'id name',supplier:'id name address phone',gudang:'code barang cost price stock created',member:'name address phone tipe discount tag balance',
 kasir:'name phone username role',aset:'code name jenis cost stock subtotal',catatan:'date name author',
 peringatan:'code name jenis supplier cost price stock discount tax status',tipe:'name discount rate',
 akses:'id name permission',tagihan:'id name',sub:'id name jenis',promo:'barang cost price amount created until minimum used cashier held code',
 lantai:'name groups',nfc:'code name balance created status hasPin',transfer:'id name'
}
const names={id:'ID',code:'Kode',name:'Nama',jenis:'Jenis',sub:'Sub Jenis',supplier:'Supplier',cost:'Beli',price:'Jual',margin:'Margin (%)',stock:'Stok',box:'Konversi dus',discount:'Member (%)',tax:'Pajak (%)',rack:'Rak',tenant:'Tenant',status:'Status',address:'Alamat',phone:'No.HP',barang:'Barang',created:'Tgl.Stok',tipe:'Tipe',tag:'ID RFID',username:'Username',role:'Level',subtotal:'Sub Total',date:'Tanggal',author:'User',rate:'Konversi Poin (Rp.)',permission:'Permission',amount:'Jumlah',until:'Sampai',minimum:'Min. Belanja',used:'Terpakai',cashier:'Dikasir',held:'Dihold',groups:'Jenis Barang',balance:'Saldo',app:'App',identity:'Identitas',type:'Tipe',hasPin:'PIN'}
const labels={jenis:'Jenis Barang',sub:'Sub Jenis Barang',catatan:'Catatan',tipe:'Tipe',akses:'Hak Akses',tagihan:'Jenis Tagihan',transfer:'Jenis Transfer',barang:'Nama Barang',aset:'Barang',peringatan:'Barang'}
const number=n=>Number(n).toLocaleString('id-ID',{maximumFractionDigits:3})
const code=()=>crypto.randomUUID().replaceAll('-','').slice(0,14).toUpperCase()
Alpine.data('pos',cfg=>({
 ...cfg,printing:false,fields:cfg.fields,form:{},dirty:false,errors:{},busy:false,message:'',dialog:'',target:{},selected:[],tab:'shelf',key:'',dir:1,page:1,limit:cfg.kind==='aset'?25:10,search:'',filters:{},hidden:[],amount:'',direction:'in',product:'',lot:'',paste:'',query:'',batch:[],detail:null,requestId:crypto.randomUUID(),file:null,
 init(){
 this.reset()
 this.hidden=JSON.parse(localStorage.getItem(this.storage)||'[]')
 const saved=JSON.parse(sessionStorage.getItem(this.storage)||'{}')
 Object.assign(this,saved)
 for(const k of ['search','filters','limit','tab'])this.$watch(k,()=>this.page=1)
 this.$watch('hidden',()=>localStorage.setItem(this.storage,JSON.stringify(this.hidden)))
 this.message=sessionStorage.getItem('success')||'';sessionStorage.removeItem('success')
 if(this.message)setTimeout(()=>this.message='',4500)
 },
 get storage(){return 'pos-'+this.user+'-'+this.kind},
 can(action){return this.actions.includes(action)},
 scan:'',card:null,processing:false,receipt:'',walletError:'',mode:'',nominal:'',reference:'',walletPin:'',walletToken:'',
 clearPayment(){this.mode='';this.nominal='';this.reference='';this.walletPin='';this.walletToken=''},
 startPayment(mode){this.clearPayment();this.mode=mode;this.walletToken=crypto.randomUUID();this.walletError='';this.receipt=''},
 async walletRequest(operation){
 if(this.processing)return
 const lookup=operation==='lookup'
 const code=this.scan.trim()
 if(!lookup&&!confirm((operation==='deposit'?'Uang sudah diterima untuk isi saldo':'Bayar')+' Rp '+number(this.nominal)+' · '+this.card.name+' · ID '+code+'?'))return
 if(lookup){this.clearPayment();this.card=null}
 const finishLoading=loading()
 this.processing=true;this.receipt='';this.walletError=''
 try{
 const res=await fetch('/kartu',{method:'POST',headers:{Accept:'application/json','Content-Type':'application/json','X-CSRF-TOKEN':this.csrf},body:JSON.stringify({operation,code,revision:this.card?.revision,token:this.walletToken,amount:this.nominal,pin:this.walletPin,reference:this.reference})})
 const data=await res.json()
 if(!res.ok){this.walletError=Object.values(data.errors||{}).flat().join(' ')||'Transaksi gagal. Periksa akses atau masuk kembali.';return}
 if(code!==this.scan.trim())return
 this.card=data
 const row=this.rows.find(r=>r.code===data.code)
 if(row){row.balance=data.balance;row.revision=data.revision}
 if(!lookup){this.receipt=(operation==='deposit'?'Isi saldo':'Pembayaran')+' Rp '+number(this.nominal)+' berhasil.';this.clearPayment()}
 }catch{this.walletError='Koneksi terganggu. Cek riwayat sebelum melakukan transaksi baru.'}
 finally{finishLoading();this.walletPin='';this.processing=false}
 },
 get allCols(){return columns[this.kind].split(' ').filter(k=>!this.restricted||!['margin','cost'].includes(k))},
 get cols(){return this.allCols.filter(k=>!this.hidden.includes(k))},
 label(k){
 if(k==='name'&&this.kind==='nfc')return 'Member'
 if(k==='name')return labels[this.kind]||names.name
 if(k==='discount'&&this.kind!=='barang'&&this.kind!=='peringatan')return 'Potongan (%)'
 if(k==='code'&&this.kind==='gudang')return 'Lot Number'
 if(k==='created'&&this.kind!=='gudang')return 'Tanggal'
 if(this.kind==='nfc')return ({code:'ID Kartu',name:'Member',price:'Harga',status:'Aktif'})[k]||names[k]
 return names[k]
 },
 fmt:number,
 display(r,k){
 const val=r[k]
 if(k==='identity')return [r.nik,r.name].filter(Boolean).join(' · ')
 if(k==='groups')return val.map(id=>this.options.jenis.find(a=>a.id==id)?.name).join(', ')
 if(k==='name'&&this.kind==='member')return '['+r.code+'] '+val
 if(val===null||val===undefined||val==='')return '—'
 if(['jenis','sub','tipe','supplier','barang'].includes(k))return this.options[k].find(x=>x.id==val)?.name||'—'
 if(['cost','price','stock','subtotal','rate','balance','minimum','amount'].includes(k))return number(val)
 if(['margin','discount','tax'].includes(k))return number(val)+' %'
 if(['date','until'].includes(k))return val.slice(0,10).split('-').reverse().join('/')+' '+val.slice(11,16)
 return val
 },
 get filtered(){
 let data=this.rows
 if(this.kind==='aset')data=data.filter(r=>Number(r[this.tab])).map(r=>({...r,stock:r[this.tab],subtotal:r[this.tab]*r.cost}))
 const q=this.search.toLowerCase().trim()
 data=data.filter(r=>Object.entries(this.filters).every(([k,v])=>!v||(k==='lantai'?this.options.lantai.find(f=>f.id==v)?.groups.some(g=>g==r.jenis):r[k]==v))&&(!q||this.allCols.some(k=>String(this.display(r,k)).toLowerCase().includes(q))||r.code?.toLowerCase().includes(q)))
 if(this.key)data.sort((a,b)=>this.dir*((['cost','price','margin','stock','subtotal','discount','tax','amount','minimum','balance'].includes(this.key)?Number(a[this.key])-Number(b[this.key]):String(this.display(a,this.key)).localeCompare(String(this.display(b,this.key)),'id',{numeric:true}))||a.id-b.id))
 return data
 },
 get pages(){return Math.max(1,Math.ceil(this.filtered.length/this.limit))},
 get current(){return Math.min(this.page,this.pages)},
 get visible(){return this.printing?this.filtered:this.filtered.slice((this.current-1)*this.limit,this.current*this.limit)},
 get pagination(){return [...new Set([1,this.current-1,this.current,this.current+1,this.pages])].filter(p=>p>=1&&p<=this.pages).sort((a,b)=>a-b)},
 get metrics(){
 const out=[],total=[0,0,0,0]
 for(const [key,label,color] of [['shelf','Toko','cyan'],['warehouse','Gudang','green'],['returned','Retur','yellow']]){
 let qty=0,cost=0,price=0
 for(const r of this.rows){qty+=Number(r[key]);cost+=r[key]*r.cost;price+=r[key]*(key==='returned'?r.cost:r.price)}
 const vals=[qty,price,cost,price-cost]
 vals.forEach((v,i)=>total[i]+=v)
 if(key==='returned')out.push(['Stok Retur',number(qty),color],['Nilai Retur','Rp. '+number(cost),color])
 else vals.forEach((v,i)=>out.push([['Stok','Harga Jual','HPP','Margin Harga'][i]+' '+label,(i?'Rp. ':'')+number(v),color]))
 }
 total.forEach((v,i)=>out.push(['Total '+['Stok','Harga Jual','HPP','Margin Harga'][i],(i?'Rp. ':'')+number(v),'gray']))
 return out
 },
 reset(){
 this.form={};for(const k of Object.keys(this.fields))this.form[k]=k==='groups'?[]:''
 if(['barang','gudang','promo'].includes(this.kind))this.form.code=code()
 if(this.kind==='promo')Object.assign(this.form,{bonus:code(),amount:0})
 if(this.kind==='barang')Object.assign(this.form,{discount:0,tax:0,stock:0,tenant:'Toko',status:'Aktif',tracked:'Stok'})
 if(this.kind==='gudang')this.form.stock=0
 if(this.kind==='nfc')this.form.status='Aktif'
 if(this.kind==='catatan')this.form.date=new Date(Date.now()+7*3600000).toISOString().slice(0,16)
 this.errors={};this.dirty=false
 },
 edit(r){
 if(this.dirty&&!confirm('Buang perubahan?'))return
 this.form={...r,previous:r.stock,reason:'',password:'',pin:'',pin_confirmation:''}
 this.errors={};this.dirty=false;this.$nextTick(()=>{document.querySelector('#editor')?.scrollIntoView();document.querySelector('#editor input:not(:disabled)')?.focus()})
 },
 changed(k){
 this.dirty=true
 const f=this.form
 if(k==='jenis')f.sub=''
 if(k==='tipe')f.discount=this.options.tipe.find(t=>t.id==f.tipe)?.discount??0
 if(k==='barang'){const p=this.options.barang.find(p=>p.id==f.barang);f.price=p?.price??'';f.cost=p?.cost??''}
 if(k==='margin'&&f.margin<100&&f.margin!=='')f.price=Math.round(f.cost/(1-f.margin/100))
 if(this.kind==='barang'&&['price','cost'].includes(k))f.margin=Number(f.price)?(100-100*f.cost/f.price).toFixed(2):''
 },
 open(type,r={}){
 this.query='';this.errors={};this.dialog=type;this.target=r;this.selected=[...(r.permissions||[])];this.file=null;if(this.$refs.photo)this.$refs.photo.value='';this.$refs.modal.showModal()
 },
 async send(payload){
 if(this.busy)return
 const finishLoading=loading()
 this.errors={};this.busy=true
 try{
 const upload=payload instanceof FormData
 const res=await fetch(location.pathname,{method:'POST',headers:{Accept:'application/json','X-CSRF-TOKEN':this.csrf,...(upload?{}:{'Content-Type':'application/json'})},body:upload?payload:JSON.stringify(payload)})
 const json=await res.json().catch(()=>({}))
 if(res.status===401){this.dirty=false;navigating();location.assign('/login');return}
 if(!res.ok){this.errors=json.errors||{form:[({401:'Sesi habis. Masuk kembali.',403:'Akses ditolak.',419:'Sesi berakhir. Muat ulang.',429:'Terlalu banyak percobaan.'})[res.status]||'Gagal menyimpan. Periksa data dan coba lagi.']};this.$nextTick(()=>document.getElementById('field-'+Object.keys(this.errors)[0])?.focus());return}
 this.dirty=false;sessionStorage.setItem('success','Data berhasil disimpan')
 sessionStorage.setItem(this.storage,JSON.stringify({search:this.search,filters:this.filters,page:this.current,limit:this.limit,key:this.key,dir:this.dir,tab:this.tab}))
 await refreshContent()
 }catch{this.errors={form:['Koneksi gagal. Coba lagi.']}}finally{finishLoading();this.busy=false}
 },
 get available(){return this.lots.filter(b=>b.product==this.product)},
 get balance(){return this.available.find(b=>b.id==this.lot)},
 get chosen(){return this.rows.find(r=>r.id==this.product)},
 move(){
 const b=this.balance,n=Number(this.amount)
 if(!b||n<=0)return
 const diff=this.direction==='in'?n:-n
 if(confirm('Gudang '+number(b.warehouse)+' → '+number(b.warehouse-diff)+' · Rak '+number(b.shelf)+' → '+number(Number(b.shelf)+diff)+'\nKonfirmasi transfer?'))this.send({op:'move',token:this.requestId,balance:b.id,amount:n,direction:this.direction})
 },
 async download(mode){
 if(mode==='print'){this.printing=true;await this.$nextTick();window.print();this.printing=false;return}
 let data=[this.cols.map(k=>this.label(k)),...this.filtered.map(r=>this.cols.map(k=>this.display(r,k)))]
 if(['template','data','scale'].includes(mode)){
 const keys=mode==='scale'?['code','name','price']:Object.keys(this.fields)
 data=[keys,...(mode==='template'?[]:this.filtered.map(r=>keys.map(k=>r[k]??'')))]
 }
 data=data.map(row=>row.map(v=>typeof v==='string'&&/^\s*[=+@-]/.test(v)?"'"+v:v))
 const {default:XLSX}=await import('xlsx-js-style')
 const book=XLSX.utils.book_new()
 XLSX.utils.book_append_sheet(book,XLSX.utils.aoa_to_sheet(data),'Data')
 XLSX.writeFile(book,this.kind+'-'+mode+(mode==='csv'?'.csv':'.xlsx'))
 },
 preview(){
 const keys=Object.keys(this.fields)
 const lines=this.paste.trimEnd().split(/\r?\n/).filter(l=>l.trim()&&l.split('\t')[0]!=='code')
 this.batch=lines.map(l=>{const values=l.split('\t');return Object.fromEntries(keys.map((k,i)=>[k,values[i]?.trim()||null]))})
 if(this.batch.length)this.open('import');else this.errors={form:['Tempel setidaknya satu baris data.']}
 },
 upload(){
 const data=new FormData();data.append('op','image');data.append('id',this.target.id)
 if(this.file)data.append('image',this.file)
 else if(!confirm('Hapus foto barang?'))return
 this.send(data)
 }
}))
window.Alpine=Alpine
Alpine.start()
installNavigation()
