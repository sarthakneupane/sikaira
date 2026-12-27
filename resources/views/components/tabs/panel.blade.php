@props(['name'])
<div role="tabpanel" id="panel-{{ $name }}" aria-labelledby="tab-{{ $name }}" x-show="tab === @js($name)" {{ $attributes }}>{{ $slot }}</div>
