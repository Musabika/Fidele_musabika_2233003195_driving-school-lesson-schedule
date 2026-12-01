@props(['user', 'size' => 42, 'label' => null])
@php
    $tones = ['violet', 'mint', 'peach', 'pink', 'sky', 'lemon'];
    $tone = $user ? $tones[$user->id % count($tones)] : 'slate';
    // $label lets a page show a shortened name (e.g. "Eric M." on public reviews)
    // so the full name never leaks through the tooltip or the initials.
    $name = $label ?? $user?->name ?? '';
    $initials = $name !== ''
        ? collect(explode(' ', trim($name)))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->join('')
        : '?';
@endphp
<span {{ $attributes->merge(['class' => 'avatar tone-'.$tone]) }} style="--size: {{ $size }}px" title="{{ $name }}">{{ $initials }}</span>
