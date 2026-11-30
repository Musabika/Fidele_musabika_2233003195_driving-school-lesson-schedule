@props(['type'])
<span {{ $attributes->merge(['class' => 'chip tone-'.$type->color()]) }}>
    <span class="dot"><x-icon :name="$type->icon()" :size="12" :stroke="2.6" /></span>{{ $type->label() }}
</span>
