<x-layout.app title="Nouveau transfert">

    <div class="page-header">
        <div class="page-header__title">
            <h1>Nouveau transfert</h1>
            <p>Déplacer du stock entre magasins</p>
        </div>
        <x-ui.button href="{{ route('transferts.index') }}" color="ghost">
            <i class="fas fa-arrow-left"></i> Retour
        </x-ui.button>
    </div>

    <div class="card" style="max-width:680px"
         x-data="{
            magasinSource: '',
            articles: [],
            chargement: false,
            chargerArticles() {
                if (!this.magasinSource) { this.articles = []; return; }
                this.chargement = true;
                fetch(`/api/ajax/stock/${this.magasinSource}`)
                    .then(r => r.json())
                    .then(data => { this.articles = data; this.chargement = false; })
                    .catch(() => { this.chargement = false; });
            }
         }">

        <form method="POST" action="{{ route('transferts.store') }}">
            @csrf

            <div class="form-row form-row--2">
                <div class="form-group">
                    <label>Magasin source *</label>
                    <select name="magasin_source_id" class="form-control" required
                            x-model="magasinSource" @change="chargerArticles()">
                        <option value="">-- Choisir --</option>
                        @foreach($magasins as $m)
                        <option value="{{ $m->id }}">{{ $m->entitled }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label>Magasin destination *</label>
                    <select name="magasin_destination_id" class="form-control" required>
                        <option value="">-- Choisir --</option>
                        @foreach($magasins as $m)
                        <option value="{{ $m->id }}">{{ $m->entitled }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label>Article *</label>
                <div x-show="chargement" style="color:#888;font-size:.85rem;padding:.5rem 0">
                    <i class="fas fa-spinner fa-spin"></i> Chargement...
                </div>
                <select name="article_id" class="form-control" required x-show="!chargement">
                    <option value="">-- Sélectionner un magasin source d'abord --</option>
                    <template x-for="a in articles" :key="a.id">
                        <option :value="a.article_id" x-text="`${a.article?.entitled} — Stock: ${a.qty_stock}`"></option>
                    </template>
                </select>
            </div>

            <div class="form-group">
                <label>Quantité à transférer *</label>
                <input type="number" name="quantite" class="form-control" required min="1"
                       value="{{ old('quantite') }}" placeholder="ex: 10">
            </div>

            <div class="form-group">
                <label>Notes</label>
                <textarea name="notes" class="form-control" rows="3"
                          placeholder="Raison du transfert...">{{ old('notes') }}</textarea>
            </div>

            <div style="display:flex;gap:.75rem;margin-top:.5rem">
                <button type="submit" class="btn btn--primary">
                    <i class="fas fa-paper-plane"></i> Initier le transfert
                </button>
                <a href="{{ route('transferts.index') }}" class="btn btn--ghost">Annuler</a>
            </div>
        </form>
    </div>

</x-layout.app>
