<x-layout.app title="Ventes">

<div x-data="ventesSearch()">

    <div class="page-header">
        <div class="page-header__title">
            <h1>Ventes</h1>
            <p>Historique des ventes</p>
        </div>
        <x-ui.button href="{{ route('ventes.create') }}" color="primary">
            <i class="fas fa-plus"></i> Nouvelle vente
        </x-ui.button>
    </div>

    {{-- Filtres centrés --}}
    <div class="filter-bar filter-bar--wide">
        <div class="field-icon">
            <i class="fas fa-search"></i>
            <input type="search" x-model="filters.search" @input.debounce.300ms="filtrer()"
                   class="form-control" placeholder="N° de vente, client, magasin...">
        </div>
        @if(($magasins ?? collect())->count() > 1)
        <x-ui.select wrapper-class="filter-bar__select" x-model="filters.magasin_id" @change="filtrer()" aria-label="Magasin">
            <option value="">Tous les magasins</option>
            @foreach($magasins as $m)
                <option value="{{ $m->id }}">{{ $m->entitled }}</option>
            @endforeach
        </x-ui.select>
        @endif
        <x-ui.select wrapper-class="filter-bar__select" x-model="filters.statut" @change="filtrer()" aria-label="Statut">
            <option value="">Tous les statuts</option>
            <option value="brouillon">Brouillon</option>
            <option value="validée">Validée</option>
            <option value="annulée">Annulée</option>
        </x-ui.select>
    </div>

    {{-- Période : dates + raccourcis --}}
    <div class="period-bar">
        <div class="date-range">
            <label for="vte-debut" class="period-bar__label">Du</label>
            <input id="vte-debut" type="date" class="form-control form-control--sm"
                   x-model="filters.date_debut" :max="filters.date_fin || null" @change="filtrer()">
            <label for="vte-fin" class="period-bar__label">au</label>
            <input id="vte-fin" type="date" class="form-control form-control--sm"
                   x-model="filters.date_fin" :min="filters.date_debut || null" @change="filtrer()">
        </div>

        <div class="tag-list">
            <template x-for="[cle, p] in Object.entries(periodes())" :key="cle">
                <button type="button" class="tag tag--clickable" :class="{ 'is-active': periodeActive === cle }"
                        x-text="p.label" @click="choisirPeriode(cle)"></button>
            </template>
            <button type="button" class="tag tag--clickable" x-show="periodeDefinie" x-cloak @click="effacerPeriode()"
                    title="Afficher toutes les ventes">
                <i class="fas fa-times"></i> Effacer la période
            </button>
        </div>
    </div>

    <div class="table-wrapper" :class="{ 'is-fetching': loading }">
        <table class="table">
            <thead>
                <tr>
                    <th>N° vente</th>
                    <th>Date</th>
                    <th>Client</th>
                    <th>Magasin</th>
                    <th class="cell-num">Montant</th>
                    <th>Paiement</th>
                    <th class="cell-num">Reste</th>
                    <th>Statut</th>
                    <th class="cell-num">Actions</th>
                </tr>
            </thead>
            <tbody>
                <template x-for="v in items" :key="v.id">
                    <tr>
                        <td style="white-space:nowrap"><strong x-text="v.numero"></strong></td>
                        <td style="white-space:nowrap" x-text="v.date"></td>
                        <td x-text="v.client ? (v.client.nom + ' ' + (v.client.prenom || '')).trim() : 'Client de passage'"></td>
                        <td style="white-space:nowrap" x-text="v.magasin.entitled"></td>
                        <td class="cell-num"><strong x-text="formatMontant(v.montant_total) + ' FCFA'"></strong></td>
                        <td><span :class="paiementClasse(v)" x-text="paiementLabel(v)"></span></td>
                        <td class="cell-num">
                            <span x-show="v.paiement" :class="v.reste_a_payer > 0 ? 'text-danger' : 'text-muted'"
                                  x-text="formatMontant(v.reste_a_payer) + ' FCFA'"></span>
                            <span x-show="!v.paiement" class="text-muted">—</span>
                        </td>
                        <td>
                            <span :class="{
                                'badge badge--success': v.statut === 'validée',
                                'badge badge--danger':  v.statut === 'annulée',
                                'badge badge--info':    v.statut === 'brouillon'
                            }" x-text="v.statut.charAt(0).toUpperCase() + v.statut.slice(1)"></span>
                        </td>
                        <td class="cell-actions">
                            <a :href="'/ventes/' + v.id" class="btn btn--outline btn--sm" title="Voir le détail">
                                <i class="fas fa-eye"></i>
                            </a>
                            <a :href="'/ventes/' + v.id + '/print'" target="_blank" class="btn btn--ghost btn--sm" title="Imprimer">
                                <i class="fas fa-print"></i>
                            </a>
                        </td>
                    </tr>
                </template>
                <tr x-show="loading">
                    <td colspan="9" class="text-center p-6">
                        <i class="fas fa-spinner fa-spin"></i> Chargement...
                    </td>
                </tr>
                <tr x-show="!loading && items.length === 0">
                    <td colspan="9" class="table-empty">
                        <i class="fas fa-file-invoice"></i>
                        <p>Aucune vente trouvée.</p>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    <x-ui.pagination label="ventes" />

</div>

</x-layout.app>
