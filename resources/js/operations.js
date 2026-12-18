import Alpine from 'alpinejs'
import { loading } from './loading'
import { openTrade, refreshContent } from './navigation'

const columns = {
    aktiva:{id:'ID',name:'Jenis Aktiva Tetap',amount:'Harga'},
    susut:{time:'Tgl.',categoryName:'Jenis',note:'Keterangan',amount:'Nominal'},
    pegawai: {name:'Nama', gender:'Jenis kelamin', categoryName:'Jabatan', ttl:'TTL', address:'Alamat', phone:'No.HP'},
    absensi: {name:'Nama', gender:'Jenis kelamin', ttl:'TTL', address:'Alamat'},
    jabatan: {id:'ID', name:'Jabatan Karyawan', allowance:'Tunjangan jabatan (Rp.)'},
    akun: {id:'ID', name:'Akun Gaji', type:'Jenis', amount:'Nominal default (Rp.)'},
    gaji: {code:'No. Slip', person:'Karyawan', month:'Bulan', amount:'Gaji (Rp.)', time:'Tgl.'},
    kasbon: {person:'Karyawan', day:'Tanggal', amount:'Total', remaining:'Sisa', operator:'User'},
    jenis: {id:'ID', name:'Jenis Biaya'},
    biaya: {time:'Tgl.',categoryName:'Biaya',amount:'Nominal',note:'Keterangan'}
}
const colors = ['#4572a7','#aa4643','#89a54e','#80699b','#3d96ae','#db843d','#92a8cd','#a47d7c','#b5ca92','#734b82']
const fmt = n => Number(n||0).toLocaleString('id-ID',{maximumFractionDigits:3})
const dateText = v => v ? v.slice(0,10).split('-').reverse().join('/') + (v.length>10?' '+v.slice(11,16):'') : ''
const sum = (rows,key) => rows.reduce((n,r)=>n+Number(r[key]||0),0)
const weekdays = ['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu']
Alpine.data('operations',cfg=>({
    ...cfg, fmt,dateText,weekdays,
    form:{},selected:null,query:'',category:'',month:cfg.date.slice(0,7),dialog:'',busy:false,dirty:false,
    page:1,limit:cfg.type==='grafik'?(cfg.kind==='barang'?25:60):10,sort:'',ascending:true,errors:{},success:'',
    current:null,plan:[],payment:0,source:'Brankas',token:crypto.randomUUID(),printing:false,
    metric:'qty',hover:null,chartData:false,filterError:'',
    init(){
        this.filter={...this.filter}
        if(this.type==='grafik'){
            this.metric=new URLSearchParams(location.search).get('metric')==='sales'?'sales':'qty'
            this.chartData=!!(this.filter.from||this.filter.to)
        }
        this.reset()
        if(this.type==='absensi'){
            const id=sessionStorage.getItem('attendance-person')
            this.selected=this.lists.people.find(p=>p.id==id)||this.lists.people[0]||null
            this.month=sessionStorage.getItem('attendance-month')||this.month
        }
        this.success=sessionStorage.getItem('ops-success')||''
        sessionStorage.removeItem('ops-success')
        if(this.success)setTimeout(()=>this.success='',3500)
        for(const key of ['query','category','limit','metric'])this.$watch(key,()=>{this.page=1;this.hover=null})
        this.$watch('page',()=>this.hover=null)
    },
    can(action){return this.rights.includes(action)},
    reset(){
        this.form={gender:'Laki-Laki',type:'Penghasilan',day:this.type==='absensi'?this.month+'-01':this.date,
            amount:0,allowance:0,base:0,transport:0,meal:0,components:{},deduct:0,method:'Cash',fund:'Brankas',month:'',employee:'',category:''}
        if(this.type==='gaji')for(const row of this.lists.accounts)this.form.components[row.id]=row.amount
        this.dirty=false;this.errors={};this.token=crypto.randomUUID()
    },
    get fields(){return columns[this.type]||{}},
    get people(){return this.lists.people||[]},
    get person(){return this.people.find(p=>p.id==this.form.employee)},
    get data(){return this.type==='absensi'?this.people:this.rows},
    get filtered(){
        const q=this.query.toLowerCase().trim()
        const data=this.data.filter(r=>(!this.category||this.category==r.category)&&(!q||[r.code,r.label,...Object.keys(this.fields).map(k=>this.cell(r,k))].join(' ').toLowerCase().includes(q)))
        if(this.sort)data.sort((a,b)=>String(a[this.sort]??this.cell(a,this.sort)).localeCompare(String(b[this.sort]??this.cell(b,this.sort)),'id',{numeric:true})*(this.ascending?1:-1))
        return data
    },
    get pages(){return Math.max(1,Math.ceil(this.filtered.length/this.limit))},
    get numbers(){
        const count=this.pages
        if(count<12)return Array.from({length:count},(_,i)=>i+1)
        const low=Math.max(1,Math.min(this.page-3,count-7))
        return [...(low>1?[1,...(low>2?['…']:[])]:[]),...Array.from({length:7},(_,i)=>low+i),...(low+7<count?['…']:[]),...(low+6<count?[count]:[])]
    },
    get visible(){return this.printing?this.filtered:this.filtered.slice((this.page-1)*this.limit,this.page*this.limit)},
    cell(r,k){
        if(k==='ttl')return [r.birthplace,dateText(r.birthdate)].filter(Boolean).join(', ')||'—'
        if(k==='name'&&r.code)return '['+r.code+'] '+r.name
        if(k==='person')return '['+r.staffCode+'] '+r.person
        if(['day','time'].includes(k))return dateText(r[k])
        if(k==='amount'||k==='remaining'||k==='allowance')return fmt(r[k])
        return r[k]??'—'
    },
    get attendance(){
        return this.rows.filter(r=>r.employee===this.selected?.id&&r.day.startsWith(this.month)).sort((a,b)=>a.day.localeCompare(b.day))
    },
    get minutes(){return sum(this.attendance,'minutes')},
    get loanTotals(){
        const total=sum(this.filtered,'amount'),left=sum(this.filtered,'remaining')
        return [total,total-left,left]
    },
    get salary(){
        const p=this.person
        if(!p||!this.form.month)return null
        const job=this.lists.jobs.find(j=>j.id==p.category)
        const count=this.lists.attendance.filter(r=>r.employee===p.id&&r.day.startsWith(this.form.month)).length
        const base=+p.base,allowance=Number(job?.allowance||0),meal=count*p.meal,transport=count*p.transport
        const loan=sum(this.lists.loans.filter(r=>r.employee===p.id),'remaining')+(this.form.id&&this.form.employee==this.form.originalEmployee?+this.form.oldDeduct:0)
        const extra=this.lists.accounts.reduce((n,a)=>n+Number(this.form.components[a.id]||0)*(a.type==='Penghasilan'?1:-1),0)
        const gross=base+allowance+meal+transport+extra
        return {count,base,allowance,transport,meal,loan,gross,net:gross-this.form.deduct}
    },
    edit(r){
        if(this.dirty&&!confirm('Buang perubahan sebelumnya?'))return
        this.reset()
        const defaults=this.form.components
        this.form={...this.form,...r,components:{...defaults,...r.components},oldDeduct:r.deduct,originalEmployee:r.employee}
        if(this.type==='absensi')this.showDialog('attendance',r)
        else document.querySelector('#ops-editor')?.scrollIntoView()
    },
    choose(r){
        if(this.type==='absensi'){this.selected=r;this.reset();return}
        this.showDialog('detail',r)
    },
    showDialog(name,r){
        this.dialog=name;this.current=r;this.errors={};this.token=crypto.randomUUID()
        if(name==='schedule')this.plan=weekdays.map((label,i)=>{
            const slot=r.schedule.find(s=>s.day===i+1)
            return {day:i+1,on:!!slot,start:slot?.start||'08:00',end:slot?.end||'17:00'}
        })
        if(name==='detail'){this.payment=r.remaining;this.source='Brankas'}
        this.$refs.popup.showModal()
    },
    newAttendance(){
        this.reset()
        this.form.employee=this.selected.id
        this.form.day=this.date.startsWith(this.month)?this.date:this.month+'-01'
        this.scheduleTimes()
        this.showDialog('attendance',this.selected)
    },
    scheduleTimes(){
        if(!this.form.day)return
        const weekday=new Date(this.form.day+'T12:00:00').getDay()||7
        const slot=this.selected?.schedule?.find(s=>s.day===weekday)
        this.form.start=slot?.start||'08:00';this.form.end=slot?.end||'17:00'
    },
    async send(op='save',row=null){
        if(this.busy)return
        if(op==='delete'&&!confirm('Hapus '+(row.code||row.name||row.day)+'? Mutasi terkait akan dibalik.'))return
        const payload=op==='save'?{...this.form}:{id:row.id,revision:row.revision}
        if(op==='schedule')payload.schedule=this.plan.filter(d=>d.on).map(({day,start,end})=>({day,start,end}))
        if(op==='pay')Object.assign(payload,{payment:this.payment,fund:this.source})
        if(this.type==='gaji'&&op==='save')payload.expected=this.salary?.net
        if(['gaji','biaya','kasbon'].includes(this.type)&&op!=='delete'&&!confirm('Catat Rp '+fmt(payload.expected??payload.payment??payload.amount)+' melalui '+payload.fund+'?'))return
        const done=loading();this.busy=true;this.errors={}
        try{
            const res=await fetch(location.pathname,{method:'POST',headers:{Accept:'application/json','Content-Type':'application/json','X-CSRF-TOKEN':this.csrf},body:JSON.stringify({...payload,op,token:this.token})})
            if([401,419].includes(res.status)){this.dirty=false;location.assign('/login');return}
            const result=await res.json()
            if(!res.ok){
                this.errors=result.errors||{form:[res.status===403?'Akses ditolak.':'Gagal menyimpan. Periksa data.']}
                if(!this.$refs.popup.open)window.scrollTo(0,0)
                return
            }
            if(this.type==='absensi'){
                sessionStorage.setItem('attendance-person',this.selected.id)
                sessionStorage.setItem('attendance-month',(payload.day||this.month).slice(0,7))
            }
            this.dirty=false;this.$refs.popup.close()
            sessionStorage.setItem('ops-success',op==='delete'?'Data dihapus.':'Data berhasil disimpan.')
            await refreshContent()
        }catch{this.errors={form:['Koneksi terputus. Periksa data dan coba lagi.']}}
        finally{this.busy=false;done()}
    },
    async exportData(format){
        if(format==='print'){this.printing=true;await this.$nextTick();window.print();this.printing=false;return}
        const done=loading()
        try{
            const {default:x}=await import('xlsx-js-style')
            const headers=this.type==='grafik'?['Label','Kode','Jumlah terjual','Omzet bersih']:Object.values(this.fields)
            const lines=this.filtered.map(r=>this.type==='grafik'?[r.label,r.code,r.qty,r.sales]:Object.keys(this.fields).map(k=>this.cell(r,k)))
            const safe=[headers,...lines].map(row=>row.map(v=>typeof v==='string'&&/^\s*[=+@-]/.test(v)?"'"+v:v))
            const book=x.utils.book_new()
            x.utils.book_append_sheet(book,x.utils.aoa_to_sheet(safe),'Data')
            x.writeFile(book,this.area+'-'+this.kind+'.'+format)
        }finally{done()}
    },
    resetGraph(){
        this.query='';this.page=1;this.metric='qty';this.filter={};this.filterError=''
        if(location.search)openTrade(location.pathname)
    },
    filterGraph(){
        this.filterError=''
        if(this.filter.from&&this.filter.to&&this.filter.to<this.filter.from){this.filterError='Tanggal akhir mendahului tanggal mulai.';return}
        openTrade(location.pathname+'?'+new URLSearchParams({...this.filter,metric:this.metric}))
    },
    color(i){return colors[((this.page-1)*this.limit+i)%colors.length]},
    get scale(){
        const values=this.visible.map(r=>r[this.metric])
        const high=Math.max(0,...values),low=Math.min(0,...values)
        const raw=(high-low||5)/5
        const power=10**Math.floor(Math.log10(raw))
        const step=[1,2,2.5,5,10].find(n=>n*power>=raw)*power||raw
        const min=Math.floor(low/step)*step,max=Math.ceil(high/step)*step||(!low?5:0)
        const ticks=Array.from({length:Math.round((max-min)/step)+1},(_,i)=>min+i*step)
        return {min,max,ticks,range:max-min}
    },
    get bars(){
        const {min,range}=this.scale
        return this.visible.map((r,i)=>({...r,color:this.color(i),value:r[this.metric],
            bottom:(Math.min(0,r[this.metric])-min)/range*100+'%',height:Math.abs(r[this.metric])/range*100+'%'}))
    },
    compact(v){return new Intl.NumberFormat('id-ID',{notation:'compact',maximumFractionDigits:3}).format(v)}
}))
