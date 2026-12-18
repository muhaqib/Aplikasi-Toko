@component('dashboard-panel',['title'=>$accounts[$key][0],'link'=>'/transaksi/'.$key])
<div class="pad">
<div class="dash-card dc-blue"><i class="fa-solid fa-box-archive"></i><b>Rp. {{$fmt($accounts[$key][1])}}</b><span>Total {{$accounts[$key][0]}}</span></div>
</div>
@endcomponent
