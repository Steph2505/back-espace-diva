<x-layout.app title="Nouvelle vente">

    <div class="page-header">
        <div class="page-header__title">
            <h1>Nouvelle vente</h1>
        </div>
        <x-ui.button href="{{ route('ventes.index') }}" color="ghost">
            <i class="fas fa-arrow-left"></i> Retour
        </x-ui.button>
    </div>

    @php
        $magasinsJs = $magasins->map(fn ($m) => ['id' => $m->id, 'entitled' => $m->entitled])->values();
        $clientsJs  = $clients->map(fn ($c) => ['id' => $c->id, 'nom' => $c->nom, 'prenom' => $c->prenom, 'type_client' => $c->type_client])->values();
    @endphp

    <div x-data="caisse({ magasins: @js($magasinsJs), clients: @js($clientsJs) })">
        <div class="row">

            {{-- ── Colonne gauche : informations, ajout d'article, notes ── --}}
            <div class="col-6">

                <div class="card">
                    <h5 class="card__title mb-2">Informations générales</h5>
                    <div class="form-row form-row--2">
                        @if($magasins->count() === 1)
                            {{-- Un seul magasin : affiché, sans choix à faire --}}
                            <div class="form-group">
                                <label>Magasin</label>
                                <div class="pill-info"><i class="fas fa-store"></i> {{ $magasins->first()->entitled }}</div>
                            </div>
                        @else
                            <x-ui.select label="Magasin" required x-model="magasinId">
                                <option value="">-- Choisir --</option>
                                @foreach($magasins as $m)
                                    <option value="{{ $m->id }}">{{ $m->entitled }}</option>
                                @endforeach
                            </x-ui.select>
                        @endif

                        <x-ui.select label="Client (facultatif)" x-model="clientId"
                                     hint="Un client « gros » bénéficie du prix de gros.">
                            <option value="">-- Aucun client --</option>
                            @foreach($clients as $c)
                                <option value="{{ $c->id }}">{{ trim($c->nom . ' ' . $c->prenom) }}{{ $c->type_client === 'gros' ? ' (gros)' : '' }}</option>
                            @endforeach
                        </x-ui.select>
                    </div>
                </div>

                <div class="card">
                    <h5 class="card__title mb-2">Ajouter un article</h5>

                    {{-- Article, quantité et prix unitaire sur une seule ligne --}}
                    <div class="form-row form-row--article">
                        <x-ui.select label="Article" x-model="articleSelect" x-bind:disabled="!magasinId || chargement">
                            <option value="" x-text="placeholderArticle"></option>
                            <template x-for="s in articlesDispo" :key="s.article_id">
                                <option :value="s.article_id" x-text="`${s.article?.entitled} — Stock : ${s.qty_stock}`"></option>
                            </template>
                        </x-ui.select>
                        <x-ui.input label="Quantité" type="number" min="1" step="1" x-model.number="articleQte"
                                    x-bind:max="stockDispo || null" x-bind:disabled="!articleChoisi" />
                        <x-ui.input label="Prix (FCFA)" type="number" min="1" step="1" x-model.number="articlePrix"
                                    placeholder="1 minimum" x-bind:disabled="!articleChoisi" />
                    </div>
                    <p class="form-hint" style="margin-top:-.5rem" x-show="articleChoisi" x-cloak>
                        Stock disponible : <strong x-text="stockDispo"></strong> <span x-text="articleChoisi?.article?.unite"></span>
                        <template x-if="estGros"><span> · tarif de gros appliqué</span></template>
                    </p>
                    <button type="button" class="btn btn--primary btn--block" @click="ajouterArticle()" :disabled="!articleChoisi">
                        <i class="fas fa-plus"></i> Ajouter à la vente
                    </button>
                    <p class="form-error" x-show="ajoutErreur" x-text="ajoutErreur" x-cloak></p>
                </div>

                <div class="card">
                    <h5 class="card__title mb-2">Notes</h5>
                    <x-ui.textarea x-model="notes" rows="2" placeholder="Notes facultatives..." wrapper-style="margin-bottom:0" />
                </div>
            </div>

            {{-- ── Colonne droite : lignes, total et validation ── --}}
            <div class="col-6">
                <div class="card">
                    <h5 class="card__title mb-2">Articles de la vente</h5>

                    <div x-show="lignes.length === 0" class="table-empty p-6">
                        <i class="fas fa-shopping-basket"></i>
                        <p x-text="magasinId ? 'Aucun article ajouté.' : 'Choisissez d\'abord le magasin.'"></p>
                    </div>

                    <table class="table table--sm table--edit" x-show="lignes.length > 0" x-cloak>
                        <thead>
                            <tr><th>Article</th><th class="cell-num">Qté</th><th class="cell-num">Prix unit.</th><th class="cell-num">Total</th><th></th></tr>
                        </thead>
                        <tbody>
                            <template x-for="(l, i) in lignes" :key="l.article_id">
                                <tr>
                                    <td>
                                        <strong x-text="l.nom"></strong>
                                        <div class="fs-xs text-muted" style="white-space:nowrap">
                                            <span x-text="l.code"></span><span x-text="' · stock ' + l.stock"></span>
                                        </div>
                                    </td>
                                    <td class="cell-num">
                                        <input type="number" class="form-control form-control--sm cell-input" min="1" step="1" :max="l.stock"
                                               x-model.number="l.quantite" :class="{ 'is-invalid': quantiteInvalide(l) }" aria-label="Quantité">
                                    </td>
                                    <td class="cell-num">
                                        <input type="number" class="form-control form-control--sm cell-input cell-input--prix" min="1" step="1"
                                               x-model.number="l.prix_unitaire" @input="l.prixModifie = true"
                                               :class="{ 'is-invalid': prixInvalide(l) }" aria-label="Prix unitaire">
                                    </td>
                                    <td class="cell-num fw-600" x-text="formatMontant((Number(l.quantite) || 0) * (Number(l.prix_unitaire) || 0)) + ' FCFA'"></td>
                                    <td class="cell-actions">
                                        <button type="button" class="btn btn--ghost btn--sm" title="Retirer cet article" @click="retirerLigne(i)">
                                            <i class="fas fa-times text-danger"></i>
                                        </button>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                    <p class="form-error" x-show="lignesInvalides" x-cloak style="margin-top:.5rem">
                        Corrigez les lignes en rouge : quantité entière d'au moins 1 et au plus égale au stock, prix d'au moins 1.
                    </p>

                    {{-- Totaux --}}
                    <div class="totals">
                        <div class="totals__row">
                            <span>Sous-total</span>
                            <span x-text="formatMontant(sousTotal) + ' FCFA'"></span>
                        </div>
                        <div class="totals__row">
                            <span>Remise (%)</span>
                            <input type="number" class="form-control form-control--sm cell-input" min="0" max="100" step="0.5"
                                   x-model.number="remise" :class="{ 'is-invalid': remiseInvalide }" aria-label="Remise en pourcentage">
                        </div>
                        <div class="totals__row" x-show="montantRemise > 0" x-cloak>
                            <span class="text-muted">Montant de la remise</span>
                            <span class="text-danger" x-text="'− ' + formatMontant(montantRemise) + ' FCFA'"></span>
                        </div>
                        <div class="totals__row totals__row--total">
                            <span>TOTAL</span>
                            <span class="text-primary" x-text="formatMontant(total) + ' FCFA'"></span>
                        </div>
                        <p class="form-error" x-show="remiseInvalide" x-cloak>La remise doit être comprise entre 0 et 100 %.</p>
                    </div>
                </div>

                <button type="button" class="btn btn--success btn--block"
                        @click="$confirm({ title: 'Créer la vente', message: messageConfirmation, confirmLabel: 'Créer la vente', color: 'success', icon: 'fas fa-cash-register' }).then(ok => ok && validerVente())"
                        :disabled="!peutCreer">
                    <i class="fas fa-check"></i> Créer la vente
                </button>

                <div x-show="erreur" x-cloak class="alert alert--danger" style="margin-top:.75rem;white-space:pre-line">
                    <i class="fas fa-exclamation-circle"></i><div x-text="erreur"></div>
                </div>
            </div>
        </div>
    </div>

</x-layout.app>
