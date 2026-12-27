@props(['name', 'label', 'options' => [], 'selected' => null, 'placeholder' => null, 'labelHidden' => false])
<div>
    <label for="{{ $name }}" @class(['mb-1 block text-sm font-medium', 'sr-only' => $labelHidden])>{{ $label }}</label>
    <select id="{{ $name }}" name="{{ $name }}"
        @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror
        {{ $attributes->class('field') }}>
        @if ($placeholder !== null)
            <option value="">{{ $placeholder }}</option>
        @endif
        @foreach ($options as $value => $text)
            <option value="{{ $value }}" @selected((string) old($name, $selected) === (string) $value)>{{ $text }}</option>
        @endforeach
        {{ $slot }}
    </select>
    <x-input-error :name="$name" />
</div>
