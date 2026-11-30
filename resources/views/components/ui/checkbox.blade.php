{{--
    <x-ui.checkbox name="actif" label="Actif" :checked="$u->actif" />
    <x-ui.checkbox name="actif" label="Actif" switch />       → interrupteur
    <x-ui.checkbox type="radio" name="mode" value="cash" label="Espèces" />
--}}
@props(['label' => null, 'name' => null, 'value' => '1', 'checked' => false, 'switch' => false, 'type' => 'checkbox'])

<label class="{{ $switch ? 'switch' : 'form-check' }}">
    <input type="{{ $type }}"
           @if($name) name="{{ $name }}" @endif
           value="{{ $value }}"
           @checked($checked)
           {{ $attributes }}>
    @if($switch)<span class="switch__track"></span>@endif
    @if($label)<span>{{ $label }}</span>@endif
</label>
