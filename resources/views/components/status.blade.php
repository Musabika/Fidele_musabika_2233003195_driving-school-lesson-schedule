@props(['lesson'])
<span {{ $attributes->merge(['class' => 'badge badge-'.$lesson->status->color()]) }}>{{ $lesson->status->label() }}</span>
