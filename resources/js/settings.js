import Alpine from 'alpinejs'
import JsBarcode from 'jsbarcode'
import { openTrade } from './navigation'

Alpine.data('settings',cfg=>({
    ...cfg, busy:false,dirty:false,error:'',message:'',query:'',picked:{},limit:10,page:1,
    logoPreview:'',removeLogo:false,
    selectLogo(input){
        const file=input.files[0]
        if(this.logoPreview)URL.revokeObjectURL(this.logoPreview)
        this.logoPreview=''
        this.error=this.message=''
        if(!file)return
        if(!['image/png','image/jpeg'].includes(file.type)||file.size>256*1024){
            input.value=''
            this.error='Gunakan logo PNG atau JPG maksimal 256 KB.'
            return
        }
        this.removeLogo=false
        this.logoPreview=URL.createObjectURL(file)
    },
    clearLogo(){
        this.$refs.logo.value=''
        this.selectLogo(this.$refs.logo)
        this.removeLogo=this.dirty=true
    },
    destroy(){
        if(this.logoPreview)URL.revokeObjectURL(this.logoPreview)
    },
    get filtered(){
        return this.rows.filter(r=>(r.name+' '+r.code).toLowerCase().includes(this.query.trim().toLowerCase()))
    },
    get labels(){
        return this.rows.flatMap(r=>Array.from({length:Math.max(0,Math.min(100,Math.floor(this.picked['code-'+r.code]||0)))},()=>r)).slice(0,301)
    },
    draw(svg,code){
        try{JsBarcode(svg,code,{format:'CODE128',width:2,height:55,displayValue:false,margin:2,marginLeft:20,marginRight:20})}
        catch{svg.replaceWith(document.createTextNode('Kode tidak didukung'))}
    },
    async submit(form,url){
        if(this.busy)return
        this.busy=true;this.error=this.message=''
        try{
            const response=await fetch(url,{method:'POST',headers:{Accept:'application/json'},body:new FormData(form)})
            if(response.redirected){this.error='Sesi berakhir. Silakan masuk kembali.';return}
            if(response.ok&&url==='/pengaturan/backup'){
                const link=document.createElement('a')
                link.href=URL.createObjectURL(await response.blob())
                link.download='backup-toko-'+Date.now()+'.sql'
                link.click()
                setTimeout(()=>URL.revokeObjectURL(link.href),60000)
                this.message='Backup siap diunduh.'
            }else{
                const data=await response.json()
                if(!response.ok){this.error=Object.values(data.errors||{}).flat().join(' ')||data.message;return}
                this.message=data.message
            }
            this.dirty=false
            if(url!=='/pengaturan/struk')form.reset()
        }catch{this.error='Permintaan gagal. Periksa koneksi dan sesi Anda.'}
        finally{this.busy=false}
    }
}))
Alpine.data('logTable',(rows,monthList)=>({
    rows,monthList,type:'histori',query:'',limit:10,page:1,sort:'',ascending:true,
    init(){for(const key of ['query','limit'])this.$watch(key,()=>this.page=1)},
    select(month){openTrade('/histori/log?month='+month)},
    get filtered(){
        const matches=this.rows.filter(r=>(this.monthList?r:Object.values(r).join(' ')).toLowerCase().includes(this.query.toLowerCase().trim()))
        if(this.sort)matches.sort((a,b)=>String(this.monthList?a:a[this.sort]).localeCompare(this.monthList?b:b[this.sort])*(this.ascending?1:-1))
        return matches
    },
    get pages(){return Math.max(1,Math.ceil(this.filtered.length/this.limit))},
    get visible(){return this.filtered.slice((this.page-1)*this.limit,this.page*this.limit)},
    get numbers(){return Array.from({length:Math.min(5,this.pages)},(_,i)=>Math.max(1,Math.min(this.page-2,this.pages-4))+i)},
    order(k){this.ascending=this.sort!==k||!this.ascending;this.sort=k;this.page=1}
}))
