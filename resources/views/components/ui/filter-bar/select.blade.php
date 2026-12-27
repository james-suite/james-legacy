@props([
    'name' => '',
    'placeholder' => 'Filtrar...',
    'searchable' => 'auto',
])

<x-select :name="$name" variant="filter" :placeholder="$placeholder" :searchable="$searchable" {{ $attributes }}>
    {{ $slot }}
</x-select>
