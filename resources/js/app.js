import Alpine from 'alpinejs';
import axios from 'axios';
import { caisse } from './modules/caisse.js';
import { approForm } from './modules/appro.js';
import { stockAlertes } from './modules/stock.js';
import { ventesSearch, historiqueVentes } from './modules/ventes.js';
import { clientsSearch } from './modules/clients.js';
import {
    articlesSearch,
    categoriesSearch,
    magasinsSearch,
    fournisseursSearch,
    usersSearch,
    stockSearch,
    mouvementsSearch,
    approsSearch,
    transfertsSearch,
} from './modules/listing.js';

// Config axios
axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';
const token = document.querySelector('meta[name="csrf-token"]');
if (token) axios.defaults.headers.common['X-CSRF-TOKEN'] = token.content;

// Enregistrer les composants Alpine globaux
Alpine.data('caisse',           caisse);
Alpine.data('approForm',        approForm);
Alpine.data('ventesSearch',     ventesSearch);
Alpine.data('historiqueVentes', historiqueVentes);
Alpine.data('stockAlertes',     stockAlertes);
Alpine.data('clientsSearch',    clientsSearch);
Alpine.data('articlesSearch',   articlesSearch);
Alpine.data('categoriesSearch', categoriesSearch);
Alpine.data('magasinsSearch',   magasinsSearch);
Alpine.data('fournisseursSearch', fournisseursSearch);
Alpine.data('usersSearch',      usersSearch);
Alpine.data('stockSearch',      stockSearch);
Alpine.data('mouvementsSearch', mouvementsSearch);
Alpine.data('approsSearch',     approsSearch);
Alpine.data('transfertsSearch', transfertsSearch);

window.caisse             = caisse;
window.approForm          = approForm;
window.stockAlertes       = stockAlertes;
window.ventesSearch       = ventesSearch;
window.historiqueVentes   = historiqueVentes;
window.clientsSearch      = clientsSearch;
window.articlesSearch     = articlesSearch;
window.categoriesSearch   = categoriesSearch;
window.magasinsSearch     = magasinsSearch;
window.fournisseursSearch = fournisseursSearch;
window.usersSearch        = usersSearch;
window.stockSearch        = stockSearch;
window.mouvementsSearch   = mouvementsSearch;
window.approsSearch       = approsSearch;
window.transfertsSearch   = transfertsSearch;
window.Alpine = Alpine;
Alpine.start();
