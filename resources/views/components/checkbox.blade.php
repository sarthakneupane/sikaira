@props(['name', 'label', 'value' => '1', 'checked' => false, 'id' => null])
<label class="flex items-center gap-2 text-sm">
    <input type="checkbox" id="{{ $id ?? $name }}" name="{{ $name }}" value="{{ $value }}"
        @checked(old() ? (bool) old($name) : $checked) {{ $attributes->class('size-4 rounded accent-primary') }}>
    <span>{{ $label }}</span>
</label>
