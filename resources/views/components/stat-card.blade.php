@props(['label', 'value', 'hint' => null, 'tone' => 'gray'])

@php
    $valueColor = [
        'gray' => 'text-gray-900',
        'red' => 'text-red-600',
        'green' => 'text-emerald-600',
        'amber' => 'text-amber-600',
    ][$tone];
@endphp

<div {{ $attributes->merge(['class' => 'bg-white shadow-sm sm:rounded-lg p-5']) }}>
    <p class="text-sm font-medium text-gray-500">{{ $label }}</p>
    <p class="mt-1 text-2xl font-semibold tabular-nums {{ $valueColor }}">{{ $value }}</p>
    @if ($hint)
        <p class="mt-1 text-xs text-gray-500">{{ $hint }}</p>
    @endif
    {{ $slot }}
</div>
