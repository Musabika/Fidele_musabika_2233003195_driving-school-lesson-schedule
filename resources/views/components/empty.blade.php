@props(['icon' => 'inbox', 'title', 'tone' => 'slate'])
<div {{ $attributes->merge(['class' => 'empty']) }}>
    <span class="blob blob-lg tone-{{ $tone }}"><x-icon :name="$icon" :size="26" /></span>
    <h3>{{ $title }}</h3>
    @if(trim($slot))<p>{{ $slot }}</p>@endif
    {{ $action ?? '' }}
</div>
