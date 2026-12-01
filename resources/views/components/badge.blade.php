@props(['value'])

{{-- Colour follows the status word, so every status looks the same everywhere --}}
@php
    $tone = match ($value) {
        'vacant', 'approved', 'resolved', 'paid' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
        'occupied' => 'bg-indigo-50 text-indigo-700 ring-indigo-600/20',
        'pending', 'in_progress', 'partial' => 'bg-amber-50 text-amber-700 ring-amber-600/20',
        'rejected', 'unpaid', 'open' => 'bg-red-50 text-red-700 ring-red-600/20',
        default => 'bg-gray-50 text-gray-600 ring-gray-500/20',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center rounded-md px-2 py-0.5 text-xs font-medium capitalize ring-1 ring-inset $tone"]) }}>
    {{ str_replace('_', ' ', $value) }}
</span>
