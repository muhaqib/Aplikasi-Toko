<section class="panel" x-data="{expandedPanel:true}">
<h2><i class="fa-regular fa-clipboard"></i> {{$title}}
<button type="button" class="ml-auto" @click="expandedPanel=!expandedPanel" :aria-expanded="expandedPanel" aria-label="Lipat atau buka {{$title}}"><i class="fa-solid" :class="expandedPanel?'fa-minus':'fa-plus'"></i></button>
<a href="{{$link}}" aria-label="Buka {{$title}}"><i class="fa-solid fa-up-right-from-square"></i></a>
</h2>
<div x-show="expandedPanel">{{$slot}}</div>
</section>
