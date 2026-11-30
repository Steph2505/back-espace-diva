<x-layout.app :title="'Modifier — ' . $article->entitled">

<script type="application/json" id="unites-data">@json($unites)</script>

<div x-data="articleCreateForm({ categorieId: @js(old('categorie_id', $article->categorie_id)), typeStock: @js(old('type_stock', $article->type_stock ?? 'physique')) })">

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

    <div class="card">
        <form method="POST" action="{{ route('articles.update', $article->id) }}" enctype="multipart/form-data" data-confirm="Voulez-vous enregistrer les modifications de cet article ?">
            @csrf @method('PUT')

        <div class="form-split">
            <div class="form-split__main">

            <div class="form-row form-row--2" style="margin-bottom:.75rem">
                <x-ui.input label="Désignation" name="entitled" required :value="old('entitled', $article->entitled)" />
                <x-ui.input label="Code" name="code" required :value="old('code', $article->code)" />
            </div>

            {{-- Catégorie --}}
            <div class="form-row form-row--2" style="margin-bottom:.75rem">
                <x-ui.select label="Catégorie" name="categorie_id" required add="modal-new-categorie" add-title="Ajouter une nouvelle catégorie" x-model="categorieId">
                    <option value="">-- Choisir --</option>
                    @foreach($categories as $c)
                        <option value="{{ $c->id }}">{{ $c->entitled }}</option>
                    @endforeach
                    <template x-for="c in categoriesAdded" :key="c.id">
                        <option :value="c.id" x-text="c.entitled"></option>
                    </template>
                </x-ui.select>
                <x-ui.input label="Seuil d'alerte" name="qte_alert" type="number" required :value="old('qte_alert', $article->qte_alert)" min="0" step="1" />
            </div>

            <div class="form-row form-row--3" style="margin-bottom:.75rem">
                <x-ui.input label="Prix d'achat (FCFA)" name="prix_achat" type="number" required :value="old('prix_achat', $article->prix_achat)" min="1" step="1" />
                <x-ui.input label="Prix vente détail (FCFA)" name="prix_vente_detail" type="number" required :value="old('prix_vente_detail', $article->prix_vente_detail)" min="1" step="1" />
                <x-ui.input label="Prix vente gros (FCFA)" name="prix_vente_gros" type="number" required :value="old('prix_vente_gros', $article->prix_vente_gros)" min="1" step="1" />
            </div>

            <div class="form-row form-row--2" style="margin-bottom:.75rem">
                <x-ui.select label="Unité" name="unite" add="modal-new-unite" add-title="Ajouter une nouvelle unité">
                    <template x-for="u in unites" :key="u.id">
                        <option :value="u.nom" x-text="u.nom" :selected="u.nom === '{{ old('unite', $article->unite) }}'"></option>
                    </template>
                </x-ui.select>
                <x-ui.select label="Type de stock" name="type_stock" required add="modal-new-type" add-title="Ajouter un nouveau type de stock" x-model="typeStock">
                    @foreach($typesStock as $t)
                        <option value="{{ $t->nom }}">{{ ucfirst($t->nom) }}</option>
                    @endforeach
                    <template x-for="t in typesAdded" :key="t.id">
                        <option :value="t.nom" x-text="t.nom.charAt(0).toUpperCase() + t.nom.slice(1)"></option>
                    </template>
                </x-ui.select>
            </div>
            </div>{{-- /form-split__main --}}

            <aside class="form-split__side">
                <x-ui.textarea label="Description" name="description" rows="3" :value="old('description', $article->description)" />

                <x-ui.image-input label="Image" name="image" :current="$article->image ? Storage::url($article->image) : null" />

                <div class="btn-bar">
                    <button type="submit" class="btn btn--primary">
                        <i class="fas fa-save"></i> Enregistrer
                    </button>
                    <a href="{{ route('articles.index') }}" class="btn btn--ghost">Annuler</a>
                </div>
            </aside>
        </div>{{-- /form-split --}}
        </form>
    </div>

    {{-- Modal : nouvelle unité --}}
    <x-ui.modal id="modal-new-unite" title="Nouvelle unité">
        <x-ui.input label="Nom de l'unité *" x-model="newUnite" placeholder="ex: Carton, Ballot..." />
        <button type="button" class="btn btn--primary" @click="ajouterUnite()" :disabled="savingUnite">
            <i class="fas fa-save"></i> <span x-text="savingUnite ? 'Enregistrement...' : 'Ajouter'"></span>
        </button>
    </x-ui.modal>

    {{-- Modal : nouveau type de stock --}}
    <x-ui.modal id="modal-new-type" title="Nouveau type de stock">
        <p class="form-error" x-show="typeError" x-text="typeError" x-cloak style="margin-bottom:.75rem"></p>
        <x-ui.input label="Nom" x-model="newType.nom" required maxlength="80" placeholder="ex: Consommable, Matière première..." @keydown.enter.prevent="ajouterType()" />
        <x-ui.textarea label="Description" x-model="newType.description" rows="2" maxlength="255" placeholder="Facultatif" />
        <x-slot:footer>
            <button type="button" class="btn btn--ghost" @click="$dispatch('close-modal', 'modal-new-type')">Annuler</button>
            <button type="button" class="btn btn--primary" @click="ajouterType()" :disabled="savingType">
                <i class="fas fa-save"></i> <span x-text="savingType ? 'Enregistrement...' : 'Ajouter'"></span>
            </button>
        </x-slot:footer>
    </x-ui.modal>

    {{-- Modal : nouvelle catégorie  --}}
    <x-ui.modal id="modal-new-categorie" title="Nouvelle catégorie">
        <p class="form-error" x-show="catError" x-text="catError" x-cloak style="margin-bottom:.75rem"></p>
        <x-ui.input label="Nom" x-model="newCat.entitled" required maxlength="100" placeholder="ex: Mèches, Huiles..." />
        <x-ui.input label="Code" x-model="newCat.code" required placeholder="ex: MECHE, HUILE..." />
                <x-slot:footer>
            <button type="button" class="btn btn--ghost" @click="$dispatch('close-modal', 'modal-new-categorie')">Annuler</button>
            <button type="button" class="btn btn--primary" @click="ajouterCategorie()" :disabled="savingCat">
                <i class="fas fa-save"></i> <span x-text="savingCat ? 'Enregistrement...' : 'Ajouter'"></span>
            </button>
        </x-slot:footer>
    </x-ui.modal>

</div>

</x-layout.app>
