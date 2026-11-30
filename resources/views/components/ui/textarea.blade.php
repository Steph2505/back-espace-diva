{{-- <x-ui.textarea label="Description" name="description" rows="3" hint="…" /> --}}
@props(['label' => null, 'name' => null, 'value' => null, 'required' => false, 'hint' => null, 'error' => null, 'rows' => 3])

@php
    $id  = $attributes->get('id') ?? ($name ? 'f-' . trim(str_replace(['[', ']'], '-', $name), '-') . '-' . \Illuminate\Support\Str::random(4) : null);
    $err = $error ?? ($name ? $errors->first(str_replace(['[', ']'], ['.', ''], $name)) : null);
    $hasModel = collect($attributes->getAttributes())->keys()->contains(fn ($k) => str_starts_with($k, 'x-model'));
    $val = $hasModel ? null : ($name ? old(str_replace(['[', ']'], ['.', ''], $name), $value) : $value);
@endphp

<x-ui.field :label="$label" :name="$name" :required="$required" :hint="$hint" :error="$err" :for="$id" :class="$attributes->get('wrapper-class')" :style="$attributes->get('wrapper-style')">
    <textarea rows="{{ $rows }}"
              @if($name) name="{{ $name }}" @endif
              @if($id) id="{{ $id }}" @endif
              @if($required) required @endif
              {{ $attributes->except(['id', 'wrapper-class', 'wrapper-style'])->merge(['class' => 'form-control' . ($err ? ' is-invalid' : '')]) }}>{{ $val }}</textarea>
</x-ui.field>
