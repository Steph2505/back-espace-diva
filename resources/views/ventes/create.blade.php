<x-layout.app title="Nouvelle vente">

    <div class="page-header">
        <div class="page-header__title">
            <h1>Nouvelle vente</h1>
        </div>
        <x-ui.button href="{{ route('ventes.index') }}" color="ghost">
            <i class="fas fa-arrow-left"></i> Retour
        </x-ui.button>
    </div>

    <div x-data="caisse" x-init='initData(@json($magasins), @json($clients))' class="caisse" x-effect="
        if (magasinsData.length === 1 && !magasinId) {
            selectMagasin(magasinsData[0]);
        }
    ">

        {{-- Colonne gauche : recherche + lignes --}}
        <div class="caisse__left">

            {{-- Magasin + Client --}}
            <div class="card" style="padding:1rem;position:relative;">
                <div class="form-row form-row--2">
                    <div class="form-group" style="margin-bottom:0;position:relative;">
                        <label>Magasin</label>
                        <template x-if="magasinsData.length === 1">
                            <div style="padding:.5rem .75rem;background:#f9f5ff;border:1px solid #d8b4fe;border-radius:.375rem;font-weight:600;color:#7B3FA0">
                                <i class="fas fa-store"></i>
                                <span x-text="magasinsData[0].entitled"></span>
                            </div>
                        </template>
                        <template x-if="magasinsData.length > 1">
                            <div>
                                <input type="text" class="form-control" x-model="magasinSearch"
                                       @input.debounce.200ms="filterMagasins()"
                                       placeholder="Rechercher un magasin..."
                                       autocomplete="off">
                                <div class="autocomplete-list" x-show="magasinResults.length > 0">
                                    <template x-for="mag in magasinResults" :key="mag.id">
                                        <div class="autocomplete-item" @click="selectMagasin(mag)">
                                            <span x-text="mag.entitled"></span>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </template>
                        <input type="hidden" x-model="magasinId">
                    </div>
                    <div class="form-group" style="margin-bottom:0;position:relative;">
                        <label>Client (facultatif)</label>
                        <input type="text" class="form-control" x-model="clientSearch"
                               @input.debounce.200ms="filterClients()"
                               placeholder="Rechercher un client..."
                               autocomplete="off">
                        <input type="hidden" x-model="clientId">
                        <div class="autocomplete-list" x-show="clientResults.length > 0">
                            <template x-for="client in clientResults" :key="client.id">
                                <div class="autocomplete-item" @click="selectClient(client)">
                                    <span x-text="client.nom + ' ' + client.prenom"></span>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Recherche article --}}
            <div class="card" style="padding:1rem">
                <label style="font-size:.82rem;font-weight:600;color:#555;margin-bottom:.35rem;display:block">
                    Ajouter un article
                </label>
                <div class="autocomplete-wrapper">
                    <input type="text" class="form-control" x-model="searchQuery"
                           @input.debounce.300ms="rechercherArticle()"
                           placeholder="Taper le nom ou le code de l'article..."
                           :disabled="!magasinId">
                    <div class="autocomplete-list" x-show="resultats.length > 0">
                        <template x-for="art in resultats" :key="art.id">
                            <div class="autocomplete-item" @click="ajouterArticle(art)">
                                <div>
                                    <span x-text="art.entitled" style="font-weight:500"></span>
                                    <span x-text="' — ' + art.code" style="color:#888;font-size:.8rem"></span>
                                </div>
                                <div>
                                    <span x-text="formatMontant(art.prix_vente_detail) + ' FCFA'" class="fw-600"></span>
                                    <span x-text="'(stock: ' + (art.qty_stock || 0) + ')'" class="text-muted fs-sm"></span>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            {{-- Tableau des lignes --}}
            <div class="caisse__lines">
                <div x-show="lignes.length === 0" class="table-empty">
                    <i class="fas fa-shopping-basket"></i>
                    <p>Aucun article ajouté. Recherchez ci-dessus.</p>
                </div>
                <table class="table" x-show="lignes.length > 0">
                    <thead>
                        <tr>
                            <th>Article</th>
                            <th style="width:90px">Qté</th>
                            <th style="width:130px">Prix unit.</th>
                            <th style="width:120px">Total</th>
                            <th style="width:40px"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="(ligne, i) in lignes" :key="i">
                            <tr>
                                <td>
                                    <div x-text="ligne.entitled" style="font-weight:500"></div>
                                    <div x-text="ligne.code" style="font-size:.75rem;color:#888"></div>
                                </td>
                                <td>
                                    <input type="number" class="form-control form-control--sm"
                                           x-model.number="ligne.quantite"
                                           @change="recalculer()"
                                           min="1" :max="ligne.qty_stock || 9999"
                                           style="width:70px;padding:.3rem .5rem">
                                </td>
                                <td>
                                    <input type="number" class="form-control form-control--sm"
                                           x-model.number="ligne.prix_unitaire"
                                           @change="recalculer()"
                                           min="0" step="1"
                                           style="width:110px;padding:.3rem .5rem">
                                </td>
                                <td x-text="formatMontant(ligne.quantite * ligne.prix_unitaire) + ' FCFA'" class="fw-600"></td>
                                <td>
                                    <button class="btn btn--ghost btn--sm" @click="supprimerLigne(i)">
                                        <i class="fas fa-times text-danger"></i>
                                    </button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Colonne droite : récapitulatif + validation --}}
        <div class="caisse__right">
            <div class="caisse__total card">
                <h5 style="margin-bottom:1rem;font-size:1rem">Récapitulatif</h5>

                <div style="display:flex;justify-content:space-between;margin-bottom:.4rem;font-size:.875rem">
                    <span>Sous-total</span>
                    <span x-text="formatMontant(sousTotal) + ' FCFA'"></span>
                </div>

                <div style="display:flex;align-items:center;gap:.5rem;margin-bottom:.75rem">
                    <label style="font-size:.82rem;margin:0;white-space:nowrap">Remise (%)</label>
                    <input type="number" x-model.number="remise" @change="recalculer()"
                           min="0" max="100" step="0.5"
                           class="form-control" style="width:80px;padding:.3rem .5rem">
                </div>

                <div style="border-top:2px solid #f0f0f0;padding-top:.75rem;margin-top:.25rem">
                    <div style="display:flex;justify-content:space-between;font-size:1.1rem;font-weight:700">
                        <span>TOTAL</span>
                        <span x-text="formatMontant(total) + ' FCFA'" style="color:#7B3FA0"></span>
                    </div>
                </div>

                <div style="margin-top:1rem">
                    <label style="font-size:.82rem;font-weight:600;color:#555;display:block;margin-bottom:.35rem">Notes</label>
                    <textarea x-model="notes" class="form-control" rows="2" placeholder="Notes optionnelles..."></textarea>
                </div>

                <button class="btn btn--success btn--block" style="margin-top:1rem"
                        @click="validerVente()"
                        :disabled="lignes.length === 0 || !magasinId">
                    <i class="fas fa-check"></i> Créer la vente
                </button>

                <div x-show="erreur" class="alert alert--danger" style="margin-top:.75rem" x-text="erreur"></div>
            </div>
        </div>
    </div>

</x-layout.app>
