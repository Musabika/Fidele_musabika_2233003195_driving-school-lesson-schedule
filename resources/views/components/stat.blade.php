@props(['value', 'label', 'icon', 'tone' => 'violet', 'suffix' => null])
<div {{ $attributes->merge(['class' => 'stat tone-'.$tone]) }}>
    <span class="blob tone-{{ $tone }}"><x-icon :name="$icon" :size="22" /></span>
    <div>
        <div class="value">{{ $value }}@if($suffix)<small>{{ $suffix }}</small>@endif</div>
        <div class="label">{{ $label }}</div>
    </div>
</div>
