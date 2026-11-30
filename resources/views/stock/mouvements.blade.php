<x-layout.app title="Mouvements de stock">

<script>
window.__mouvementsMagasins = @json($magasins->map(fn($m) => ['id' => $m->id, 'entitled' => $m->entitled]));
</script>

<div x-data="mouvementsSearch({
    magasinsData: window.__mouvementsMagasins || [],
    typeLabel(t) { return { entree: 'Entrée', sortie: 'Sortie', ajustement: 'Ajustement', retour: 'Retour' }[t] || t; },
})">

    <div class="page-header">
        <div class="page-header__title">
            <h1>Mouvements de stock</h1>
            <p>Historique des entrées et sorties</p>
        </div>
    </div>

    {{-- Filtres centrés --}}
    <div class="filter-bar filter-bar--wide">
        <x-ui.select wrapper-class="filter-bar__select" x-model="filters.magasin_id" @change="filtrer()" aria-label="Magasin">
            <option value="">Tous les magasins</option>
            <template x-for="m in magasinsData" :key="m.id">
                <option :value="m.id" x-text="m.entitled"></option>
            </template>
        </x-ui.select>
        <x-ui.select wrapper-class="filter-bar__select" x-model="filters.type" @change="filtrer()" aria-label="Type de mouvement">
            <option value="">Tous les types</option>
            <option value="entree">Entrée</option>
            <option value="sortie">Sortie</option>
            <option value="ajustement">Ajustement</option>
            <option value="retour">Retour</option>
        </x-ui.select>
        <div class="field-icon">
            <i class="fas fa-search"></i>
            <input type="search" x-model="filters.search" @input.debounce.300ms="filtrer()"
                   class="form-control" placeholder="Rechercher un article (nom ou code)...">
        </div>
    </div>

    {{-- Période : dates + raccourcis --}}
    <div class="period-bar">
        <div class="date-range">
            <label for="mvt-debut" class="period-bar__label">Du</label>
            <input id="mvt-debut" type="date" class="form-control form-control--sm"
                   x-model="filters.date_debut" :max="filters.date_fin || null" @change="filtrer()">
            <label for="mvt-fin" class="period-bar__label">au</label>
            <input id="mvt-fin" type="date" class="form-control form-control--sm"
                   x-model="filters.date_fin" :min="filters.date_debut || null" @change="filtrer()">
        </div>

        <div class="tag-list">
            <template x-for="[cle, p] in Object.entries(periodes())" :key="cle">
                <button type="button" class="tag tag--clickable" :class="{ 'is-active': periodeActive === cle }"
                        x-text="p.label" @click="choisirPeriode(cle)"></button>
            </template>
            <button type="button" class="tag tag--clickable" x-show="periodeDefinie" x-cloak @click="effacerPeriode()"
                    title="Afficher tout l'historique">
                <i class="fas fa-times"></i> Effacer la période
            </button>
        </div>
    </div>

    <div class="table-wrapper" :class="{ 'is-fetching': loading }">
        <table class="table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Article</th>
                    <th>Magasin</th>
                    <th>Type</th>
                    <th class="cell-num">Quantité</th>
                    <th class="cell-num">Avant</th>
                    <th class="cell-num">Après</th>
                    <th>Référence</th>
                    <th>Utilisateur</th>
                </tr>
            </thead>
            <tbody>
                <template x-for="m in items" :key="m.id">
                    <tr>
                        <td class="fs-sm" style="white-space:nowrap" x-text="m.date"></td>
                        <td x-text="m.article"></td>
                        <td x-text="m.magasin"></td>
                        <td>
                            <span :class="{
                                'badge badge--success': m.type === 'entree',
                                'badge badge--danger':  m.type === 'sortie',
                                'badge badge--info':    m.type === 'ajustement',
                                'badge badge--warning': m.type === 'retour',
                            }" x-text="typeLabel(m.type)"></span>
                        </td>
                        {{-- Variation réelle : +n / −n, quel que soit le type --}}
                        <td class="cell-num">
                            <span :class="m.variation > 0 ? 'text-success' : (m.variation < 0 ? 'text-danger' : 'text-muted')"
                                  style="font-weight:600"
                                  x-text="(m.variation > 0 ? '+' : (m.variation < 0 ? '−' : '')) + Math.abs(m.variation)"></span>
                        </td>
                        <td class="cell-num" x-text="m.qty_avant"></td>
                        <td class="cell-num" x-text="m.qty_apres"></td>
                        <td>
                            <template x-if="m.reference_label">
                                <div>
                                    <div class="fs-xs text-muted" x-text="m.reference_label"></div>
                                    <a x-show="m.reference_url" :href="m.reference_url" class="fs-sm fw-600" x-text="m.reference_numero"></a>
                                    <span x-show="!m.reference_url" class="fs-sm" x-text="m.reference_numero || ''"></span>
                                </div>
                            </template>
                            <span x-show="!m.reference_label" class="text-muted">—</span>
                        </td>
                        <td x-text="m.user"></td>
                    </tr>
                </template>
                <tr x-show="loading">
                    <td colspan="9" class="text-center p-6">
                        <i class="fas fa-spinner fa-spin"></i> Chargement...
                    </td>
                </tr>
                <tr x-show="!loading && items.length === 0">
                    <td colspan="9" class="table-empty">
                        <i class="fas fa-exchange-alt"></i>
                        <p>Aucun mouvement trouvé.</p>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    {{-- Pagination --}}
    <x-ui.pagination label="mouvements" />

</div>

</x-layout.app>
