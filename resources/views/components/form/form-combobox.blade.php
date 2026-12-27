@props([
    'label' => '',
    'name' => '',
    'value' => '',
    'placeholder' => 'Escolha ou crie uma opção',
    'options' => [],
    'bag' => 'default',
    'empty' => 'Nenhuma opção encontrada.',
    'maxLength' => 255,
])

@php
    $normalizedOptions = [];
    foreach ($options as $key => $option) {
        if (is_int($key)) {
            $normalizedOptions[(string) $option] = (string) $option;
        } else {
            $normalizedOptions[(string) $key] = (string) $option;
        }
    }
@endphp

<x-form-select
    :label="$label"
    :name="$name"
    :value="$value"
    :placeholder="$placeholder"
    :options="$normalizedOptions"
    :bag="$bag"
    :empty="$empty"
    :max-length="$maxLength"
    searchable
    creatable
    {{ $attributes }}
/>
