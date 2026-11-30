@props(['id', 'title', 'size' => ''])

<div x-data="{ open: false }" id="{{ $id }}" x-on:open-modal.window="if($event.detail === '{{ $id }}') open = true"
     x-on:close-modal.window="if($event.detail === '{{ $id }}') open = false">
    <div x-show="open" class="modal-overlay" @click.self="open = false" x-transition>
        <div class="modal {{ $size ? 'modal--'.$size : '' }}">
            <div class="modal__header">
                <h5>{{ $title }}</h5>
                <button class="modal__close" @click="open = false">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal__body">
                {{ $slot }}
            </div>
            @isset($footer)
            <div class="modal__footer">{{ $footer }}</div>
            @endisset
        </div>
    </div>
</div>
