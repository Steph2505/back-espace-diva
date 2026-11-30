{{--
    Pagination des listes Alpine (AJAX).
    Attend dans le x-data parent : currentPage, lastPage, perPage, total, changePage(n)

    <x-ui.pagination label="clients" />            → « Affichage de 1 à 10 sur 42 clients »  + Précédent / Page 1 / 5 / Suivant
    <x-ui.pagination label="catégorie(s)" compact /> → « Page 1 / 5 — 42 catégorie(s) »        + ‹ ›
--}}
@props(['label' => 'résultats', 'compact' => false])

<div class="pagination-bar" x-show="total > 0" {{ $attributes }}>
    @if($compact)
        <span class="pagination-bar__info"
              x-text="'Page ' + currentPage + ' / ' + lastPage + ' — ' + total + ' ' + {{ Js::from($label) }}"></span>
    @else
        <span class="pagination-bar__info"
              x-text="'Affichage de ' + ((currentPage-1)*perPage+1) + ' à ' + Math.min(currentPage*perPage,total) + ' sur ' + total + ' ' + {{ Js::from($label) }}"></span>
    @endif

    <nav class="pagination" aria-label="Pagination">
        <button type="button" class="btn btn--outline btn--sm"
                @click="changePage(currentPage-1)" :disabled="currentPage<=1" aria-label="Page précédente">
            <i class="fas fa-chevron-left"></i>@unless($compact) Précédent @endunless
        </button>

        @unless($compact)
            <span class="pagination-bar__info" style="padding:0 .5rem">
                Page <span x-text="currentPage"></span> / <span x-text="lastPage"></span>
            </span>
        @endunless

        <button type="button" class="btn btn--outline btn--sm"
                @click="changePage(currentPage+1)" :disabled="currentPage>=lastPage" aria-label="Page suivante">
            @unless($compact) Suivant @endunless<i class="fas fa-chevron-right"></i>
        </button>
    </nav>
</div>
