@props(['rating', 'size' => 16])
<span {{ $attributes->merge(['class' => 'stars']) }} title="{{ $rating }} / 5" aria-label="{{ $rating }} out of 5">
    @for($i = 1; $i <= 5; $i++)
        <x-icon name="star" :size="$size" :stroke="0" :class="$i > $rating ? 'off' : ''" style="fill: currentColor" />
    @endfor
</span>
