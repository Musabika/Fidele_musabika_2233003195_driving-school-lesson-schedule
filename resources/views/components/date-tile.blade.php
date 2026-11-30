@props(['date', 'tone' => 'violet'])
<div {{ $attributes->merge(['class' => 'date-tile tone-'.$tone]) }}>
    <span class="m">{{ $date->format('M') }}</span>
    <span class="d">{{ $date->format('d') }}</span>
    <span class="w">{{ $date->format('D') }}</span>
</div>
