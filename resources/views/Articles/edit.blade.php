<x-layout.app :title="'Modifier — ' . $article->entitled">

<div x-data="{
    categorieId:    '{{ old('categorie_id', $article->categorie_id) }}',
    sousCategories: @json($article->categorie ? $article->categorie->sousCategories : []),
    unites:         @json($unites->pluck('nom')),
    newUnite:       '',
    newSousCat:     '',
    savingUnite:    false,
    savingSousCat:  false,
    successMsg:     '',

    async loadSousCategories() {
        if (!this.categorieId) { this.sousCategories = []; return; }
        try {
            const res = await fetch('/api/ajax/categories/sous?categorie_id=' + this.categorieId, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            this.sousCategories = await res.json();
        } catch (e) { this.sousCategories = []; }
    },

    async ajouterUnite() {
        if (!this.newUnite.trim()) return;
        this.savingUnite = true;
        try {
            const token = document.querySelector('meta[name=csrf-token]').content;
            const res = await fetch('/unites', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, 'Accept': 'application/json' },
                body: JSON.stringify({ nom: this.newUnite.trim() })
            });
            const data = await res.json();
            if (data.nom) { this.unites.push(data.nom); this.successMsg = 'Unité ajoutée.'; this.newUnite = ''; setTimeout(() => this.successMsg = '', 3000); }
        } finally { this.savingUnite = false; }
    },

    async ajouterSousCat() {
        if (!this.newSousCat.trim() || !this.categorieId) return;
        this.savingSousCat = true;
        try {
            const token = document.querySelector('meta[name=csrf-token]').content;
            const res = await fetch('/sous-categories', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, 'Accept': 'application/json' },
                body: JSON.stringify({ categorie_id: this.categorieId, entitled: this.newSousCat.trim() })
            });
            const data = await res.json();
            if (data.id) { this.sousCategories.push(data); this.successMsg = 'Sous-catégorie ajoutée.'; this.newSousCat = ''; setTimeout(() => this.successMsg = '', 3000); }
        } finally { this.savingSousCat = false; }
    },
}">

    <div class="page-header">
        <div class="page-header__title">
            <h1>Modifier l'article</h1>
            <p>{{ $article->entitled }}</p>
        </div>
        <x-ui.button href="{{ route('articles.index') }}" color="ghost">
            <i class="fas fa-arrow-left"></i> Retour
        </x-ui.button>
    </div>

    <div x-show="successMsg" x-text="successMsg"
         style="background:#d4edda;color:#155724;padding:.6rem 1rem;border-radius:.375rem;margin-bottom:1rem;font-size:.875rem"></div>

    <div class="card" style="max-width:760px">
        <form method="POST" action="{{ route('articles.update', $article->id) }}" enctype="multipart/form-data">
            @csrf @method('PUT')

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;margin-bottom:.75rem">
                <div class="form-group">
                    <label>Désignation *</label>
                    <input type="text" name="entitled" class="form-control {{ $errors->has('entitled') ? 'is-invalid' : '' }}"
                           value="{{ old('entitled', $article->entitled) }}" required>
                    @error('entitled')<p class="form-error">{{ $message }}</p>@enderror
                </div>
                <div class="form-group">
                    <label>Code *</label>
                    <input type="text" name="code" class="form-control"
                           value="{{ old('code', $article->code) }}" required>
                </div>
            </div>

            {{-- Catégorie + sous-catégorie --}}
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;margin-bottom:.75rem">
                <div class="form-group">
                    <label>Catégorie *</label>
                    <select name="categorie_id" class="form-control" required
                            x-model="categorieId" @change="loadSousCategories()">
                        <option value="">-- Choisir --</option>
                        @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" {{ old('categorie_id', $article->categorie_id) == $cat->id ? 'selected' : '' }}>
                            {{ $cat->name }}
                        </option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:.3rem">
                        <label style="margin:0">Sous-catégorie</label>
                        <button type="button"
                                @click="if(!categorieId){alert('Choisissez d\'abord une catégorie');return;}$dispatch('open-modal','modal-new-souscat')"
                                style="font-size:.75rem;color:#7B3FA0;background:none;border:none;cursor:pointer;padding:0">
                            <i class="fas fa-plus"></i> Ajouter
                        </button>
                    </div>
                    <select name="sous_categorie_id" class="form-control">
                        <option value="">-- Aucune --</option>
                        <template x-for="sc in sousCategories" :key="sc.id">
                            <option :value="sc.id" x-text="sc.entitled"
                                    :selected="sc.id == {{ $article->sous_categorie_id ?? 'null' }}"></option>
                        </template>
                    </select>
                </div>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;margin-bottom:.75rem">
                <div class="form-group">
                    <label>Couleur</label>
                    <input type="text" name="couleur" class="form-control"
                           value="{{ old('couleur', $article->couleur) }}">
                </div>
                <div class="form-group">
                    <label>Code-barres</label>
                    <input type="text" name="code_barre" class="form-control"
                           value="{{ old('code_barre', $article->code_barre) }}">
                </div>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;margin-bottom:.75rem">
                <div class="form-group">
                    <label>Seuil d'alerte</label>
                    <input type="number" name="qte_alert" class="form-control"
                           value="{{ old('qte_alert', $article->qte_alert) }}" min="0" step="1">
                </div>
                <div class="form-group">
                    <label>Commission (%)</label>
                    <input type="number" name="commission_percent" class="form-control"
                           value="{{ old('commission_percent', $article->commission_percent) }}"
                           min="0" max="100" step="0.5">
                </div>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:1rem;margin-bottom:.75rem">
                <div class="form-group">
                    <label>Prix d'achat (FCFA)</label>
                    <input type="number" name="prix_achat" class="form-control"
                           value="{{ old('prix_achat', $article->prix_achat) }}" min="0" step="1">
                </div>
                <div class="form-group">
                    <label>Prix vente détail (FCFA)</label>
                    <input type="number" name="prix_vente_detail" class="form-control"
                           value="{{ old('prix_vente_detail', $article->prix_vente_detail) }}" min="0" step="1">
                </div>
                <div class="form-group">
                    <label>Prix vente gros (FCFA)</label>
                    <input type="number" name="prix_vente_gros" class="form-control"
                           value="{{ old('prix_vente_gros', $article->prix_vente_gros) }}" min="0" step="1">
                </div>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;margin-bottom:.75rem">
                <div class="form-group">
                    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:.3rem">
                        <label style="margin:0">Unité</label>
                        <button type="button" @click="$dispatch('open-modal','modal-new-unite')"
                                style="font-size:.75rem;color:#7B3FA0;background:none;border:none;cursor:pointer;padding:0">
                            <i class="fas fa-plus"></i> Ajouter
                        </button>
                    </div>
                    <select name="unite" class="form-control">
                        <template x-for="u in unites" :key="u">
                            <option :value="u" x-text="u" :selected="u === '{{ old('unite', $article->unite) }}'"></option>
                        </template>
                    </select>
                </div>
                <div class="form-group">
                    <label>Type stock</label>
                    <select name="type_stock" class="form-control" required>
                        <option value="physique" {{ old('type_stock', $article->type_stock) == 'physique' ? 'selected' : '' }}>Physique</option>
                        <option value="service"  {{ old('type_stock', $article->type_stock) == 'service'  ? 'selected' : '' }}>Service</option>
                    </select>
                </div>
            </div>

            <div class="form-group" style="margin-bottom:.75rem">
                <label>Description</label>
                <textarea name="description" class="form-control" rows="3">{{ old('description', $article->description) }}</textarea>
            </div>

            @if($article->image)
            <div class="form-group" style="margin-bottom:.5rem">
                <label>Image actuelle</label><br>
                <img src="{{ Storage::url($article->image) }}" style="height:80px;border-radius:6px;object-fit:cover">
            </div>
            @endif

            <div class="form-group" style="margin-bottom:1rem">
                <label>Nouvelle image</label>
                <input type="file" name="image" class="form-control" accept="image/*">
            </div>

            <div style="display:flex;gap:.75rem">
                <button type="submit" class="btn btn--primary">
                    <i class="fas fa-save"></i> Enregistrer
                </button>
                <a href="{{ route('articles.index') }}" class="btn btn--ghost">Annuler</a>
            </div>
        </form>
    </div>

    {{-- Modal : nouvelle unité --}}
    <x-ui.modal id="modal-new-unite" title="Nouvelle unité">
        <div class="form-group">
            <label>Nom de l'unité *</label>
            <input type="text" x-model="newUnite" class="form-control" placeholder="ex: Carton, Ballot...">
        </div>
        <button type="button" class="btn btn--primary" @click="ajouterUnite()" :disabled="savingUnite">
            <i class="fas fa-save"></i> <span x-text="savingUnite ? 'Enregistrement...' : 'Ajouter'"></span>
        </button>
    </x-ui.modal>

    {{-- Modal : nouvelle sous-catégorie --}}
    <x-ui.modal id="modal-new-souscat" title="Nouvelle sous-catégorie">
        <div class="form-group">
            <label>Nom *</label>
            <input type="text" x-model="newSousCat" class="form-control" placeholder="ex: Mèches synthétiques...">
        </div>
        <button type="button" class="btn btn--primary" @click="ajouterSousCat()" :disabled="savingSousCat">
            <i class="fas fa-save"></i> <span x-text="savingSousCat ? 'Enregistrement...' : 'Ajouter'"></span>
        </button>
    </x-ui.modal>

</div>

</x-layout.app>
