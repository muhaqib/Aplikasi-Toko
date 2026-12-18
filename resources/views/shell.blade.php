@php($groups=App\TradeCatalog::groups())
<body class="pos-master" x-data="{ closed: innerWidth < 992, expanded: '{{ $area }}' }" data-shell="{{ hash('sha256', json_encode([auth()->id(),auth()->user()->revision,$groups])) }}" :class="{closed}" x-cloak>
<span class="pos-status sr-only" role="status">Memuat halaman…</span>
<div class="shade" x-show="!closed" @click="closed=true"></div>
<aside>
<div class="brand"><i class="fa-solid fa-store"></i> APLIKASI TOKO</div>
<div class="profile"><i class="fa-solid fa-circle-user"></i><div>{{auth()->user()->name}}<br><small><em>Role: {{auth()->user()->roles->first()?->name}}</em></small></div></div>
<a href="/" class="dashboard-link" @if($area==='dashboard') aria-current="page" @endif><i class="fa-solid fa-house"></i> Dashboard</a>
@foreach($groups as $group=>$links)
@if(count($links))
<button class="nav-group" :class="{'green':expanded==='{{$group}}'}" :aria-expanded="expanded==='{{$group}}'" @click="expanded=expanded==='{{$group}}'?'':'{{$group}}'"><i class="fa-solid {{['master'=>'fa-folder','transaksi'=>'fa-file-lines','laporan'=>'fa-print','grafik'=>'fa-chart-column','karyawan'=>'fa-users','biaya'=>'fa-file-invoice-dollar','pengaturan'=>'fa-gear','histori'=>'fa-clock-rotate-left','aktiva'=>'fa-industry'][$group]}}"></i>{{['master'=>'Master Data','transaksi'=>'Transaksi','laporan'=>'Data Laporan','grafik'=>'Grafik Penjualan','karyawan'=>'Karyawan','biaya'=>'Biaya','pengaturan'=>'Pengaturan','histori'=>'Histori','aktiva'=>'Aktiva Tetap'][$group]}} <i class="fa-solid fa-angle-down ml-auto"></i></button>
<nav x-show="expanded==='{{$group}}'">@foreach($links as $k=>$label)
<a href="/{{$group}}/{{$k}}" @if($area===$group&&$kind===$k) aria-current="page" @endif @class(['selected'=>$area===$group&&$kind===$k])><i class="fa-regular {{$area===$group&&$kind===$k?'fa-circle-check':'fa-circle'}}"></i>{{$label}}</a>
@endforeach</nav>
@endif
@endforeach
<div class="system-links">System</div>
<button class="nav-group" @click="document.getElementById('password-dialog').showModal()"><i class="fa-solid fa-key"></i> Ganti Password</button>
<button class="nav-group" @click="$refs.exit.showModal()"><i class="fa-solid fa-right-from-bracket"></i> Logout</button>
</aside>
@include('system-dialogs')
<div class="workspace">
<header><button @click="closed=!closed" aria-label="Navigasi"><i class="fa-solid fa-bars"></i></button>
@isset($menu['peringatan'])<a href="/master/peringatan"><i class="fa-solid fa-bell"></i> Peringatan Stok <small>{{$badge}} produk</small></a>@endisset
<details class="relative"><summary class="list-none px-2" aria-label="Akun"><i class="fa-solid fa-ellipsis-vertical"></i></summary><div class="popup right-0"><button class="pale" @click="document.getElementById('password-dialog').showModal()">Ganti Password</button><button class="red" @click="$refs.exit.showModal()">Logout</button></div></details></header>
