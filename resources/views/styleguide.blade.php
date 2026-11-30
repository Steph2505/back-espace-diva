<x-layout.app title="Guide de style">

<div class="page-header">
    <div class="page-header__title">
        <h1>Guide de style</h1>
        <p>Catalogue des composants UI — sources : <code>resources/sass/components</code> et <code>resources/views/components/ui</code></p>
    </div>
</div>

<div x-data="{ tab: 'a', page: 3, dd: false, tags: ['Mèches', 'Huiles', 'Soins'] }">

{{-- ── Couleurs ─────────────────────────────────────────────────────────── --}}
<x-ui.card title="Couleurs de la charte" icon="fas fa-palette">
    <div class="tag-list">
        @foreach(['primary','secondary','success','danger','warning','info','dark'] as $c)
            <span class="badge badge--solid badge--{{ $c }}">{{ $c }}</span>
        @endforeach
    </div>
</x-ui.card>

{{-- ── Boutons ──────────────────────────────────────────────────────────── --}}
<x-ui.card title="Boutons" icon="fas fa-hand-pointer">
    <p class="fs-sm text-muted mb-1">Pleins</p>
    <div class="btn-bar mb-2">
        @foreach(['primary','secondary','success','danger','warning','info'] as $c)
            <x-ui.button :color="$c">{{ ucfirst($c) }}</x-ui.button>
        @endforeach
    </div>
    <p class="fs-sm text-muted mb-1">Contour / doux / ghost / lien</p>
    <div class="btn-bar mb-2">
        <x-ui.button variant="outline">Outline</x-ui.button>
        <x-ui.button variant="outline" color="danger">Outline danger</x-ui.button>
        <x-ui.button variant="soft" color="info">Soft info</x-ui.button>
        <x-ui.button variant="ghost">Ghost</x-ui.button>
        <x-ui.button variant="link">Lien</x-ui.button>
    </div>
    <p class="fs-sm text-muted mb-1">Tailles, icônes, états</p>
    <div class="btn-bar">
        <x-ui.button size="sm" icon="fas fa-plus">Petit</x-ui.button>
        <x-ui.button icon="fas fa-save">Normal</x-ui.button>
        <x-ui.button size="lg" icon="fas fa-check">Grand</x-ui.button>
        <x-ui.button class="btn--icon" variant="outline" icon="fas fa-trash" color="danger" aria-label="Supprimer" />
        <x-ui.button :loading="true">Chargement</x-ui.button>
        <x-ui.button disabled>Désactivé</x-ui.button>
    </div>
</x-ui.card>

{{-- ── Formulaires ──────────────────────────────────────────────────────── --}}
<x-ui.card title="Champs de formulaire" icon="fas fa-keyboard">
    <div class="form-row form-row--3">
        <x-ui.input label="Texte" name="sg_text" placeholder="ex : Mèches" required hint="Texte d'aide" />
        <x-ui.input label="Avec icône" name="sg_search" icon="fas fa-search" placeholder="Rechercher…" />
        <x-ui.input label="Prix" name="sg_prix" type="number" suffix="FCFA" value="1500" />
    </div>
    <div class="form-row form-row--3">
        <x-ui.input label="Date" name="sg_date" type="date" />
        <x-ui.input label="Heure" name="sg_time" type="time" />
        <x-ui.select label="Select" name="sg_select" placeholder="Choisir…" :options="['a' => 'Option A', 'b' => 'Option B']" />
    </div>
    <div class="form-row form-row--3">
        <x-ui.input label="En erreur" name="sg_err" error="Ce champ est obligatoire" value="abc" />
        <x-ui.input label="Désactivé" name="sg_dis" value="Lecture seule" disabled />
        <div class="form-group">
            <label>Plage de dates</label>
            <div class="date-range"><input type="date" class="form-control"><span>→</span><input type="date" class="form-control"></div>
        </div>
    </div>
    <x-ui.textarea label="Textarea" name="sg_area" rows="2" hint="Une valeur par ligne" />
    <div class="d-flex gap-3 flex-wrap">
        <x-ui.checkbox label="Case à cocher" checked />
        <x-ui.checkbox type="radio" name="sg_radio" label="Radio A" checked />
        <x-ui.checkbox type="radio" name="sg_radio" label="Radio B" />
        <x-ui.checkbox switch label="Interrupteur" checked />
    </div>
</x-ui.card>

{{-- ── Badges, tags, alertes ────────────────────────────────────────────── --}}
<div class="row">
    <div class="col-6">
        <x-ui.card title="Badges & tags" icon="fas fa-tag">
            <div class="tag-list mb-2">
                @foreach(['primary','success','warning','danger','info'] as $c)
                    <x-ui.badge :type="$c">{{ $c }}</x-ui.badge>
                @endforeach
                <span class="badge badge--stock-ok badge--dot">En stock</span>
                <span class="badge badge--stock-rupture badge--dot">Rupture</span>
            </div>
            <div class="tag-list">
                <template x-for="(t, i) in tags" :key="t">
                    <span class="tag tag--primary">
                        <span x-text="t"></span>
                        <button type="button" class="tag__remove" @click="tags.splice(i, 1)" aria-label="Retirer">&times;</button>
                    </span>
                </template>
                <x-ui.tag color="info">Info</x-ui.tag>
                <x-ui.tag outline>Neutre</x-ui.tag>
                <span class="tag tag--clickable">Cliquable</span>
            </div>
        </x-ui.card>
    </div>
    <div class="col-6">
        <x-ui.card title="Alertes" icon="fas fa-bell">
            <x-ui.alert type="success">Opération réussie.</x-ui.alert>
            <x-ui.alert type="info">Information utile.</x-ui.alert>
            <x-ui.alert type="warning">Attention au seuil de stock.</x-ui.alert>
            <x-ui.alert type="danger">Une erreur est survenue.</x-ui.alert>
        </x-ui.card>
    </div>
</div>

{{-- ── Confirmation ─────────────────────────────────────────────────────── --}}
<x-ui.card title="Confirmation avant enregistrement" icon="fas fa-question-circle">
    <p class="fs-sm text-muted mb-2">Sur un formulaire : <code>&lt;form data-confirm="Voulez-vous enregistrer ?"&gt;</code> — en JavaScript : <code>$confirm({...}).then(ok =&gt; ok &amp;&amp; …)</code></p>
    <form class="d-flex gap-1 flex-wrap" data-confirm="Voulez-vous enregistrer ce client ?" onsubmit="event.preventDefault(); alert('Formulaire soumis (démo)');">
        <x-ui.input name="sg_conf" placeholder="Nom (obligatoire)" required wrapper-style="margin-bottom:0" />
        <x-ui.button type="submit" icon="fas fa-save">Enregistrer</x-ui.button>
    </form>
    <div class="btn-bar mt-2">
        <x-ui.button color="success" variant="outline" icon="fas fa-check" @click="$confirm({ title: 'Valider', message: 'Confirmer cette action ?', color: 'success', icon: 'fas fa-check', confirmLabel: 'Valider' }).then(ok => ok && alert('Confirmé'))">Variante succès</x-ui.button>
        <x-ui.button color="danger" variant="outline" icon="fas fa-trash" @click="$confirm({ title: 'Supprimer', message: 'Cette action est irréversible.', color: 'danger', icon: 'fas fa-trash', confirmLabel: 'Supprimer' }).then(ok => ok && alert('Supprimé'))">Variante danger</x-ui.button>
    </div>
</x-ui.card>

{{-- ── Onglets + menu ───────────────────────────────────────────────────── --}}
<x-ui.card title="Onglets & menu déroulant" icon="fas fa-layer-group">
    <div class="tabs">
        <button class="tabs__item" :class="{ 'is-active': tab === 'a' }" @click="tab = 'a'">Général</button>
        <button class="tabs__item" :class="{ 'is-active': tab === 'b' }" @click="tab = 'b'">Historique <span class="badge badge--sm badge--primary">3</span></button>
    </div>
    <p x-show="tab === 'a'">Contenu de l'onglet Général.</p>
    <p x-show="tab === 'b'" x-cloak>Contenu de l'onglet Historique.</p>

    <div class="dropdown" @click.outside="dd = false">
        <x-ui.button variant="outline" size="sm" icon="fas fa-ellipsis-v" @click="dd = !dd">Actions</x-ui.button>
        <div class="dropdown__menu dropdown__menu--left" x-show="dd" x-cloak>
            <a class="dropdown__item" href="#"><i class="fas fa-pen"></i> Modifier</a>
            <a class="dropdown__item" href="#"><i class="fas fa-print"></i> Imprimer</a>
            <div class="dropdown__divider"></div>
            <button class="dropdown__item dropdown__item--danger"><i class="fas fa-trash"></i> Supprimer</button>
        </div>
    </div>
</x-ui.card>

{{-- ── Tableau + pagination ─────────────────────────────────────────────── --}}
<x-ui.card title="Tableau avec pagination" icon="fas fa-table" flush>
    <div class="table-toolbar">
        <div class="table-toolbar__filters">
            <div class="field-icon" style="max-width:260px"><i class="fas fa-search"></i><input class="form-control form-control--sm" placeholder="Rechercher…"></div>
            <select class="form-control form-control--sm" style="max-width:160px"><option>Tous les statuts</option></select>
        </div>
        <div class="table-toolbar__actions"><x-ui.button size="sm" icon="fas fa-plus">Nouveau</x-ui.button></div>
    </div>
    <x-ui.data-table :headers="['Article', 'Stock', 'Statut', '']" striped>
        <tr><td>Mèche 60 cm</td><td class="cell-num">12</td><td><x-ui.badge type="stock-ok">OK</x-ui.badge></td><td class="cell-actions"><x-ui.button size="sm" variant="ghost" icon="fas fa-pen" /></td></tr>
        <tr><td>Huile de coco</td><td class="cell-num">2</td><td><x-ui.badge type="stock-alerte">Alerte</x-ui.badge></td><td class="cell-actions"><x-ui.button size="sm" variant="ghost" icon="fas fa-pen" /></td></tr>
        <tr><td>Peigne</td><td class="cell-num">0</td><td><x-ui.badge type="stock-rupture">Rupture</x-ui.badge></td><td class="cell-actions"><x-ui.button size="sm" variant="ghost" icon="fas fa-pen" /></td></tr>
    </x-ui.data-table>
    <div class="table-footer">
        <div class="pagination-bar" style="margin-top:0">
            <span class="pagination-bar__info">Affichage de 1 à 3 sur 42 articles</span>
            <nav class="pagination">
                <button class="page-link" :disabled="page <= 1" @click="page--"><i class="fas fa-chevron-left"></i></button>
                <template x-for="n in 5" :key="n">
                    <button class="page-link" :class="{ 'is-active': page === n }" @click="page = n" x-text="n"></button>
                </template>
                <button class="page-link" :disabled="page >= 5" @click="page++"><i class="fas fa-chevron-right"></i></button>
            </nav>
        </div>
    </div>
</x-ui.card>

{{-- ── Cartes stats, vide, chargement ───────────────────────────────────── --}}
<div class="grid grid--4 mb-3">
    <x-dashboard.stat-card label="Ventes du jour" value="125 000" icon="fas fa-cash-register" trend="+12 %" />
    <x-dashboard.stat-card label="Alertes" value="3" icon="fas fa-exclamation-triangle" color="warning" />
    <x-dashboard.stat-card label="Clients" value="48" icon="fas fa-users" color="info" />
    <x-dashboard.stat-card label="Ruptures" value="1" icon="fas fa-box-open" color="danger" />
</div>

<div class="row">
    <div class="col-6">
        <x-ui.card title="État vide" icon="fas fa-inbox">
            <x-ui.empty icon="fas fa-box-open" title="Aucun article" text="Créez votre premier article pour commencer.">
                <x-ui.button size="sm" icon="fas fa-plus">Nouvel article</x-ui.button>
            </x-ui.empty>
        </x-ui.card>
    </div>
    <div class="col-6">
        <x-ui.card title="Chargement" icon="fas fa-spinner">
            <x-ui.loader />
            <div class="skeleton mb-1" style="height:1rem;width:70%"></div>
            <div class="skeleton" style="height:1rem;width:45%"></div>
        </x-ui.card>
    </div>
</div>

</div>
</x-layout.app>
