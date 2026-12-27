@props(['name' => '', 'title' => '', 'value' => ''])

<x-date-picker
    :name="$name"
    :value="$value"
    :placeholder="$title ?: 'Data'"
    variant="filter"
    {{ $attributes }}
/>
