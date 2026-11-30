{{--
    Enveloppe d'un champ : libellé, astérisque, aide, erreur de validation.
    Utilisée par input / select / textarea ; utilisable seule autour d'un champ custom.
    <x-ui.field label="Nom" name="entitled" required hint="…">
    Option add="modal-id" : affiche « + Ajouter » à côté du libellé (ouvre la modale) ; add-title="…" fixe l'infobulle. <input class="form-control"> </x-ui.field>
--}}
@props(['label' => null, 'name' => null, 'required' => false, 'hint' => null, 'error' => null, 'for' => null, 'add' => null, 'addLabel' => 'Ajouter', 'addTitle' => null])

@php
    $error ??= $name ? $errors->first(str_replace(['[', ']'], ['.', ''], rtrim($name, '[]'))) : null;
@endphp

<div {{ $attributes->only(['class', 'style'])->merge(['class' => 'form-group']) }}>
    @if($label && $add)
        <div class="form-label-row">
            <label @if($for) for="{{ $for }}" @endif class="@if($required) is-required @endif">{{ $label }}</label>
            <button type="button" class="form-label-row__add" @click="$dispatch('open-modal', '{{ $add }}')"
                    title="{{ $addTitle ?? ($addLabel . ' : ' . $label) }}" aria-label="{{ $addTitle ?? ($addLabel . ' : ' . $label) }}">
                <i class="fas fa-plus"></i>
            </button>
        </div>
    @elseif($label)
        <label @if($for) for="{{ $for }}" @endif class="@if($required) is-required @endif">{{ $label }}</label>
    @endif

    {{ $slot }}

    @if($error)
        <p class="form-error">{{ $error }}</p>
    @elseif($hint)
        <p class="form-hint">{{ $hint }}</p>
    @endif
</div>
