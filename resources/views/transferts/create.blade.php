<x-layout.app title="Nouveau transfert">

    <div class="page-header">
        <div class="page-header__title">
            <h1>Nouveau transfert</h1>
            <p>Déplacer un ou plusieurs articles entre magasins</p>
        </div>
        <x-ui.button href="{{ route('transferts.index') }}" color="ghost">
            <i class="fas fa-arrow-left"></i> Retour
        </x-ui.button>
    </div>

    @php
        $liste = fn ($magasins) => $magasins->map(fn ($m) => ['id' => $m->id, 'nom' => $m->entitled])->values();
    @endphp

    <div x-data="transfertForm({
            sources:      @js($liste($magasinsSource)),
            destinations: @js($liste($magasinsDestination)),
            source:       @js(old('magasin_source_id')),
            destination:  @js(old('magasin_destination_id')),
            lignes:       @js(old('lignes', [])),
         })">

        <form method="POST" action="{{ route('transferts.store') }}"
              x-bind:data-confirm="messageConfirmation"
              data-confirm="Voulez-vous initier ce transfert de stock ?"
              data-confirm-title="Confirmer le transfert" data-confirm-label="Initier le transfert"
              data-confirm-icon="fas fa-paper-plane">
            @csrf

            {{-- Actions en haut du formulaire --}}
            <div class="form-actions form-actions--top">
                <a href="{{ route('transferts.index') }}" class="btn btn--ghost">Annuler</a>
                <button type="submit" class="btn btn--primary" :disabled="!peutEnvoyer"
                        :title="peutEnvoyer ? '' : 'Choisissez les magasins et ajoutez au moins un article'">
                    <i class="fas fa-paper-plane"></i> Initier le transfert
                </button>
            </div>

            {{-- Magasins : source ≠ destination, chaque liste exclut le choix de l'autre --}}
            <div class="card">
                <h5 class="card__title mb-2">Magasins</h5>
                <div class="form-row form-row--2">
                    <x-ui.select label="Magasin source" name="magasin_source_id" required x-model="source">
                        <option value="">-- Choisir --</option>
                        <template x-for="m in sourcesDispo" :key="m.id">
                            <option :value="m.id" x-text="m.nom"></option>
                        </template>
                    </x-ui.select>
                    <x-ui.select label="Magasin destination" name="magasin_destination_id" required x-model="destination"
                                 hint="Doit être différent du magasin source.">
                        <option value="">-- Choisir --</option>
                        <template x-for="m in destinationsDispo" :key="m.id">
                            <option :value="m.id" x-text="m.nom"></option>
                        </template>
                    </x-ui.select>
                </div>
            </div>

            {{-- Articles à transférer --}}
            <div class="card">
                <h5 class="card__title mb-2">Articles à transférer</h5>

                {{-- Ajout d'une ligne (ces champs ne sont pas envoyés : seules les lignes le sont) --}}
                <div class="form-row form-row--add">
                    <x-ui.select label="Article" x-model="articleSelect" x-bind:disabled="!source || chargement">
                        <option value="" x-text="placeholderArticle"></option>
                        <template x-for="a in articlesDispo" :key="a.article_id">
                            <option :value="a.article_id" x-text="`${a.article?.entitled} — Stock : ${a.qty_stock}`"></option>
                        </template>
                    </x-ui.select>
                    <x-ui.input label="Quantité" type="number" min="1" step="1" x-model.number="articleQte"
                                x-bind:max="stockDispo || null" x-bind:disabled="!articleChoisi" />
                    <div class="form-group">
                        <button type="button" class="btn btn--primary btn--block" @click="ajouterLigne()" :disabled="!articleChoisi">
                            <i class="fas fa-plus"></i> Ajouter
                        </button>
                    </div>
                </div>
                <p class="form-hint" style="margin-top:-.5rem" x-show="articleChoisi" x-cloak>
                    Stock disponible : <strong x-text="stockDispo"></strong> <span x-text="articleChoisi?.article?.unite"></span>
                </p>
                <p class="form-error" x-show="ajoutErreur" x-text="ajoutErreur" x-cloak></p>
                <p class="form-hint" style="color:#b9770e" x-show="avertissement" x-text="avertissement" x-cloak></p>

                {{-- Lignes du transfert --}}
                <div x-show="lignes.length === 0" class="table-empty p-6">
                    <i class="fas fa-boxes"></i>
                    <p x-text="source ? 'Aucun article ajouté.' : 'Choisissez d\'abord le magasin source.'"></p>
                </div>

                <div class="table-wrapper" x-show="lignes.length > 0" x-cloak style="box-shadow:none;border:1px solid #f0f0f0">
                    <table class="table table--sm table--edit">
                        <thead>
                            <tr>
                                <th>Article</th>
                                <th class="cell-num">Stock dispo.</th>
                                <th class="cell-num">Quantité à transférer</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="(l, i) in lignes" :key="l.article_id">
                                <tr>
                                    <td>
                                        <strong x-text="l.nom"></strong>
                                        <span class="fs-xs text-muted" x-text="l.code ? ' — ' + l.code : ''"></span>
                                    </td>
                                    <td class="cell-num"><span x-text="l.stock"></span> <span class="fs-sm text-muted" x-text="l.unite"></span></td>
                                    <td class="cell-num">
                                        <input type="number" class="form-control form-control--sm cell-input" min="1" step="1"
                                               :max="l.stock" x-model.number="l.quantite" :class="{ 'is-invalid': ligneInvalide(l) }"
                                               aria-label="Quantité">
                                    </td>
                                    <td class="cell-actions">
                                        <button type="button" class="btn btn--ghost btn--sm" title="Retirer cet article" @click="retirerLigne(i)">
                                            <i class="fas fa-times text-danger"></i>
                                        </button>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="2" class="cell-num" style="padding:.75rem 1rem;font-weight:700">TOTAL</td>
                                <td class="cell-num" style="padding:.75rem 1rem;font-weight:700;color:#7B3FA0">
                                    <span x-text="quantiteTotale"></span> unité(s) · <span x-text="lignes.length"></span> article(s)
                                </td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                <p class="form-error" x-show="lignesInvalides" x-cloak style="margin-top:.5rem">
                    Corrigez les lignes en rouge : quantité entière, d'au moins 1 et au plus égale au stock disponible.
                </p>
                @error('lignes')<p class="form-error">{{ $message }}</p>@enderror

                {{-- Lignes envoyées au serveur --}}
                <template x-for="(l, i) in lignes" :key="'h' + l.article_id">
                    <div>
                        <input type="hidden" :name="`lignes[${i}][article_id]`" :value="l.article_id">
                        <input type="hidden" :name="`lignes[${i}][quantite]`"   :value="l.quantite">
                    </div>
                </template>
            </div>

            <div class="card">
                <x-ui.textarea label="Notes" name="notes" rows="2" placeholder="Raison du transfert..." :value="old('notes')" wrapper-style="margin-bottom:0" />
            </div>
        </form>
    </div>

</x-layout.app>
