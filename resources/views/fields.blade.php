<div class="fields">
@foreach($fields as $key=>$spec)
@php
[$label,$type,$required]=array_pad(explode('|',$spec),3,null);
if($kind==='promo' && (in_array($key,['code','minimum','until'])!==($side==='left')))continue;
$span=match($kind){
'barang'=>match($key){'name'=>8,'jenis','sub','supplier','tenant'=>6,default=>4},
'gudang'=>match($key){'barang'=>8,'reason'=>12,default=>4},
'promo'=>match($key){'bonus'=>4,'barang'=>8,'cost','price','amount'=>4,default=>12},
default=>12};
$numeric=in_array($type,['qty','money','percent','margin','box']);
@endphp
<label style="grid-column:span {{$span}}" @if($key==='reason') x-show="form.id" @endif>{{$label}} @if($required)<span class="text-red-700">*</span>@endif
@if($key==='barang')<button type="button" class="float-right text-blue-700" :disabled="kind==='gudang'&&!!form.id" @click="open('pick')"><i class="fa-solid fa-search"></i> Cari</button>@endif
@if(isset($options[$type]))
<select @if($kind==='nfc'&&$key==='member') :disabled="!!form.id && !!form.member" @endif id="field-{{$key}}" x-model="form.{{$key}}" @change="$nextTick(()=>changed('{{$key}}'))" @required($required) @if($type==='groups') multiple @endif @if($kind==='gudang'&&$key==='barang') :disabled="!!form.id" @endif>
@if($type!=='groups')<option value="">Pilih {{$label}}</option>@endif
<template x-for="o in options.{{$type}}.filter(o=>'{{$type}}'!=='sub'||o.jenis==form.jenis)" :key="o.id??o"><option :value="o.id??o" x-text="o.name??o"></option></template>
</select>
@elseif($type==='textarea')
<textarea id="field-{{$key}}" x-model="form.{{$key}}" @input="dirty=true" placeholder="masukkan {{strtolower($label)}}" @required($required)></textarea>
@else
<input @if($kind==='nfc'&&$key==='code') :readonly="!!form.id" @keydown.enter.prevent="document.getElementById('field-member').focus()" @endif @if($kind==='nfc'&&$type==='password') maxlength="6" inputmode="numeric" pattern="[0-9]{6}" :required="!form.id" @endif id="field-{{$key}}" type="{{$numeric?'number':(in_array($type,['datetime-local','date','tel','password'])?$type:'text')}}" x-model="form.{{$key}}" @input="$nextTick(()=>changed('{{$key}}'))" placeholder="{{$key==='tag'?'scan eKTP dengan NFC reader':'masukkan '.strtolower($label)}}" @required($required) @if($numeric) step="{{$type==='qty'?'0.001':(in_array($type,['percent','margin'])?'0.01':'1')}}" @if($type!=='margin') min="0" @endif @if($type==='margin') max="99.99" @elseif($type==='percent') max="100" @endif @endif @if(in_array($type,['auto','readonly'])) readonly @endif @if($kind==='barang'&&$key==='stock') :disabled="!!form.id" @endif @if($type==='password') autocomplete="new-password" @endif>
@endif
<span class="error" x-text="errors.{{$key}}?.[0]"></span>
</label>
@endforeach
@if($kind==='nfc')<label class="col-span-12" x-show="form.id&&form.pin">Password akun untuk ganti PIN<input type="password" x-model="form.current_password" autocomplete="current-password"></label>@endif
</div>