@props([
    'nameStart' => 'date_start',
    'nameEnd' => 'date_end',
    'valueStart' => '',
    'valueEnd' => '',
    'titleStart' => 'Data inicial',
    'titleEnd' => 'Data final',
    'allowSingleDay' => true,
    'defaultMode' => 'range',
])

<x-date-range-picker
    :name-start="$nameStart"
    :name-end="$nameEnd"
    :value-start="$valueStart"
    :value-end="$valueEnd"
    :title-start="$titleStart ?: 'Data inicial'"
    :title-end="$titleEnd ?: 'Data final'"
    :allow-single-day="$allowSingleDay"
    :default-mode="$defaultMode"
    variant="filter"
    {{ $attributes }}
/>
