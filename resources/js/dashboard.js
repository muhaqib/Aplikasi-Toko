import Alpine from 'alpinejs'
import { refreshContent } from './navigation'
Alpine.data('dashboard',()=>({
    busy:false,dirty:false,error:'',
    async saveNote(event){
        if(this.busy)return
        this.busy=true
        this.error=''
        try{
            const response=await fetch('/master/catatan',{
                method:'POST',headers:{Accept:'application/json'},body:new FormData(event.target)
            })
            if(!response.ok){
                const data=await response.json()
                this.error=Object.values(data.errors||{}).flat().join(' ')||data.message||'Catatan gagal disimpan.'
                return
            }
            this.dirty=false
            await refreshContent()
        }catch{
            this.error='Periksa koneksi dan daftar catatan sebelum mengulangi.'
        }finally{this.busy=false}
    }
}))
