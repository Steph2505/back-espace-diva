{{--
    Select avec recherche (comportement « v-select »), construit sur un <select> natif :
    la soumission du formulaire, old(), required, x-model, @change et les <option> générées par Alpine (x-for) fonctionnent comme avant.

    <x-ui.select label="Magasin" name="magasin_id" :options="$magasins->pluck('entitled','id')" placeholder="Choisir…" :value="$id" required />
    <x-ui.select label="Type" name="type" x-model="form.type"> <option value="">-- Choisir --</option> … </x-ui.select>

    Props : add="modal-id" (bouton +), search-placeholder, empty-text, :searchable="false" (select natif simple), size="sm".
    L'option dont la valeur est vide sert de placeholder ; une croix permet de revenir dessus.
--}}
@props([
    'label' => null, 'name' => null, 'options' => [], 'value' => null, 'placeholder' => null,
    'required' => false, 'hint' => null, 'error' => null, 'size' => null,
    'add' => null, 'addLabel' => 'Ajouter', 'addTitle' => null,
    'searchable' => true, 'searchPlaceholder' => 'Rechercher…', 'emptyText' => 'Aucun résultat',
])

@php
    $id  = $attributes->get('id') ?? ($name ? 'f-' . trim(str_replace(['[', ']'], '-', $name), '-') . '-' . \Illuminate\Support\Str::random(4) : null);
    $err = $error ?? ($name ? $errors->first(str_replace(['[', ']'], ['.', ''], $name)) : null);

    $all        = $attributes->getAttributes();
    $modelAttrs = array_filter($all, fn ($k) => str_starts_with($k, 'x-model'), ARRAY_FILTER_USE_KEY);
    $hasModel   = !empty($modelAttrs);
    $modelBag   = new \Illuminate\View\ComponentAttributeBag($modelAttrs);
    $nativeBag  = $attributes->except(array_merge(array_keys($modelAttrs), ['id', 'wrapper-class', 'wrapper-style']));

    $sel = $hasModel ? null : ($name ? old(str_replace(['[', ']'], ['.', ''], $name), $value) : $value);
    $class = 'form-control' . ($size ? " form-control--{$size}" : '') . ($err ? ' is-invalid' : '');
@endphp

<x-ui.field :label="$label" :name="$name" :required="$required" :hint="$hint" :error="$err" :add="$add" :addLabel="$addLabel" :addTitle="$addTitle" :for="$id" :class="$attributes->get('wrapper-class')" :style="$attributes->get('wrapper-style')">

@if(!$searchable)
    {{-- Select natif simple --}}
    <select @if($name) name="{{ $name }}" @endif
            @if($id) id="{{ $id }}" @endif
            @if($required) required @endif
            {{ $attributes->except(['id', 'wrapper-class', 'wrapper-style'])->merge(['class' => $class]) }}>
        @if($placeholder)<option value="">{{ $placeholder }}</option>@endif
        @foreach($options as $k => $v)
            <option value="{{ $k }}" @selected(!is_null($sel) && (string) $sel === (string) $k)>{{ $v }}</option>
        @endforeach
        {{ $slot }}
    </select>
@else
    <div class="ss"
         x-data="uiSelect({ hasModel: {{ $hasModel ? 'true' : 'false' }}, searchPlaceholder: @js($searchPlaceholder), emptyText: @js($emptyText) })"
         @if($hasModel) x-modelable="sel" {{ $modelBag }} @endif
         :class="{ 'is-open': isOpen, 'is-disabled': dis }"
         @click.outside="close()"
         @keydown.escape.window="close()">

        {{-- Source de vérité du formulaire (masqué visuellement mais présent pour la soumission et la validation) --}}
        <select x-ref="native" class="ss__native" tabindex="-1" aria-hidden="true"
                @if($name) name="{{ $name }}" @endif
                @if($id) id="{{ $id }}" @endif
                @if($required) required @endif
                {{ $nativeBag }}>
            @if($placeholder)<option value="">{{ $placeholder }}</option>@endif
            @foreach($options as $k => $v)
                <option value="{{ $k }}" @selected(!is_null($sel) && (string) $sel === (string) $k)>{{ $v }}</option>
            @endforeach
            {{ $slot }}
        </select>

        {{-- Champ visible --}}
        <div class="{{ $class }} ss__control" x-ref="control" role="combobox" tabindex="0"
             :tabindex="dis ? -1 : 0" aria-haspopup="listbox" :aria-expanded="isOpen"
             @click="toggle()" @keydown="onControlKey($event)">
            <span class="ss__value" :class="{ 'is-placeholder': !selectedLabel }" x-text="selectedLabel || placeholder"></span>
            <span class="ss__clear" role="button" tabindex="-1" aria-label="Effacer" title="Effacer"
                  x-show="clearable" x-cloak @click="clear($event)"><i class="fas fa-times"></i></span>
            <i class="fas fa-chevron-down ss__chevron"></i>
        </div>

        {{-- Panneau : recherche + liste --}}
        <div class="ss__panel" :class="{ 'is-up': up }" x-show="isOpen" x-cloak x-transition.opacity.duration.100ms>
            <div class="ss__search">
                <i class="fas fa-search"></i>
                <input type="text" x-ref="search" x-model="q" autocomplete="off" :placeholder="searchPlaceholder"
                       @input.stop="onSearchInput()" @change.stop @keydown="onSearchKey($event)">
            </div>
            <ul class="ss__list" x-ref="list" role="listbox">
                <template x-for="(o, i) in filtered" :key="o.value + '|' + i">
                    <li class="ss__option" role="option"
                        :class="{ 'is-selected': String(o.value) === String(sel ?? ''), 'is-active': i === act, 'is-disabled': o.disabled }"
                        :aria-selected="String(o.value) === String(sel ?? '')"
                        @click="choose(o)" @mouseenter="act = i" x-text="o.label"></li>
                </template>
                <li class="ss__empty" x-show="filtered.length === 0" x-text="emptyText"></li>
            </ul>
        </div>
    </div>
@endif

</x-ui.field>
