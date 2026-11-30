<x-layout.app title="Nouvel approvisionnement">

    <div class="page-header">
        <div class="page-header__title">
            <h1>Nouvel approvisionnement</h1>
        </div>
        <x-ui.button href="{{ route('approvisionnements.index') }}" color="ghost">
            <i class="fas fa-arrow-left"></i> Retour
        </x-ui.button>
    </div>

    {{-- Magasin et fournisseur sont présélectionnés (premier de chaque liste) --}}
    <div x-data="approForm({ magasinId: @js($magasins->first()?->id), fournisseurId: @js($fournisseurs->first()?->id) })">
        <div class="row">

            {{-- ── Colonne gauche : informations, ajout d'article, notes ── --}}
            <div class="col-6">

                <div class="card">
                    <h5 class="card__title mb-2">Informations générales</h5>
                    <div class="form-row form-row--2">
                        <x-ui.select label="Magasin" required x-model="magasinId">
                            <option value="">-- Choisir --</option>
                            @foreach($magasins as $m)
                                <option value="{{ $m->id }}">{{ $m->entitled }}</option>
                            @endforeach
                        </x-ui.select>
                        <x-ui.select label="Fournisseur" x-model="fournisseurId">
                            <option value="">-- Aucun --</option>
                            @foreach($fournisseurs as $f)
                                <option value="{{ $f->id }}">{{ $f->nom }}</option>
                            @endforeach
                        </x-ui.select>
                    </div>
                </div>

                <div class="card">
                    <h5 class="card__title mb-2">Ajouter un article</h5>
                    {{-- Article, quantité et prix d'achat sur une seule ligne --}}
                    <div class="form-row form-row--article">
                        <x-ui.select label="Article" x-model="articleSelect">
                            <option value="">-- Choisir --</option>
                            @foreach($articles as $a)
                                <option value="{{ $a->id }}" data-prix="{{ $a->prix_achat }}" data-nom="{{ $a->entitled }}">
                                    {{ $a->entitled }}
                                </option>
                            @endforeach
                        </x-ui.select>
                        <x-ui.input label="Quantité" type="number" x-model.number="articleQte" min="1" step="1" />
                        <x-ui.input label="Prix d'achat (FCFA)" type="number" x-model.number="articlePrix" min="1" step="1"
                                    placeholder="1 minimum" />
                    </div>
                    <button type="button" class="btn btn--primary btn--block" @click="ajouterArticle()">
                        <i class="fas fa-plus"></i> Ajouter à la commande
                    </button>
                    <p class="form-error" x-show="ajoutErreur" x-text="ajoutErreur" x-cloak></p>
                </div>

                {{-- Notes : après l'ajout d'article --}}
                <div class="card">
                    <h5 class="card__title mb-2">Notes</h5>
                    <x-ui.textarea x-model="notes" rows="2" placeholder="Notes facultatives..." wrapper-style="margin-bottom:0" />
                </div>
            </div>

            {{-- ── Colonne droite : lignes et validation ── --}}
            <div class="col-6">
                <div class="card">
                    <h5 class="card__title mb-2">Articles à commander</h5>
                    <div x-show="lignes.length === 0" class="table-empty p-6">
                        <i class="fas fa-list"></i>
                        <p>Aucun article ajouté.</p>
                    </div>
                    <table class="table table--sm table--edit" x-show="lignes.length > 0">
                        <thead>
                            <tr><th>Article</th><th>Qté</th><th>Prix achat (FCFA)</th><th class="cell-num">Total</th><th></th></tr>
                        </thead>
                        <tbody>
                            <template x-for="(l, i) in lignes" :key="l.article_id">
                                <tr>
                                    <td x-text="l.nom"></td>
                                    <td>
                                        <input type="number" class="form-control form-control--sm cell-input" min="1" step="1"
                                               x-model.number="l.quantite" :class="{ 'is-invalid': quantiteInvalide(l) }"
                                               aria-label="Quantité">
                                    </td>
                                    <td>
                                        <input type="number" class="form-control form-control--sm cell-input cell-input--prix" min="1" step="1"
                                               x-model.number="l.prix_achat" :class="{ 'is-invalid': prixInvalide(l) }"
                                               aria-label="Prix d'achat">
                                    </td>
                                    <td class="cell-num fw-600" x-text="formatMontant((Number(l.quantite) || 0) * (Number(l.prix_achat) || 0)) + ' FCFA'"></td>
                                    <td>
                                        <button type="button" class="btn btn--ghost btn--sm" title="Retirer cette ligne"
                                                @click="retirerLigne(i)">
                                            <i class="fas fa-times text-danger"></i>
                                        </button>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                    <p class="form-error" x-show="lignesInvalides" x-cloak style="margin-top:.5rem">
                        Corrigez les lignes en rouge : quantité entière d'au moins 1 et prix d'achat d'au moins 1.
                    </p>

                    <div style="display:flex;justify-content:space-between;font-weight:700;margin-top:1rem;padding-top:.75rem;border-top:2px solid #f0f0f0">
                        <span>TOTAL</span>
                        <span x-text="formatMontant(total) + ' FCFA'" class="text-primary"></span>
                    </div>
                </div>

                <button type="button" class="btn btn--success btn--block"
                        @click="$confirm({ title: 'Créer l\'approvisionnement', message: 'Voulez-vous enregistrer cet approvisionnement (' + lignes.length + ' ligne(s), ' + formatMontant(total) + ' FCFA) ?', confirmLabel: 'Créer', color: 'success', icon: 'fas fa-truck-loading' }).then(ok => ok && soumettre())"
                        :disabled="lignes.length === 0 || !magasinId || lignesInvalides">
                    <i class="fas fa-save"></i> Créer l'approvisionnement
                </button>
            </div>
        </div>

        {{-- Formulaire caché soumis par soumettre() --}}
        <form id="appro-form" method="POST" action="{{ route('approvisionnements.store') }}" style="display:none">
            @csrf
            <input type="hidden" name="magasin_id"     x-bind:value="magasinId">
            <input type="hidden" name="fournisseur_id" x-bind:value="fournisseurId">
            <input type="hidden" name="notes"          x-bind:value="notes">
            <template x-for="(l, i) in lignes" :key="l.article_id">
                <div>
                    <input type="hidden" :name="`lignes[${i}][article_id]`"  :value="l.article_id">
                    <input type="hidden" :name="`lignes[${i}][quantite]`"    :value="l.quantite">
                    <input type="hidden" :name="`lignes[${i}][prix_achat]`"  :value="l.prix_achat">
                </div>
            </template>
        </form>
    </div>

</x-layout.app>
