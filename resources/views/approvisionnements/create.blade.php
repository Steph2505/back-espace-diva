<x-layout.app title="Nouvel approvisionnement">

    <div class="page-header">
        <div class="page-header__title">
            <h1>Nouvel approvisionnement</h1>
        </div>
        <x-ui.button href="{{ route('approvisionnements.index') }}" color="ghost">
            <i class="fas fa-arrow-left"></i> Retour
        </x-ui.button>
    </div>

    <div x-data="approForm">
        <div class="row">

            <div class="col-6">
                <div class="card">
                <h5 class="card__title" style="margin-bottom:1rem">Informations générales</h5>
                <div class="form-row form-row--2">
                    <div class="form-group">
                        <label>Magasin *</label>
                        <select x-model="magasinId" class="form-control" required>
                            <option value="">-- Choisir --</option>
                            @foreach($magasins as $m)
                            <option value="{{ $m->id }}">{{ $m->entitled }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Fournisseur</label>
                        <select x-model="fournisseurId" class="form-control">
                            <option value="">-- Aucun --</option>
                            @foreach($fournisseurs as $f)
                            <option value="{{ $f->id }}">{{ $f->nom }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label>Notes</label>
                    <textarea x-model="notes" class="form-control" rows="2" placeholder="Notes..."></textarea>
                </div>
            </div>

            {{-- Ajouter article --}}
            <div class="card">
                <h5 class="card__title" style="margin-bottom:1rem">Ajouter un article</h5>
                <div class="form-row form-row--2">
                    <div class="form-group">
                        <label>Article</label>
                        <select x-model="articleSelect" class="form-control">
                            <option value="">-- Choisir --</option>
                            @foreach($articles as $a)
                            <option value="{{ $a->id }}" data-prix="{{ $a->prix_achat }}" data-nom="{{ $a->entitled }}">
                                {{ $a->entitled }}
                            </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Quantité</label>
                        <input type="number" x-model.number="articleQte" class="form-control" min="1" value="1">
                    </div>
                </div>
                <div class="form-row form-row--2">
                    <div class="form-group">
                        <label>Prix d'achat (FCFA)</label>
                        <input type="number" x-model.number="articlePrix" class="form-control" min="0" step="1">
                    </div>
                    <div class="form-group" style="display:flex;align-items:flex-end">
                        <button type="button" class="btn btn--primary btn--block" @click="ajouterArticle()">
                            <i class="fas fa-plus"></i> Ajouter
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6">
            {{-- Lignes --}}
            <div class="card">
                <h5 class="card__title" style="margin-bottom:1rem">Articles à commander</h5>
                <div x-show="lignes.length === 0" class="table-empty" style="padding:2rem">
                    <i class="fas fa-list"></i>
                    <p>Aucun article ajouté.</p>
                </div>
                <table class="table table--sm" x-show="lignes.length > 0">
                    <thead>
                        <tr><th>Article</th><th>Qté</th><th>Prix achat</th><th>Total</th><th></th></tr>
                    </thead>
                    <tbody>
                        <template x-for="(l, i) in lignes" :key="i">
                            <tr>
                                <td x-text="l.nom"></td>
                                <td x-text="l.quantite"></td>
                                <td x-text="formatMontant(l.prix_achat) + ' FCFA'"></td>
                                <td x-text="formatMontant(l.quantite * l.prix_achat) + ' FCFA'" class="fw-600"></td>
                                <td><button class="btn btn--ghost btn--sm" @click="lignes.splice(i,1);recalculer()"><i class="fas fa-times text-danger"></i></button></td>
                            </tr>
                        </template>
                    </tbody>
                </table>

                <div style="display:flex;justify-content:space-between;font-weight:700;margin-top:1rem;padding-top:.75rem;border-top:2px solid #f0f0f0">
                    <span>TOTAL</span>
                    <span x-text="formatMontant(total) + ' FCFA'" style="color:#7B3FA0"></span>
                </div>
            </div>

            <button class="btn btn--success btn--block" @click="soumettre()"
                    :disabled="lignes.length === 0 || !magasinId">
                <i class="fas fa-save"></i> Créer l'approvisionnement
            </button>
        </div>

    </div>

    {{-- Formulaire caché pour submit --}}
    <form id="appro-form" method="POST" action="{{ route('approvisionnements.store') }}" style="display:none">
        @csrf
        <input type="hidden" name="magasin_id"     x-bind:value="magasinId">
        <input type="hidden" name="fournisseur_id" x-bind:value="fournisseurId">
        <input type="hidden" name="notes"          x-bind:value="notes">
        <template x-for="(l, i) in lignes">
            <div>
                <input type="hidden" :name="`lignes[${i}][article_id]`"  :value="l.article_id">
                <input type="hidden" :name="`lignes[${i}][quantite]`"    :value="l.quantite">
                <input type="hidden" :name="`lignes[${i}][prix_achat]`"  :value="l.prix_achat">
            </div>
        </template>
    </form>

    </div>

</x-layout.app>
