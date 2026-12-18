@if($cfg['totals'])
<table class="totals"><tbody>@foreach($cfg['totals'] as $name=>$value)
<tr><td>{{$name}}</td><td class="text-right">{{is_numeric($value)?number_format($value,0,',','.'):$value}}</td></tr>
@endforeach</tbody></table>
@endif
