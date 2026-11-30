@props(['user', 'size' => 42])
@php
    $tones = ['violet', 'mint', 'peach', 'pink', 'sky', 'lemon'];
    $tone = $user ? $tones[$user->id % count($tones)] : 'slate';
    $initials = $user
        ? collect(explode(' ', trim($user->name)))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->join('')
        : '?';
@endphp
<span {{ $attributes->merge(['class' => 'avatar tone-'.$tone]) }} style="--size: {{ $size }}px" title="{{ $user?->name }}">{{ $initials }}</span>
