@props(['label','value','detail'=>null,'tone'=>''])
<section class="stat-card {{ $tone }}"><span class="stat-label">{{ $label }}</span><div class="stat-value">{{ $value }}</div>@if($detail)<small>{{ $detail }}</small>@endif</section>
