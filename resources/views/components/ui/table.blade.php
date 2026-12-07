@props([
    'id',
    'caption',
])

<div tabindex="0" role="region" aria-labelledby="{{ $id }}-caption" {{ $attributes->merge(['class' => 'table-wrapper']) }}>
    <table class="data-table">
        <caption id="{{ $id }}-caption">{{ $caption }}</caption>
        {{ $slot }}
    </table>
</div>
