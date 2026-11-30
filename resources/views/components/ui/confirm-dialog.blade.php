{{--
    Boîte de dialogue de confirmation globale (une seule instance, incluse dans le layout).
    Pilotée par le store Alpine « confirm » (resources/js/modules/confirm.js).
    Ne pas l'utiliser directement : poser data-confirm="…" sur un <form>, ou appeler $confirm({...}).
--}}
<div class="confirm-overlay" x-data x-show="$store.confirm.open" x-cloak x-transition.opacity.duration.150ms
     @keydown.escape.window="$store.confirm.open && $store.confirm.cancel()"
     @click.self="$store.confirm.cancel()"
     x-effect="if ($store.confirm.open) $nextTick(() => $refs.ok && $refs.ok.focus())">
    <div class="confirm" :class="'confirm--' + $store.confirm.color" role="alertdialog" aria-modal="true"
         aria-labelledby="confirm-title" aria-describedby="confirm-message">
        <div class="confirm__icon"><i :class="$store.confirm.icon"></i></div>
        <h3 class="confirm__title" id="confirm-title" x-text="$store.confirm.title"></h3>
        <p class="confirm__message" id="confirm-message" x-text="$store.confirm.message"></p>
        <div class="confirm__actions">
            <button type="button" class="btn btn--ghost" x-show="!$store.confirm.hideCancel" @click="$store.confirm.cancel()" x-text="$store.confirm.cancelLabel"></button>
            <button type="button" class="btn" :class="'btn--' + $store.confirm.color" x-ref="ok"
                    @click="$store.confirm.accept()" x-text="$store.confirm.confirmLabel"></button>
        </div>
    </div>
</div>
