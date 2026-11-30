{{--
    <x-ui.input label="Nom" name="entitled" required placeholder="…" />
    <x-ui.input label="Date" name="date" type="date" :value="$x" />
    <x-ui.input label="Prix" name="prix" type="number" step="0.01" icon="fas fa-coins" suffix="FCFA" />
    Les attributs Alpine (x-model, :name, @input…) sont transmis à <input>.
--}}
@props([
    'label' => null, 'name' => null, 'type' => 'text', 'value' => null,
    'required' => false, 'hint' => null, 'error' => null,
    'icon' => null, 'prefix' => null, 'suffix' => null, 'size' => null,
])

@php
    $id    = $attributes->get('id') ?? ($name ? 'f-' . trim(str_replace(['[', ']'], '-', $name), '-') . '-' . \Illuminate\Support\Str::random(4) : null);
    $err   = $error ?? ($name ? $errors->first(str_replace(['[', ']'], ['.', ''], $name)) : null);
    $hasModel = collect($attributes->getAttributes())->keys()->contains(fn ($k) => str_starts_with($k, 'x-model'));
    $val   = $type === 'password' || $hasModel ? null : ($name ? old(str_replace(['[', ']'], ['.', ''], $name), $value) : $value);
    $class = 'form-control' . ($size ? " form-control--{$size}" : '') . ($err ? ' is-invalid' : '');
    $group = $prefix || $suffix;
    // Champ mot de passe : bouton « œil » pour afficher / masquer la saisie
    $motDePasse = $type === 'password' && !$group && !$icon;
@endphp

<x-ui.field :label="$label" :name="$name" :required="$required" :hint="$hint" :error="$err" :for="$id"
            :class="$attributes->get('wrapper-class')" :style="$attributes->get('wrapper-style')">
    @if($group)
        <div class="input-group">
            @if($prefix)<span class="input-group__addon">{{ $prefix }}</span>@endif
    @elseif($icon)
        <div class="field-icon"><i class="{{ $icon }}"></i>
    @endif

    @if($motDePasse)<div class="password-field">@endif
    <input type="{{ $type }}"
           @if($name) name="{{ $name }}" @endif
           @if($id) id="{{ $id }}" @endif
           @if(!is_null($val)) value="{{ $val }}" @endif
           @if($required) required @endif
           {{ $attributes->except(['id', 'wrapper-class', 'wrapper-style'])->merge(['class' => $class]) }}>
    @if($motDePasse)
        {{-- JavaScript minimal et autonome : fonctionne aussi sur les pages sans le script de l'application (connexion) --}}
        <button type="button" class="password-field__toggle" title="Afficher le mot de passe" aria-label="Afficher le mot de passe" aria-pressed="false"
                onclick="const i=this.parentElement.querySelector('input'),v=i.type==='password';i.type=v?'text':'password';this.setAttribute('aria-pressed',v);this.title=this.ariaLabel=v?'Masquer le mot de passe':'Afficher le mot de passe';this.firstElementChild.className=v?'fas fa-eye-slash':'fas fa-eye';i.focus();">
            <i class="fas fa-eye"></i>
        </button>
    </div>
    @endif

    @if($group)
            @if($suffix)<span class="input-group__addon">{{ $suffix }}</span>@endif
        </div>
    @elseif($icon)
        </div>
    @endif
</x-ui.field>
