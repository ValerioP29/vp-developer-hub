@props(['years','year','all'=>false])
<form method="get" class="year-filter"><label class="sr-only" for="anno">Anno</label><select name="anno" id="anno" data-auto-submit>@foreach($years as $y)<option value="{{ $y }}" @selected($year===$y)>{{ $y }}</option>@endforeach @if($all)<option value="tutti" @selected($year===null)>Tutti gli anni</option>@endif</select></form>
