@props(['paginator', 'perPageOptions' => []])
<div {{ $attributes->class('mt-6') }}>
    {{ $paginator->withQueryString()->links('components.pagination-links', ['perPageOptions' => $perPageOptions]) }}
</div>
