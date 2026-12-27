@props([
    'label' => '',
    'name' => '',
    'labelClass' => '',
    'bag' => 'default',
    'options' => null,
    'groups' => null,
    'value' => null,
    'placeholder' => 'Selecione uma opção',
    'searchable' => 'auto',
    'creatable' => false,
    'empty' => 'Nenhuma opção encontrada.',
    'maxLength' => 255,
])

@php
    $hasValidationError = $name && $errors->getBag($bag)->has($name);
    $describedBy = $hasValidationError ? $name . '-error' : null;
    $attributes = $attributes->merge(array_filter([
        'aria-invalid' => $hasValidationError ? 'true' : null,
        'aria-describedby' => $describedBy,
    ]));
@endphp

<x-field>
    @if ($label)
        <x-label :for="$name" class="{{ $labelClass }}">
            {{ $label }}
        </x-label>
    @endif

    <x-select
        :name="$name"
        :has-error="$hasValidationError"
        :options="$options"
        :groups="$groups"
        :value="$value"
        :placeholder="$placeholder"
        :searchable="$searchable"
        :creatable="$creatable"
        :empty="$empty"
        :max-length="$maxLength"
        {{ $attributes }}
    >
        {{ $slot }}
    </x-select>

    <x-error :name="$name" :bag="$bag" />
</x-field>
