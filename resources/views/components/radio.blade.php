@props(['name', 'label', 'value', 'checked' => false])
<label class="flex items-center gap-2 text-sm">
    <input type="radio" id="{{ $name }}-{{ $value }}" name="{{ $name }}" value="{{ $value }}"
        @checked(old() ? (string) old($name) === (string) $value : $checked) {{ $attributes->class('size-4 accent-primary') }}>
    <span>{{ $label }}</span>
</label>
