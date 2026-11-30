@props(['name', 'label', 'optional' => false, 'hint' => null])
<div {{ $attributes->merge(['class' => 'field']) }}>
    <label for="{{ $name }}">{{ $label }} @if($optional)<span class="opt">(optional)</span>@endif</label>
    {{ $slot }}
    @if($hint)<div class="hint">{{ $hint }}</div>@endif
    @error($name)<div class="error"><x-icon name="alert" :size="14" /> {{ $message }}</div>@enderror
</div>
