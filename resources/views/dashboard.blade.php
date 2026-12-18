<!doctype html>
<html lang="id"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Dashboard · {{config('app.name')}}</title>
@vite(['resources/css/app.css','resources/js/app.js'])
</head>
@include('shell')
@php
    $fmt=fn($value)=>number_format($value,round($value)==$value?0:3,',','.');
@endphp
<main class="page dashboard" x-data="dashboard" @beforeunload.window.capture="if(dirty){$event.preventDefault();$event.returnValue=''}">
<div class="heading"><h1 tabindex="-1">Dashboard</h1><a href="/">Dashboard</a></div>
@if($cards)
<div class="dash-cards">
@foreach($cards as $card)
<a class="dash-card dc-{{$card[2]}}" href="{{$card[4]}}">
    <i class="fa-solid fa-{{$card[3]}}" aria-hidden="true"></i>
    <b>{{!empty($card[5])?'Rp. ':''}}{{$fmt($card[1])}}</b>
    <span>{{$card[0]}}</span>
    <div>More info <i class="fa-solid fa-circle-right"></i></div>
</a>
@endforeach
</div>
@endif
<div class="dash-pair">
@isset($menu['peringatan'])
@component('dashboard-panel',['title'=>'Peringatan Stok','link'=>'/master/peringatan'])
<div class="pad">
@forelse($warnings as $row)
<div class="dash-row"><strong>[{{$row['code']}}] {{$row['name']}}</strong><small>Sisa {{$fmt($row['stock'])}}</small></div>
@empty
<p>Belum ada produk dengan stok rak dua unit atau kurang.</p>
@endforelse
</div>
@endcomponent
@endisset
@isset($menu['catatan'])
@component('dashboard-panel',['title'=>'Catatan','link'=>'/master/catatan'])
<div class="pad">
@forelse($notes as $note)
<div class="dash-row"><time>{{date('d/m/Y, H:i',strtotime($note['date']))}}</time><strong>{{$note['name']}}</strong></div>
@empty
<p>Belum ada catatan.</p>
@endforelse
</div>
@if($canNote)
<form class="dash-note" @submit.prevent="saveNote" @input="dirty=true">
@csrf
<input type="datetime-local" name="date" value="{{now()->format('Y-m-d\TH:i')}}" aria-label="Tanggal catatan" required>
<div class="flex"><input name="name" aria-label="Catatan baru" placeholder="Masukkan catatan baru ..." maxlength="1000" required><button class="green" aria-label="Simpan catatan" :disabled="busy"><i class="fa-solid fa-plus"></i></button></div>
<p x-show="error" x-text="error" role="alert"></p>
</form>
@endif
@endcomponent
@endisset
</div>
<div class="dash-pair dash-finance">
@if($journal||isset($accounts['brankas']))
<div>
@if($journal)
@component('dashboard-panel',['title'=>'Kas Kasir Hari Ini','link'=>"/laporan/jurnal?from=$today&to=$today"])
<div class="pad"><table>
<thead><tr><th>Keterangan</th><th>Sub Total Uang Kasir</th></tr></thead>
<tbody>
@foreach($journal as $label=>$value)
<tr><td>{{$label}}</td><td class="text-right">{{$fmt($value)}}</td></tr>
@endforeach
</tbody></table></div>
@endcomponent
@endif
@isset($accounts['brankas'])
@include('dashboard-account',['key'=>'brankas'])
@endisset
</div>
@endif
@if($debts||isset($accounts['bank']))
<div>
@foreach($debts as $key=>[$title,$total,$left])
@component('dashboard-panel',['title'=>$title,'link'=>'/transaksi/'.$key])
<div class="pad">
@foreach([['yellow','Total '.$title,$total],['green','Sudah bayar / koreksi',$total-$left],['light',$key==='piutang'?'Sisa Bayar':'Sisa Tagihan',$left]] as [$tone,$label,$amount])
<div class="dash-card dc-{{$tone}}"><i class="fa-solid fa-box-archive"></i><b>Rp. {{$fmt($amount)}}</b><span>{{$label}}</span></div>
@endforeach
</div>
@endcomponent
@endforeach
@isset($accounts['bank'])
@include('dashboard-account',['key'=>'bank'])
@endisset
</div>
@endif
</div>
@if(!$cards&&!isset($menu['catatan'])&&!isset($menu['peringatan'])&&!$debts&&!$accounts&&!$journal)
<div class="panel pad"><h2>Menu Anda</h2>
@foreach($groups as $prefix=>$links)
@foreach($links as $slug=>$label)
<a class="blue m-1" href="/{{$prefix}}/{{$slug}}">{{$label}}</a>
@endforeach
@endforeach
</div>
@endif
</main>
<footer>Copyright © {{date('Y')}} APLIKASI TOKO <span>Dashboard</span></footer>
</div></body></html>
